<?php

declare(strict_types=1);

use OCA\BrStunden\Pdf\PdfDocument;
use OCA\BrStunden\Pdf\PdfOverlayRenderer;
use OCA\BrStunden\Pdf\PdfParser;
use OCA\BrStunden\Pdf\PdfRef;
use OCA\BrStunden\Pdf\PdfStream;
use function OCA\BrStunden\Tests\assertSameValue;
use function OCA\BrStunden\Tests\assertThrows;

require_once __DIR__ . '/pdf-fixtures.php';

// --- Parser-Tests ---


$parser = new PdfParser();

$classic = $parser->parse(fixtureClassicSinglePage());
assertSameValue(1, count($classic->pages()), 'Classic fixture must expose exactly one page.');
assertSameValue([0.0, 0.0, 595.28, 841.89], $classic->pages()[0]->mediaBox, 'MediaBox must be read from the page object.');
assertSameValue(0, $classic->pages()[0]->rotate, 'Missing /Rotate must default to 0.');
assertSameValue(false, $classic->isEncrypted(), 'Classic fixture must not be encrypted.');
assertSameValue(true, $classic->object(3)['Type'] instanceof OCA\BrStunden\Pdf\PdfName, 'Objects must be parsed as name values.');
assertSameValue('Page', $classic->object(3)['Type']->value, 'Page object must be retrievable by number.');
assertSameValue(true, $classic->object(4) instanceof PdfStream, 'Content must be retrievable as a stream.');
assertSameValue(true, str_contains($classic->object(4)->raw, '(Originaltext) Tj'), 'Stream raw bytes must be readable via /Length.');

$modern = $parser->parse(fixtureModernPdf());
assertSameValue(1, count($modern->pages()), 'Modern fixture must expose exactly one page.');
assertSameValue('Page', $modern->pages()[0]->dict['Type']->value, 'Page object inside an object stream must be resolved.');
assertSameValue(true, is_array($modern->object(5)) && is_array($modern->object(5)['Font'] ?? null), 'Resources dict inside an object stream must be resolved with its Font category.');
assertSameValue(true, ($modern->object(5)['Font']['F1'] ?? null) instanceof PdfRef, 'Font entries must remain indirect references.');
assertSameValue(true, str_contains($modern->object(4)->raw, 'Modern original'), 'Uncompressed stream must be readable in the modern fixture.');

$twoPages = $parser->parse(fixtureClassicTwoPages());
assertSameValue(2, count($twoPages->pages()), 'Two-page fixture must expose both pages in order.');

$encrypted = $parser->parse(fixtureEncryptedPdf());
assertSameValue(true, $encrypted->isEncrypted(), 'Trailer /Encrypt must be detected.');

// --- Renderer-Tests ---

$renderer = new PdfOverlayRenderer(new PdfParser());
$source = fixtureClassicSinglePage();
$anchors = [
    ['field' => 'br_hours', 'page' => 1, 'x' => 455.0, 'y' => 603.0, 'size' => 12, 'align' => 'right'],
    ['field' => 'member_name', 'page' => 1, 'x' => 155.0, 'y' => 686.0, 'size' => 12, 'align' => 'left'],
];
$values = ['br_hours' => '1,5', 'member_name' => 'Müller (Test)'];
$out = $renderer->render($source, $anchors, $values);

assertSameValue(true, str_starts_with($out, $source), 'Overlay must be an incremental update appended to the original bytes.');
assertSameValue(true, str_contains($out, 'startxref'), 'Overlay output must contain a new startxref.');

