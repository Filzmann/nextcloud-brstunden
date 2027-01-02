<?php

declare(strict_types=1);

namespace OCA\BrStunden\Permission;

use DomainException;
use InvalidArgumentException;
use OCA\BrStunden\Service\BrGroupsService;
use OCA\BrStunden\Service\CapabilitySettingsService;
use OCA\FlzPermissionMatrix\PublicApi\V1\DetailedPermissionChangeHandler;
use OCA\FlzPermissionMatrix\PublicApi\V1\PermissionChangeHandlerDescriptor;

/**
 * Schreib-Durchreichung für die Berechtigungsmatrix (BPM-RIGHT-CHANGE).
 *
 * Native Ablage: pro Capability (hours.*) die Liste der Berechtigungsrollen
 * (permission_roles_* in AppConfig). grant/revoke bildet die gewählte Gruppe
 * über BrGroupsService auf die Rolle ab (Stellvertretung zählt als Vorsitz)
 * und schreibt ausschließlich diese native Liste. Zeilen anderer Apps und
 * unbekannte Capability-Keys bleiben read-only bzw. werden abgelehnt.
 */
final class BrStundenPermissionChangeHandler implements DetailedPermissionChangeHandler
{
    public function __construct(
        private CapabilitySettingsService $capabilities,
        private BrGroupsService $groups,
    ) {
    }

    public function descriptor(): PermissionChangeHandlerDescriptor
    {
        return new PermissionChangeHandlerDescriptor('brstunden', 'BR-Stunden', '1.0', ['right-change']);
    }

    public function supports(string $objectType, string $object, string $appId): bool
    {
        return $appId === 'brstunden';
    }

    public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool
    {
        return $appId === 'brstunden' && isset(CapabilitySettingsService::CONFIG_KEYS[$permission]);
    }

    public function grant(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function revoke(string $object, string $appId, string $group): array
    {
        throw new DomainException('Ohne Permission-Key ist die Zeile nicht eindeutig; Detailed-Methode verwenden.');
    }

    public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $role = $this->roleForGroup($group);
        $before = $this->capabilities->rolesFor($permission);
        if (!in_array($role, $before, true))
        {
            $this->capabilities->update([$permission => [...$before, $role]]);
        }
        $after = $this->capabilities->rolesFor($permission);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array
    {
        $role = $this->roleForGroup($group);
        $before = $this->capabilities->rolesFor($permission);
        $remaining = array_values(array_filter($before, static fn(string $r): bool => $r !== $role));
        if (count($remaining) !== count($before))
        {
            $this->capabilities->update([$permission => $remaining]);
        }
        $after = $this->capabilities->rolesFor($permission);

        return ['before' => $this->encode($before), 'after' => $this->encode($after)];
    }

    private function roleForGroup(string $group): string
    {
        foreach ([BrGroupsService::ROLE_MEMBER, BrGroupsService::ROLE_CHAIR] as $role)
        {
            if (in_array($group, $this->groups->groupIdsForRole($role), true))
            {
                return $role;
            }
        }
        throw new InvalidArgumentException('Die Gruppe ist keiner BR-Berechtigungsrolle zugeordnet.');
    }

    /** @param list<string> $roles */
    private function encode(array $roles): string
    {
        return (string)json_encode(array_values($roles), JSON_UNESCAPED_UNICODE);
    }
}
