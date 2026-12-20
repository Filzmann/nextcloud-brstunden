<?php

declare(strict_types=1);

/**
 * Liefert den vollstaendigen serverseitigen Template-Quelltext der App in
 * Render-Reihenfolge: index.php, dabei werden die require-Zeilen fuer
 * Partials (rekursiv) durch den jeweiligen Partial-Inhalt ersetzt.
 * Contract-Tests koennen so Marker und deren Reihenfolge unabhaengig davon
 * pruefen, in welchem Partial sie liegen.
 */
function brstunden_template_source(string $appRoot): string
{
    $expand = static function (string $file) use (&$expand): string {
        $source = (string)file_get_contents($file);
        $dir = dirname($file);
        return (string)preg_replace_callback(
            "/require __DIR__ \\. '([^']+\\.php)';/",
            static function (array $m) use (&$expand, $dir): string {
                return $expand($dir . '/' . ltrim($m[1], '/'));
            },
            $source
        );
    };
    return $expand($appRoot . '/templates/index.php');
}
