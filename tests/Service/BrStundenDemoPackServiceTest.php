<?php

declare(strict_types=1);

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $app, string $key, string $default = ''): string;
            public function setValueString(string $app, string $key, string $value): void;
            public function deleteKey(string $app, string $key): void;
            public function getValueBool(string $app, string $key, bool $default = false): bool;
            public function setValueBool(string $app, string $key, bool $value): void;
        }
    }
    if (!interface_exists(IUser::class)) {
        interface IUser {
            public function getUID(): string;
            public function getBackendClassName(): string;
            public function canChangePassword(): bool;
            public function canChangeDisplayName(): bool;
            public function setPassword(string $password): bool;
            public function setDisplayName(string $displayName): void;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IUserManager::class)) {
        interface IUserManager {
            public function get(string $userId): ?IUser;
            public function createUser(string $uid, string $password): ?IUser;
        }
    }
    if (!interface_exists(IGroup::class)) {
        interface IGroup {
            public function getGID(): string;
            public function canAddUser(): bool;
            public function canRemoveUser(): bool;
            public function addUser(IUser $user): void;
            public function removeUser(IUser $user): void;
            public function inGroup(IUser $user): bool;
            public function getUsers(): array;
            public function delete(): bool;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function get(string $gid): ?IGroup;
            public function createGroup(string $gid): ?IGroup;
        }
    }
}

namespace OCA\BrStunden\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'brstunden'; }
    }
}

namespace {
    // Autoloader zuerst registrieren, damit die Doubletten unten die echten
    // Klassen erweitern können.
    require_once dirname(__DIR__) . '/bootstrap.php';
}

namespace OCA\BrStunden\Repository {
    // In-Memory-Doppelt des echten Repositories (gleiche öffentliche Signatur).
    final class InMemoryHourEntryRepository extends HourEntryRepository {
        /** @var array<string, array<string, array<string, mixed>>> */
        public array $rows = [];
        public function __construct() {}
        public function upsert(string $userId, int $year, int $month, int $minutes, int $fobiMinutes, string $note, string $updatedByUid, ?int $releasedMinutes = null, bool $clearReleased = false): void {
            $this->rows[$userId][$year . '-' . $month] = compact('userId', 'year', 'month', 'minutes', 'fobiMinutes', 'note', 'updatedByUid');
        }
        public function deleteAllForUser(string $userId): int {
            $count = count($this->rows[$userId] ?? []);
            unset($this->rows[$userId]);
            return $count;
        }
        public function findForUserMonth(string $userId, int $year, int $month): ?array {
            return $this->rows[$userId][$year . '-' . $month] ?? null;
        }
    }
}

namespace OCA\BrStunden\Service {
    // Doppelt der echten Rollgruppen-Auflösung mit fester Mitgliedergruppe.
    final class FixedBrGroupsService extends BrGroupsService {
        public function __construct(private ?string $memberGroup) {}
        public function groupIdForRole(string $role): ?string {
            return $role === self::ROLE_MEMBER ? $this->memberGroup : null;
        }
    }
}

namespace {
    use OCA\BrStunden\Repository\InMemoryHourEntryRepository;
    use OCA\BrStunden\Service\BrStundenDemoPackService;
    use OCA\BrStunden\Service\FixedBrGroupsService;
    use OCA\BrStunden\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
    use OCA\BrStunden\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
    use OCP\IAppConfig;
    use OCP\IGroup;
    use OCP\IGroupManager;
    use OCP\IUser;
    use OCP\IUserManager;

    final class FakeAppConfig implements IAppConfig {
        /** @var array<string, array<string, mixed>> */
        public array $values = [];
        public function getValueString(string $app, string $key, string $default = ''): string {
            return (string)($this->values[$app][$key] ?? $default);
        }
        public function setValueString(string $app, string $key, string $value): void {
            $this->values[$app][$key] = $value;
        }
        public function deleteKey(string $app, string $key): void {
            unset($this->values[$app][$key]);
        }
        public function getValueBool(string $app, string $key, bool $default = false): bool {
            return (bool)($this->values[$app][$key] ?? $default);
        }
        public function setValueBool(string $app, string $key, bool $value): void {
            $this->values[$app][$key] = $value;
        }
    }

    final class FakeUser implements IUser {
        public string $displayName = '';
        public bool $deleted = false;
        public ?FakeUserManager $manager = null;
        public function __construct(private string $uid) {}
        public function getUID(): string { return $this->uid; }
        public function getBackendClassName(): string { return 'Database'; }
        public function canChangePassword(): bool { return true; }
        public function canChangeDisplayName(): bool { return true; }
        public function setPassword(string $password): bool { return true; }
        public function setDisplayName(string $displayName): void { $this->displayName = $displayName; }
        public function delete(): bool {
            $this->deleted = true;
            if ($this->manager !== null) unset($this->manager->users[$this->uid]);
            return true;
        }
    }

    final class FakeGroup implements IGroup {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public bool $deleted = false;
        public function __construct(private string $gid) {}
        public function getGID(): string { return $this->gid; }
        public function canAddUser(): bool { return true; }
        public function canRemoveUser(): bool { return true; }
        public function addUser(IUser $user): void { $this->users[$user->getUID()] = $user; }
        public function removeUser(IUser $user): void { unset($this->users[$user->getUID()]); }
        public function inGroup(IUser $user): bool { return isset($this->users[$user->getUID()]); }
        public function getUsers(): array { return array_values($this->users); }
        public function delete(): bool { $this->deleted = true; return true; }
    }

