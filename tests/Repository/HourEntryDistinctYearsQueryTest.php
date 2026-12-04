<?php

declare(strict_types=1);

namespace OCP {
    interface IDBConnection { public function getQueryBuilder(); }
}

namespace OCP\DB\QueryBuilder {
    interface IQueryBuilder { public const PARAM_INT = 1; public const PARAM_STR_ARRAY = 102; }
}

namespace {
    use OCA\BrStunden\Repository\HourEntryRepository;
    use OCP\IDBConnection;

    final class DistinctYearsResult {
        public function fetchAll(): array {
            return [['entry_year' => '2026'], ['entry_year' => '2024']];
        }
    }
    final class DistinctYearsQueryBuilder {
        public array $selected = [];
        public string $table = '';
        public array $order = [];
        public function selectDistinct(string ...$columns): self { $this->selected = $columns; return $this; }
        public function from(string $table): self { $this->table = $table; return $this; }
        public function orderBy(string $column, string $direction): self { $this->order = [$column, $direction]; return $this; }
        public function executeQuery(): DistinctYearsResult { return new DistinctYearsResult(); }
    }
    final class DistinctYearsConnection implements IDBConnection {
        public DistinctYearsQueryBuilder $query;
        public function __construct() { $this->query = new DistinctYearsQueryBuilder(); }
        public function getQueryBuilder(): DistinctYearsQueryBuilder { return $this->query; }
    }

    $connection = new DistinctYearsConnection();
    $years = (new HourEntryRepository($connection))->distinctYears();
    if ($years !== [2026, 2024]) {
        throw new RuntimeException('Distinct years should be returned as a list of ints.');
    }
    if ($connection->query->selected !== ['entry_year']) {
        throw new RuntimeException('Distinct years query should select distinct entry_year.');
    }
    if ($connection->query->table !== 'brs_hour_entries' || $connection->query->order !== ['entry_year', 'DESC']) {
        throw new RuntimeException('Distinct years query should read brs_hour_entries ordered by year descending.');
    }

    echo "HourEntryDistinctYearsQueryTest: OK\n";
}
