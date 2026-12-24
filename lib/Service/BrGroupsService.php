<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use DomainException;
use InvalidArgumentException;
use JsonException;
use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Exception\BrGroupsNotConfiguredException;
use OCP\IAppConfig;
use OCP\IGroupManager;
use OCP\IL10N;

/**
 * Unabhängige, app-lokale Quelle der semantischen BR-Rollen mit optionalem
 * org-Fallback. Kanonisch ist die app-lokale Zuordnung der Rollen Mitglied,
 * Vorsitz und Stellvertretung zu vorhandenen Nextcloud-Gruppen (eigene
 * AppConfig, serverseitig validiert). Erst wenn lokal nichts konfiguriert
 * ist, werden die BR-Identitätsgruppen der zentralen Organisationsdefinition
 * (flz_organization, öffentlicher V1-Vertrag) über den Fallback benutzt.
 * Eine vorhandene, aber ungültige lokale Konfiguration sperrt fail-closed
 * ohne stillen Quellenwechsel. BRStunden benennt keine Gruppen um, legt
 * keine an und verändert keine Mitgliedschaften.
 */
class BrGroupsService {
    public const ROLE_MEMBER = 'member';
    public const ROLE_CHAIR = 'chair';
    public const ROLE_DEPUTY = 'deputy';
    public const ROLES = [self::ROLE_MEMBER, self::ROLE_CHAIR, self::ROLE_DEPUTY];
    public const CONFIG_KEY = 'br_role_groups';
    public const SOURCE_LOCAL = 'app-local';
    public const SOURCE_ORG = 'flz_organization';
    private const MAX_GROUP_ID_LENGTH = 64;
    /** @var array{status:string,source:?string,groups:array<string,string>,warning:?string}|null */
    private ?array $resolved = null;

    public function __construct(
        private IAppConfig $config,
        private IGroupManager $groupManager,
        private BrRoleGroupFallbackInterface $fallback,
        private ?IL10N $l10n = null,
    ) {}

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    /** @return array{status:string,source:?string,groups:array<string,string>,warning:?string} */
    public function snapshot(): array {
        if ($this->resolved !== null) return $this->resolved;
        $local = $this->decode($this->config->getValueString(Application::APP_ID, self::CONFIG_KEY, ''));
        if ($local !== null) {
            $warning = $this->validateGroups($local);
            if ($warning !== null) {
                return $this->resolved = ['status' => 'INVALID', 'source' => null, 'groups' => [], 'warning' => $warning];
            }
            return $this->resolved = ['status' => 'VALID', 'source' => self::SOURCE_LOCAL, 'groups' => $local, 'warning' => null];
        }
        $fallback = $this->fallback->snapshot();
        if ($fallback['available'] && $fallback['groups'] !== []) {
            if ($this->validateGroups($fallback['groups']) !== null) {
                return $this->resolved = ['status' => 'INVALID', 'source' => null, 'groups' => [], 'warning' => $this->t('Die aus der Organisationsdefinition (flz_organization V1) übernommenen BR-Rollen-Gruppen sind ungültig oder nicht mehr vorhanden. Der Fachzugriff bleibt gesperrt.')];
            }
            return $this->resolved = ['status' => 'VALID', 'source' => self::SOURCE_ORG, 'groups' => $fallback['groups'], 'warning' => null];
        }
        return $this->resolved = ['status' => 'NOT_CONFIGURED', 'source' => null, 'groups' => [], 'warning' => $this->t('Es sind noch keine BR-Rollen-Gruppen konfiguriert. Der Fachzugriff bleibt bis zur Konfiguration im Adminbereich gesperrt.')];
    }

    public function groupIdForRole(string $role): ?string {
        $snapshot = $this->snapshot();
        return $snapshot['status'] === 'VALID' ? ($snapshot['groups'][$role] ?? null) : null;
    }

    /**
     * Nextcloud-Gruppen, die eine Berechtigungsrolle ausmachen. Die Rechte-
     * unterscheidung kennt nur Mitglied und Vorsitz; die Stellvertretung wird
     * wie der Vorsitz gewertet und gehört deshalb zur Rolle chair.
     *
     * @return list<string>
     */
    public function groupIdsForRole(string $role): array {
        if ($role === self::ROLE_CHAIR) {
            return array_values(array_filter([
                $this->groupIdForRole(self::ROLE_CHAIR),
                $this->groupIdForRole(self::ROLE_DEPUTY),
            ], static fn(?string $groupId): bool => $groupId !== null));
        }
        $groupId = $this->groupIdForRole($role);
        return $groupId === null ? [] : [$groupId];
    }

