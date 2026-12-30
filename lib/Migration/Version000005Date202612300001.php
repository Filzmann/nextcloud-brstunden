<?php

declare(strict_types=1);

namespace OCA\BrStunden\Migration;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IAppConfig;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * Graduelle Berechtigungen: Die Lösch-Rechte (hours.entry.delete-own/-foreign)
 * werden als eigene Capabilities geführt. Bestandsanlagen übernehmen die bisherige
 * Zuordnung des Verwaltungsrechts (additiv, idempotent); Frischinstallationen
 * nutzen die DEFAULTS.
 */
final class Version000005Date202612300001 extends SimpleMigrationStep
{
    // Nullable, damit Schema-Tests die Migration ohne DI-Kontext anwenden können;
    // im Produktivbetrieb injiziert Nextcloud das IAppConfig.
    public function __construct(private readonly ?IAppConfig $appConfig = null) {}

    public function changeSchema(IOutput $output, \Closure $schemaClosure, array $options): ?\OCP\DB\ISchemaWrapper
    {
        return null;
    }

    public function postSchemaChange(IOutput $output, \Closure $schemaClosure, array $options): void
    {
        if ($this->appConfig === null) {
            return;
        }
        $copies = [
            'permission_roles_entry_manage_own' => 'permission_roles_entry_delete_own',
            'permission_roles_entry_manage_foreign' => 'permission_roles_entry_delete_foreign',
        ];
        foreach ($copies as $sourceKey => $targetKey) {
            $existing = $this->appConfig->getValueString('brstunden', $targetKey, '');
            if ($existing !== '') {
                continue;
            }
            $source = $this->appConfig->getValueString('brstunden', $sourceKey, '');
            if ($source !== '') {
                $this->appConfig->setValueString('brstunden', $targetKey, $source);
            }
        }
    }
}
