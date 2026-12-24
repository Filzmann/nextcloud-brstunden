<?php

declare(strict_types=1);

namespace OCA\BrStunden\AppInfo { final class Application { public const APP_ID = 'brstunden'; } }
namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IGroupManager {
        public function groupExists(string $gid): bool;
    }
}

namespace {
    use OCA\BrStunden\Service\BrGroupsService;
    use OCA\BrStunden\Service\BrRoleGroupFallbackInterface;
    use OCP\IAppConfig;
    use OCP\IGroupManager;
    use function OCA\BrStunden\Tests\assertSameValue;

    final class BrGroupsTestConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    }
    final class BrGroupsTestGroupManager implements IGroupManager {
        public function __construct(public array $existing = ['BR-Mitglieder', 'BR-Vorsitz', 'BR-Stellvertretung', 'Org-Mitglieder', 'Org-Vorsitz', 'Org-Stellvertretung']) {}
        public function groupExists(string $gid): bool { return in_array($gid, $this->existing, true); }
        public function createGroup(string $gid): void { if (!in_array($gid, $this->existing, true)) { $this->existing[] = $gid; } }
    }
    final class BrGroupsTestFallback implements BrRoleGroupFallbackInterface {
        public function __construct(public array $state) {}
        public function snapshot(): array { return $this->state; }
    }

    $unavailable = ['available' => false, 'groups' => [], 'warning' => 'org nicht verfügbar'];
    $orgGroups = [
        BrGroupsService::ROLE_MEMBER => 'Org-Mitglieder',
        BrGroupsService::ROLE_CHAIR => 'Org-Vorsitz',
        BrGroupsService::ROLE_DEPUTY => 'Org-Stellvertretung',
    ];
    $orgAvailable = ['available' => true, 'groups' => $orgGroups, 'warning' => null];

    $validGroups = [
        BrGroupsService::ROLE_MEMBER => 'BR-Mitglieder',
        BrGroupsService::ROLE_CHAIR => 'BR-Vorsitz',
        BrGroupsService::ROLE_DEPUTY => 'BR-Stellvertretung',
    ];

    // 1. Ohne lokale Konfiguration und ohne org-Fallback: fail closed.
    $config = new BrGroupsTestConfig();
    $service = new BrGroupsService($config, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($unavailable));
    assertSameValue('NOT_CONFIGURED', $service->snapshot()['status'], 'Ohne lokale Konfiguration und ohne org-Quelle muss fail-closed gelten.');
    assertSameValue(null, $service->snapshot()['source'], 'Ohne gültige Quelle darf keine Quelle gemeldet werden.');
    assertSameValue([], $service->snapshot()['groups'], 'An unconfigured role source must not expose groups.');
    assertSameValue(null, $service->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'An unconfigured role source must not resolve any role.');
    assertSameValue([], $service->requiredGroups(), 'An unconfigured role source must not list required groups.');
    assertSameValue([], $service->configuredGroups(), 'An unconfigured role source must expose no raw groups for the admin form.');
    $thrown = false;
    try {
        $service->memberGroupName();
    } catch (\DomainException) {
        $thrown = true;
    }
    assertSameValue(true, $thrown, 'memberGroupName must fail closed while unconfigured.');

    // 2. Ohne lokale Konfiguration, aber org hat die BR-Gruppen hinterlegt: org-Fallback wird benutzt.
    $orgOnly = new BrGroupsService(new BrGroupsTestConfig(), new BrGroupsTestGroupManager(), new BrGroupsTestFallback($orgAvailable));
    assertSameValue('VALID', $orgOnly->snapshot()['status'], 'Die org-hinterlegten BR-Gruppen müssen ohne lokale Konfiguration übernommen werden.');
    assertSameValue('flz_organization', $orgOnly->snapshot()['source'], 'Die Quelle muss als flz_organization ausgewiesen werden.');
    assertSameValue('Org-Mitglieder', $orgOnly->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'Member role must resolve to the org-provided group.');
    assertSameValue(['Org-Mitglieder', 'Org-Vorsitz', 'Org-Stellvertretung'], $orgOnly->requiredGroups(), 'All three org groups must be listed.');
    assertSameValue('Org-Mitglieder', $orgOnly->memberGroupName(), 'memberGroupName must return the org-provided member group.');
    assertSameValue([], $orgOnly->configuredGroups(), 'Der org-Fallback darf nicht als lokale Konfiguration vorgespiegelt werden.');

    // 3. Gültige lokale Konfiguration schlägt org-Fallback (abweichende Gruppen gewinnt).
    $localConfig = new BrGroupsTestConfig();
    $localService = new BrGroupsService($localConfig, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($orgAvailable));
    $localService->configure($validGroups);
    assertSameValue('VALID', $localService->snapshot()['status'], 'A valid app-local role configuration must be accepted.');
    assertSameValue('app-local', $localService->snapshot()['source'], 'Eine lokale Konfiguration muss als Quelle app-local ausgewiesen werden.');
    assertSameValue('BR-Mitglieder', $localService->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'Member role must resolve to the configured group.');
    assertSameValue('BR-Vorsitz', $localService->groupIdForRole(BrGroupsService::ROLE_CHAIR), 'Chair role must resolve to the configured group.');
    assertSameValue('BR-Stellvertretung', $localService->groupIdForRole(BrGroupsService::ROLE_DEPUTY), 'Deputy role must resolve to the configured group.');
    assertSameValue(['BR-Mitglieder', 'BR-Vorsitz', 'BR-Stellvertretung'], $localService->requiredGroups(), 'All three configured groups must be listed.');
    assertSameValue(['BR-Mitglieder'], $localService->groupIdsForRole(BrGroupsService::ROLE_MEMBER), 'The member permission role must map to exactly the member group.');
    assertSameValue(['BR-Vorsitz', 'BR-Stellvertretung'], $localService->groupIdsForRole(BrGroupsService::ROLE_CHAIR), 'The chair permission role must also cover the deputy group (deputy is treated as chair).');
    assertSameValue([], $localService->groupIdsForRole('unknown-role'), 'An unknown permission role must map to no group.');
    assertSameValue('BR-Mitglieder', $localService->memberGroupName(), 'memberGroupName must return the configured member group.');
    assertSameValue($validGroups, $localService->configuredGroups(), 'The admin form must see the stored raw role-to-group mapping.');

    $reloaded = new BrGroupsService($localConfig, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($unavailable));
    assertSameValue('VALID', $reloaded->snapshot()['status'], 'The role configuration must persist across service instances via AppConfig.');
    assertSameValue('app-local', $reloaded->snapshot()['source'], 'A reloaded local configuration must stay app-local even without org.');
    assertSameValue('BR-Vorsitz', $reloaded->groupIdForRole(BrGroupsService::ROLE_CHAIR), 'A reloaded instance must resolve the persisted chair group.');

    // 4. Ungültige lokale Konfiguration: fail closed, KEIN stiller Wechsel auf org.
    $deletedLocal = new BrGroupsTestConfig();
    $serviceA = new BrGroupsService($deletedLocal, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($orgAvailable));
    $serviceA->configure($validGroups);
    $shrunk = new BrGroupsTestGroupManager(['BR-Mitglieder', 'BR-Vorsitz']); // lokale Stellvertretung gelöscht
    $serviceB = new BrGroupsService($deletedLocal, $shrunk, new BrGroupsTestFallback($orgAvailable));
    assertSameValue('INVALID', $serviceB->snapshot()['status'], 'A deleted local role group must fail closed even if org provides groups.');
    assertSameValue(null, $serviceB->snapshot()['source'], 'An invalid local configuration must not silently switch the source.');
    assertSameValue(null, $serviceB->groupIdForRole(BrGroupsService::ROLE_DEPUTY), 'A deleted local role group must not resolve.');
    assertSameValue([], $serviceB->requiredGroups(), 'An invalid role source must not list required groups.');

    // 5. org-Fallback mit ungültigen Gruppen (z. B. gelöschte Gruppe): fail closed.
    $brokenOrg = ['available' => true, 'groups' => [
        BrGroupsService::ROLE_MEMBER => 'Org-Mitglieder',
        BrGroupsService::ROLE_CHAIR => 'Org-Vorsitz',
        BrGroupsService::ROLE_DEPUTY => 'Org-Geloescht',
    ], 'warning' => null];
    $brokenOrgService = new BrGroupsService(new BrGroupsTestConfig(), new BrGroupsTestGroupManager(), new BrGroupsTestFallback($brokenOrg));
    assertSameValue('INVALID', $brokenOrgService->snapshot()['status'], 'Invalid org-provided groups must fail closed.');
    assertSameValue(null, $brokenOrgService->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'Invalid org groups must not resolve.');

    // 6. Korrupt gespeicherter lokaler Zustand ohne org: fail closed; mit org: org-Fallback greift.
    $corrupt = new BrGroupsTestConfig();
    $corrupt->values['brstunden'][BrGroupsService::CONFIG_KEY] = '{broken';
    $corruptService = new BrGroupsService($corrupt, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($unavailable));
    assertSameValue('NOT_CONFIGURED', $corruptService->snapshot()['status'], 'A corrupt stored role configuration must fail closed without org.');
    assertSameValue(null, $corruptService->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'A corrupt stored role configuration must not resolve roles.');
    $corruptWithOrg = new BrGroupsService($corrupt, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($orgAvailable));
    assertSameValue('VALID', $corruptWithOrg->snapshot()['status'], 'A corrupt local value without admin intent must not block the org fallback.');
    assertSameValue('flz_organization', $corruptWithOrg->snapshot()['source'], 'The org fallback must be used when the local value is undecodable.');

    // 7. Manipulierter Speicher mit Duplikaten: fail closed (kein Fallback bei strukturell valider lokaler Konfiguration).
    $dup = new BrGroupsTestConfig();
    $dup->values['brstunden'][BrGroupsService::CONFIG_KEY] = json_encode([
        'member' => 'BR-Mitglieder',
        'chair' => 'BR-Mitglieder',
        'deputy' => 'BR-Stellvertretung',
    ], JSON_THROW_ON_ERROR);
    $dupService = new BrGroupsService($dup, new BrGroupsTestGroupManager(), new BrGroupsTestFallback($orgAvailable));
    assertSameValue('INVALID', $dupService->snapshot()['status'], 'Stored duplicate local role groups must fail closed even with org fallback.');
    assertSameValue(null, $dupService->groupIdForRole(BrGroupsService::ROLE_CHAIR), 'Duplicate local role groups must not resolve.');

    // 8. Ungültige configure()-Eingaben werden abgelehnt und nicht persistiert.
    $rejectCases = [
        'missing role' => ['member' => 'BR-Mitglieder', 'chair' => 'BR-Vorsitz'],
        'unknown role key' => $validGroups + ['other' => 'BR-Mitglieder'],
        'non-string value' => ['member' => 5, 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'empty value' => ['member' => '', 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'padded value' => ['member' => ' BR-Mitglieder', 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'too long value' => ['member' => str_repeat('a', 65), 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'control char value' => ["member" => "BR\x00Mitglieder", 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'unknown group' => ['member' => 'BR-GibtNicht', 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung'],
        'duplicate groups' => ['member' => 'BR-Mitglieder', 'chair' => 'BR-Mitglieder', 'deputy' => 'BR-Stellvertretung'],
    ];
    foreach ($rejectCases as $label => $input) {
        $before = $config->values;
        $thrown = false;
        try {
            $service->configure($input);
        } catch (\InvalidArgumentException) {
            $thrown = true;
        }
        assertSameValue(true, $thrown, "configure() must reject: {$label}.");
        assertSameValue($before, $config->values, "A rejected configuration must not persist: {$label}.");
    }

    // 9. Rekonfiguration auf derselben Instanz aktualisiert den Cache.
    $reconfig = new BrGroupsTestConfig();
    $reconfigGroups = new BrGroupsTestGroupManager();
    $reconfigService = new BrGroupsService($reconfig, $reconfigGroups, new BrGroupsTestFallback($unavailable));
    $reconfigService->configure($validGroups);
    assertSameValue('BR-Vorsitz', $reconfigService->groupIdForRole(BrGroupsService::ROLE_CHAIR), 'Initial configuration must resolve.');
    $reconfigService->configure(['member' => 'BR-Mitglieder', 'chair' => 'Org-Vorsitz', 'deputy' => 'BR-Stellvertretung']);
    assertSameValue('Org-Vorsitz', $reconfigService->groupIdForRole(BrGroupsService::ROLE_CHAIR), 'Reconfiguration must be reflected on the same instance.');

    // 10. Neuanlage-Vorschlag "new:<name>": erst configure() legt die Gruppe an.
    $newGroups = new BrGroupsTestGroupManager();
    $newConfig = new BrGroupsTestConfig();
    $newService = new BrGroupsService($newConfig, $newGroups, new BrGroupsTestFallback($unavailable));
    $newService->configure(['member' => 'new:BR-Mitglieder-Neu', 'chair' => 'BR-Vorsitz', 'deputy' => 'BR-Stellvertretung']);
    assertSameValue(true, in_array('BR-Mitglieder-Neu', $newGroups->existing, true), 'configure() mit new: muss die Gruppe beim Speichern anlegen.');
    assertSameValue('BR-Mitglieder-Neu', $newService->groupIdForRole(BrGroupsService::ROLE_MEMBER), 'Die neu angelegte Gruppe muss aufloesen.');

    echo "BrGroupsService tests passed\n";
}
