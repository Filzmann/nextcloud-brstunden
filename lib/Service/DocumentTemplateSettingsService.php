<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use DomainException;
use JsonException;
use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Pdf\PdfOverlayRenderer;
use OCA\BrStunden\Pdf\PdfParser;
use OCA\BrStunden\Store\FormTemplateStorage;
use OCP\IAppConfig;
use OCP\IConfig;

final class DocumentTemplateSettingsService {
    public const CONFIG_KEY = 'payroll_document_templates';
    // Fachlicher Fallback, wenn die Instanz keine Locale konfiguriert hat (deutsche Lohnunterlagen)
    public const FALLBACK_LOCALE = 'de-DE';

    public const FORM_MODE_BUILTIN = 'builtin';
    public const FORM_MODE_CUSTOM = 'custom-pdf';

    /** Markierbare Anker-Felder eines eigenen PDF-Formulars (Schlüssel sind fachliche IDs, UI-Labels liegen im Template). */
    public const ANCHOR_FIELDS = [
        'member_name',
        'member_address',
        'month_label',
        'issue_date',
        'br_hours',
        'fobi_hours',
        'total_hours',
    ];

    /** Anker-Felder, die ein eigenes PDF-Formular mindestens benötigt. */
    public const ANCHOR_REQUIRED = [
        'member_name',
        'month_label',
        'br_hours',
        'fobi_hours',
        'total_hours',
    ];

    /** @var list<string> */
    private const FIELDS = [
        'organizationName',
        'organizationAddress',
        'issuePlace',
        'introText',
        'footerText',
    ];

    /** @var list<string> */
    private const PLACEHOLDERS = [
        'organization_name',
        'organization_address',
        'issue_place',
        'issue_date',
        'month_label',
        'member_name',
        'member_address',
        'template_version',
        'output_locale',
    ];

    public function __construct(
        private IAppConfig $config,
        private IConfig $systemConfig,
        private ?FormTemplateStorage $formStorage = null,
        private ?PdfParser $pdfParser = null,
        private ?LocaleService $locale = null,
    ) {}

    /**
     * Ausgabelocale für Abrechnungen: app-lokale Wahl (Admin) hat Vorrang,
     * sonst Nextcloud-System-Locale (config.php 'locale'), Fallback de-DE.
     */
    public function outputLocale(): string {
        if ($this->locale !== null) return $this->locale->outputLocale();
        $locale = trim($this->systemConfig->getSystemValueString('locale', ''));
        return $locale !== '' ? $locale : self::FALLBACK_LOCALE;
    }

    /** @return array<string,mixed> */
    public static function bundledApproved(): array {
        return self::bundledDocument(self::FALLBACK_LOCALE);
    }

    /** @return array{approved:array<string,mixed>,draft:?array<string,mixed>,versions:list<array<string,mixed>>,allowedPlaceholders:list<string>} */
    public function state(): array {
        $state = $this->load();
        $versions = $this->validVersions($state);

        $approved = $this->approvedFrom($state, $versions);
        $draft = $this->validDocument($state['draft'] ?? null, true);

        return [
            'approved' => $approved,
            'draft' => $draft,
            'versions' => array_values($versions),
            'allowedPlaceholders' => self::PLACEHOLDERS,
            'form' => $this->formInfo($draft ?? $approved),
        ];
    }

    /**
     * @param array<string,mixed> $input Dokument-Stammdaten (FIELDS)
     * @param array<string,mixed>|null $form optionale Formular-Konfiguration (formMode, formFile, anchors)
     */
    public function saveDraft(array $input, ?array $form = null): array {
        $state = $this->load();
        $versions = $this->validVersions($state);
        $highestVersion = $versions === [] ? 0 : max(array_keys($versions));
        $draft = $this->validDocument($state['draft'] ?? null, true);
        $version = $draft['version'] ?? ($highestVersion + 1);
        $formConfig = $this->validateForm($form);
        $document = $this->validateInput($input, (int)$version, $formConfig['formMode'] === self::FORM_MODE_CUSTOM);
        $document = array_merge($document, $formConfig);

        $state = [
            'schemaVersion' => 2,
            'approvedVersion' => $this->approvedFrom($state, $versions)['version'],
            'versions' => $versions,
            'draft' => $document,
        ];
        $this->persist($state);

        return $this->state();
    }

