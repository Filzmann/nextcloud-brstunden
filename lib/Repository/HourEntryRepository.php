<?php

declare(strict_types=1);

namespace OCA\BrStunden\Repository;

use DateTimeImmutable;
use OCA\BrStunden\Model\HourAmount;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class HourEntryRepository {
    private const TABLE = 'brs_hour_entries';

    public function __construct(
        private IDBConnection $db
    ) {
    }

    public function findForUsersInYear(array $userIds, int $year): array {
        $userIds = array_values(array_unique(array_filter(array_map('strval', $userIds))));
        if ($userIds === []) {
            return [];
        }

        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE)
            ->where($qb->expr()->eq('entry_year', $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->in('user_id', $qb->createNamedParameter($userIds, IQueryBuilder::PARAM_STR_ARRAY)))
            ->orderBy('user_id', 'ASC')
            ->addOrderBy('entry_month', 'ASC');

        return $qb->executeQuery()->fetchAll();
    }

    /** @return list<int> alle Eintragsjahre, absteigend */
    public function distinctYears(): array {
        $qb = $this->db->getQueryBuilder();
        $qb->selectDistinct('entry_year')
            ->from(self::TABLE)
            ->orderBy('entry_year', 'DESC');

        return array_map('intval', array_column($qb->executeQuery()->fetchAll(), 'entry_year'));
    }

    public function findForUserMonth(string $userId, int $year, int $month): ?array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('*')
            ->from(self::TABLE)
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('entry_year', $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('entry_month', $qb->createNamedParameter($month, IQueryBuilder::PARAM_INT)));

        $row = $qb->executeQuery()->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function findPrivacyEntriesForSubject(string $userId, int $limit): array {
        $qb = $this->db->getQueryBuilder();
        $qb->select('id', 'user_id', 'entry_year', 'entry_month', 'minutes', 'released_minutes', 'fobi_minutes', 'note', 'created_at', 'updated_at', 'updated_by_uid')
            ->from(self::TABLE)
            ->where($qb->expr()->orX(
                $qb->expr()->eq('user_id', $qb->createNamedParameter($userId)),
                $qb->expr()->eq('updated_by_uid', $qb->createNamedParameter($userId)),
            ))
            ->orderBy('id', 'ASC')
            ->setMaxResults($limit);

        return $qb->executeQuery()->fetchAll();
    }

    public function upsert(
        string $userId,
        int $year,
        int $month,
        int $minutes,
        int $fobiMinutes,
        string $note,
        string $updatedByUid,
        ?int $releasedMinutes = null,
        bool $clearReleased = false,
    ): void
    {
        HourAmount::assertReleasedMinutes($minutes, $releasedMinutes);
        $existing = $this->findForUserMonth($userId, $year, $month);
        $now = new DateTimeImmutable();
        $releasedType = $releasedMinutes === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT;

        if ($existing === null) {
            $qb = $this->db->getQueryBuilder();
            $qb->insert(self::TABLE)
                ->values([
                    'user_id' => $qb->createNamedParameter($userId),
                    'entry_year' => $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT),
                    'entry_month' => $qb->createNamedParameter($month, IQueryBuilder::PARAM_INT),
                    'minutes' => $qb->createNamedParameter($minutes, IQueryBuilder::PARAM_INT),
                    'released_minutes' => $qb->createNamedParameter($releasedMinutes, $releasedType),
                    'fobi_minutes' => $qb->createNamedParameter($fobiMinutes, IQueryBuilder::PARAM_INT),
                    'note' => $qb->createNamedParameter($note),
                    'created_at' => $qb->createNamedParameter($now, IQueryBuilder::PARAM_DATE),
                    'updated_at' => $qb->createNamedParameter($now, IQueryBuilder::PARAM_DATE),
                    'updated_by_uid' => $qb->createNamedParameter($updatedByUid),
                ]);
            $qb->executeStatement();

            return;
        }

        $qb = $this->db->getQueryBuilder();
        $qb->update(self::TABLE)
            ->set('minutes', $qb->createNamedParameter($minutes, IQueryBuilder::PARAM_INT))
            ->set('fobi_minutes', $qb->createNamedParameter($fobiMinutes, IQueryBuilder::PARAM_INT))
            ->set('note', $qb->createNamedParameter($note))
            ->set('updated_at', $qb->createNamedParameter($now, IQueryBuilder::PARAM_DATE))
            ->set('updated_by_uid', $qb->createNamedParameter($updatedByUid))
            ->where($qb->expr()->eq('id', $qb->createNamedParameter((int)$existing['id'], IQueryBuilder::PARAM_INT)));
        if ($releasedMinutes !== null || $clearReleased)
        {
            $qb->set('released_minutes', $qb->createNamedParameter($releasedMinutes, $releasedType));
            $qb->executeStatement();
            return;
        }

        // Ältere Clients übermitteln keinen Anteil. Das Update prüft die Grenze
        // am aktuellen Datensatz, auch bei einer parallelen Berichtigung.
        $qb->andWhere($qb->expr()->orX(
            $qb->expr()->isNull('released_minutes'),
            $qb->expr()->lte('released_minutes', $qb->createNamedParameter($minutes, IQueryBuilder::PARAM_INT)),
        ));
        if ($qb->executeStatement() === 0)
        {
            // Auch ein unverändertes Update kann null betroffene Zeilen melden.
            $current = $this->findForUserMonth($userId, $year, $month);
            HourAmount::assertReleasedMinutes($minutes, isset($current['released_minutes']) ? (int)$current['released_minutes'] : null);
        }
    }

    /** Löscht alle Einträge eines Users (z. B. Demo-Cleanup); @return Anzahl betroffener Zeilen */
    public function deleteAllForUser(string $userId): int {
        $qb = $this->db->getQueryBuilder();
        $qb->delete(self::TABLE)
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)));
        return $qb->executeStatement();
    }

    public function deleteForUserMonth(string $userId, int $year, int $month): void {
        $qb = $this->db->getQueryBuilder();
        $qb->delete(self::TABLE)
            ->where($qb->expr()->eq('user_id', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->eq('entry_year', $qb->createNamedParameter($year, IQueryBuilder::PARAM_INT)))
            ->andWhere($qb->expr()->eq('entry_month', $qb->createNamedParameter($month, IQueryBuilder::PARAM_INT)));
        $qb->executeStatement();
    }
}
