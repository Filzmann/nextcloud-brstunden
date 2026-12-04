<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/**
 * Überlagert Werte auf ein hochgeladenes PDF-Formular per inkrementellem Update:
 * Die Original-Bytes bleiben unverändert, neue und ersetzte Objekte werden angehängt,
 * die Seite erhält einen zusätzlichen Content-Stream und die neuen Schriften.
 */
final class PdfOverlayRenderer
{
    /** @var list<string> */
    public const ALIGNMENTS = [
        'left',
        'right',
        'center',
    ];
    public const MIN_FONT_SIZE = 6;
    public const MAX_FONT_SIZE = 28;

    public function __construct(private readonly PdfParser $parser) {}

    /**
     * @param list<array{field:string,page:int,x:float,y:float,size:int,align:string}> $anchors
     * @param array<string,string> $values Feldname => anzuzeigender Text; leere Werte werden übersprungen
     */
    public function render(string $pdfBytes, array $anchors, array $values): string
    {
        $doc = $this->parser->parse($pdfBytes);
        if ($doc->isEncrypted()) {
            throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
        }
        $pages = $doc->pages();
        if ($pages === []) {
            throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
        }
        foreach ($pages as $page) {
            if ($page->rotate !== 0) {
                throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
            }
        }

        $byPage = $this->groupAnchors($anchors, $values, $pages);
        if ($byPage === []) {
            return $pdfBytes;
        }

        $fontRegularName = $this->uniqueFontName($byPage, $pages, 'BrF1');
        $fontBoldName = $this->uniqueFontName($byPage, $pages, 'BrF2');
        $nextNum = $doc->size();
        /** @var array<int,array{0:int,1:mixed}> $newObjects num => [gen, wert] */
        $newObjects = [];
        $fontRegularNum = $nextNum++;
        $fontBoldNum = $nextNum++;
        $newObjects[$fontRegularNum] = [0, [
            'Type' => new PdfName('Font'),
            'Subtype' => new PdfName('Type1'),
            'BaseFont' => new PdfName('Helvetica'),
            'Encoding' => new PdfName('WinAnsiEncoding'),
        ]];
        $newObjects[$fontBoldNum] = [0, [
            'Type' => new PdfName('Font'),
            'Subtype' => new PdfName('Type1'),
            'BaseFont' => new PdfName('Helvetica-Bold'),
            'Encoding' => new PdfName('WinAnsiEncoding'),
        ]];

        foreach ($byPage as $pageIndex => $pageAnchors) {
            $page = $pages[$pageIndex - 1];
            $ops = '';
            foreach ($pageAnchors as $anchor) {
                $width = PdfTextOps::textWidth($anchor['value'], $anchor['size'], false);
                $x = match ($anchor['align']) {
                    'right' => $anchor['x'] - $width,
                    'center' => $anchor['x'] - ($width / 2),
                    default => $anchor['x'],
                };
                $ops .= PdfTextOps::textOp($x, $anchor['y'], $anchor['value'], $fontRegularName, $anchor['size']) . "\n";
            }
            $streamNum = $nextNum++;
            $newObjects[$streamNum] = [0, new PdfStream(['Length' => strlen($ops)], $ops)];

            $dict = $page->dict;
            $contents = $page->contents;
            $refs = $contents === null ? [] : ($contents instanceof PdfRef ? [$contents] : $contents);
            if (!is_array($refs)) {
                throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
            }
            $dict['Contents'] = [...array_values($refs), new PdfRef($streamNum, 0)];
            $fontEntries = [
                $fontRegularName => new PdfRef($fontRegularNum, 0),
                $fontBoldName => new PdfRef($fontBoldNum, 0),
            ];
            $dict['Resources'] = $this->mergeResources($doc, $page->resources, $fontEntries, $newObjects);
            $newObjects[$page->num] = [$page->gen, $dict];
        }

        return $this->append($doc, $newObjects);
    }

    /**
     * @param list<array{field:string,page:int,x:float,y:float,size:int,align:string}> $anchors
     * @param array<string,string> $values
     * @param list<PdfPage> $pages
     * @return array<int,list<array{field:string,value:string,page:int,x:float,y:float,size:int,align:string}>> seitenbasiert (1-basiert)
     */
    private function groupAnchors(array $anchors, array $values, array $pages): array
    {
        $byPage = [];
        foreach ($anchors as $anchor) {
            $field = (string)($anchor['field'] ?? '');
            $page = (int)($anchor['page'] ?? 0);
            $x = (float)($anchor['x'] ?? 0);
            $y = (float)($anchor['y'] ?? 0);
            $size = (int)($anchor['size'] ?? 0);
            $align = (string)($anchor['align'] ?? '');
            if ($field === '') {
                throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
            }
            if ($page < 1 || $page > count($pages)) {
                throw new \InvalidArgumentException('Die markierte Seite existiert nicht im Formular.');
            }
            if (!in_array($align, self::ALIGNMENTS, true)) {
                throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
            }
            if ($size < self::MIN_FONT_SIZE || $size > self::MAX_FONT_SIZE) {
                throw new \InvalidArgumentException('Eine Markierung ist unvollständig oder ungültig.');
            }
            $box = $pages[$page - 1];
            if ($x < $box->mediaBox[0] || $x > $box->mediaBox[2] || $y < $box->mediaBox[1] || $y > $box->mediaBox[3]) {
                throw new \InvalidArgumentException('Eine Markierung liegt außerhalb der Formular-Seite.');
            }
            $value = (string)($values[$field] ?? '');
            if ($value === '') {
                continue;
            }
            $byPage[$page][] = [
                'field' => $field,
                'value' => $value,
                'page' => $page,
                'x' => $x,
                'y' => $y,
                'size' => $size,
                'align' => $align,
            ];
        }
        ksort($byPage);

        return $byPage;
    }

