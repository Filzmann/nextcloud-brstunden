<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCA\BrStunden\Model\HourAmount;
use OCA\BrStunden\Model\HourEntry;
use OCA\BrStunden\Store\HourEntryStore;

class HoursService {
    public function __construct(
        private BrMemberService $members,
        private HourEntryStore $entries,
        private CalendarService $calendar,
        private AuthorizationService $authorization,
    ) {
    }

    public function state(): array {
        $this->members->assertCurrentUserIsMember();
        $currentYear = $this->calendar->currentYear();
        $currentMonth = $this->calendar->currentMonth();

        return [
            'currentUser' => [
                'uid' => $this->members->currentUserId(),
                'address' => $this->members->currentUserAddress(),
                'place' => $this->members->placeForUser($this->members->currentUserId()),
            ],
            'members' => $this->members->members(),
            'months' => $this->calendar->monthOptions(),
            'defaultYear' => $currentYear,
            'defaultMonth' => $currentMonth,
            'currentYear' => $currentYear,
            'currentMonth' => $currentMonth,
            'years' => $this->calendar->selectableYears($this->entries->distinctYears()),
            'groupName' => $this->members->memberGroupName(),
            'permissions' => $this->authorization->currentPermissions(),
        ];
    }

    public function yearOverview(int $year): array {
        $this->members->assertCurrentUserIsMember();
        $this->calendar->assertValidYear($year);

        return $this->buildYearOverview($year, ...$this->overviewVisibility());
    }

    public function saveEntry(
        int $year,
        int $month,
        string|int|float $hours,
        string|int|float|null $fobiHours,
        string $note,
        ?string $userId = null,
        string|int|float|null $releasedHours = null,
    ): array
    {
        $this->calendar->assertValidYear($year);
        $this->calendar->assertValidMonth($month);
        $this->assertNotFutureMonth($year, $month);

        $actorUid = $this->members->currentUserId();
        $uid = trim((string)($userId ?? $actorUid));
        $this->authorization->assertCanManageEntryFor($uid);
        $minutes = HourAmount::fromInput($hours)->minutes();
        $fobiMinutes = HourAmount::fromOptionalInput($fobiHours)->minutes();
        $this->assertPlausibleMonthlyTotal($minutes, $fobiMinutes);
        $releasedMinutes = trim((string)$releasedHours) === '' ? null : HourAmount::fromInput($releasedHours)->minutes();
        HourAmount::assertReleasedMinutes($minutes, $releasedMinutes);
        $this->entries->save(
            $uid,
            $year,
            $month,
            $minutes,
            $fobiMinutes,
            trim($note),
            $actorUid,
            $releasedMinutes,
            $releasedHours !== null && $releasedMinutes === null,
        );

        return $this->buildYearOverview($year, ...$this->overviewVisibility());
    }

    public function deleteEntry(int $year, int $month, ?string $userId = null): array {
        $this->calendar->assertValidYear($year);
        $this->calendar->assertValidMonth($month);
        $this->assertNotFutureMonth($year, $month);

        $uid = trim((string)($userId ?? $this->members->currentUserId()));
        $this->authorization->assertCanDeleteEntryFor($uid);
        $this->entries->delete($uid, $year, $month);

        return $this->buildYearOverview($year, ...$this->overviewVisibility());
    }

    /**
     * Sichtbarkeit der Jahresübersicht als positive Rechte: volle Übersicht bei
     * „Fremde Zeilen sehen“, nur die eigene Zeile bei „Eigene Zeile sehen“ UND
     * „Eigene Stunden lesen“ (eigenes Lesen ist eine eigene Capability).
     *
     * @return array{0: bool, 1: bool} [volle Übersicht, eigene Zeile sichtbar]
     */
    private function overviewVisibility(): array
    {
        return [
            $this->authorization->can(CapabilitySettingsService::OVERVIEW_READ),
            $this->authorization->can(CapabilitySettingsService::OVERVIEW_READ_OWN)
                && $this->authorization->can(CapabilitySettingsService::ENTRY_READ_OWN),
        ];
    }

