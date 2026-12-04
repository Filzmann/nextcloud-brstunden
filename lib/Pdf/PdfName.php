<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** PDF-Name (ohne führendes Slash), z. B. /Type. */
final class PdfName
{
    public function __construct(public readonly string $value) {}
}