    /**
     * @param array<int,list<array{field:string,value:string,page:int,x:float,y:float,size:int,align:string}>> $byPage
     * @param list<PdfPage> $pages
     */
    private function uniqueFontName(array $byPage, array $pages, string $base): string
    {
        $used = [];
        foreach ($byPage as $pageIndex => $_) {
            $resources = $pages[$pageIndex - 1]->resources;
            $resolved = $this->parser->resolve($resources);
            if (is_array($resolved) && !array_is_list($resolved)) {
                $font = $this->parser->resolve($resolved['Font'] ?? null);
                if (is_array($font) && !array_is_list($font)) {
                    foreach (array_keys($font) as $name) {
                        $used[(string)$name] = true;
                    }
                }
            }
        }
        if (!isset($used[$base])) {
            return $base;
        }
        $i = 2;
        while (isset($used[$base . 'x' . $i])) {
            $i += 1;
        }

        return $base . 'x' . $i;
    }

    /**
     * @param array<string,mixed> $fontEntries neue Font-Einträge (Name => PdfRef)
     * @param array<int,array{0:int,1:mixed}> $newObjects wird um ersetzte Ressourcen-/Font-Objekte ergänzt
     */
    private function mergeResources(PdfDocument $doc, mixed $resources, array $fontEntries, array &$newObjects): mixed
    {
        if ($resources === null) {
            return ['Font' => $fontEntries];
        }
        if ($resources instanceof PdfRef) {
            $resNum = $resources->num;
            $resObj = $doc->object($resNum);
            if (!is_array($resObj) || array_is_list($resObj)) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $newRes = $resObj;
            $newRes['Font'] = $this->mergeFontDict($doc, $resObj['Font'] ?? null, $fontEntries, $newObjects);
            $newObjects[$resNum] = [$doc->genOf($resNum), $newRes];

            return new PdfRef($resNum, $resources->gen);
        }
        if (is_array($resources) && !array_is_list($resources)) {
            $newRes = $resources;
            $newRes['Font'] = $this->mergeFontDict($doc, $resources['Font'] ?? null, $fontEntries, $newObjects);

            return $newRes;
        }
        throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
    }

    /** @param array<string,mixed> $fontEntries @param array<int,array{0:int,1:mixed}> $newObjects */
    private function mergeFontDict(PdfDocument $doc, mixed $font, array $fontEntries, array &$newObjects): mixed
    {
        if ($font === null) {
            return $fontEntries;
        }
        if ($font instanceof PdfRef) {
            $num = $font->num;
            $obj = $doc->object($num);
            if (!is_array($obj) || array_is_list($obj)) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            $newObjects[$num] = [$doc->genOf($num), $obj + $fontEntries];

            return new PdfRef($num, $font->gen);
        }
        if (is_array($font) && !array_is_list($font)) {
            return $font + $fontEntries;
        }
        throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
    }

    /** @param array<int,array{0:int,1:mixed}> $newObjects */
    private function append(PdfDocument $doc, array $newObjects): string
    {
        $out = $doc->bytes();
        $offsets = [];
        ksort($newObjects);
        foreach ($newObjects as $num => [$gen, $value]) {
            $offsets[$num] = strlen($out);
            $out .= $num . ' ' . $gen . " obj\n" . PdfWriter::serialize($value) . "\nendobj\n";
        }
        $xrefOffset = strlen($out);
        $nums = array_keys($offsets);
        sort($nums);
        $xref = "xref\n0 1\n0000000000 65535 f \n";
        // Kontiguous Untersektionen bilden
        $runs = [];
        foreach ($nums as $num) {
            if ($runs !== [] && end($runs)[0] + end($runs)[1] === $num) {
                $runs[array_key_last($runs)][1] += 1;
            } else {
                $runs[] = [$num, 1];
            }
        }
        foreach ($runs as [$start, $count]) {
            $xref .= $start . ' ' . $count . "\n";
            for ($i = 0; $i < $count; $i++) {
                $num = $start + $i;
                $xref .= sprintf("%010d %05d n \n", $offsets[$num], $newObjects[$num][0]);
            }
        }
        $trailer = $doc->trailer();
        $newTrailer = [
            'Size' => max($nums) + 1,
            'Root' => $trailer['Root'] ?? null,
            'Prev' => $doc->startXref(),
        ];
        if (array_key_exists('ID', $trailer)) {
            $newTrailer['ID'] = $trailer['ID'];
        }
        if (array_key_exists('Info', $trailer)) {
            $newTrailer['Info'] = $trailer['Info'];
        }
        $out .= $xref . "trailer\n" . PdfWriter::serialize($newTrailer) . "\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

        return $out;
    }
}
