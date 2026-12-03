<?php

declare(strict_types=1);

namespace OCA\BrStunden\AppInfo { final class Application { public const APP_ID = 'brstunden'; } }
namespace OCP {
    interface IAppConfig {
        public function getValueString(string $appId, string $key, string $default = ''): string;
        public function setValueString(string $appId, string $key, string $value): void;
    }
    interface IConfig {
        public function getSystemValueString(string $key, string $default = ''): string;
    }
}
namespace OCP\Files {
    class NotFoundException extends \Exception {}
    interface IAppData {
        public function getFolder(string $name): \OCP\Files\SimpleFS\ISimpleFolder;
        public function newFolder(string $path): \OCP\Files\SimpleFS\ISimpleFolder;
    }
    interface ISimpleFileStubMarker {}
}
namespace OCP\Files\SimpleFS {
    interface ISimpleFile {
        public function getName(): string;
        public function getSize(): int|float;
        public function getContent(): string;
        public function putContent($data): void;
        public function delete(): void;
    }
    interface ISimpleFolder {
        public function getDirectoryListing(): array;
        public function fileExists(string $name): bool;
        public function getFile(string $name): ISimpleFile;
        public function newFile(string $name, $content = null): ISimpleFile;
        public function delete(): void;
        public function getName(): string;
        public function getFolder(string $name): ISimpleFolder;
        public function newFolder(string $path): ISimpleFolder;
    }
}
namespace OCP\Files\AppData {
    interface IAppDataFactory {
        public function get(string $appId): \OCP\Files\IAppData;
    }
}

namespace {
    require_once __DIR__ . '/pdf-fixtures.php';

    use OCA\BrStunden\Model\HourEntry;
    use OCA\BrStunden\Pdf\PdfOverlayRenderer;
    use OCA\BrStunden\Pdf\PdfParser;
    use OCA\BrStunden\Service\AuthorizationService;
    use OCA\BrStunden\Service\BrMemberService;
    use OCA\BrStunden\Service\CalendarService;
    use OCA\BrStunden\Service\DocumentTemplateSettingsService;
    use OCA\BrStunden\Service\PayrollPdfService;
    use OCA\BrStunden\Store\FormTemplateStorage;
    use OCA\BrStunden\Store\HourEntryStore;
    use OCP\Files\AppData\IAppDataFactory;
    use OCP\Files\IAppData;
    use OCP\Files\NotFoundException;
    use OCP\Files\SimpleFS\ISimpleFile;
    use OCP\Files\SimpleFS\ISimpleFolder;
    use function OCA\BrStunden\Tests\assertSameValue;

    // --- In-Memory-AppData-Fake ---

