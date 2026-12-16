<?php

declare(strict_types=1);

namespace OCP\Migration
{
    interface IOutput {}
    class SimpleMigrationStep {}
}

namespace OCP\DB
{
    interface ISchemaWrapper {}
    class Types
    {
        public const BIGINT = 'bigint';
        public const STRING = 'string';
        public const INTEGER = 'integer';
        public const TEXT = 'text';
        public const DATETIME = 'datetime';
    }
}

namespace
{
    use OCA\BrStunden\Model\HourEntry;
    use OCP\DB\ISchemaWrapper;
    use OCP\Migration\IOutput;
    use function OCA\BrStunden\Tests\assertSameValue;

    final class MigrationTable
    {
        public array $columns = [];
        public array $indexes = [];

        public function hasColumn(string $name): bool
        {
            return isset($this->columns[$name]);
        }

        public function addColumn(string $name, string $type, array $options): void
        {
            if ($this->hasColumn($name))
            {
                throw new LogicException('Duplicate column ' . $name);
            }
            $this->columns[$name] = ['type' => $type] + $options;
        }

        public function setPrimaryKey(array $columns): void
        {
            $this->indexes['primary'] = $columns;
        }

        public function addUniqueIndex(array $columns, string $name): void
        {
            $this->indexes[$name] = $columns;
        }

        public function addIndex(array $columns, string $name): void
        {
            $this->indexes[$name] = $columns;
        }
    }

    final class MigrationSchema implements ISchemaWrapper
    {
        private array $tables = [];

        public function hasTable(string $name): bool
        {
            return isset($this->tables[$name]);
        }

        public function createTable(string $name): MigrationTable
        {
            return $this->tables[$name] = new MigrationTable();
        }

        public function getTable(string $name): MigrationTable
        {
            return $this->tables[$name];
        }
    }

    $output = new class implements IOutput {};
    $migrations = glob(dirname(__DIR__, 2) . '/lib/Migration/Version*.php');
    foreach ([true, false] as $fresh)
    {
        $schema = new MigrationSchema();
        $apply = static function (string $file) use ($output, $schema): void
        {
            $class = 'OCA\\BrStunden\\Migration\\' . basename($file, '.php');
            (new $class())->changeSchema($output, static fn() => $schema, []);
        };
        foreach (array_slice($migrations, 0, 3) as $file)
        {
            $apply($file);
        }
        $table = $schema->getTable('brs_hour_entries');
        $before = $table->columns;
        $indexes = $table->indexes;
        $rows = $fresh ? [] : [
            ['id' => 1, 'user_id' => 'member', 'minutes' => 0, 'fobi_minutes' => 0],
            ['id' => 2, 'user_id' => 'member', 'minutes' => 60, 'fobi_minutes' => 30],
            ['id' => 3, 'user_id' => 'member', 'minutes' => -5, 'fobi_minutes' => 0],
        ];
        foreach (array_slice($migrations, 3) as $file)
        {
            $apply($file);
            $apply($file);
        }
        assertSameValue(true, $table->hasColumn('released_minutes'), 'The migration must add a released-time column.');
        assertSameValue($before + [
            'released_minutes' => ['type' => 'integer', 'notnull' => false],
        ], $table->columns, 'Only the optional release column may change.');
        assertSameValue($indexes, $table->indexes, 'Existing indexes must survive the upgrade.');
        assertSameValue(['user_id', 'entry_year', 'entry_month'], $indexes['brs_user_month_unique'], 'Keep one row per member and month.');
        foreach ($rows as $row)
        {
            $entry = HourEntry::get($row + ['released_minutes' => null]);
            assertSameValue($row['minutes'], $entry->minutes, 'Old BR values must remain untouched.');
            assertSameValue(null, $entry->releasedMinutes, 'No historical release data may be inferred.');
        }
    }
    $entry = HourEntry::get(['minutes' => 60, 'released_minutes' => '45']);
    assertSameValue(0.75, $entry->toArray()['releasedHours'], 'Read integer strings from the upgraded schema.');
    assertSameValue(45, HourEntry::get($entry->toArray())->releasedMinutes, 'API hydration must retain released minutes.');
    echo "Released minutes migration contract passed\n";
}
