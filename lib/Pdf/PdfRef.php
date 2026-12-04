<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Indirekte Objekt-Referenz (num gen R). */
final class PdfRef
{
    public function __construct(public readonly int $num, public readonly int $gen) {}
}
