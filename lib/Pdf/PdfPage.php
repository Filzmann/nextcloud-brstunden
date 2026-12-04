<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Eine Seite des Dokuments mit geerbten Attributen. */
final class PdfPage
{
    /**
     * @param array<string,mixed> $dict aufgelöstes Seiten-Dict
     * @param list<float> $mediaBox [x0, y0, x1, y1] in PDF-Punkten
     * @param mixed $resources roher /Resources-Wert (PdfRef oder Dict), geerbt falls an der Seite nicht gesetzt
     * @param mixed $contents roher /Contents-Wert (PdfRef oder Liste von PdfRef)
     */
    public function __construct(
        public readonly int $num,
        public readonly int $gen,
        public readonly array $dict,
        public readonly array $mediaBox,
        public readonly int $rotate,
        public readonly mixed $resources,
        public readonly mixed $contents,
    ) {}

    public function width(): float
    {
        return $this->mediaBox[2] - $this->mediaBox[0];
    }

    public function height(): float
    {
        return $this->mediaBox[3] - $this->mediaBox[1];
    }
}
