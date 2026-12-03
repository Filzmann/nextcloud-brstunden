<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Serialisiert geparste PDF-Werte zurück in PDF-Syntax. */
final class PdfWriter
{
    public static function serialize(mixed $value): string
    {
        if ($value instanceof PdfName) {
            return '/' . self::escapeName($value->value);
        }
        if ($value instanceof PdfRef) {
            return $value->num . ' ' . $value->gen . ' R';
        }
        if ($value instanceof PdfStream) {
            return self::serializeDict($value->dict) . "\nstream\n" . $value->raw . "\nendstream";
        }
        if (is_array($value)) {
            if (array_is_list($value)) {
                return '[ ' . implode(' ', array_map(self::serialize(...), $value)) . ' ]';
            }

            return self::serializeDict($value);
        }
        if (is_string($value)) {
            return '(' . self::escapeString($value) . ')';
        }
        if (is_int($value)) {
            return (string)$value;
        }
        if (is_float($value)) {
            return self::number($value);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return 'null';
    }

    /** @param array<string,mixed> $dict */
    private static function serializeDict(array $dict): string
    {
        $pairs = [];
        foreach ($dict as $key => $value) {
            $pairs[] = '/' . self::escapeName((string)$key) . ' ' . self::serialize($value);
        }

        return '<< ' . implode(' ', $pairs) . ' >>';
    }

    private static function escapeName(string $name): string
    {
        return preg_replace_callback('/[^A-Za-z0-9_\-.]/', static fn (array $m): string => sprintf('#%02X', ord($m[0])), $name) ?? $name;
    }

    private static function escapeString(string $value): string
    {
        return str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', '\\r', '\\n'],
            $value,
        );
    }

    private static function number(float $value): string
    {
        return number_format($value, 2, '.', '');
    }
}