    final class FakeUserManager implements IUserManager {
        /** @var array<string, FakeUser> */
        public array $users = [];
        public function get(string $userId): ?IUser { return $this->users[$userId] ?? null; }
        public function createUser(string $uid, string $password): ?IUser {
            $user = new FakeUser($uid);
            $user->manager = $this;
            return $this->users[$uid] = $user;
        }
    }

    final class FakeGroupManager implements IGroupManager {
        /** @var array<string, FakeGroup> */
        public array $groups = [];
        public function get(string $gid): ?IGroup { return $this->groups[$gid] ?? null; }
        public function createGroup(string $gid): ?IGroup {
            return $this->groups[$gid] = new FakeGroup($gid);
        }
    }

    $config = new FakeAppConfig();
    $userManager = new FakeUserManager();
    $groupManager = new FakeGroupManager();
    // Vorbestehende Fremdgruppe und -konto bleiben vom Demo-Pack unberührt.
    $foreignGroup = $groupManager->createGroup('BR-Mitglieder');
    $foreignUser = $userManager->createUser('echtes-mitglied', 'x');
    $foreignGroup->addUser($foreignUser);

    $accounts = new DemoAccountProvisioningService($userManager, $groupManager, $config);
    $entries = new InMemoryHourEntryRepository();
    $pack = new BrStundenDemoPackService($accounts, $entries, new FixedBrGroupsService('BR-Mitglieder'), $config);

    if (!$pack instanceof DemoContentPackInterface) {
        throw new RuntimeException('Der Demo-Pack muss DemoContentPackInterface implementieren.');
    }
    if ($pack->packId() !== 'brstunden-demo') {
        throw new RuntimeException('Pack-ID muss brstunden-demo sein.');
    }
    if ($pack->isActive()) {
        throw new RuntimeException('Vor der Installation darf der Demo-Content nicht aktiv sein.');
    }

    $year = (int)date('Y');
    $month = (int)date('n');

    $result = $pack->install();
    if (!$pack->isActive()) {
        throw new RuntimeException('install() muss den app-eigenen Status demo_content_active setzen.');
    }
    if (($result['accounts']['createdUsers'] ?? 0) !== 2 || ($result['accounts']['reusedUsers'] ?? 1) !== 0) {
        throw new RuntimeException('install() muss genau zwei synthetische Demokonten anlegen: ' . json_encode($result['accounts']));
    }
    foreach (['flz-demo-brstunden-mitglied-1', 'flz-demo-brstunden-mitglied-2'] as $uid) {
        if ($userManager->get($uid) === null) throw new RuntimeException("Demokonto {$uid} fehlt nach install().");
        if (!$foreignGroup->inGroup($userManager->get($uid))) throw new RuntimeException("Demokonto {$uid} muss der BR-Mitgliedergruppe zugeordnet werden.");
        for ($m = 1; $m <= $month; $m++) {
            $row = $entries->findForUserMonth($uid, $year, $m);
            if ($row === null || (int)$row['minutes'] <= 0 || $row['note'] === '') {
                throw new RuntimeException("Synthetischer Demo-Eintrag fehlt für {$uid} {$year}-{$m}.");
            }
        }
        if ($entries->findForUserMonth($uid, $year, $month + 1) !== null) {
            throw new RuntimeException('Es dürfen keine Demo-Einträge für künftige Monate angelegt werden.');
        }
    }

    // Idempotenz: erneutes install() legt keine weiteren Konten an und upserted Einträge nur.
    $again = $pack->install();
    if (($again['accounts']['createdUsers'] ?? 1) !== 0 || ($again['accounts']['reusedUsers'] ?? 0) !== 2) {
        throw new RuntimeException('Erneutes install() muss bestehende Demokonten wiederverwenden: ' . json_encode($again['accounts']));
    }

    // Fremddaten-Sicherheit: das Fremd-Konto und die Fremdgruppe existieren unverändert.
    if ($userManager->get('echtes-mitglied') === null || !$foreignGroup->inGroup($foreignUser)) {
        throw new RuntimeException('Fremdkonten dürfen vom Demo-Pack nicht entfernt werden.');
    }

    $cleanup = $pack->cleanup();
    if ($pack->isActive()) {
        throw new RuntimeException('cleanup() muss den app-eigenen Status demo_content_active zurücksetzen.');
    }
    if (($cleanup['deletedUsers'] ?? 0) !== 2) {
        throw new RuntimeException('cleanup() muss beide Demokonten entfernen: ' . json_encode($cleanup));
    }
    if (($cleanup['deletedEntries'] ?? 0) !== 2 * $month) {
        throw new RuntimeException('cleanup() muss alle synthetischen Demo-Einträge entfernen: ' . json_encode($cleanup));
    }
    foreach (['flz-demo-brstunden-mitglied-1', 'flz-demo-brstunden-mitglied-2'] as $uid) {
        if ($userManager->get($uid) !== null) throw new RuntimeException("Demokonto {$uid} muss nach cleanup() gelöscht sein.");
        if ($entries->findForUserMonth($uid, $year, 1) !== null) throw new RuntimeException("Demo-Einträge von {$uid} müssen nach cleanup() entfernt sein.");
    }
    if ($userManager->get('echtes-mitglied') === null || !$foreignGroup->inGroup($foreignUser) || $foreignGroup->deleted) {
        throw new RuntimeException('cleanup() darf Fremdkonten und Fremdgruppen nicht anfassen.');
    }

    // Idempotenz des Cleanup.
    $second = $pack->cleanup();
    if (($second['deletedUsers'] ?? 1) !== 0 || ($second['deletedEntries'] ?? 1) !== 0) {
        throw new RuntimeException('Erneutes cleanup() muss idempotent ohne weitere Löschungen laufen: ' . json_encode($second));
    }

    echo "BrStundenDemoPackServiceTest: OK\n";
}
