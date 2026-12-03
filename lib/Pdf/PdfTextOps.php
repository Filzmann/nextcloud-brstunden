<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Gemeinsame Text- und Zeichenoperationen für die PDF-Erzeugung (WinAnsi/Helvetica). */
final class PdfTextOps
{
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
