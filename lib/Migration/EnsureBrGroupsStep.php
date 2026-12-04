<?php

declare(strict_types=1);

namespace OCA\BrStunden\Migration;

use OCA\BrStunden\Service\BrGroupsService;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Meldet nur den Konfigurationszustand der app-lokalen BR-Rollen-Gruppen.
 * BRStunden legt keine Gruppen an, benennt keine um und verändert keine
 * Mitgliedschaften; die Zuordnung erfolgt im nativen Adminbereich.
 */
class EnsureBrGroupsStep implements IRepairStep {
    public function __construct(
        private BrGroupsService $groups
    ) {
    }

    public function getName(): string {
        return 'BR-Rollenkonfiguration pruefen';
    }

    public function run(IOutput $output): void {
        $snapshot = $this->groups->snapshot();
        if ($snapshot['status'] === 'VALID') {
            $output->info('BR-Rollen-Gruppen sind konfiguriert.');
            return;
        }
        $output->warning((string)($snapshot['warning'] ?? 'Die BR-Rollen-Gruppen sind nicht konfiguriert.'));
    }
}