    public function missingMonthsForUser(string $userId, int $year, int $untilMonth): array {
        $this->calendar->assertValidYear($year);
        $untilMonth = $this->calendar->boundedMonth($untilMonth);
        $entries = $this->entries->forUsersInYear([$userId], $year);
        $filled = [];
        foreach ($entries as $entry) {
            $filled[$entry->month] = true;
        }

        $missing = [];
        for ($month = 1; $month <= $untilMonth; $month++) {
            if (!isset($filled[$month])) {
                $missing[] = ['month' => $month, 'label' => $this->calendar->monthLabel($month)];
            }
        }

        return $missing;
    }

    private function buildYearOverview(int $year, bool $fullOverview = true, bool $ownRowVisible = true): array
    {
        $actorUid = $this->members->currentUserId();
        $permissions = $this->authorization->currentPermissions();
        $members = $this->members->members();
        if (!$fullOverview) {
            // Ohne „Fremde Zeilen sehen“ darf nur die eigene Zeile ausgeliefert
            // werden; ohne „Eigene Zeile sehen“ gar keine Zeile.
            $members = $ownRowVisible
                ? array_values(array_filter(
                    $members,
                    static fn(array $member): bool => $member['uid'] === $actorUid,
                ))
                : [];
        }
        $uids = array_map(static fn(array $member): string => $member['uid'], $members);
        $entries = $this->entries->forUsersInYear($uids, $year);
        $entryMap = [];

        foreach ($entries as $entry) {
            $entryMap[$entry->userId][$entry->month] = $entry;
        }

        $rows = [];
        foreach ($members as $member) {
            $uid = $member['uid'];
            $manageCapability = $uid === $actorUid
                ? CapabilitySettingsService::ENTRY_MANAGE_OWN
                : CapabilitySettingsService::ENTRY_MANAGE_FOREIGN;
            $months = [];
            $totalMinutes = 0;
            $fobiTotalMinutes = 0;

            for ($month = 1; $month <= 12; $month++) {
                $entry = $entryMap[$uid][$month] ?? null;
                if ($entry instanceof HourEntry) {
                    $totalMinutes += $entry->minutes;
                    $fobiTotalMinutes += $entry->fobiMinutes;
                    $months[$month] = $entry->toArray();
                    if (!($permissions[$manageCapability] ?? false))
                    {
                        unset($months[$month]['releasedHours'], $months[$month]['releasedMinutes']);
                    }
                } else {
                    $months[$month] = null;
                }
            }

            $rows[] = [
                'member' => $member,
                'months' => $months,
                'brTotalMinutes' => $totalMinutes,
                'brTotalHours' => round($totalMinutes / 60, 2),
                'fobiTotalMinutes' => $fobiTotalMinutes,
                'fobiTotalHours' => round($fobiTotalMinutes / 60, 2),
                'totalMinutes' => $totalMinutes + $fobiTotalMinutes,
                'totalHours' => round(($totalMinutes + $fobiTotalMinutes) / 60, 2),
            ];
        }

        return [
            'year' => $year,
            'months' => $this->calendar->monthOptions(),
            'currentUser' => ['uid' => $actorUid],
            'currentYear' => $this->calendar->currentYear(),
            'currentMonth' => $this->calendar->currentMonth(),
            'editableUntilMonth' => $this->calendar->editableUntilMonth($year),
            'permissions' => $permissions,
            'ownRowOnly' => !$fullOverview && $ownRowVisible,
            'rows' => $rows,
        ];
    }

    private function assertNotFutureMonth(int $year, int $month): void {
        if ($this->calendar->isFutureMonth($year, $month)) {
            throw new \InvalidArgumentException('Zukuenftige Monate koennen noch nicht eingetragen werden.');
        }
    }

    private function assertPlausibleMonthlyTotal(int $minutes, int $fobiMinutes): void {
        if ($minutes + $fobiMinutes > 744 * 60) {
            throw new \InvalidArgumentException('Bitte insgesamt eine plausible Stundenzahl eintragen.');
        }
    }
}
