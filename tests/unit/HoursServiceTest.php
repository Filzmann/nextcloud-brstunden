<?php

declare(strict_types=1);


use OCA\BrStunden\Model\HourEntry;
use OCA\BrStunden\Service\AuthorizationService;
use OCA\BrStunden\Service\BrMemberService;
use OCA\BrStunden\Service\CalendarService;
use OCA\BrStunden\Service\HoursService;
use OCA\BrStunden\Store\HourEntryStore;
use function OCA\BrStunden\Tests\assertSameValue;
use function OCA\BrStunden\Tests\assertThrows;

$calendar = new class extends CalendarService {
    public function today(): DateTimeImmutable {
        return new DateTimeImmutable('2026-07-03');
    }
};

$members = new class extends BrMemberService {
    public function __construct() {
    }

    public function currentUserId(): string {
        return 'simon';
    }

    public function assertCurrentUserIsMember(): void {
    }

    public function members(): array {
        return [
            ['uid' => 'simon', 'displayName' => 'Simon Test', 'email' => 'simon@example.invalid'],
            ['uid' => 'alex', 'displayName' => 'Alex Test', 'email' => 'alex@example.invalid'],
        ];
    }

    public function memberGroupName(): string {
        return 'BR Custom';
    }
};

$entries = new class extends HourEntryStore {
    /** @var HourEntry[] */
    public array $entries = [];
    public array $saved = [];
    public array $deleted = [];

    public function __construct() {
        $this->entries = [
            new HourEntry(1, 'simon', 2026, 1, 0, 0, 'Null ist gueltig', 'simon', '2026-01-31', '2026-01-31'),
            new HourEntry(2, 'simon', 2026, 3, 120, 30, 'Sitzung', 'simon', '2026-03-31', '2026-03-31'),
            new HourEntry(3, 'alex', 2026, 2, 60, 0, '', 'alex', '2026-02-28', '2026-02-28'),
            new HourEntry(4, 'alex', 2024, 5, 60, 0, '', 'alex', '2024-05-31', '2024-05-31'),
        ];
    }

    public function distinctYears(): array {
        return array_values(array_unique(array_map(static fn(HourEntry $entry): int => $entry->year, $this->entries)));
    }

    public function forUsersInYear(array $userIds, int $year): array {
        $allowed = array_flip($userIds);

        return array_values(array_filter(
            $this->entries,
            static fn(HourEntry $entry): bool => $entry->year === $year && isset($allowed[$entry->userId])
        ));
    }

    public function save(string $userId, int $year, int $month, int $minutes, int $fobiMinutes, string $note, string $updatedByUid): void {
        $this->saved[] = compact('userId', 'year', 'month', 'minutes', 'fobiMinutes', 'note', 'updatedByUid');
        $this->entries[] = new HourEntry(100 + count($this->saved), $userId, $year, $month, $minutes, $fobiMinutes, $note, $updatedByUid, '2026-07-03', '2026-07-03');
    }

    public function delete(string $userId, int $year, int $month): void {
        $this->deleted[] = compact('userId', 'year', 'month');
    }
};

$authorization = new class extends AuthorizationService {
    public array $managedTargets = [];
    public bool $deny = false;
    public function __construct() {}
    public function assertCan(string $capability): void {}
    public function currentPermissions(): array { return ['hours.entry.manage-foreign' => true]; }
    public function assertCanManageEntryFor(string $targetUid): void {
        $this->managedTargets[] = $targetUid;
        if ($this->deny) throw new \DomainException('denied');
    }
};

$service = new HoursService($members, $entries, $calendar, $authorization);

assertSameValue('BR Custom', $service->state()['groupName'], 'The state must expose the canonical configured BR member group.');
assertSameValue([2026, 2025, 2024], $service->state()['years'], 'The state must expose the selectable years from the earliest entry year to the current year.');

$missing = $service->missingMonthsForUser('simon', 2026, 3);
assertSameValue([2], array_column($missing, 'month'), 'Zero-hour entries should count as filled months.');
assertSameValue(['Februar'], array_column($missing, 'label'), 'Missing months should expose German labels.');

$overview = $service->yearOverview(2026);
$simonRow = $overview['rows'][0];
assertSameValue('simon', $simonRow['member']['uid'], 'Year overview should keep member rows.');
assertSameValue(0, $simonRow['months'][1]['totalMinutes'], 'Year overview should keep explicit zero-hour entries.');
assertSameValue(null, $simonRow['months'][2], 'Year overview should mark missing months as null.');
assertSameValue(120, $simonRow['brTotalMinutes'], 'Year overview should sum BR minutes.');
assertSameValue(30, $simonRow['fobiTotalMinutes'], 'Year overview should sum FoBi minutes.');
assertSameValue(150, $simonRow['totalMinutes'], 'Year overview should sum all minutes.');

$service->saveEntry(2026, 7, '1,5', '0,5', '  Mit Vorbereitung  ');
assertSameValue([
    'userId' => 'simon',
    'year' => 2026,
    'month' => 7,
    'minutes' => 90,
    'fobiMinutes' => 30,
    'note' => 'Mit Vorbereitung',
    'updatedByUid' => 'simon',
], $entries->saved[0], 'Saved entries should parse hours, trim notes and use the current user.');

assertThrows(
    static fn(): array => $service->saveEntry(2026, 8, '1', null, ''),
    'Future months should be rejected.'
);
assertThrows(
    static fn(): array => $service->saveEntry(2026, 7, '744', '0,25', ''),
    'Combined BR and FoBi hours should stay plausible.'
);

$service->deleteEntry(2026, 7);
assertSameValue(['userId' => 'simon', 'year' => 2026, 'month' => 7], $entries->deleted[0], 'Deletes should use the current user.');

$service->saveEntry(2026, 6, '2', '0', 'Korrektur', 'alex');
assertSameValue('alex', $entries->saved[1]['userId'], 'An authorized foreign correction must target the selected member.');
assertSameValue('simon', $entries->saved[1]['updatedByUid'], 'A foreign correction must retain the acting user.');
assertSameValue(['simon', 'simon', 'simon', 'alex'], $authorization->managedTargets, 'Every own or foreign write must pass the target through authorization.');

$authorization->deny = true;
$savedBefore = $entries->saved;
try {
    $service->saveEntry(2026, 6, '3', '0', 'Manipuliert', 'outsider');
} catch (\DomainException) {
}
assertSameValue($savedBefore, $entries->saved, 'A rejected foreign target must not change persisted entries.');

echo 'HoursService tests passed' . PHP_EOL;
