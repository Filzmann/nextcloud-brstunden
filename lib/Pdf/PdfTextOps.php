<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Gemeinsame Text- und Zeichenoperationen für die PDF-Erzeugung (WinAnsi). */
final class PdfTextOps
{
    // PDF-Standardschriften, Zeichenbreiten in 1/1000 em. Jede Zeile beginnt
    // beim angegebenen WinAnsi-Byte und enthält 16 aufeinanderfolgende Werte.
    private const WIDTHS = [
        'Helvetica' => [
            0x20 => '278 278 355 556 556 889 667 191 333 333 389 584 278 333 278 278',
            0x30 => '556 556 556 556 556 556 556 556 556 556 278 278 584 584 584 556',
            0x40 => '1015 667 667 722 722 667 611 778 722 278 500 667 556 833 722 778',
            0x50 => '667 778 722 667 611 722 667 944 667 667 611 278 278 278 469 556',
            0x60 => '333 556 556 500 556 556 278 556 556 222 222 500 222 833 556 556',
            0x70 => '556 556 333 500 278 556 500 722 500 500 500 334 260 334 584 350',
            0x80 => '556 350 222 556 333 1000 556 556 333 1000 667 333 1000 350 611 350',
            0x90 => '350 222 222 333 333 350 556 1000 333 1000 500 333 944 350 500 667',
            0xA0 => '278 333 556 556 556 556 260 556 333 737 370 556 584 333 737 333',
            0xB0 => '400 584 333 333 333 556 537 278 333 333 365 556 834 834 834 611',
            0xC0 => '667 667 667 667 667 667 1000 722 667 667 667 667 278 278 278 278',
            0xD0 => '722 722 778 778 778 778 778 584 778 722 722 722 722 667 667 611',
            0xE0 => '556 556 556 556 556 556 889 500 556 556 556 556 278 278 278 278',
            0xF0 => '556 556 556 556 556 556 556 584 611 556 556 556 556 500 556 500',
        ],
        'Times-Roman' => [
            0x20 => '250 333 408 500 500 833 778 180 333 333 500 564 250 333 250 278',
            0x30 => '500 500 500 500 500 500 500 500 500 500 278 278 564 564 564 444',
            0x40 => '921 722 667 667 722 611 556 722 722 333 389 722 611 889 722 722',
            0x50 => '556 722 667 556 611 722 722 944 722 722 611 333 278 333 469 500',
            0x60 => '333 444 500 444 500 444 333 500 500 278 278 500 278 778 500 500',
            0x70 => '500 500 333 389 278 500 500 722 500 500 444 480 200 480 541 350',
            0x80 => '500 350 333 500 444 1000 500 500 333 1000 556 333 889 350 611 350',
            0x90 => '350 333 333 444 444 350 500 1000 333 980 389 333 722 350 444 722',
            0xA0 => '250 333 500 500 500 500 200 500 333 760 276 500 564 333 760 333',
            0xB0 => '400 564 300 300 333 500 453 250 333 300 310 500 750 750 750 444',
            0xC0 => '722 722 722 722 722 722 889 667 611 611 611 611 333 333 333 333',
            0xD0 => '722 722 722 722 722 722 722 564 722 722 722 722 722 722 556 500',
            0xE0 => '444 444 444 444 444 444 667 444 444 444 444 444 278 278 278 278',
            0xF0 => '500 500 500 500 500 500 500 564 500 500 500 500 500 500 500 500',
        ],
    ];

    public static function fontWidth(string $text, int $size, string $font): float
    {
        $encoded = self::encodeText($text);
        if ($font === 'Courier')
        {
            return strlen($encoded) * $size * 0.6;
        }
        $units = 0;
        $rows = [];
        foreach (str_split($encoded) as $byte)
        {
            $code = max(32, ord($byte));
            $row = $code & 0xF0;
            $rows[$row] ??= explode(' ', self::WIDTHS[$font][$row]);
            $units += (int)$rows[$row][$code - $row];
        }

        return $units * $size / 1000;
    }

    public static function encodeText(string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        return $encoded === false ? $text : $encoded;
    }

    public static function escape(string $text): string
    {
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', ' ', ' '],
            self::encodeText($text),
        );
    }

    public static function number(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    public static function textWidth(string $text, int $size, bool $bold): float
    {
        $factor = $bold ? 0.55 : 0.5;

        return strlen(self::encodeText($text)) * $size * $factor;
    }

    /** Ein Text-Operator: BT /font size Tf x y Td (text) Tj ET. x/y ist der Textursprung (Basislinie). */
    public static function textOp(float $x, float $y, string $text, string $fontName, int $size): string
    {
        return sprintf(
            'BT /%s %d Tf %s %s Td (%s) Tj ET',
            $fontName,
            $size,
            self::number($x),
            self::number($y),
            self::escape($text),
        );
    }
}
