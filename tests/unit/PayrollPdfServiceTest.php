<?php

declare(strict_types=1);

use OCA\BrStunden\Model\HourEntry;
use OCA\BrStunden\Service\AuthorizationService;
use OCA\BrStunden\Service\BrMemberService;
use OCA\BrStunden\Service\CalendarService;
use OCA\BrStunden\Service\PayrollPdfService;
use OCA\BrStunden\Store\HourEntryStore;
use function OCA\BrStunden\Tests\assertSameValue;

$calendar = new class extends CalendarService {
    public function today(): DateTimeImmutable { return new DateTimeImmutable('2026-07-03'); }
};
$members = new class extends BrMemberService {
    public function __construct() {}
    public function currentUserId(): string { return 'chair'; }
    public function members(): array {
        return [
            ['uid' => 'chair', 'displayName' => 'Vorsitz Test', 'email' => ''],
            ['uid' => 'member', 'displayName' => 'Mitglied Test', 'email' => ''],
        ];
    }
    public function addressForUser(string $uid): string { return $uid === 'member' ? 'Beispielweg 2' : 'Beispielweg 1'; }
};
$entries = new class extends HourEntryStore {
    public array $lookups = [];
    public ?int $releasedMinutes = 45;
    public function __construct() {}
    public function findForUserMonth(string $userId, int $year, int $month): ?HourEntry {
        $this->lookups[] = compact('userId', 'year', 'month');
        return new HourEntry(1, $userId, $year, $month, 90, 30, '', 'member', '2026-07-03', '2026-07-03', $this->releasedMinutes);
    }
};
$authorization = new class extends AuthorizationService {
    public bool $deny = false;
    public array $targets = [];
    public function __construct() {}
    public function assertCanExportPayrollFor(string $targetUid): void {
        $this->targets[] = $targetUid;
        if ($this->deny) throw new \DomainException('denied');
    }
};

$service = new PayrollPdfService($members, $entries, $calendar, $authorization);
$pdf = $service->createForUser('member', 2026, 7);
assertSameValue('br-stunden-abrechnung-member-2026-07.pdf', $pdf['filename'], 'Authorized chair/deputy export must target the selected member.');
assertSameValue(true, str_contains($pdf['content'], 'Mitglied Test'), 'The foreign payroll must contain the target member name.');
assertSameValue(true, str_contains($pdf['content'], 'Beispielweg 2'), 'The foreign payroll must contain the target member address.');

assertSameValue(true, str_contains($pdf['content'], 'Td (0,75) Tj'), 'The released time must appear in the builtin PDF.');
assertSameValue(true, str_contains($pdf['content'], '226.00 Td (2) Tj'), 'Released minutes must not inflate the PDF total.');
$entries->releasedMinutes = 0;
$zero = $service->createForUser('member', 2026, 7);
assertSameValue(true, str_contains($zero['content'], '550.00 Td (0) Tj'), 'The release box must show explicit zero.');
$entries->releasedMinutes = null;
$blank = $service->createForUser('member', 2026, 7);
assertSameValue(false, str_contains($blank['content'], '550.00 Td ('), 'The release box must stay blank for old entries.');

// Grafische Unterschrift: JPEG nur im Speicher, wird als DCTDecode-Bild eingebettet
$jpeg = file_get_contents(__DIR__ . '/../../img/abrechnung-header.jpg');
assertSameValue(true, $jpeg !== false && str_starts_with($jpeg, "\xFF\xD8"), 'The test fixture must be a JPEG.');
$signed = $service->createForUser('member', 2026, 7, $jpeg);
assertSameValue(true, str_contains($signed['content'], '/Subtype /Image'), 'A signed payroll must embed an image XObject.');
assertSameValue(true, str_contains($signed['content'], '/Filter /DCTDecode'), 'The signature must be embedded as JPEG (DCTDecode).');
assertSameValue(true, str_contains($signed['content'], 'cm /Im2 Do'), 'The signature must be drawn at the fixed signature area.');
assertSameValue(false, str_contains($pdf['content'], '/DCTDecode'), 'A payroll without signature must not contain an image.');
$invalid = false;
try {
    $service->createForUser('member', 2026, 7, 'kein-bild');
} catch (\InvalidArgumentException) {
    $invalid = true;
}
assertSameValue(true, $invalid, 'A non-JPEG signature must be rejected.');

$authorization->deny = true;
$lookupsBefore = $entries->lookups;
try {
    $service->createForUser('outsider', 2026, 7);
} catch (\DomainException) {
}
assertSameValue($lookupsBefore, $entries->lookups, 'A rejected payroll target must not be read from persistence.');

echo "PayrollPdfService tests passed\n";
