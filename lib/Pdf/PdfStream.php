<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** PDF-Stream: Dictionary plus rohe, noch nicht dekodierte Stream-Bytes. */
final class PdfStream
{
    /** @param array<string,mixed> $dict */
    public function __construct(public readonly array $dict, public readonly string $raw) {}
}