    final class FakeFile implements ISimpleFile {
        public ?FakeFolder $parent = null;
        public function __construct(private string $name, private string $content) {}
        public function getName(): string { return $this->name; }
        public function getSize(): int|float { return strlen($this->content); }
        public function getContent(): string { return $this->content; }
        public function putContent($data): void { $this->content = (string)$data; }
        public function delete(): void {
            if ($this->parent !== null) unset($this->parent->entries[$this->name]);
        }
    }
    final class FakeFolder implements ISimpleFolder {
        /** @var array<string,FakeFile|FakeFolder> */
        public array $entries = [];
        public function __construct(private string $name = '') {}
        public function getDirectoryListing(): array { return array_values($this->entries); }
        public function fileExists(string $name): bool { return isset($this->entries[$name]) && $this->entries[$name] instanceof FakeFile; }
        public function getFile(string $name): ISimpleFile {
            if (!$this->fileExists($name)) throw new NotFoundException($name);
            return $this->entries[$name];
        }
        public function newFile(string $name, $content = null): ISimpleFile {
            $file = new FakeFile($name, (string)$content);
            $file->parent = $this;
            $this->entries[$name] = $file;
            return $file;
        }
        public function delete(): void {}
        public function getName(): string { return $this->name; }
        public function getFolder(string $name): ISimpleFolder {
            if (!isset($this->entries[$name]) || !$this->entries[$name] instanceof FakeFolder) throw new NotFoundException($name);
            return $this->entries[$name];
        }
        public function newFolder(string $path): ISimpleFolder {
            $folder = new FakeFolder($path);
            $this->entries[$path] = $folder;
            return $folder;
        }
    }
    final class FakeAppData implements IAppData {
        public FakeFolder $root;
        public function __construct() { $this->root = new FakeFolder('root'); }
        public function getFolder(string $name): ISimpleFolder { return $this->root->getFolder($name); }
        public function newFolder(string $path): ISimpleFolder { return $this->root->newFolder($path); }
    }
    final class FakeAppDataFactory implements IAppDataFactory {
        public function __construct(public FakeAppData $appData) {}
        public function get(string $appId): IAppData { return $this->appData; }
    }
    final class FakeAppConfig implements \OCP\IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    }

    $makeServices = static function (FakeAppConfig $config, FakeAppData $appData): array {
        $storage = new FormTemplateStorage(new FakeAppDataFactory($appData));
        $parser = new PdfParser();
        $settings = new DocumentTemplateSettingsService($config, new class implements \OCP\IConfig {
            public function getSystemValueString(string $key, string $default = ''): string { return $key === 'locale' ? 'de-DE' : $default; }
        }, $storage, $parser);
        return [$settings, $storage, $parser];
    };

    $config = new FakeAppConfig();
    $appData = new FakeAppData();
    [$settings, $storage, $parser] = $makeServices($config, $appData);

    // 1. Frischer Zustand: builtin, keine Anker
    $initial = $settings->state();
    assertSameValue('builtin', $initial['form']['mode'], 'A fresh installation must use the builtin form.');
    assertSameValue([], $initial['form']['anchors'], 'A fresh installation must have no anchors.');
    assertSameValue(DocumentTemplateSettingsService::ANCHOR_FIELDS, $initial['form']['fields'], 'The anchor field whitelist must be exposed.');
    assertSameValue(DocumentTemplateSettingsService::ANCHOR_REQUIRED, $initial['form']['required'], 'The required anchor fields must be exposed.');

    // 2. PDF hochladen (content-addressiert) und als Entwurf mit Ankern speichern
    $pdfBytes = fixtureClassicSinglePage();
    $stored = $storage->store($pdfBytes);
    assertSameValue('form-templates/' . hash('sha256', $pdfBytes) . '.pdf', $stored['file'], 'Stored form files must be content-addressed as <sha256>.pdf.');
    assertSameValue(hash('sha256', $pdfBytes), $stored['sha256'], 'The stored file name must be the content hash.');

    $validAnchors = [
        'member_name' => ['page' => 1, 'x' => 155.0, 'y' => 686.0, 'size' => 12, 'align' => 'left'],
        'month_label' => ['page' => 1, 'x' => 386.0, 'y' => 724.0, 'size' => 12, 'align' => 'left'],
        'br_hours' => ['page' => 1, 'x' => 455.0, 'y' => 603.0, 'size' => 12, 'align' => 'right'],
        'fobi_hours' => ['page' => 1, 'x' => 458.0, 'y' => 429.0, 'size' => 12, 'align' => 'right'],
        'total_hours' => ['page' => 1, 'x' => 538.0, 'y' => 226.0, 'size' => 12, 'align' => 'right'],
    ];
    $draftState = $settings->saveDraft([
        'organizationName' => '',
        'organizationAddress' => '',
        'issuePlace' => '',
        'introText' => '',
        'footerText' => '',
    ], [
        'formMode' => 'custom-pdf',
        'formFile' => $stored['file'],
        'anchors' => $validAnchors,
    ]);
    assertSameValue('custom-pdf', $draftState['draft']['formMode'], 'A custom-pdf draft must be stored.');
    assertSameValue($validAnchors, $draftState['draft']['anchors'], 'Anchors must be persisted with the draft.');
    assertSameValue(1, $draftState['approved']['version'], 'A draft must not change the approved template.');
    assertSameValue('builtin', $draftState['approved']['formMode'], 'The approved template must stay builtin until approval.');
    assertSameValue('custom-pdf', $draftState['form']['mode'], 'The state must expose the edited form mode.');
    assertSameValue(1, count($draftState['form']['pages']), 'The state must expose the uploaded page count.');
    assertSameValue(595.28, $draftState['form']['pages'][0]['width'], 'The state must expose the page width in points.');

    // 3. Negativeingaben
    $before = $config->values;
    $reject = static function (array $form) use ($settings, $before, $config): void {
        $thrown = false;
        try {
            $settings->saveDraft([
                'organizationName' => '', 'organizationAddress' => '', 'issuePlace' => '', 'introText' => '', 'footerText' => '',
            ], $form);
        } catch (\DomainException) {
            $thrown = true;
        }
        assertSameValue(true, $thrown, 'Invalid form configuration must be rejected: ' . json_encode($form));
        assertSameValue($before, $config->values, 'Rejected form configuration must not persist.');
    };
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => array_diff_key($validAnchors, ['br_hours' => true])]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => $validAnchors + ['evil' => ['page' => 1, 'x' => 1, 'y' => 1, 'size' => 12, 'align' => 'left']]]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => array_merge($validAnchors, ['br_hours' => ['page' => 9, 'x' => 10, 'y' => 10, 'size' => 12, 'align' => 'right']])]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => array_merge($validAnchors, ['br_hours' => ['page' => 1, 'x' => 9999.0, 'y' => 10, 'size' => 12, 'align' => 'right']])]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => array_merge($validAnchors, ['br_hours' => ['page' => 1, 'x' => 10, 'y' => 10, 'size' => 99, 'align' => 'right']])]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => array_merge($validAnchors, ['br_hours' => ['page' => 1, 'x' => 10, 'y' => 10, 'size' => 12, 'align' => 'middle']])]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => '../../etc/passwd', 'anchors' => $validAnchors]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => str_repeat('a', 64) . '.pdf', 'anchors' => $validAnchors]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file']]);
    $reject(['formMode' => 'unknown-mode', 'formFile' => $stored['file'], 'anchors' => $validAnchors]);
    $reject(['formMode' => 'builtin', 'formFile' => $stored['file'], 'anchors' => $validAnchors]);
    $reject(['formMode' => 'custom-pdf', 'formFile' => $stored['file'], 'anchors' => $validAnchors, 'extra' => 1]);

    // Im Builtin-Modus bleiben die Organisationsfelder Pflicht
    $thrown = false;
    try {
        $settings->saveDraft(['organizationName' => '', 'organizationAddress' => '', 'issuePlace' => '', 'introText' => '', 'footerText' => ''], ['formMode' => 'builtin']);
    } catch (\DomainException) {
        $thrown = true;
    }
    assertSameValue(true, $thrown, 'Builtin mode must still require organization master data.');

    // 4. Freigabe und PDF-Erzeugung über das eigene Formular
    $approvedState = $settings->approveDraft();
    assertSameValue(2, $approvedState['approved']['version'], 'Approval must activate the custom-pdf version.');
    assertSameValue('custom-pdf', $approvedState['approved']['formMode'], 'The approved version must be custom-pdf.');

    $calendar = new class extends CalendarService {
        public function today(): DateTimeImmutable { return new DateTimeImmutable('2026-07-03'); }
    };
    $members = new class extends BrMemberService {
        public function __construct() {}
        public function currentUserId(): string { return 'member'; }
        public function members(): array { return [['uid' => 'member', 'displayName' => 'Mitglied Test', 'email' => '']]; }
        public function addressForUser(string $uid): string { return 'Beispielweg 2'; }
    };
    $entries = new class extends HourEntryStore {
        public function __construct() {}
        public function findForUserMonth(string $userId, int $year, int $month): ?HourEntry {
            return new HourEntry(1, $userId, $year, $month, 90, 30, '', $userId, '2026-07-03', '2026-07-03');
        }
    };
    $authorization = new class extends AuthorizationService {
        public function __construct() {}
        public function assertCanExportPayrollFor(string $targetUid): void {}
    };
    $pdfService = new PayrollPdfService($members, $entries, $calendar, $authorization, $settings, null, $storage, new PdfOverlayRenderer($parser));
    $pdf = $pdfService->createForCurrentUser(2026, 7);
    assertSameValue(2, $pdf['templateVersion'], 'The custom-pdf version must be used for new payrolls.');
    assertSameValue(true, str_starts_with($pdf['content'], $pdfBytes), 'The payroll must be the uploaded form with an appended overlay.');
    $parsed = $parser->parse($pdf['content']);
    $streams = implode('', pageStreams($parsed, $parsed->pages()[0]));
    assertSameValue(true, str_contains($streams, '(Originaltext) Tj'), 'The form content must be preserved.');
    assertSameValue(true, str_contains($streams, '(Mitglied Test) Tj'), 'The member name must be overlaid.');
    assertSameValue(true, str_contains($streams, '(Juli 2026) Tj'), 'The month label must be overlaid.');
    assertSameValue(true, str_contains($streams, '(1,5) Tj'), 'The BR hours must be overlaid.');
    assertSameValue(true, str_contains($streams, '(0,5) Tj'), 'The FoBi hours must be overlaid.');
    assertSameValue(true, str_contains($streams, '(2) Tj'), 'The total hours must be overlaid.');

    // Reproduktion über die Version bleibt deterministisch
    $repro = $pdfService->createForUserUsingVersion('member', 2026, 7, 2);
    assertSameValue($pdf['content'], $repro['content'], 'A retained custom-pdf version must reproduce deterministically.');

    // 5. Aufraeumen: nicht mehr referenzierte Formulardateien werden entfernt
    $orphan = $storage->store(fixtureClassicTwoPages());
    $orphanName = substr($orphan['file'], strlen('form-templates/'));
    $storedName = substr($stored['file'], strlen('form-templates/'));
    assertSameValue(true, in_array($orphanName, $storage->listFiles(), true), 'An uploaded but unreferenced file exists before cleanup.');
    $settings->saveDraft([
        'organizationName' => 'Beispiel Organisation e.V.',
        'organizationAddress' => 'Musterweg 4',
        'issuePlace' => 'Beispielstadt',
        'introText' => '',
        'footerText' => '',
    ], ['formMode' => 'builtin']);
    assertSameValue(false, in_array($orphanName, $storage->listFiles(), true), 'Unreferenced form files must be cleaned up on persist.');
    assertSameValue(true, in_array($storedName, $storage->listFiles(), true), 'The referenced form file must survive cleanup.');

    // 6. Beschaedigter Zustand: custom-pdf-Version ohne Datei wird verworfen, Fallback auf hoechste gueltige Version
    $brokenConfig = new FakeAppConfig();
    $brokenAppData = new FakeAppData();
    [$brokenSettings, $brokenStorage, $brokenParser] = $makeServices($brokenConfig, $brokenAppData);
    $good = $brokenStorage->store(fixtureClassicSinglePage());
    $brokenSettings->saveDraft([
        'organizationName' => '', 'organizationAddress' => '', 'issuePlace' => '', 'introText' => '', 'footerText' => '',
    ], ['formMode' => 'custom-pdf', 'formFile' => $good['file'], 'anchors' => $validAnchors]);
    $brokenSettings->approveDraft();
    // Datei nachtraeglich loeschen -> gespeicherte Version 2 ist nicht mehr validierbar
    $goodName = substr($good['file'], strlen('form-templates/'));
    $brokenAppData->root->entries['form-templates']->entries[$goodName]->delete();
    $fallback = $brokenSettings->approved();
    assertSameValue(1, $fallback['version'], 'A custom-pdf version whose file is missing must fall back to the bundled default.');
    assertSameValue('builtin', $fallback['formMode'], 'The fallback must be the builtin form.');

    echo "CustomFormTemplate tests passed\n";
}