    /** @return list<string> */
    public function requiredGroups(): array {
        $snapshot = $this->snapshot();
        return $snapshot['status'] === 'VALID' ? array_values($snapshot['groups']) : [];
    }

    public function memberGroupName(): string {
        $groupId = $this->groupIdForRole(self::ROLE_MEMBER);
        if ($groupId === null) throw new BrGroupsNotConfiguredException($this->t('Die BR-Mitgliedergruppe ist nicht konfiguriert.'));
        return $groupId;
    }

    /**
     * Speichert die app-lokale Rollen-zu-Gruppen-Zuordnung. Alle drei Rollen
     * müssen vorhandene, paarweise verschiedene Nextcloud-Gruppen sein.
     *
     * @param array<string,mixed> $groups
     */
    public function configure(array $groups): void {
        $normalized = [];
        foreach (self::ROLES as $role) {
            $raw = $groups[$role] ?? null;
            if (!is_string($raw) || !$this->isValidGroupId($raw)) {
                throw new InvalidArgumentException($this->t('Bitte für jede BR-Rolle eine vorhandene Nextcloud-Gruppe auswählen.'));
            }
            // Neuanlage-Vorschlag "new:<name>": erst beim expliziten Speichern anlegen.
            if (str_starts_with($raw, 'new:')) {
                $name = substr($raw, 4);
                if (!$this->isValidGroupId($name)) {
                    throw new InvalidArgumentException($this->t('Der Neuanlage-Vorschlag für eine BR-Rolle ist kein gültiger Gruppenname.'));
                }
                if (!$this->groupManager->groupExists($name)) {
                    $this->groupManager->createGroup($name);
                }
                $normalized[$role] = $name;
                continue;
            }
            if (!$this->groupManager->groupExists($raw)) {
                throw new InvalidArgumentException($this->t('Bitte für jede BR-Rolle eine vorhandene Nextcloud-Gruppe auswählen.'));
            }
            $normalized[$role] = $raw;
        }
        if (count($groups) !== count(self::ROLES) || count(array_unique($normalized)) !== count($normalized)) {
            throw new InvalidArgumentException($this->t('Die BR-Rollen-Gruppen müssen paarweise verschieden sein.'));
        }
        $this->config->setValueString(Application::APP_ID, self::CONFIG_KEY, json_encode($normalized, JSON_THROW_ON_ERROR));
        $this->resolved = null;
    }

    /** Roh gespeicherte lokale Zuordnung für das Admin-Formular; ungültige Werte bleiben sichtbar. @return array<string,string> */
    public function configuredGroups(): array {
        $decoded = json_decode($this->config->getValueString(Application::APP_ID, self::CONFIG_KEY, ''), true);
        if (!is_array($decoded)) return [];
        $result = [];
        foreach (self::ROLES as $role) {
            if (isset($decoded[$role]) && is_string($decoded[$role])) $result[$role] = $decoded[$role];
        }
        return $result;
    }

    /** @param array<string,string> $groups @return ?string */
    private function validateGroups(array $groups): ?string {
        foreach (self::ROLES as $role) {
            if (!isset($groups[$role]) || !$this->isValidGroupId($groups[$role]) || !$this->groupManager->groupExists($groups[$role])) {
                return $this->t('Die konfigurierten BR-Rollen-Gruppen sind ungültig oder nicht mehr vorhanden. Der Fachzugriff bleibt gesperrt.');
            }
        }
        if (count(array_unique($groups)) !== count($groups)) {
            return $this->t('Die BR-Rollen-Gruppen müssen paarweise verschieden sein. Der Fachzugriff bleibt gesperrt.');
        }
        return null;
    }

    /** @return array<string,string>|null */
    private function decode(string $stored): ?array {
        if (trim($stored) === '') return null;
        try {
            $decoded = json_decode($stored, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        if (!is_array($decoded) || count($decoded) !== count(self::ROLES)) return null;
        $groups = [];
        foreach (self::ROLES as $role) {
            if (!isset($decoded[$role]) || !is_string($decoded[$role])) return null;
            $groups[$role] = $decoded[$role];
        }
        return $groups;
    }

    private function isValidGroupId(string $groupId): bool {
        if ($groupId === '' || trim($groupId) !== $groupId || strlen($groupId) > self::MAX_GROUP_ID_LENGTH) return false;
        return preg_match('/[\x00-\x1F\x7F]/u', $groupId) !== 1;
    }
}
