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
    use OCA\BrStunden\Service\LocaleService;
    use OCP\IAppConfig;
    use OCP\IConfig;
    use function OCA\BrStunden\Tests\assertSameValue;

    $appConfig = new class implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    };
    $systemConfig = new class implements IConfig {
        public array $values = [];
        public function getSystemValueString(string $key, string $default = ''): string { return $this->values[$key] ?? $default; }
    };

    $hasIntl = class_exists(\IntlDateFormatter::class);

    // 1. Fallback: weder app-lokal noch System-Locale gesetzt -> de-DE
    $service = new LocaleService($appConfig, $systemConfig);
    assertSameValue('de-DE', $service->outputLocale(), 'Ohne jede Locale-Angabe muss de-DE als fachlicher Fallback greifen.');
    assertSameValue('Juli', $service->monthLabel(7), 'Monatsname muss auch ohne intl ermittelbar sein.');
    assertSameValue('März', $service->monthLabel(3), 'Deutsche Monatsnamen verwenden echte Umlaute.');
    assertSameValue('Juli 2026', $service->monthYearLabel(7, 2026), 'Monat-Jahr-Label im Fallback.');
    assertSameValue('03.07.2026', $service->formatDate(new DateTimeImmutable('2026-07-03')), 'Datumsformat im Fallback bleibt d.m.Y.');

    // 2. System-Locale (config.php locale) greift, wenn app-lokal nichts gesetzt ist
    $systemConfig->values['locale'] = 'de_DE';
    assertSameValue('de-DE', $service->outputLocale(), 'System-Locale mit Unterstrich muss normalisiert werden.');
    $systemConfig->values['locale'] = 'en_GB';
    assertSameValue('en-GB', $service->outputLocale(), 'System-Locale en_GB muss als en-GB ausgegeben werden.');
    if ($hasIntl) {
        assertSameValue('July', $service->monthLabel(7), 'Mit intl muss en-GB den englischen Monatsnamen liefern.');
        assertSameValue('July 2026', $service->monthYearLabel(7, 2026), 'Mit intl muss en-GB das Monat-Jahr-Label liefern.');
        assertSameValue('03/07/2026', $service->formatDate(new DateTimeImmutable('2026-07-03')), 'Mit intl muss en-GB das kurze Datumsformat liefern.');
    }

    // 3. App-lokale Ausgabelocale hat Vorrang vor der System-Locale
    $appConfig->values['brstunden'][LocaleService::CONFIG_KEY] = 'en-US';
    assertSameValue('en-US', $service->outputLocale(), 'Die app-lokale Ausgabelocale muss Vorrang vor der System-Locale haben.');
    if ($hasIntl) {
        assertSameValue('July', $service->monthLabel(7), 'App-lokale Locale en-US muss englische Monatsnamen liefern.');
    }

    // 4. Ungültige app-lokale Locale fällt auf die System-Locale zurück
    $appConfig->values['brstunden'][LocaleService::CONFIG_KEY] = 'xx-XX';
    assertSameValue('en-GB', $service->outputLocale(), 'Eine nicht unterstützte app-lokale Locale darf nicht direkt verwendet werden.');

    // 5. Leere app-lokale Locale bedeutet "System übernehmen"
    $appConfig->values['brstunden'][LocaleService::CONFIG_KEY] = '';
    assertSameValue('en-GB', $service->outputLocale(), 'Leere app-lokale Locale muss die System-Locale durchreichen.');

    echo "LocaleService tests passed\n";
}
