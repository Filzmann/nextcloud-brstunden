<?php

declare(strict_types=1);

namespace OCA\BrStunden\Exception;

use DomainException;

/**
 * Fachlicher Fehlerzustand: Die BR-Mitgliedergruppe ist nicht konfiguriert.
 * Das API liefert zusätzlich den Code BR_GROUPS_NOT_CONFIGURED, damit das
 * Frontend die Meldung mit einem Link zum Adminbereich anreichern kann.
 */
class BrGroupsNotConfiguredException extends DomainException {
    public const CODE = 'BR_GROUPS_NOT_CONFIGURED';
}
