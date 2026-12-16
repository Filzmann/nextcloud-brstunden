<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use DateTimeImmutable;
use OCA\BrStunden\AppInfo\Application;
use OCP\IAppConfig;
use OCP\IConfig;

/**
 * Ausgabelocale und locale-fähige Datums-/Monatsnamen (ZM-06/BRS-L10N).
 *
 * Die Ausgabelocale wird app-lokal entschieden (Admin-Einstellung
 * `output_locale`, Default "System übernehmen") und bei jeder Abrechnung
 * reproduzierbar im Dokument-Template gespeichert. Ohne app-lokale Wahl
 * greift die Nextcloud-System-Locale (config.php `locale`), fachlicher
 * Fallback ist de-DE. Monatsnamen und Datumsformate werden über intl
 * ermittelt, wenn die Extension verfügbar ist; sonst greift der deutsche
 * Fallback. ISO-Daten, Monatsnummern, Minutenwerte und Fachwerte bleiben
 * sprachneutral.
 */
class LocaleService {
    public const FALLBACK_LOCALE = 'de-DE';
    public const CONFIG_KEY = 'output_locale';
    /** Im Adminbereich wählbare Ausgabelocales; die System-Locale wird zusätzlich durchgereicht. */
    public const SUPPORTED_LOCALES = ['de-DE', 'en-GB', 'en-US'];

    private const MONTHS_DE = [
        1 => 'Januar',
        2 => 'Februar',
        3 => 'März',
        4 => 'April',
        5 => 'Mai',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'August',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Dezember',
    ];

    public function __construct(
        private IAppConfig $appConfig,
        private IConfig $systemConfig,
    ) {}

    public static function normalizeLocale(string $locale): string {
        return str_replace('_', '-', trim($locale));
    }

    /** Roh gespeicherte app-lokale Wahl; '' bedeutet "System übernehmen". */
    public function configuredLocale(): string {
        return self::normalizeLocale($this->appConfig->getValueString(Application::APP_ID, self::CONFIG_KEY, ''));
    }

    /** App-lokale Ausgabelocale, sonst System-Locale, sonst de-DE. @return string */
    public function outputLocale(): string {
        $local = self::normalizeLocale($this->appConfig->getValueString(Application::APP_ID, self::CONFIG_KEY, ''));
        if (in_array($local, self::SUPPORTED_LOCALES, true)) return $local;
        $system = self::normalizeLocale($this->systemConfig->getSystemValueString('locale', ''));
        if ($system !== '') return $system;
        return self::FALLBACK_LOCALE;
    }

    /** @param int $month 1-12 */
    public function monthLabel(int $month, ?string $locale = null): string {
        $locale ??= $this->outputLocale();
        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, null, null, 'LLLL');
            $label = $formatter->format(new DateTimeImmutable(sprintf('2026-%02d-01', $month)));
            if (is_string($label) && $label !== '') return $label;
        }
        return self::MONTHS_DE[$month] ?? (string)$month;
    }

    /** @param int $month 1-12 */
    public function monthYearLabel(int $month, int $year, ?string $locale = null): string {
        $locale ??= $this->outputLocale();
        if (class_exists(\IntlDateFormatter::class)) {
            $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, null, null, 'LLLL y');
            $label = $formatter->format(new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)));
            if (is_string($label) && $label !== '') return $label;
        }
        return $this->monthLabel($month, $locale) . ' ' . $year;
    }

    public function formatDate(DateTimeImmutable $date, ?string $locale = null): string {
        $locale ??= $this->outputLocale();
        if (class_exists(\IntlDateFormatter::class)) {
            // Explizites Muster mit vierstelligem Jahr: das SHORT-Muster liefert je nach
            // ICU-Version zweistellige Jahre (z. B. 03.07.26 statt 03.07.2026).
            $pattern = str_starts_with($locale, 'de') ? 'dd.MM.yyyy' : 'dd/MM/yyyy';
            $formatter = new \IntlDateFormatter($locale, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, null, null, $pattern);
            $formatted = $formatter->format($date);
            if (is_string($formatted) && $formatted !== '') return $formatted;
        }
        return $date->format('d.m.Y');
    }
}