$parsedOut = $parser->parse($out);
$pages = $parsedOut->pages();
assertSameValue(1, count($pages), 'Overlay output must still expose exactly one page.');
$contents = $pages[0]->dict['Contents'];
assertSameValue(true, is_array($contents) && count($contents) === 2, 'Page /Contents must become an array of original plus overlay stream.');
assertSameValue(true, $contents[0] instanceof PdfRef && $contents[1] instanceof PdfRef, 'Each /Contents entry must stay an indirect reference.');
$allStreams = implode('', pageStreams($parsedOut, $pages[0]));
assertSameValue(true, str_contains($allStreams, '(Originaltext) Tj'), 'The original page content must remain untouched.');
assertSameValue(true, str_contains($allStreams, '(1,5) Tj'), 'The overlay must contain the formatted hours value.');
assertSameValue(true, str_contains($allStreams, "(M\xFCller \\(Test\\)) Tj"), 'Umlauts must be WinAnsi-encoded and parentheses escaped.');

$resources = $parsedOut->resolve($pages[0]->dict['Resources']);
assertSameValue('Helvetica', $parsedOut->resolve($resources['Font']['F1'])['BaseFont']->value, 'The original font resource must survive the overlay.');
assertSameValue('Helvetica', $parsedOut->resolve($resources['Font']['BrF1'])['BaseFont']->value, 'The overlay font BrF1 must be added to the page resources.');
assertSameValue('Helvetica-Bold', $parsedOut->resolve($resources['Font']['BrF2'])['BaseFont']->value, 'The overlay font BrF2 must be added to the page resources.');

// Rechtsbündige Ausrichtung: x-Koordinate des Textops ist x minus Textbreite.
preg_match('/BT \/BrF1 12 Tf ([0-9.]+) 603.00 Td \(1,5\) Tj ET/', $allStreams, $m);
assertSameValue(true, count($m) === 2, 'The right-aligned hours value must be a single text op at the anchor baseline.');
assertSameValue(true, abs((float)$m[1] - (455.0 - strlen('1,5') * 12 * 0.5)) < 0.01, 'Right alignment must subtract the estimated text width.');

// Regressions-Test: Endet der Original-Stream mit weisser Fuellfarbe (LibreOffice-Export),
// muss der Overlay-Stream einen eigenen Grafikszustand mit explizitem Schwarz oeffnen,
// damit die eingesetzten Werte sichtbar bleiben.
$whiteOut = $renderer->render(fixtureClassicWhiteFillEnding(), $anchors, $values);
$whiteParsed = $parser->parse($whiteOut);
$whiteStreams = pageStreams($whiteParsed, $whiteParsed->pages()[0]);
$overlayStream = (string)end($whiteStreams);
assertSameValue(true, str_starts_with(ltrim($overlayStream), 'q'), 'Overlay stream must open its own graphics state with q.');
assertSameValue(true, str_ends_with(trim($overlayStream), 'Q'), 'Overlay stream must close the graphics state with Q.');
$rgPos = strpos($overlayStream, '0 0 0 rg');
$tjPos = strpos($overlayStream, '(1,5) Tj');
assertSameValue(true, $rgPos !== false && $tjPos !== false && $rgPos < $tjPos, 'Overlay stream must set an explicit black fill before the first text op.');

$styled = $renderer->render($source, [
    ['field' => 'br_hours', 'font' => 'Courier'] + $anchors[0],
    ['field' => 'month_label', 'font' => 'Times-Roman', 'align' => 'center'] + $anchors[0],
    ['field' => 'name', 'font' => 'Helvetica'] + $anchors[0],
], ['br_hours' => '1,5', 'month_label' => 'Wi', 'name' => 'Mü']);
$styledPdf = $parser->parse($styled);
$styledPage = $styledPdf->pages()[0];
$styledFonts = $styledPdf->resolve($styledPage->dict['Resources'])['Font'];
$styledOps = implode('', pageStreams($styledPdf, $styledPage));
foreach ([
    'Courier' => '433.40 603.00 Td (1,5)',
    'Times-Roman' => '447.67 603.00 Td (Wi)',
    'Helvetica' => "438.33 603.00 Td (M\xFC)",
] as $family => $op)
{
    $found = false;
    foreach ($styledFonts as $name => $ref)
    {
        if ($styledPdf->resolve($ref)['BaseFont']->value === $family && str_contains($styledOps, "/$name 12 Tf $op"))
        {
            $found = true;
        }
    }
    assertSameValue(true, $found, "Overlay must select $family and use the font's WinAnsi widths.");
}
assertThrows(static function () use ($renderer, $source, $anchors, $values): void
{
    $renderer->render($source, [['font' => 'Other'] + $anchors[0]], $values);
}, 'Unlisted PDF fonts must be rejected.');

