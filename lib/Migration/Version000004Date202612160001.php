<?php

declare(strict_types=1);

namespace OCA\BrStunden\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\Types;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

final class Version000004Date202612160001 extends SimpleMigrationStep
{
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper
    {
        $schema = $schemaClosure();
        $table = $schema->getTable('brs_hour_entries');
        if (!$table->hasColumn('released_minutes'))
        {
            $table->addColumn('released_minutes', Types::INTEGER, ['notnull' => false]);
        }

        return $schema;
    }
}
