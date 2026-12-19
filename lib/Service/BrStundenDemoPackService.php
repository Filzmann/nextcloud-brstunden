<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Repository\HourEntryRepository;
use OCA\BrStunden\Vendor\Filzmann\Shared\DemoContent\DemoContentPackInterface;
use OCA\BrStunden\Vendor\Filzmann\Shared\Service\DemoAccountProvisioningService;
use OCP\IAppConfig;

/**
 * Zweck: Installiert zwei synthetische Demo-BR-Mitglieder (flz-demo-brstunden-*) mit
 * Demo-Zeiteinträgen des laufenden Jahres und räumt sie vollständig wieder auf.
 * Vertrag: Bestehende fremde Konten und schreibgeschützte Gruppen werden vom
 * Provisioning-Preflight vor jeder Änderung abgewiesen.
 * Demo-Content-Vertrag V1 (DC-01): install()/cleanup() wirken ausschließlich auf
 * app-eigene Daten (brs_hour_entries der Demokonten) und die über die gemeinsame
 * Suite-Demokonto-Registry registrierten Demokonten; setActive() setzt nur den
 * app-eigenen AppConfig-Status. install()/cleanup() sind idempotent.
 */
final class BrStundenDemoPackService implements DemoContentPackInterface {
    public const PACK_ID = 'brstunden-demo';
    private const ACTIVE_KEY = 'demo_content_active';
    private const DEMO_USER_IDS = ['flz-demo-brstunden-mitglied-1', 'flz-demo-brstunden-mitglied-2'];

    public function __construct(
        private DemoAccountProvisioningService $accounts,
        private HourEntryRepository $entries,
        private BrGroupsService $brGroups,
        private IAppConfig $config,
    ) {}

    public function packId(): string {
        return self::PACK_ID;
    }

    /**
     * Legt die Demokonten in der konfigurierten BR-Mitgliedergruppe an (falls
     * konfiguriert) und erzeugt synthetische Zeiteinträge für alle vergangenen
     * Monate des laufenden Jahres.
     *
     * @return array{accounts:array,entries:int,year:int,demoUsers:list<string>}
     */
    public function install(): array {
        $memberGroup = $this->brGroups->groupIdForRole(BrGroupsService::ROLE_MEMBER);
        $groups = $memberGroup !== null && $memberGroup !== '' ? [$memberGroup] : [];
        $fixtures = [];
        foreach (self::DEMO_USER_IDS as $index => $uid) {
            $fixtures[] = [
                'uid' => $uid,
                'displayName' => 'Demo BR-Mitglied ' . ($index + 1) . ' (brstunden)',
                'groups' => $groups,
            ];
        }
        $accounts = $this->accounts->provision(self::PACK_ID, $fixtures);

        $year = (int)date('Y');
        $untilMonth = (int)date('n');
        $entries = 0;
        foreach (self::DEMO_USER_IDS as $uid) {
            for ($month = 1; $month <= $untilMonth; $month++) {
                // Deterministisch synthetischer Monatswert, keine Requestdaten.
                $minutes = 60 * (2 + ($month % 4));
                $this->entries->upsert($uid, $year, $month, $minutes, 0, 'Synthetischer Demo-Eintrag (brstunden-demo).', $uid);
                $entries++;
            }
        }
        $this->setActive(true);
        return ['accounts' => $accounts, 'entries' => $entries, 'year' => $year, 'demoUsers' => self::DEMO_USER_IDS];
    }

    /**
     * Entfernt alle Zeiteinträge der Demokonten und ruft das Cleanup der
     * registrierten Demokonten des Packs auf. Idempotent; Fremddaten werden
     * weder hier noch im Provisioning-Service angefasst.
     *
     * @return array{deletedEntries:int,demoUsers:list<string>,deletedUsers:int,deletedGroups:int,keptGroups:list<string>}
     */
    public function cleanup(): array {
        $deletedEntries = 0;
        foreach (self::DEMO_USER_IDS as $uid) {
            $deletedEntries += $this->entries->deleteAllForUser($uid);
        }
        $accounts = $this->accounts->cleanup(self::PACK_ID);
        $this->setActive(false);
        return ['deletedEntries' => $deletedEntries, 'demoUsers' => self::DEMO_USER_IDS] + $accounts;
    }

    public function isActive(): bool {
        return $this->config->getValueBool(Application::APP_ID, self::ACTIVE_KEY, false);
    }

    public function setActive(bool $active): void {
        $this->config->setValueBool(Application::APP_ID, self::ACTIVE_KEY, $active);
    }
}
