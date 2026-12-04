<?php

declare(strict_types=1);

namespace OCA\BrStunden\Pdf;

/** Geöffnetes PDF-Dokument; Seitenbaum inkl. geerbter Attribute. */
final class PdfDocument
{
    /** @var list<PdfPage>|null */
    private ?array $pages = null;

    public function __construct(private readonly PdfParser $parser) {}

    public function bytes(): string
    {
        return $this->parser->bytes();
    }

    /** @return array<string,mixed> */
    public function trailer(): array
    {
        return $this->parser->trailer();
    }

    public function isEncrypted(): bool
    {
        return $this->parser->isEncrypted();
    }

    public function startXref(): int
    {
        return $this->parser->startXref();
    }

    /** Nächste freie Objektnummer. */
    public function size(): int
    {
        return $this->parser->size();
    }

    public function genOf(int $num): int
    {
        return $this->parser->genOf($num);
    }

    public function object(int $num): mixed
    {
        return $this->parser->object($num);
    }

    public function resolve(mixed $value): mixed
    {
        return $this->parser->resolve($value);
    }

    /** @return list<PdfPage> */
    public function pages(): array
    {
        if ($this->pages !== null) {
            return $this->pages;
        }
        $root = $this->resolve($this->trailer()['Root'] ?? null);
        if (!is_array($root) || array_is_list($root)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $pagesNode = $root['Pages'] ?? null;
        if ($pagesNode === null) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $pages = [];
        $visited = [];
        $this->walkPages($pagesNode, [
            'MediaBox' => null,
            'CropBox' => null,
            'Rotate' => 0,
            'Resources' => null,
        ], $pages, $visited, 0);

        return $this->pages = $pages;
    }

    /**
     * @param mixed $nodeRaw Rohwert des Knotens (PdfRef oder Dict)
     * @param array{MediaBox:mixed,CropBox:mixed,Rotate:mixed,Resources:mixed} $inherit
     * @param list<PdfPage> $pages
     * @param array<int,true> $visited
     */
    private function walkPages(mixed $nodeRaw, array $inherit, array &$pages, array &$visited, int $depth): void
    {
        if ($depth > 64) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $node = $this->resolve($nodeRaw);
        if (!is_array($node) || array_is_list($node)) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $key = $nodeRaw instanceof PdfRef ? $nodeRaw->num : spl_object_id($node);
        if (isset($visited[$key])) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $visited[$key] = true;
        foreach (['MediaBox', 'CropBox', 'Rotate', 'Resources'] as $attribute) {
            if (array_key_exists($attribute, $node)) {
                $inherit[$attribute] = $node[$attribute];
            }
        }
        $type = $this->resolve($node['Type'] ?? null);
        $typeName = $type instanceof PdfName ? $type->value : (array_key_exists('Kids', $node) ? 'Pages' : 'Page');
        if ($typeName === 'Pages') {
            $kids = $this->resolve($node['Kids'] ?? []);
            if (!is_array($kids)) {
                throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
            }
            foreach ($kids as $kid) {
                $this->walkPages($kid, $inherit, $pages, $visited, $depth + 1);
            }

            return;
        }
        $mediaBox = $this->resolve($inherit['MediaBox']);
        if (!is_array($mediaBox) || count($mediaBox) !== 4) {
            throw new \InvalidArgumentException('Das PDF-Dokument wird nicht unterstützt oder ist beschädigt.');
        }
        $box = array_map(static fn (mixed $v): float => (float)$v, array_values($mediaBox));
        $rotate = (int)($this->resolve($inherit['Rotate']) ?? 0);
        $num = $nodeRaw instanceof PdfRef ? $nodeRaw->num : 0;
        $gen = $nodeRaw instanceof PdfRef ? $nodeRaw->gen : 0;
        $pages[] = new PdfPage(
            $num,
            $gen,
            $node,
            $box,
            $rotate,
            $inherit['Resources'],
            $node['Contents'] ?? null,
        );
    }
}
