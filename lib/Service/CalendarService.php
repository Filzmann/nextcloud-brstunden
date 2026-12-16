<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use DateTimeImmutable;

class CalendarService {
    public const MIN_YEAR = 2000;
    public const MAX_YEAR = 2100;

    public function __construct(private ?LocaleService $locale = null) {}

    private function monthName(int $month): string {
        return $this->locale !== null ? $this->locale->monthLabel($month) : self::MONTHS_DE[$month];
    }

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

    public function today(): DateTimeImmutable {
        return new DateTimeImmutable('today');
    }

    public function currentYear(): int {
        return (int)$this->today()->format('Y');
    }

    public function currentMonth(): int {
        return (int)$this->today()->format('n');
    }

    public function monthOptions(): array {
        $months = [];
        for ($number = 1; $number <= 12; $number++) {
            $months[] = ['number' => $number, 'label' => $this->monthName($number)];
        }

        return $months;
    }

    public function monthLabel(int $month): string {
        $this->assertValidMonth($month);

        return $this->monthName($month);
    }

    /** Locale-fähiges Label "Monat Jahr" für Abrechnungen und Übersicht. */
    public function monthYearLabel(int $month, int $year): string {
        $this->assertValidMonth($month);
        if ($this->locale !== null) return $this->locale->monthYearLabel($month, $year);

        return $this->monthName($month) . ' ' . $year;
    }

    /** Locale-fähiges kurzes Datum (Fallback d.m.Y). */
    public function formatDate(DateTimeImmutable $date): string {
        return $this->locale !== null ? $this->locale->formatDate($date) : $date->format('d.m.Y');
    }

    public function boundedMonth(int $month): int {
        return max(1, min(12, $month));
    }

    public function editableUntilMonth(int $year): int {
        $currentYear = $this->currentYear();
        if ($year < $currentYear) {
            return 12;
        }

        if ($year > $currentYear) {
            return 0;
        }

        return $this->currentMonth();
    }

    public function isFutureMonth(int $year, int $month, ?DateTimeImmutable $today = null): bool {
        $this->assertValidYear($year);
        $this->assertValidMonth($month);

        $today ??= $this->today();
        $current = new DateTimeImmutable($today->format('Y-m-01'));
        $selected = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));

        return $selected > $current;
    }

    public function isLastDayOfMonth(?DateTimeImmutable $date = null): bool {
        $date ??= $this->today();

        return $date->format('j') === $date->format('t');
    }

    public function assertValidYear(int $year): void {
        if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
            throw new \InvalidArgumentException('Bitte ein gueltiges Jahr waehlen.');
        }
    }

    /**
     * Wählbare Jahre für die Jahresnavigation: das laufende Jahr plus alle
     * Jahre vom frühesten Eintragsjahr bis zum spätesten Eintragsjahr,
     * absteigend. Jahre außerhalb des gültigen Bereichs werden ignoriert.
     *
     * @param array<int|string> $entryYears
     * @return list<int>
     */
    public function selectableYears(array $entryYears): array {
        $years = [$this->currentYear()];
        foreach ($entryYears as $year) {
            $year = (int)$year;
            if ($year < self::MIN_YEAR || $year > self::MAX_YEAR) {
                continue;
            }
            $years[] = $year;
        }

        return range(max($years), min($years));
    }

    public function assertValidMonth(int $month): void {
        if ($month < 1 || $month > 12) {
            throw new \InvalidArgumentException('Bitte einen gueltigen Monat waehlen.');
        }
    }
}
