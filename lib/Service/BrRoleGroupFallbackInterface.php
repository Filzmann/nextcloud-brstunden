<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

/**
 * Optionale externe Quelle für die BR-Rollen-Gruppen. Die app-lokale
 * Konfiguration in BrGroupsService bleibt kanonisch; dieser Fallback wird
 * nur benutzt, wenn lokal nichts konfiguriert ist. Ein fehlender Provider
 * ist ein gültiger Standalone-Zustand.
 */
interface BrRoleGroupFallbackInterface {
    /** @return array{available:bool, groups:array<string,string>, warning:?string} */
    public function snapshot(): array;
}
