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

    public function currentUserAddress(): string {
        return "Musterweg 4\n12345 Musterstadt";
    }

    public function placeForUser(string $uid): string {
        return 'Musterstadt';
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

    public function save(string $userId, int $year, int $month, int $minutes, int $fobiMinutes, string $note, string $updatedByUid, ?int $releasedMinutes = null, bool $clearReleased = false): void
    {
        $this->saved[] = compact('userId', 'year', 'month', 'minutes', 'fobiMinutes', 'note', 'updatedByUid');
        $this->entries[] = new HourEntry(100 + count($this->saved), $userId, $year, $month, $minutes, $fobiMinutes, $note, $updatedByUid, '2026-07-03', '2026-07-03', $releasedMinutes);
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
    public array $capabilities = [
        'hours.overview.read-own' => true,
        'hours.overview.read' => true,
        'hours.entry.read-own' => true,
    ];
    public array $permissions = [
        'hours.entry.manage-own' => true,
        'hours.entry.manage-foreign' => true,
    ];

    public function can(string $capability): bool
    {
        return $this->capabilities[$capability] ?? false;
    }
    public function currentPermissions(): array
    {
        return $this->permissions;
    }
    public function assertCanManageEntryFor(string $targetUid): void {
        $this->managedTargets[] = $targetUid;
        if ($this->deny) throw new \DomainException('denied');
    }
    public array $deletedTargets = [];
    public function assertCanDeleteEntryFor(string $targetUid): void {
        $this->deletedTargets[] = $targetUid;
        if ($this->deny) throw new \DomainException('denied');
    }
};

$service = new HoursService($members, $entries, $calendar, $authorization);

assertSameValue('BR Custom', $service->state()['groupName'], 'The state must expose the canonical configured BR member group.');
assertSameValue(
    ['uid' => 'simon', 'address' => "Musterweg 4\n12345 Musterstadt", 'place' => 'Musterstadt'],
    $service->state()['currentUser'],
    'The state must expose the current user with profile address and place.'
);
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
assertSameValue(['simon'], $authorization->deletedTargets, 'Deletes must pass the target through the delete authorization.');

$result = $service->saveEntry(2026, 6, '2', '0', 'Korrektur', 'alex', '1');
assertSameValue(60, $result['rows'][1]['months'][6]['releasedMinutes'] ?? null, 'Authorized corrections may edit the released part.');
$authorization->permissions = ['hours.entry.manage-own' => true, 'hours.payroll.export-foreign' => true];
$foreign = $service->yearOverview(2026)['rows'][1]['months'][6];
assertSameValue(120, $foreign['brMinutes'], 'Regular overview data must stay available.');
assertSameValue(false, array_key_exists('releasedMinutes', $foreign), 'Foreign release minutes require correction rights.');
assertSameValue(false, array_key_exists('releasedHours', $foreign), 'PDF export alone may not reveal the raw value.');
assertSameValue('alex', $entries->saved[1]['userId'], 'An authorized foreign correction must target the selected member.');
assertSameValue('simon', $entries->saved[1]['updatedByUid'], 'A foreign correction must retain the acting user.');
assertSameValue(['simon', 'simon', 'alex'], $authorization->managedTargets, 'Every own or foreign write must pass the target through authorization.');
assertSameValue(['simon'], $authorization->deletedTargets, 'Every delete must pass the target through the delete authorization.');

$result = $service->saveEntry(2026, 5, '2', '1', '', null, '1,25');
$row = $result['rows'][0];
assertSameValue(75, $row['months'][5]['releasedMinutes'] ?? null, 'Released BR time must survive the save and overview round trip.');
assertSameValue(1.25, $row['months'][5]['releasedHours'], 'The form must receive the saved decimal value.');
assertSameValue(180, $row['months'][5]['totalMinutes'], 'Released time is already part of BR time.');
assertSameValue(450, $row['totalMinutes'], 'Annual totals must not count released time twice.');
assertSameValue(null, $row['months'][1]['releasedHours'], 'Existing rows must not invent a released value.');
$result = $service->saveEntry(2026, 4, '0', '0', '', null, '0');
assertSameValue(0, $result['rows'][0]['months'][4]['releasedMinutes'], 'Explicit zero is not blank.');
assertSameValue([2], array_column($service->missingMonthsForUser('simon', 2026, 5), 'month'), 'Release details must not affect missing months.');
$result = $service->saveEntry(2026, 4, '2', '0', '', null, '2');
assertSameValue(120, $result['rows'][0]['months'][4]['releasedMinutes'], 'All BR time may be released.');
$result = $service->saveEntry(2026, 4, '2', '0', '', null, '');
assertSameValue(null, $result['rows'][0]['months'][4]['releasedMinutes'], 'The form may clear the value.');

$savedBefore = $entries->saved;
foreach (['2.01', '-1', 'invalid', '0.123'] as $invalid)
{
    assertThrows(
        static fn(): array => $service->saveEntry(2026, 5, '2', '1', '', null, $invalid),
        'Released time must be plausible and bounded by BR time alone.'
    );
}
assertSameValue($savedBefore, $entries->saved, 'Invalid released time must not write an entry.');

$authorization->deny = true;
$savedBefore = $entries->saved;
try {
    $service->saveEntry(2026, 6, '3', '0', 'Manipuliert', 'outsider', '1');
} catch (\DomainException) {
}
assertSameValue($savedBefore, $entries->saved, 'A rejected foreign target must not change persisted entries.');

// Ohne „Fremde Zeilen sehen“, aber mit „Eigene Zeile sehen“ bleibt die App
// erreichbar und zeigt nur die eigene Zeile.
$authorization->deny = false;
$authorization->capabilities = ['hours.overview.read' => false, 'hours.overview.read-own' => true, 'hours.entry.read-own' => true];
$stateWithoutOverview = $service->state();
assertSameValue('simon', $stateWithoutOverview['currentUser']['uid'], 'State must stay available without the foreign-rows permission.');
$restricted = $service->yearOverview(2026);
assertSameValue(true, $restricted['ownRowOnly'], 'Overview without the foreign-rows permission must be flagged as own-row-only.');
assertSameValue(['simon'], array_column(array_map(static fn(array $row): array => $row['member'], $restricted['rows']), 'uid'), 'Overview without the foreign-rows permission must contain only the own row.');
$restrictedAfterSave = $service->saveEntry(2026, 3, '1', '0', '');
assertSameValue(true, $restrictedAfterSave['ownRowOnly'], 'Save responses without the foreign-rows permission must stay own-row-only.');
assertSameValue(['simon'], array_column(array_map(static fn(array $row): array => $row['member'], $restrictedAfterSave['rows']), 'uid'), 'Save responses must not leak foreign rows without the permission.');
$restrictedAfterDelete = $service->deleteEntry(2026, 3);
assertSameValue(['simon'], array_column(array_map(static fn(array $row): array => $row['member'], $restrictedAfterDelete['rows']), 'uid'), 'Delete responses must not leak foreign rows without the permission.');

// Ohne beide Übersicht-Rechte werden gar keine Zeilen ausgeliefert.
$authorization->capabilities = ['hours.overview.read' => false, 'hours.overview.read-own' => false];
$noAccess = $service->yearOverview(2026);
assertSameValue(false, $noAccess['ownRowOnly'], 'Overview without any overview permission must not be flagged as own-row-only.');
assertSameValue([], $noAccess['rows'], 'Overview without any overview permission must not deliver rows.');
$noAccessAfterSave = $service->saveEntry(2026, 3, '1', '0', '');
assertSameValue([], $noAccessAfterSave['rows'], 'Save responses without any overview permission must not deliver rows.');

// Mit „Fremde Zeilen sehen“ bleibt die volle Übersicht aller Mitglieder sichtbar.
$authorization->capabilities = ['hours.overview.read' => true, 'hours.overview.read-own' => true];
$full = $service->yearOverview(2026);
assertSameValue(false, $full['ownRowOnly'], 'Overview with the permission must not be flagged as own-row-only.');
assertSameValue(['simon', 'alex'], array_column(array_map(static fn(array $row): array => $row['member'], $full['rows']), 'uid'), 'Overview with the permission must contain all member rows.');

// Lesen eigener Stunden ist eine eigene Capability: ohne entry.read-own wird die eigene Zeile nicht ausgeliefert.
$authorization->capabilities = ['hours.overview.read' => false, 'hours.overview.read-own' => true, 'hours.entry.read-own' => false];
$noRead = $service->yearOverview(2026);
assertSameValue([], $noRead['rows'], 'Overview without entry.read-own must not deliver the own row.');
$authorization->capabilities = ['hours.overview.read' => false, 'hours.overview.read-own' => true, 'hours.entry.read-own' => true];

echo 'HoursService tests passed' . PHP_EOL;