    public function approveDraft(): array {
        $state = $this->load();
        $versions = $this->validVersions($state);
        $draft = $this->validDocument($state['draft'] ?? null, true);
        if ($draft === null) {
            throw new DomainException('Es gibt keinen validierten Entwurf zur Freigabe.');
        }
        $version = (int)$draft['version'];
        if (isset($versions[$version])) {
            throw new DomainException('Die Vorlagenversion wurde bereits freigegeben und kann nicht überschrieben werden.');
        }
        $versions[$version] = $draft;
        ksort($versions, SORT_NUMERIC);
        $this->persist([
            'schemaVersion' => 2,
            'approvedVersion' => $version,
            'versions' => $versions,
            'draft' => null,
        ]);

        return $this->state();
    }

    /** @return array<string,mixed> */
    public function approved(): array {
        $state = $this->load();

        return $this->approvedFrom($state, $this->validVersions($state));
    }

    /** @return array<string,mixed> */
    public function version(int $version): array {
        $versions = $this->validVersions($this->load());
        if (!isset($versions[$version])) {
            throw new DomainException('Die angeforderte freigegebene Vorlagenversion ist nicht verfügbar.');
        }

        return $versions[$version];
    }

    /** @param array<string,string> $values */
    public function resolveText(string $template, array $values): string {
        $this->validatePlaceholders($template);

        return (string)preg_replace_callback('/\{\{([a-z_]+)\}\}/', static function (array $match) use ($values): string {
            $name = $match[1];
            if (!array_key_exists($name, $values)) {
                throw new DomainException('Für den Platzhalter {{' . $name . '}} fehlt ein Wert.');
            }

            return $values[$name];
        }, $template);
    }