// Indirekte Ressourcen-Objekte müssen als neue Version angehängt werden.
$indirectOut = $renderer->render(fixtureClassicIndirectResources(), [
    ['field' => 'total_hours', 'page' => 1, 'x' => 538.0, 'y' => 226.0, 'size' => 12, 'align' => 'right'],
], ['total_hours' => '2']);
$parsedIndirect = $parser->parse($indirectOut);
$res = $parsedIndirect->resolve($parsedIndirect->pages()[0]->dict['Resources']);
assertSameValue(true, is_array($res) && isset($res['Font']) && isset($res['ExtGState']), 'Indirect resources object must keep existing categories and gain Font.');
$fontDict = $parsedIndirect->resolve($res['Font']);
assertSameValue(true, isset($fontDict['F1']) && isset($fontDict['BrF1']), 'Indirect font dict must keep F1 and gain the overlay fonts.');
assertSameValue('ExtGState', $parsedIndirect->resolve($res['ExtGState']['GS1'])['Type']->value, 'Unrelated resource entries must survive.');
$indirectStreams = implode('', pageStreams($parsedIndirect, $parsedIndirect->pages()[0]));
assertSameValue(true, str_contains($indirectStreams, '(Indirekt) Tj') && str_contains($indirectStreams, '(2) Tj'), 'Indirect-resources fixture must keep original and overlay content.');

// Regressions-Test: Wird zusaetzlich ein Signaturbild angehängt, darf der zweite Merge der
// indirekten Ressourcen-Objekte die bereits eingetragenen Overlay-Fonts nicht verlieren.
$jpeg = file_get_contents(__DIR__ . '/../../img/abrechnung-header.jpg');
$signedOut = $renderer->render(fixtureClassicIndirectResources(), [
    ['field' => 'total_hours', 'page' => 1, 'x' => 538.0, 'y' => 226.0, 'size' => 12, 'align' => 'right'],
], ['total_hours' => '2'], ['data' => $jpeg, 'width' => 1, 'height' => 1, 'page' => 1, 'x' => 64.0, 'y' => 84.0, 'w' => 200.0, 'h' => 50.0]);
$parsedSigned = $parser->parse($signedOut);
$signedRes = $parsedSigned->resolve($parsedSigned->pages()[0]->dict['Resources']);
$signedFonts = $parsedSigned->resolve($signedRes['Font']);
assertSameValue(true, isset($signedFonts['F1']) && isset($signedFonts['BrF1']), 'With a signature image, the indirect font dict must still keep F1 and the overlay fonts.');
assertSameValue(true, isset($signedRes['XObject']), 'The signature XObject must be added to the resources.');
$signedStreams = implode('', pageStreams($parsedSigned, $parsedSigned->pages()[0]));
assertSameValue(true, str_contains($signedStreams, '(2) Tj'), 'Text markers must still be stamped when a signature image is present.');
assertSameValue(true, (bool)preg_match('/\/BrIm1 Do/', $signedStreams), 'The signature image must still be drawn.');

// Zweitseite: nur die angesprochene Seite wird erweitert.
$twoOut = $renderer->render(fixtureClassicTwoPages(), [
    ['field' => 'fobi_hours', 'page' => 2, 'x' => 458.0, 'y' => 429.0, 'size' => 12, 'align' => 'right'],
], ['fobi_hours' => '0,5']);
$parsedTwo = $parser->parse($twoOut);
assertSameValue(2, count($parsedTwo->pages()), 'Two-page overlay output must keep both pages.');
assertSameValue(true, $parsedTwo->pages()[0]->dict['Contents'] instanceof PdfRef, 'Untouched page 1 must keep its single /Contents reference.');
$page2Streams = implode('', pageStreams($parsedTwo, $parsedTwo->pages()[1]));
assertSameValue(true, str_contains($page2Streams, '(Seite zwei) Tj') && str_contains($page2Streams, '(0,5) Tj'), 'Page 2 must gain the overlay without losing its original content.');

