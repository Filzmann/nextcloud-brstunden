<?php

declare(strict_types=1);

namespace OCP {
    interface IL10N { public function t(string $text, array $parameters = []): string; }

    interface IGroupManager { public function isInGroup($uid, $gid); }
    interface IUser { public function getUID(); }
    interface IUserSession { public function getUser(); }
}

namespace {
    use OCA\BrStunden\Service\AuthorizationService;
    use OCA\BrStunden\Service\BrGroupsService;
    use OCA\BrStunden\Service\CapabilitySettingsService;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserSession;
    use function OCA\BrStunden\Tests\assertSameValue;

    $user = new class implements IUser { public function getUID(): string { return 'actor'; } };
    $session = new class($user) implements IUserSession {
        public function __construct(public ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    };
    $groups = new class implements IGroupManager {
        public array $memberships = [
            'actor' => ['BR-Mitglieder' => true, 'BR-Vorsitz' => true],
            'target' => ['BR-Mitglieder' => true],
        ];
        public function isInGroup($uid, $gid): bool { return $this->memberships[(string)$uid][(string)$gid] ?? false; }
    };
    $roleGroups = new class extends BrGroupsService {
        public function __construct() {}
        public function groupIdForRole(string $role): ?string {
            return [self::ROLE_MEMBER => 'BR-Mitglieder', self::ROLE_CHAIR => 'BR-Vorsitz', self::ROLE_DEPUTY => 'BR-Stellvertretung'][$role] ?? null;
        }
    };
    $settings = new class extends CapabilitySettingsService {
        public array $assignments = [
            self::OVERVIEW_READ => [BrGroupsService::ROLE_MEMBER],
            self::ENTRY_MANAGE_OWN => [BrGroupsService::ROLE_MEMBER],
            self::ENTRY_READ_OWN => [BrGroupsService::ROLE_MEMBER],
            self::PAYROLL_EXPORT_FOREIGN => [BrGroupsService::ROLE_CHAIR],
            self::REMINDER_DASHBOARD => [BrGroupsService::ROLE_CHAIR],
            self::ENTRY_MANAGE_FOREIGN => [],
            self::ENTRY_DELETE_OWN => [BrGroupsService::ROLE_MEMBER],
            self::ENTRY_DELETE_FOREIGN => [],
        ];
        public function __construct() {}
        public function rolesFor(string $capability): array { return $this->assignments[$capability] ?? []; }
    };

    $authorization = new AuthorizationService($session, $groups, $roleGroups, $settings);
    assertSameValue(true, $authorization->can(CapabilitySettingsService::OVERVIEW_READ), 'A member assignment must authorize a member.');
    assertSameValue(true, $authorization->can(CapabilitySettingsService::REMINDER_DASHBOARD), 'A chair assignment must authorize a chair.');
    assertSameValue(false, $authorization->can(CapabilitySettingsService::ENTRY_MANAGE_FOREIGN), 'An empty BS5 assignment must deny even a chair.');

    $settings->assignments[CapabilitySettingsService::ENTRY_MANAGE_FOREIGN] = [BrGroupsService::ROLE_CHAIR];
    $authorization->assertCanManageEntryFor('target');

    // Löschen ist eine eigene Capability: Mitgliedschaft allein genügt nicht ohne delete-own.
    $settings->assignments[CapabilitySettingsService::ENTRY_DELETE_OWN] = [];
    $deniedDelete = false;
    try {
        $authorization->assertCanDeleteEntryFor('actor');
    } catch (\DomainException) {
        $deniedDelete = true;
    }
    assertSameValue(true, $deniedDelete, 'Deleting an own entry without delete-own must be rejected even for a member.');
    $settings->assignments[CapabilitySettingsService::ENTRY_DELETE_OWN] = [BrGroupsService::ROLE_MEMBER];
    $authorization->assertCanDeleteEntryFor('actor');
    $deniedForeignDelete = false;
    try {
        $authorization->assertCanDeleteEntryFor('target');
    } catch (\DomainException) {
        $deniedForeignDelete = true;
    }
    assertSameValue(true, $deniedForeignDelete, 'Deleting a foreign entry without delete-foreign must be rejected even for a chair.');

    // Lesen ist eine eigene Capability: eigene Einträge nur mit entry.read-own.
    $authorization->assertCanReadEntryFor('actor');
    $settings->assignments[CapabilitySettingsService::ENTRY_READ_OWN] = [];
    $deniedRead = false;
    try {
        $authorization->assertCanReadEntryFor('actor');
    } catch (\DomainException) {
        $deniedRead = true;
    }
    assertSameValue(true, $deniedRead, 'Reading an own entry without entry.read-own must be rejected even for a member.');
    $settings->assignments[CapabilitySettingsService::ENTRY_READ_OWN] = [BrGroupsService::ROLE_MEMBER];

    $before = $groups->memberships;
    $denied = false;
    try {
        $authorization->assertCanManageEntryFor('outsider');
    } catch (\DomainException) {
        $denied = true;
    }
    assertSameValue(true, $denied, 'A manipulated foreign target outside the canonical member group must be rejected.');
    assertSameValue($before, $groups->memberships, 'A rejected authorization check must have no side effects.');

    $l10n = new class implements \OCP\IL10N
    {
        public function t(string $text, array $parameters = []): string
        {
            return $text;
        }
    };
    $target = static fn(string $uid) => new class($uid) implements \OCP\IUser
    {
        public function __construct(private string $uid) {}
        public function getUID(): string
        {
            return $this->uid;
        }
    };
    $preview = new \OCA\BrStunden\Service\SuiteViewProvider($authorization, $l10n);
    assertSameValue(false, $preview->view($target('outsider'), true)['visible'], 'Kein Menüeintrag für Nichtmitglieder.');
    assertSameValue([], $preview->view($target('actor'), false)['sections'], 'Keine Details im Menü.');
    $memberView = $preview->view($target('target'), true);
    assertSameValue(['BR-Stunden', 'Einstellungen'], array_column($memberView['sections'], 'label'), 'Mitglied erhält die beiden Tabs.');
    assertSameValue(false, in_array('Erinnerungen', $memberView['sections'][0]['controls'], true), 'Die Rolle des aktiven Vorsitzes darf nicht übertragen werden.');
    assertSameValue(true, in_array('Erinnerungen', $preview->view($user, true)['sections'][0]['controls'], true), 'Vorsitz sieht Erinnerungen.');
    assertSameValue($user, $session->getUser(), 'Kein Kontowechsel.');
    assertSameValue($before, $groups->memberships, 'Die Vorschau verändert keine Mitgliedschaften.');

    $groups->memberships['actor'] = [];
    assertSameValue(false, $authorization->can(CapabilitySettingsService::OVERVIEW_READ), 'Removing canonical membership must revoke access immediately.');

    $groups->memberships['actor'] = ['BR-Stellvertretung' => true];
    assertSameValue(true, $authorization->can(CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN), 'A deputy member must be authorized like the chair.');
    assertSameValue(true, $authorization->can(CapabilitySettingsService::REMINDER_DASHBOARD), 'A deputy member must see the reminder dashboard like the chair.');
    assertSameValue(false, $authorization->can(CapabilitySettingsService::OVERVIEW_READ), 'A deputy-only user without member group must not gain the member-only overview.');
    $groups->memberships['actor'] = ['BR-Mitglieder' => true, 'BR-Vorsitz' => true];

    echo "AuthorizationService tests passed\n";
}