    /** @return array<string,mixed> */
    private function load(): array {
        $stored = $this->config->getValueString(Application::APP_ID, self::CONFIG_KEY, '');
        if ($stored === '') {
            return $this->defaultState();
        }
        try {
            $decoded = json_decode($stored, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->defaultState();
        }

        return is_array($decoded) ? $decoded : $this->defaultState();
    }

    /** @param array<string,mixed> $state @return array<int,array<string,mixed>> */
    private function validVersions(array $state): array {
        $versions = [];
        $storedVersions = $state['versions'] ?? null;
        if (is_array($storedVersions)) {
            foreach ($storedVersions as $stored) {
                $document = $this->validDocument($stored, false);
                if ($document !== null) {
                    $versions[(int)$document['version']] = $document;
                }
            }
        }
        if ($versions === []) {
            $default = $this->defaultDocument();
            $versions[1] = $default;
        }
        ksort($versions, SORT_NUMERIC);

        return $versions;
    }

    /** @param array<string,mixed> $state @param array<int,array<string,mixed>> $versions @return array<string,mixed> */
    private function approvedFrom(array $state, array $versions): array {
        $approvedVersion = filter_var($state['approvedVersion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($approvedVersion !== false && isset($versions[$approvedVersion])) {
            return $versions[$approvedVersion];
        }

        return $versions[max(array_keys($versions))];
    }

    /** @param array<string,mixed> $input @return array<string,mixed> */
    private function validateInput(array $input, int $version, bool $customForm = false): array {
        foreach (self::FIELDS as $field) {
            if (!array_key_exists($field, $input) || !is_string($input[$field])) {
                throw new DomainException('Alle Abrechnungsstammdaten müssen als Text übergeben werden.');
            }
        }
        if (array_diff(array_keys($input), self::FIELDS) !== []) {
            throw new DomainException('Die Dokumentkonfiguration enthält unbekannte Felder.');
        }

        $document = ['version' => $version, 'outputLocale' => $this->outputLocale(), 'headerMode' => 'text'];
        foreach (self::FIELDS as $field) {
            $document[$field] = $this->normalizeText($field, $input[$field], $customForm);
        }
        foreach (['introText', 'footerText'] as $field) {
            $this->validatePlaceholders($document[$field]);
        }

        return $document;
    }

    /**
     * Validiert die optionale Formular-Konfiguration (eigenes PDF-Formular mit Anker-Punkten).
     *
     * @param array<string,mixed>|null $form
     * @return array{formMode:string,formFile:?string,anchors:array<string,array{page:int,x:float,y:float,size:int,align:string}>}
     */
    private function validateForm(?array $form): array {
        if ($form === null) {
            return $this->builtinForm();
        }
        $unknown = array_diff(array_keys($form), ['formMode', 'formFile', 'anchors']);
        if ($unknown !== []) {
            throw new DomainException('Die Formular-Konfiguration enthält unbekannte Felder.');
        }
        $mode = $form['formMode'] ?? null;
        if ($mode === self::FORM_MODE_BUILTIN) {
            if (($form['formFile'] ?? null) !== null || ($form['anchors'] ?? null) !== null) {
                throw new DomainException('Das integrierte Standardformular benötigt keine eigene PDF-Datei und keine Markierungen.');
            }

            return $this->builtinForm();
        }
        if ($mode !== self::FORM_MODE_CUSTOM) {
            throw new DomainException('Unbekannter Formularmodus.');
        }
        $file = $form['formFile'] ?? null;
        if (!is_string($file) || preg_match('#^' . FormTemplateStorage::ROOT_FOLDER . '/[a-f0-9]{64}\.pdf$#', $file) !== 1) {
            throw new DomainException('Die hochgeladene PDF-Formular-Datei fehlt oder ist ungültig.');
        }
        if ($this->formStorage === null || $this->pdfParser === null || !$this->formStorage->exists($file)) {
            throw new DomainException('Die hochgeladene PDF-Formular-Datei ist nicht verfügbar.');
        }
        $anchors = $form['anchors'] ?? null;
        if (!is_array($anchors) || $anchors === []) {
            throw new DomainException('Für ein eigenes PDF-Formular müssen Markierungen für die Zahlenfelder gesetzt werden.');
        }
        $pages = $this->formPages($file);
        $normalized = [];
        foreach ($anchors as $field => $anchor) {
            if (!is_string($field) || !in_array($field, self::ANCHOR_FIELDS, true)) {
                throw new DomainException('Das Markierungsfeld ist nicht zulässig.');
            }
            if (!is_array($anchor) || array_diff(array_keys($anchor), ['page', 'x', 'y', 'size', 'align']) !== []) {
                throw new DomainException('Eine Markierung muss genau Seite, x, y, Schriftgröße und Ausrichtung enthalten.');
            }
            $page = filter_var($anchor['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $size = filter_var($anchor['size'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => PdfOverlayRenderer::MIN_FONT_SIZE, 'max_range' => PdfOverlayRenderer::MAX_FONT_SIZE]]);
            $align = $anchor['align'] ?? null;
            $x = $anchor['x'] ?? null;
            $y = $anchor['y'] ?? null;
            if ($page === false || $size === false || !is_string($align) || !in_array($align, PdfOverlayRenderer::ALIGNMENTS, true)
                || !is_numeric($x) || !is_numeric($y)) {
                throw new DomainException('Eine Markierung ist unvollständig oder ungültig.');
            }
            if ($page > count($pages)) {
                throw new DomainException('Die markierte Seite existiert nicht im Formular.');
            }
            $box = $pages[$page - 1];
            if ((float)$x < 0 || (float)$x > $box['width'] || (float)$y < 0 || (float)$y > $box['height']) {
                throw new DomainException('Eine Markierung liegt außerhalb der Formular-Seite.');
            }
            $normalized[$field] = [
                'page' => (int)$page,
                'x' => (float)$x,
                'y' => (float)$y,
                'size' => (int)$size,
                'align' => $align,
            ];
        }
        foreach (self::ANCHOR_REQUIRED as $required) {
            if (!isset($normalized[$required])) {
                throw new DomainException('Für ein Zahlenfeld fehlt die Markierung.');
            }
        }

        return [
            'formMode' => self::FORM_MODE_CUSTOM,
            'formFile' => $file,
            'anchors' => $normalized,
        ];
    }

    /** @return array{formMode:string,formFile:null,anchors:array} */
    private function builtinForm(): array {
        return [
            'formMode' => self::FORM_MODE_BUILTIN,
            'formFile' => null,
            'anchors' => [],
        ];
    }

    /**
     * Seitengrößen (in PDF-Punkten) der gespeicherten Formulardatei.
     *
     * @return list<array{width:float,height:float}>
     */
    private function formPages(string $file): array {
        if ($this->formStorage === null || $this->pdfParser === null) {
            throw new DomainException('Die Formular-Datei kann nicht geprüft werden.');
        }
        $document = $this->pdfParser->parse($this->formStorage->read($file));
        if ($document->isEncrypted()) {
            throw new DomainException('Verschlüsselte PDF-Formulare werden nicht unterstützt.');
        }
        $pages = [];
        foreach ($document->pages() as $page) {
            if ($page->rotate !== 0) {
                throw new DomainException('Gedrehte Seiten (/Rotate ungleich 0) werden nicht unterstützt.');
            }
            $pages[] = [
                'width' => $page->width(),
                'height' => $page->height(),
            ];
        }
        if ($pages === []) {
            throw new DomainException('Das PDF-Formular enthält keine Seite.');
        }

        return $pages;
    }

    /**
     * Formular-Informationen für die Admin-Oberfläche zum gerade bearbeiteten Dokument.
     *
     * @param array<string,mixed> $document
     * @return array{mode:string,file:?string,sha256:?string,size:?int,pages:list<array{width:float,height:float}>,anchors:array<string,array{page:int,x:float,y:float,size:int,align:string}>,fields:list<string>,required:list<string>}
     */
    private function formInfo(array $document): array {
        $mode = ($document['formMode'] ?? null) === self::FORM_MODE_CUSTOM ? self::FORM_MODE_CUSTOM : self::FORM_MODE_BUILTIN;
        $file = is_string($document['formFile'] ?? null) ? $document['formFile'] : null;
        $pages = [];
        if ($mode === self::FORM_MODE_CUSTOM && $file !== null && $this->formStorage !== null && $this->formStorage->exists($file)) {
            try {
                $pages = $this->formPages($file);
            } catch (\InvalidArgumentException) {
                $pages = [];
            }
        }

        return [
            'mode' => $mode,
            'file' => $file,
            'sha256' => $file === null ? null : substr($file, strlen(FormTemplateStorage::ROOT_FOLDER) + 1, 64),
            'size' => null,
            'pages' => $pages,
            'anchors' => is_array($document['anchors'] ?? null) ? $document['anchors'] : [],
            'fields' => self::ANCHOR_FIELDS,
            'required' => self::ANCHOR_REQUIRED,
        ];
    }

    /** @return array<string,mixed>|null */
    private function validDocument(mixed $stored, bool $allowDraft): ?array {
        if (!is_array($stored)) {
            return null;
        }
        $version = filter_var($stored['version'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        // Die gespeicherte outputLocale bleibt historisch gültig; nur die Version wird geprüft.
        if ($version === false || !is_string($stored['outputLocale'] ?? null) || $stored['outputLocale'] === '') {
            return null;
        }
        $input = [];
        foreach (self::FIELDS as $field) {
            if (!isset($stored[$field]) || !is_string($stored[$field])) {
                return null;
            }
            $input[$field] = $stored[$field];
        }
        try {
            $storedMode = $stored['formMode'] ?? null;
            $form = null;
            if ($storedMode === self::FORM_MODE_CUSTOM) {
                $form = [
                    'formMode' => self::FORM_MODE_CUSTOM,
                    'formFile' => $stored['formFile'] ?? null,
                    'anchors' => $stored['anchors'] ?? null,
                ];
            } elseif ($storedMode !== null && $storedMode !== self::FORM_MODE_BUILTIN) {
                return null;
            }
            $formConfig = $this->validateForm($form);
            $document = $this->validateInput($input, (int)$version, $formConfig['formMode'] === self::FORM_MODE_CUSTOM);
            if (($stored['headerMode'] ?? null) === 'legacy-image' && (int)$version === 1) {
                $document['headerMode'] = 'legacy-image';
            }

            return array_merge($document, $formConfig);
        } catch (DomainException) {
            return null;
        }
    }

    private function normalizeText(string $field, string $value, bool $customForm = false): string {
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1) {
            throw new DomainException('Steuerzeichen sind in Dokumenttexten nicht zulässig.');
        }
        $value = str_replace(["\r\n", "\r"], "\n", trim($value));
        $limits = [
            'organizationName' => 160,
            'organizationAddress' => 500,
            'issuePlace' => 120,
            'introText' => 800,
            'footerText' => 800,
        ];
        if (strlen($value) > $limits[$field]) {
            throw new DomainException('Ein Dokumenttext überschreitet die zulässige Länge.');
        }
        if (in_array($field, ['organizationName', 'organizationAddress', 'issuePlace'], true) && $value === '' && !$customForm) {
            throw new DomainException('Organisationsname, Anschrift und Ausstellungsort dürfen nicht leer sein.');
        }
        if (in_array($field, ['organizationName', 'issuePlace'], true) && str_contains($value, "\n")) {
            throw new DomainException('Organisationsname und Ausstellungsort müssen einzeilig sein.');
        }
        $lines = explode("\n", $value);
        $lineLimit = $field === 'organizationAddress' ? 4 : 3;
        if (count($lines) > $lineLimit) {
            throw new DomainException('Anschrift und optionale Dokumenttexte dürfen nur wenige, klar lesbare Zeilen enthalten.');
        }
        foreach ($lines as $line) {
            if (strlen($line) > 120) {
                throw new DomainException('Eine Dokumentzeile ist zu lang für das feste Abrechnungsformular.');
            }
        }

        return $value;
    }

    private function validatePlaceholders(string $text): void {
        if (preg_match_all('/\{\{([a-z_]+)\}\}/', $text, $matches) === false) {
            throw new DomainException('Die Platzhalter konnten nicht validiert werden.');
        }
        foreach ($matches[1] as $placeholder) {
            if (!in_array($placeholder, self::PLACEHOLDERS, true)) {
                throw new DomainException('Der Platzhalter {{' . $placeholder . '}} ist nicht zulässig.');
            }
        }
        $withoutValid = (string)preg_replace('/\{\{[a-z_]+\}\}/', '', $text);
        if (str_contains($withoutValid, '{{') || str_contains($withoutValid, '}}')) {
            throw new DomainException('Platzhalter müssen exakt im Format {{name}} angegeben werden.');
        }
    }

    /** @param array<string,mixed> $state */
    private function persist(array $state): void {
        $this->config->setValueString(
            Application::APP_ID,
            self::CONFIG_KEY,
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
        $this->cleanupFormFiles($state);
    }

    /** Entfernt gespeicherte Formulardateien, die keine Version und kein Entwurf mehr referenziert. @param array<string,mixed> $state */
    private function cleanupFormFiles(array $state): void {
        if ($this->formStorage === null) {
            return;
        }
        $referenced = [];
        $collect = static function (mixed $document) use (&$referenced): void {
            if (is_array($document) && ($document['formMode'] ?? null) === self::FORM_MODE_CUSTOM && is_string($document['formFile'] ?? null)) {
                $referenced[$document['formFile']] = true;
            }
        };
        $collect($state['draft'] ?? null);
        foreach (($state['versions'] ?? []) as $version) {
            $collect($version);
        }
        foreach ($this->formStorage->listFiles() as $name) {
            $path = FormTemplateStorage::ROOT_FOLDER . '/' . $name;
            if (!isset($referenced[$path])) {
                $this->formStorage->delete($path);
            }
        }
    }

    /** @return array<string,mixed> */
    private function defaultState(): array {
        return [
            'schemaVersion' => 2,
            'approvedVersion' => 1,
            'versions' => [1 => $this->defaultDocument()],
            'draft' => null,
        ];
    }

    /** @return array<string,mixed> */
    private function defaultDocument(): array {
        return self::bundledDocument($this->outputLocale());
    }

    /** Gebündelter, organisationsneutraler Standard: Textkopf ohne organizationsspezifisches Bild. */
    private static function bundledDocument(string $locale): array {
        return [
            'version' => 1,
            'outputLocale' => $locale,
            'headerMode' => 'text',
            'organizationName' => 'Organisation',
            'organizationAddress' => "Musterstraße 1\n12345 Musterstadt",
            'issuePlace' => 'Musterstadt',
            'introText' => '',
            'footerText' => '',
        ];
    }
}