// Modernes PDF mit Objektströmen.
$modernOut = $renderer->render(fixtureModernPdf(), [
    ['field' => 'month_label', 'page' => 1, 'x' => 386.0, 'y' => 724.0, 'size' => 12, 'align' => 'left'],
], ['month_label' => 'Juli 2026']);
$parsedModern = $parser->parse($modernOut);
$modernStreams = implode('', pageStreams($parsedModern, $parsedModern->pages()[0]));
assertSameValue(true, str_contains($modernStreams, 'Modern original') && str_contains($modernStreams, '(Juli 2026) Tj'), 'Overlay must work on pages stored inside object streams.');

// Optionaler leerer Wert zeichnet kein Textop.
$skipOut = $renderer->render($source, [
    ['field' => 'member_address', 'page' => 1, 'x' => 155.0, 'y' => 671.0, 'size' => 11, 'align' => 'left'],
], ['member_address' => '']);
$skipParsed = $parser->parse($skipOut);
$skipRaws = pageStreams($skipParsed, $skipParsed->pages()[0]);
$skipStreams = implode('', $skipRaws);
$overlayOnly = count($skipRaws) > 1 ? $skipRaws[1] : '';
assertSameValue(true, str_contains($skipStreams, '(Originaltext) Tj'), 'Original content must remain.');
assertSameValue('', trim($overlayOnly), 'An empty optional value must not produce a text op.');

// --- Negative ---

assertThrows(static function () use ($parser): void {
    $parser->parse('kein pdf');
}, 'Input without %PDF header must be rejected.');

assertThrows(static function () use ($renderer): void {
    $renderer->render(fixtureEncryptedPdf(), [], []);
}, 'Encrypted forms must be rejected.');

assertThrows(static function () use ($renderer): void {
    $renderer->render(fixtureRotatedPdf(), [
        ['field' => 'br_hours', 'page' => 1, 'x' => 100.0, 'y' => 100.0, 'size' => 12, 'align' => 'left'],
    ], ['br_hours' => '1']);
}, 'Rotated pages are unsupported and must be rejected.');

assertThrows(static function () use ($renderer, $source): void {
    $renderer->render($source, [
        ['field' => 'br_hours', 'page' => 5, 'x' => 100.0, 'y' => 100.0, 'size' => 12, 'align' => 'left'],
    ], ['br_hours' => '1']);
}, 'Anchors beyond the page count must be rejected.');

assertThrows(static function () use ($renderer, $source): void {
    $renderer->render($source, [
        ['field' => 'br_hours', 'page' => 1, 'x' => -5.0, 'y' => 100.0, 'size' => 12, 'align' => 'left'],
    ], ['br_hours' => '1']);
}, 'Anchors outside the MediaBox must be rejected.');

assertThrows(static function () use ($renderer, $source): void {
    $renderer->render($source, [
        ['field' => 'br_hours', 'page' => 1, 'x' => 100.0, 'y' => 100.0, 'size' => 3, 'align' => 'left'],
    ], ['br_hours' => '1']);
}, 'Font sizes outside 6..28 must be rejected.');

assertThrows(static function () use ($renderer, $source): void {
    $renderer->render($source, [
        ['field' => 'br_hours', 'page' => 1, 'x' => 100.0, 'y' => 100.0, 'size' => 12, 'align' => 'middle'],
    ], ['br_hours' => '1']);
}, 'Unknown alignment must be rejected.');

assertThrows(static function () use ($renderer): void {
    $renderer->render(fixtureClassicPdf([
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [] /Count 0 >>',
    ], 1), [], []);
}, 'Documents without pages must be rejected.');

echo "PdfOverlayRenderer tests passed\n";
