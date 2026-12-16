<?php

declare(strict_types=1);

namespace OCP { interface IUser { public function getUID(); public function getDisplayName(); public function getEMailAddress(); } interface IUserSession { public function getUser(); } interface IGroupManager { public function isInGroup($uid, $gid); public function get($gid); } }
namespace OCP\Accounts {
    interface IAccountManager {
        public const PROPERTY_ADDRESS = "address";
        public const SCOPE_PRIVATE = "v2-private";
        public const SCOPE_LOCAL = "v2-local";
        public const SCOPE_FEDERATED = "v2-federated";
        public const SCOPE_PUBLISHED = "v2-published";
        public const ALLOWED_SCOPES = [self::SCOPE_PRIVATE, self::SCOPE_LOCAL, self::SCOPE_FEDERATED, self::SCOPE_PUBLISHED];
        public const NOT_VERIFIED = "0";
        public const VERIFIED = "2";
        public function getAccount($user);
        public function updateAccount($account): void;
    }
    interface IAccountProperty { public function getValue(): string; public function getScope(): string; public function setValue(string $value); public function setScope(string $scope); }
    interface IAccount { public function getProperty(string $property); public function setProperty(string $property, string $value, string $scope, string $verified, string $verificationData = ''); }
}
namespace {


    use OCA\BrStunden\Service\BrMemberService;
    use OCA\BrStunden\Service\BrGroupsService;
    use OCP\Accounts\IAccountManager;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserSession;
    use function OCA\BrStunden\Tests\assertSameValue;

    $alice = new class('alice', 'Alice Betriebsrat', 'alice@example.invalid') implements IUser {
        public function __construct(
            private string $uid,
            private string $displayName,
            private string $email
        ) {
        }

        public function getUID(): string {
            return $this->uid;
        }

        public function getDisplayName(): string {
            return $this->displayName;
        }

        public function getEMailAddress(): string {
            return $this->email;
        }
    };
    $bob = new class('bob', '', '') implements IUser {
        public function __construct(
            private string $uid,
            private string $displayName,
            private string $email
        ) {
        }

        public function getUID(): string {
            return $this->uid;
        }

        public function getDisplayName(): string {
            return $this->displayName;
        }

        public function getEMailAddress(): string {
            return $this->email;
        }
    };

    $group = new class([$bob, $alice]) {
        public function __construct(private array $users) {
        }

        public function getUsers(): array {
            return $this->users;
        }
    };

    $groupManager = new class($group) implements IGroupManager {
        public array $memberships = ['alice' => true];

        public function __construct(private object $group) {
        }

        public function isInGroup($uid, $gid): bool {
            return $gid === 'BR Custom' && isset($this->memberships[(string)$uid]);
        }

        public function get($gid): ?object {
            return $gid === 'BR Custom' ? $this->group : null;
        }
    };

    $session = new class($alice) implements IUserSession {
        public function __construct(private ?object $user) {
        }

        public function getUser(): ?object {
            return $this->user;
        }

        public function setUser(?object $user): void {
            $this->user = $user;
        }
    };

    $accountManager = new class implements IAccountManager {
        public bool $fail = false;
        public string $existingScope = '';
        public string $existingValue = ' Teststr. 1, 12345 Berlin ';
        public int $updateCalls = 0;
        public ?string $lastProperty = null;
        public ?string $lastValue = null;
        public ?string $lastScope = null;
        public ?string $lastVerified = null;

        public function getAccount($user): object {
            if ($this->fail) {
                throw new RuntimeException('Account unavailable.');
            }
            $manager = $this;

            return new class($manager) implements \OCP\Accounts\IAccount {
                public function __construct(private object $manager) {
                }

                public function getProperty(string $property): object {
                    $manager = $this->manager;

                    return new class($manager) implements \OCP\Accounts\IAccountProperty {
                        public function __construct(private object $manager) {
                        }

                        public function getValue(): string {
                            return $this->manager->existingValue;
                        }

                        public function getScope(): string {
                            return $this->manager->existingScope;
                        }

                        public function setValue(string $value): void {
                        }

                        public function setScope(string $scope): void {
                        }
                    };
                }

                public function setProperty(string $property, string $value, string $scope, string $verified, string $verificationData = ''): void {
                    $this->manager->lastProperty = $property;
                    $this->manager->lastValue = $value;
                    $this->manager->lastScope = $scope;
                    $this->manager->lastVerified = $verified;
                    $this->manager->existingValue = $value;
                    $this->manager->existingScope = $scope;
                }
            };
        }

        public function updateAccount($account): void {
            $this->updateCalls += 1;
        }
    };

