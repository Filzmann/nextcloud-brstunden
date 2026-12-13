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

namespace {
    use OCA\BrStunden\Service\DocumentTemplateSettingsService;
    use OCP\IAppConfig;
    use function OCA\BrStunden\Tests\assertSameValue;

    $config = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };

    $settings = new DocumentTemplateSettingsService($config, new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'locale' ? 'de-DE' : $default; }
    });
    $initial = $settings->state();
    assertSameValue(1, $initial['approved']['version'], 'The existing payroll layout must be represented by approved version 1.');
    assertSameValue('de-DE', $initial['approved']['outputLocale'], 'The current German document output must stay reproducible.');
    assertSameValue('Organisation', $initial['approved']['organizationName'], 'The bundled default must be generic and organization-neutral.');
    assertSameValue('Musterstadt', $initial['approved']['issuePlace'], 'The bundled default issue place must be generic.');
    assertSameValue('text', $initial['approved']['headerMode'], 'The bundled default must render a plain text header, not an organization-specific image.');
    assertSameValue(null, $initial['draft'], 'A fresh installation must not invent an unapproved draft.');

    // App-lokale Ausgabelocale (ZM-06) hat Vorrang vor der System-Locale.
    $localeConfig = new class implements IAppConfig {
        public array $values = ['brstunden' => ['output_locale' => 'en-GB']];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $localeService = new \OCA\BrStunden\Service\LocaleService($localeConfig, new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'locale' ? 'de-DE' : $default; }
    });
    $localizedSettings = new DocumentTemplateSettingsService($config, new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'locale' ? 'de-DE' : $default; }
    }, null, null, $localeService);
    assertSameValue('en-GB', $localizedSettings->outputLocale(), 'Die app-lokale Ausgabelocale muss Vorrang vor der System-Locale haben.');
    assertSameValue('en-GB', $localizedSettings->state()['approved']['outputLocale'], 'Die gewählte Ausgabelocale muss reproduzierbar im Dokument-Template gespeichert werden.');

    $draftInput = [
        'organizationName' => 'Beispiel Organisation e.V.',
        'organizationAddress' => "Musterweg 4\n12345 Beispielstadt",
        'issuePlace' => 'Beispielstadt',
        'introText' => 'Abrechnung für {{member_name}} im Monat {{month_label}}',
        'footerText' => 'Ausgestellt am {{issue_date}} in {{issue_place}}',
    ];
    $draftState = $settings->saveDraft($draftInput);
    assertSameValue(2, $draftState['draft']['version'], 'A draft must reserve the next immutable template version.');
    assertSameValue(1, $draftState['approved']['version'], 'Saving a draft must not affect payroll output.');

    $beforeInvalid = $config->values;
    $invalidRejected = false;
    try {
        $settings->saveDraft(array_replace($draftInput, ['introText' => 'Unbekannt: {{php_code}}']));
    } catch (DomainException) {
        $invalidRejected = true;
    }
    assertSameValue(true, $invalidRejected, 'Unknown or executable-looking placeholders must be rejected.');
    assertSameValue($beforeInvalid, $config->values, 'Rejected drafts must not modify the persisted configuration.');

    foreach ([
        array_replace($draftInput, ['organizationAddress' => '']),
        array_replace($draftInput, ['organizationAddress' => "Zeile 1\nZeile 2\nZeile 3\nZeile 4\nZeile 5"]),
        array_replace($draftInput, ['footerText' => "Nicht erlaubt\x00"]),
        array_replace($draftInput, ['introText' => 'Kaputt {{member_name}']),
    ] as $invalidDocument) {
        $rejected = false;
        try {
            $settings->saveDraft($invalidDocument);
        } catch (DomainException) {
            $rejected = true;
        }
        assertSameValue(true, $rejected, 'Empty, overflowing, controlled or malformed document text must be rejected.');
        assertSameValue($beforeInvalid, $config->values, 'Rejected document text must not modify the persisted configuration.');
    }

    $approvedState = $settings->approveDraft();
    assertSameValue(2, $approvedState['approved']['version'], 'Approving a draft must atomically activate its immutable version.');
    assertSameValue(null, $approvedState['draft'], 'An approved draft must no longer be pending.');
    assertSameValue('Organisation', $settings->version(1)['organizationName'], 'The generic bundled version 1 must remain reproducible.');
    assertSameValue('Beispiel Organisation e.V.', $settings->version(2)['organizationName'], 'The newly approved version must retain its validated content.');

    $resolved = $settings->resolveText(
        $settings->version(2)['footerText'],
        ['issue_date' => '03.07.2026', 'issue_place' => 'Beispielstadt'],
    );
    assertSameValue('Ausgestellt am 03.07.2026 in Beispielstadt', $resolved, 'Allowed placeholders must be replaced as inert text.');

    $stored = json_decode($config->values['brstunden'][DocumentTemplateSettingsService::CONFIG_KEY], true, 16, JSON_THROW_ON_ERROR);
    $stored['approvedVersion'] = 999;
    $config->values['brstunden'][DocumentTemplateSettingsService::CONFIG_KEY] = json_encode($stored, JSON_THROW_ON_ERROR);
    assertSameValue(2, $settings->approved()['version'], 'A broken approved pointer must fall back to the latest valid approved version.');

    $config->values['brstunden'][DocumentTemplateSettingsService::CONFIG_KEY] = '{broken';
    assertSameValue(1, $settings->approved()['version'], 'Corrupt configuration must safely fall back to the bundled approved default.');

    // Bestehender, bereits gespeicherter organisationsspezifischer Stand (AD mit Bildkopf) bleibt gültig und unverändert.
    $legacyConfig = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $legacyConfig->values['brstunden'][DocumentTemplateSettingsService::CONFIG_KEY] = json_encode([
        'schemaVersion' => 1,
        'approvedVersion' => 1,
        'versions' => [1 => [
            'version' => 1,
            'outputLocale' => 'de-DE',
            'headerMode' => 'legacy-image',
            'organizationName' => 'ambulante dienste e.V.',
            'organizationAddress' => "Wilhelm-Kabus-Str. 21-35\n10829 Berlin-Schöneberg",
            'issuePlace' => 'Berlin',
            'introText' => '',
            'footerText' => '',
        ]],
        'draft' => null,
    ], JSON_THROW_ON_ERROR);
    $legacySettings = new DocumentTemplateSettingsService($legacyConfig, new class implements \OCP\IConfig {
        public function getSystemValueString(string $key, string $default = ''): string { return $key === 'locale' ? 'de-DE' : $default; }
    });
    $legacyApproved = $legacySettings->approved();
    assertSameValue('legacy-image', $legacyApproved['headerMode'], 'A stored organization-specific v1 with image header must remain valid and unchanged.');
    assertSameValue('ambulante dienste e.V.', $legacyApproved['organizationName'], 'A stored organization-specific v1 must keep its organization data.');

    echo "DocumentTemplateSettingsService tests passed\n";
}
