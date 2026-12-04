<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/**
 * Minimaler, nur lesender PDF-Parser für hochgeladene Formular-PDFs.
 *
 * Unterstützt: klassische xref-Tabellen, xref-Streams (PDF 1.5+),
 * Hybrid-Referenzdateien (/XRefStm), Objektströme (/ObjStm) und FlateDecode.
 * Verschlüsselte Dokumente werden erkannt und vom Aufrufer abgelehnt.
 * Nicht unterstützte Filter oder Strukturen führen zu InvalidArgumentException.
 */
final class PdfParser
{
    public const MAX_BYTES = 5242880; // 5 MiB
    private const MAX_OBJECTS = 100000;
    private const MAX_DEPTH = 64;
    private const MAX_DECODED_BYTES = 67108864; // 64 MiB

    private string $bytes = '';
    /** @var array<int,array{type:int,offset:int,gen:int,stm?:int,index?:int}> */
    private array $entries = [];
    /** @var array<int,mixed> */
    private array $objectCache = [];
    /** @var array<int,string> */
    private array $objStmDecoded = [];
    /** @var array<string,mixed> */
    private array $trailer = [];
    private int $startXref = 0;
    private bool $encrypted = false;
    private int $decodedBytes = 0;

    public function parse(string $bytes): PdfDocument
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Die PDF-Datei ist zu groß (maximal 5 MiB).');
        }
        if (!str_contains(substr($bytes, 0, 1024), '%PDF-')) {
            throw new \InvalidArgumentException('Die Datei ist kein PDF-Dokument.');
        }
        $this->bytes = $bytes;
        $this->entries = [];
        $this->objectCache = [];
        $this->objStmDecoded = [];
        $this->decodedBytes = 0;
        $this->encrypted = false;

        $startxref = $this->findStartXref();
        $sections = [];
        $this->collectXrefSections($startxref, $sections, 0);
        // Neueste Sektion zuerst gesammelt; älteste zuerst anwenden, damit neuere Einträge gewinnen.
        foreach (array_reverse($sections) as $section) {
            foreach ($section['entries'] as $num => $entry) {
                $this->entries[$num] = $entry;
            }
            if (array_key_exists('Encrypt', $section['trailer'])) {
                $this->encrypted = true;
            }
        }
        $this->trailer = $sections[0]['trailer'] ?? [];
        $this->startXref = $startxref;
        if ($this->entries === []) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        if (count($this->entries) > self::MAX_OBJECTS) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return new PdfDocument($this);
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    /** @return array<string,mixed> */
    public function trailer(): array
    {
        return $this->trailer;
    }

    public function isEncrypted(): bool
    {
        return $this->encrypted;
    }

    public function startXref(): int
    {
        return $this->startXref;
    }

    /** Object number → next free number (max + 1). */
    public function size(): int
    {
        $max = 0;
        foreach (array_keys($this->entries) as $num) {
            $max = max($max, $num);
        }
        $size = $this->trailer['Size'] ?? null;
        if (is_int($size) || is_float($size)) {
            $max = max($max, (int)$size - 1);
        }

        return $max + 1;
    }

    public function genOf(int $num): int
    {
        return $this->entries[$num]['gen'] ?? 0;
    }

    /** Rohes Objekt (PdfStream bei Streams), null bei freien/unbekannten Objekten. */
    public function object(int $num): mixed
    {
        if (array_key_exists($num, $this->objectCache)) {
            return $this->objectCache[$num];
        }
        $entry = $this->entries[$num] ?? null;
        if ($entry === null || $entry['type'] === 0) {
            return $this->objectCache[$num] = null;
        }
        if ($entry['type'] === 1) {
            $value = $this->parseObjectAt($entry['offset'], $num);
        } else {
            $value = $this->objectFromStm($entry['stm'], $entry['index'] ?? 0);
        }

        return $this->objectCache[$num] = $value;
    }

    /** Folgt genau einer indirekten Referenz. */
    public function resolve(mixed $value, int $depth = 0): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        if ($value instanceof PdfRef) {
            $obj = $this->object($value->num);

            return $obj === null ? null : $this->resolve($obj, $depth + 1);
        }

        return $value;
    }

    private function findStartXref(): int
    {
        $pos = strrpos($this->bytes, 'startxref');
        if ($pos === false) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $pos += strlen('startxref');
        $this->skipWhitespace($pos);
        $offset = $this->readInt($pos);
        if ($offset <= 0 || $offset >= strlen($this->bytes)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return $offset;
    }

    /**
     * Sammelt xref-Sektionen newest-first. Hybrid-/XRefStm-Einträge innerhalb einer
     * Generation werden vor der klassischen Tabelle gesammelt und gewinnen damit.
     *
     * @param list<array{entries:array<int,array{type:int,offset:int,gen:int,stm?:int,index?:int}>,trailer:array<string,mixed>}> $sections
     */
    private function collectXrefSections(int $offset, array &$sections, int $depth): void
    {
        if ($depth > self::MAX_DEPTH) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $pos = $offset;
        $this->skipWhitespace($pos);
        if (substr($this->bytes, $pos, 4) === 'xref') {
            $section = $this->parseClassicXref($pos);
        } else {
            $section = $this->parseXrefStreamAt($pos);
        }
        $trailer = $section['trailer'];
        if (array_key_exists('XRefStm', $trailer)) {
            $stmOffset = $this->resolve($trailer['XRefStm']);
            if (is_int($stmOffset) || is_float($stmOffset)) {
                $this->collectXrefSections((int)$stmOffset, $sections, $depth + 1);
            }
        }
        $sections[] = $section;
        if (array_key_exists('Prev', $trailer)) {
            $prev = $this->resolve($trailer['Prev']);
            if ((is_int($prev) || is_float($prev)) && (int)$prev > 0) {
                $this->collectXrefSections((int)$prev, $sections, $depth + 1);
            }
        }
    }

    /** @return array{entries:array<int,array{type:int,offset:int,gen:int,stm?:int,index?:int}>,trailer:array<string,mixed>} */
    private function parseClassicXref(int &$pos): array
    {
        $pos += 4;
        $entries = [];
        while (true) {
            $this->skipWhitespace($pos);
            if (substr($this->bytes, $pos, 7) === 'trailer') {
                break;
            }
            $start = $this->readInt($pos);
            $this->skipWhitespace($pos);
            $count = $this->readInt($pos);
            if ($count < 0 || $count > self::MAX_OBJECTS) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $this->skipWhitespace($pos);
            for ($i = 0; $i < $count; $i++) {
                $line = substr($this->bytes, $pos, 20);
                if (strlen($line) < 18) {
                    throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                }
                $pos += 20;
                $type = trim(substr($line, 17, 1));
                $entry = [
                    'type' => $type === 'n' ? 1 : 0,
                    'offset' => (int)substr($line, 0, 10),
                    'gen' => (int)substr($line, 11, 5),
                ];
                $entries[$start + $i] = $entry;
            }
        }
        $pos += 7;
        $trailer = $this->parseValue($pos, 0);
        if (!is_array($trailer) || array_is_list($trailer)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return ['entries' => $entries, 'trailer' => $trailer];
    }

    /** @return array{entries:array<int,array{type:int,offset:int,gen:int,stm?:int,index?:int}>,trailer:array<string,mixed>} */
    private function parseXrefStreamAt(int $pos): array
    {
        $value = $this->parseObjectAt($pos, -1);
        if (!$value instanceof PdfStream) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $type = $this->resolve($value->dict['Type'] ?? null);
        if (!$type instanceof PdfName || $type->value !== 'XRef') {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $w = $this->resolve($value->dict['W'] ?? null);
        if (!is_array($w) || count($w) !== 3) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $widths = array_map(static fn (mixed $v): int => (int)$v, array_values($w));
        $size = (int)($this->resolve($value->dict['Size'] ?? 0) ?? 0);
        $index = $this->resolve($value->dict['Index'] ?? null);
        $pairs = is_array($index) && !array_is_list($index) ? [] : (is_array($index) ? array_chunk(array_map('intval', $index), 2) : [[0, max($size, 1)]]);
        $data = $this->decodeStream($value);
        $entries = [];
        $dataPos = 0;
        foreach ($pairs as $pair) {
            if (count($pair) !== 2) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            [$start, $count] = $pair;
            for ($i = 0; $i < $count; $i++) {
                $fields = [];
                foreach ($widths as $width) {
                    if ($width === 0) {
                        $fields[] = null;
                        continue;
                    }
                    if ($dataPos + $width > strlen($data)) {
                        throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                    }
                    $fields[] = $this->readBigEndianInt(substr($data, $dataPos, $width));
                    $dataPos += $width;
                }
                $type = $fields[0] ?? 1;
                $entry = ['type' => (int)$type, 'offset' => (int)($fields[1] ?? 0), 'gen' => (int)($fields[2] ?? 0)];
                if ($entry['type'] === 2) {
                    $entry['stm'] = $entry['offset'];
                    $entry['index'] = $entry['gen'];
                    $entry['offset'] = 0;
                    $entry['gen'] = 0;
                }
                $entries[$start + $i] = $entry;
            }
        }

        return ['entries' => $entries, 'trailer' => $value->dict];
    }

    private function parseObjectAt(int $offset, int $expectedNum): mixed
    {
        $pos = $offset;
        $this->skipWhitespace($pos);
        if (preg_match('/\G(\d+)\s+(\d+)\s+obj\b/', $this->bytes, $m, 0, $pos) !== 1) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $num = (int)$m[1];
        if ($expectedNum >= 0 && $num !== $expectedNum) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $pos += strlen($m[0]);
        $value = $this->parseValue($pos, 0);
        $this->skipWhitespace($pos);
        if (substr($this->bytes, $pos, 6) === 'stream') {
            if (!is_array($value) || array_is_list($value)) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $pos += 6;
            if (substr($this->bytes, $pos, 2) === "\r\n") {
                $pos += 2;
            } elseif (substr($this->bytes, $pos, 1) === "\n" || substr($this->bytes, $pos, 1) === "\r") {
                $pos += 1;
            }
            $length = $this->resolve($value['Length'] ?? null);
            if (is_int($length) || is_float($length)) {
                $raw = substr($this->bytes, $pos, (int)$length);
                if (strlen($raw) !== (int)$length) {
                    throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                }
            } else {
                $end = strpos($this->bytes, 'endstream', $pos);
                if ($end === false) {
                    throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                }
                $raw = substr($this->bytes, $pos, $end - $pos);
            }

            return new PdfStream($value, $raw);
        }

        return $value;
    }

    private function objectFromStm(int $stmNum, int $index): mixed
    {
        if (!array_key_exists($stmNum, $this->objStmDecoded)) {
            $stm = $this->object($stmNum);
            if (!$stm instanceof PdfStream) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $type = $this->resolve($stm->dict['Type'] ?? null);
            if (!$type instanceof PdfName || $type->value !== 'ObjStm') {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $this->objStmDecoded[$stmNum] = $this->decodeStream($stm);
        }
        $data = $this->objStmDecoded[$stmNum];
        $stm = $this->object($stmNum);
        $count = (int)($this->resolve($stm->dict['N'] ?? 0) ?? 0);
        $first = (int)($this->resolve($stm->dict['First'] ?? 0) ?? 0);
        $pos = 0;
        $pairs = [];
        for ($i = 0; $i < $count; $i++) {
            $this->skipWhitespaceOn($data, $pos);
            $num = $this->readIntFrom($data, $pos);
            $this->skipWhitespaceOn($data, $pos);
            $off = $this->readIntFrom($data, $pos);
            $pairs[] = [$num, $off];
        }
        if (!array_key_exists($index, $pairs)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $objPos = $first + $pairs[$index][1];
        if ($objPos >= strlen($data)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $value = $this->parseValueOn($data, $objPos, 0);
        if ($value instanceof PdfStream) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return $value;
    }

    private function decodeStream(PdfStream $stream): string
    {
        $filter = $this->resolve($stream->dict['Filter'] ?? null);
        $raw = $stream->raw;
        if ($filter === null) {
            $decoded = $raw;
        } else {
            $names = [];
            if ($filter instanceof PdfName) {
                $names = [$filter->value];
            } elseif (is_array($filter)) {
                foreach ($filter as $f) {
                    $names[] = $f instanceof PdfName ? $f->value : '';
                }
            }
            if ($names !== ['FlateDecode']) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            // PDF-FlateDecode nutzt das zlib-Format (RFC 1950); rohes Deflate (RFC 1951) als Fallback.
            $decoded = @gzuncompress($raw);
            if ($decoded === false) {
                $decoded = @gzinflate($raw);
            }
            if ($decoded === false) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
        }
        $this->decodedBytes += strlen($decoded);
        if ($this->decodedBytes > self::MAX_DECODED_BYTES) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return $decoded;
    }

    // --- Tokenizer ---

    private function parseValue(int &$pos, int $depth): mixed
    {
        return $this->parseValueOn($this->bytes, $pos, $depth);
    }

    private function parseValueOn(string $bytes, int &$pos, int $depth): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $this->skipWhitespaceOn($bytes, $pos);
        if ($pos >= strlen($bytes)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $char = $bytes[$pos];
        if ($char === '<') {
            if (substr($bytes, $pos, 2) === '<<') {
                $pos += 2;
                $dict = [];
                while (true) {
                    $this->skipWhitespaceOn($bytes, $pos);
                    if (substr($bytes, $pos, 2) === '>>') {
                        $pos += 2;
                        break;
                    }
                    $key = $this->parseValueOn($bytes, $pos, $depth + 1);
                    if (!$key instanceof PdfName) {
                        throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                    }
                    $dict[$key->value] = $this->parseValueOn($bytes, $pos, $depth + 1);
                }

                return $dict;
            }
            // Hex-String
            $end = strpos($bytes, '>', $pos + 1);
            if ($end === false) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $hex = preg_replace('/\s+/', '', substr($bytes, $pos + 1, $end - $pos - 1)) ?? '';
            if (strlen($hex) % 2 === 1) {
                $hex .= '0';
            }
            $pos = $end + 1;
            $decoded = @hex2bin($hex);

            return $decoded === false ? '' : $decoded;
        }
        if ($char === '[') {
            $pos += 1;
            $list = [];
            while (true) {
                $this->skipWhitespaceOn($bytes, $pos);
                if ($pos >= strlen($bytes)) {
                    throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
                }
                if ($bytes[$pos] === ']') {
                    $pos += 1;
                    break;
                }
                $list[] = $this->parseValueOn($bytes, $pos, $depth + 1);
            }

            return $list;
        }
        if ($char === '/') {
            return $this->parseNameOn($bytes, $pos);
        }
        if ($char === '(') {
            return $this->parseLiteralStringOn($bytes, $pos);
        }
        if ($char === '+' || $char === '-' || $char === '.' || ($char >= '0' && $char <= '9')) {
            return $this->parseNumberOrRefOn($bytes, $pos);
        }
        $keyword = $this->readKeywordOn($bytes, $pos);
        if ($keyword === 'true') return true;
        if ($keyword === 'false') return false;
        if ($keyword === 'null') return null;
        throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
    }

    private function parseNameOn(string $bytes, int &$pos): PdfName
    {
        $pos += 1;
        $start = $pos;
        while ($pos < strlen($bytes) && !str_contains(" \t\r\n()<>[]{}/%", $bytes[$pos])) {
            $pos += 1;
        }
        $raw = substr($bytes, $start, $pos - $start);
        $name = preg_replace_callback('/#([0-9A-Fa-f]{2})/', static fn (array $m): string => chr((int)hexdec($m[1])), $raw) ?? $raw;

        return new PdfName($name);
    }

    private function parseLiteralStringOn(string $bytes, int &$pos): string
    {
        $pos += 1;
        $out = '';
        $depth = 1;
        while ($pos < strlen($bytes)) {
            $char = $bytes[$pos];
            if ($char === '\\') {
                $next = $bytes[$pos + 1] ?? '';
                if ($next >= '0' && $next <= '7') {
                    $oct = substr($bytes, $pos + 1, 3);
                    $oct = preg_replace('/[^0-7]/', '', $oct) ?? '';
                    $out .= chr((int)octdec($oct));
                    $pos += 1 + strlen($oct);
                    continue;
                }
                $map = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\x0C", '(' => '(', ')' => ')', '\\' => '\\'];
                if (isset($map[$next])) {
                    $out .= $map[$next];
                    $pos += 2;
                    continue;
                }
                if ($next === "\n") {
                    $pos += 2;
                    continue;
                }
                if ($next === "\r") {
                    $pos += 2;
                    if (($bytes[$pos] ?? '') === "\n") $pos += 1;
                    continue;
                }
                $out .= $next;
                $pos += 2;
                continue;
            }
            if ($char === '(') {
                $depth += 1;
                $out .= $char;
                $pos += 1;
                continue;
            }
            if ($char === ')') {
                $depth -= 1;
                if ($depth === 0) {
                    $pos += 1;
                    break;
                }
                $out .= $char;
                $pos += 1;
                continue;
            }
            $out .= $char;
            $pos += 1;
        }

        return $out;
    }

    private function parseNumberOrRefOn(string $bytes, int &$pos): mixed
    {
        $first = $this->readNumberOn($bytes, $pos);
        $save = $pos;
        $this->skipWhitespaceOn($bytes, $pos);
        if ($pos < strlen($bytes) && ($bytes[$pos] === '+' || $bytes[$pos] === '-' || $bytes[$pos] === '.' || ($bytes[$pos] >= '0' && $bytes[$pos] <= '9'))) {
            $second = $this->readNumberOn($bytes, $pos);
            $save2 = $pos;
            $this->skipWhitespaceOn($bytes, $pos);
            if (substr($bytes, $pos, 1) === 'R') {
                $pos += 1;

                return new PdfRef((int)$first, (int)$second);
            }
            $pos = $save2;
        }
        $pos = $save;

        return $first;
    }

    private function readNumberOn(string $bytes, int &$pos): int|float
    {
        $start = $pos;
        while ($pos < strlen($bytes) && str_contains('+-.0123456789', $bytes[$pos])) {
            $pos += 1;
        }
        $token = substr($bytes, $start, $pos - $start);
        if ($token === '' || $token === '+' || $token === '-' || $token === '.') {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }

        return str_contains($token, '.') ? (float)$token : (int)$token;
    }

    private function readInt(int &$pos): int
    {
        return (int)$this->readNumberOn($this->bytes, $pos);
    }

    private function readIntFrom(string $bytes, int &$pos): int
    {
        return (int)$this->readNumberOn($bytes, $pos);
    }

    private function readKeywordOn(string $bytes, int &$pos): string
    {
        $start = $pos;
        while ($pos < strlen($bytes) && ctype_alpha($bytes[$pos])) {
            $pos += 1;
        }

        return substr($bytes, $start, $pos - $start);
    }

    private function skipWhitespace(int &$pos): void
    {
        $this->skipWhitespaceOn($this->bytes, $pos);
    }

    private function skipWhitespaceOn(string $bytes, int &$pos): void
    {
        $length = strlen($bytes);
        while ($pos < $length) {
            $char = $bytes[$pos];
            if ($char === ' ' || $char === "\t" || $char === "\r" || $char === "\n" || $char === "\x0C" || $char === "\0") {
                $pos += 1;
                continue;
            }
            if ($char === '%') {
                // Kommentar bis Zeilenende überspringen
                $pos += strcspn($bytes, "\r\n", $pos);
                continue;
            }
            break;
        }
    }

    private function readBigEndianInt(string $bytes): int
    {
        $value = 0;
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $value = ($value << 8) | ord($bytes[$i]);
        }

        return $value;
    }
}