    $groupNames = new class extends BrGroupsService {
        public function __construct() {}
        public function memberGroupName(): string { return 'BR Custom'; }
    };
    $service = new BrMemberService($groupManager, $session, $accountManager, $groupNames);

    assertSameValue('alice', $service->currentUserId(), 'Current user id should come from the user session.');
    assertSameValue('Teststr. 1, 12345 Berlin', $service->currentUserAddress(), 'Current user address should be trimmed.');
    $service->assertCurrentUserIsMember();
    assertSameValue(
        [
            ['uid' => 'alice', 'displayName' => 'Alice Betriebsrat', 'email' => 'alice@example.invalid'],
            ['uid' => 'bob', 'displayName' => 'bob', 'email' => ''],
        ],
        $service->members(),
        'BR members should be sorted by display name and fall back to uid/email defaults.'
    );

    // Profil-Adresse speichern: Default-Sichtbarkeit "nur ich" (SCOPE_PRIVATE).
    $saved = $service->saveCurrentUserAddress("  Musterweg 4\r\n12345 Musterstadt  ");
    assertSameValue(['address' => "Musterweg 4\n12345 Musterstadt", 'place' => 'Musterstadt'], $saved, 'Saving the address should return the normalized address and the derived place.');
    assertSameValue(IAccountManager::PROPERTY_ADDRESS, $accountManager->lastProperty, 'The address must be stored in the profile property address.');
    assertSameValue("Musterweg 4\n12345 Musterstadt", $accountManager->lastValue, 'The stored address must be trimmed with normalized line breaks.');
    assertSameValue(IAccountManager::SCOPE_PRIVATE, $accountManager->lastScope, 'Without a previous scope the visibility must default to "nur ich" (SCOPE_PRIVATE).');
    assertSameValue(IAccountManager::NOT_VERIFIED, $accountManager->lastVerified, 'The address must be stored as not verified.');
    assertSameValue(1, $accountManager->updateCalls, 'The account must be persisted exactly once.');

    // Ein bereits gesetzter Sichtbarkeits-Scope darf nicht überschrieben werden.
    $accountManager->existingScope = IAccountManager::SCOPE_PUBLISHED;
    $service->saveCurrentUserAddress('Neue Str. 1, 10115 Berlin');
    assertSameValue(IAccountManager::SCOPE_PUBLISHED, $accountManager->lastScope, 'An existing visibility scope must be preserved.');
    $accountManager->existingScope = '';

    // Leere Adresse ist erlaubt (Eintrag leeren).
    $cleared = $service->saveCurrentUserAddress('   ');
    assertSameValue(['address' => '', 'place' => ''], $cleared, 'An empty address should clear the profile entry.');

    // Ungültige Eingaben werden abgelehnt und nicht persistiert.
    $callsBefore = $accountManager->updateCalls;
    foreach (["bad\x00char", str_repeat('a', 501), "a\nb\nc\nd\ne", str_repeat('x', 121) . "\nok"] as $invalid) {
        try {
            $service->saveCurrentUserAddress($invalid);
            throw new RuntimeException('Invalid addresses must be rejected: ' . json_encode($invalid));
        } catch (DomainException) {
        }
    }
    assertSameValue($callsBefore, $accountManager->updateCalls, 'Invalid addresses must not be persisted.');

    // Nicht-Mitglieder duerfen keine Adresse speichern.
    $groupManager->memberships = [];
    try {
        $service->saveCurrentUserAddress('Musterweg 4, 12345 Musterstadt');
        throw new RuntimeException('Non-members must be rejected.');
    } catch (DomainException) {
    }
    $groupManager->memberships = ['alice' => true];

    $accountManager->fail = true;
    assertSameValue('', $service->currentUserAddress(), 'Account lookup failures should produce an empty address.');
    try {
        $service->saveCurrentUserAddress('Musterweg 4, 12345 Musterstadt');
        throw new RuntimeException('Account failures must be reported.');
    } catch (DomainException) {
    }
    $accountManager->fail = false;

    $groupManager->memberships = [];
    try {
        $service->assertCurrentUserIsMember();
        throw new RuntimeException('Non-members should be rejected.');
    } catch (DomainException) {
    }

    $session->setUser(null);
    assertSameValue('', $service->currentUserAddress(), 'Anonymous sessions should not expose an address.');
    try {
        $service->currentUserId();
        throw new RuntimeException('Anonymous sessions should be rejected.');
    } catch (DomainException) {
    }

    echo 'BrMemberService tests passed' . PHP_EOL;
}
