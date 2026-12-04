<?php

declare(strict_types=1);

use OCA\BrStunden\Service\BrGroupsService;
use OCA\BrStunden\Service\BrMemberService;

// BR-Stunden legt keine Gruppen an; die app-lokalen Rollen-Gruppen werden
// idempotent aus den konventionellen DDEV-Demogruppen konfiguriert.
$ensureRoleGroups = static function (): BrGroupsService {
    $groups = OCP\Server::get(BrGroupsService::class);
    if ($groups->snapshot()['status'] !== 'VALID') {
        $groups->configure([
            BrGroupsService::ROLE_MEMBER => 'BR-Mitglieder',
            BrGroupsService::ROLE_CHAIR => 'BR-Vorsitz',
            BrGroupsService::ROLE_DEPUTY => 'BR-Stellvertretung',
        ]);
    }
    return $groups;
};

return [
    'providerRegistrations' => [
        'flz_data_protection' => [
            OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent::class,
            OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent::class,
        ],
        'flz_permission_matrix' => [
            OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent::class,
        ],
    ],
    'uiPath' => '/index.php/apps/brstunden/',
    'preGrantUiStatuses' => [200],
    'postGrantUiStatuses' => [200],
    // BR-Stunden grants membership through native groups, without an admin bypass.
    'grantService' => static function (string $uid) use ($ensureRoleGroups): void {
        $groups = $ensureRoleGroups();
        $group = OCP\Server::get(OCP\IGroupManager::class)->get($groups->memberGroupName());
        $user = OCP\Server::get(OCP\IUserManager::class)->get($uid);
        if ($group === null || $user === null) {
            throw new RuntimeException('Compatibility membership prerequisites are missing.');
        }
        $group->addUser($user);
    },
    'permissionProbe' => static function (string $uid) use ($ensureRoleGroups): bool {
        $ensureRoleGroups();
        try {
            OCP\Server::get(BrMemberService::class)->assertCurrentUserIsMember();
            return true;
        } catch (DomainException) {
            return false;
        }
    },
    'apiSmokes' => [
        ['/index.php/apps/brstunden/api/state', [200]],
    ],
];
