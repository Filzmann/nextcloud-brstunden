<?php

declare(strict_types=1);

use OCA\BrStunden\Pdf\PdfDocument;
use OCA\BrStunden\Pdf\PdfRef;
use OCA\BrStunden\Pdf\PdfStream;

// Synthetische PDF-Fixtures für Unit-Tests (neutrale Beispieldaten, keine echten Formulare).
// Eingebunden von tests/unit/PdfOverlayRendererTest.php und tests/unit/CustomFormTemplateTest.php.

// --- Synthetische Fixtures (neutrale Beispieldaten, keine echten Formulare) ---

/** Klassisches xref-PDF: $objects num => Objektkörper ohne "num 0 obj"/"endobj". */
function fixtureClassicPdf(array $objects, int $rootNum, array $trailerExtra = []): string
{
    ksort($objects);
    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [];
    foreach ($objects as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $max = max(array_keys($objects));
    $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= $max; $i++) {
        if (isset($offsets[$i])) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        } else {
            $pdf .= "0000000000 65535 f \n";
        }
    }
    $trailer = array_merge(['/Type' => null], $trailerExtra);
    unset($trailer['/Type']);
    $trailerPairs = '/Size ' . ($max + 1) . ' /Root ' . $rootNum . " 0 R";
    foreach ($trailerExtra as $key => $value) {
        $trailerPairs .= ' ' . $key . ' ' . $value;
    }
    $pdf .= "trailer\n<< " . $trailerPairs . " >>\nstartxref\n" . $xref . "\n%%EOF\n";

    return $pdf;
}

function fixtureStreamObject(string $raw, array $dictExtra = []): string
{
    $pairs = '/Length ' . strlen($raw);
    foreach ($dictExtra as $key => $value) {
        $pairs .= ' ' . $key . ' ' . $value;
    }

    return "<< " . $pairs . " >>\nstream\n" . $raw . "\nendstream";
}

/** Einstiegsseite mit direkt eingebetteten Ressourcen und indirektem Font. */
function fixtureClassicSinglePage(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Originaltext) Tj ET'),
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    ], 1);
}

/** Formular, dessen Inhaltsstream mit weisser Fuellfarbe endet (z.B. LibreOffice-Export). */
function fixtureClassicWhiteFillEnding(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Originaltext) Tj ET 1 1 1 rg 100 100 200 20 re f'),
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
    ], 1);
}

/** Zweites Formular mit indirekten Ressourcen- und Font-Objekten. */
function fixtureClassicIndirectResources(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources 6 0 R /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Indirekt) Tj ET'),
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        6 => '<< /Font 7 0 R /ExtGState << /GS1 << /Type /ExtGState >> >> >>',
        7 => '<< /F1 5 0 R >>',
    ], 1);
}

/** Zweiseitiges Formular. */
function fixtureClassicTwoPages(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R 8 0 R] /Count 2 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Seite eins) Tj ET'),
        5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        8 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Rotate 0 /Resources << /Font << /F1 5 0 R >> >> /Contents 9 0 R >>',
        9 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Seite zwei) Tj ET'),
    ], 1);
}

/** Modernes PDF mit xref-Stream und Objektstrom (Seite und Ressourcen komprimiert). */
function fixtureModernPdf(): string
{
    $page3 = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources 5 0 R /Contents 4 0 R >>';
    $res5 = '<< /Font << /F1 8 0 R >> >>';
    $bodies = [3 => $page3, 5 => $res5];
    $headerParts = [];
    $body = '';
    $offsets = [];
    foreach ($bodies as $num => $text) {
        $headerParts[] = $num . ' ' . strlen($body);
        $offsets[$num] = strlen($body);
        $body .= $text . ' ';
    }
    $header = implode(' ', $headerParts);
    $first = strlen($header) + 1;
    $stmRaw = $header . ' ' . $body;
    $stm = gzcompress($stmRaw);

    $pdf = "%PDF-1.5\n%\xE2\xE3\xCF\xD3\n";
    $offsetsAll = [];
    $add = static function (int $num, string $bodyText) use (&$pdf, &$offsetsAll): void {
        $offsetsAll[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $bodyText . "\nendobj\n";
    };
    $add(1, '<< /Type /Catalog /Pages 2 0 R >>');
    $add(2, '<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
    $add(4, fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Modern original) Tj ET'));
    $add(6, "<< /Type /ObjStm /N 2 /First " . $first . " /Length " . strlen($stm) . " /Filter /FlateDecode >>\nstream\n" . $stm . "\nendstream");
    $add(8, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>');

    // xref-Stream als Objekt 7; die eigene Offset-Feldbreite ist mit /W [1 4 2] konstant.
    $size = 9;
    $entry = static function (int $type, int $a, int $b): string {
        return chr($type) . pack('N', $a) . pack('n', $b);
    };
    $xrefOffset = strlen($pdf);
    $entries = $entry(0, 0, 65535);
    $entries .= $entry(1, $offsetsAll[1], 0);
    $entries .= $entry(1, $offsetsAll[2], 0);
    $entries .= $entry(2, 6, 0); // Objekt 3 im ObjStm 6, Index 0
    $entries .= $entry(1, $offsetsAll[4], 0);
    $entries .= $entry(2, 6, 1); // Objekt 5 im ObjStm 6, Index 1
    $entries .= $entry(1, $offsetsAll[6], 0);
    $entries .= $entry(1, $xrefOffset, 0); // Objekt 7 (dieser xref-Stream)
    $entries .= $entry(1, $offsetsAll[8], 0);
    $compressed = gzcompress($entries);
    $pdf .= "7 0 obj\n<< /Type /XRef /Size " . $size . " /Root 1 0 R /W [1 4 2] /Length " . strlen($compressed) . " /Filter /FlateDecode >>\nstream\n" . $compressed . "\nendstream\nendobj\n";
    $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

    return $pdf;
}

/** Seite mit Drehung. */
function fixtureRotatedPdf(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Rotate 90 /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Gedreht) Tj ET'),
    ], 1);
}

/** Als verschlüsselt markiertes PDF. */
function fixtureEncryptedPdf(): string
{
    return fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents 4 0 R >>',
        4 => fixtureStreamObject('BT /F1 12 Tf 72 780 Td (Geheim) Tj ET'),
        8 => '<< /Filter /Standard /V 1 >>',
    ], 1, ['/Encrypt' => '8 0 R']);
}

/** @return list<string> rohe Content-Streams einer Seite (je /Contents-Eintrag). */
function pageStreams(PdfDocument $doc, \OCA\BrStunden\Pdf\PdfPage $page): array
{
    $contents = $page->dict['Contents'] ?? null;
    $refs = $contents instanceof PdfRef ? [$contents] : (is_array($contents) ? array_values($contents) : []);
    $raws = [];
    foreach ($refs as $ref) {
        if (!$ref instanceof PdfRef) continue;
        $stream = $doc->object($ref->num);
        $raws[] = $stream instanceof PdfStream ? $stream->raw : '';
    }
    return $raws;
}


