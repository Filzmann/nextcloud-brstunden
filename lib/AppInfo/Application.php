<?php

declare(strict_types=1);

namespace OCA\BrStunden\AppInfo;

use OCA\BrStunden\Listener\SuiteViewListener;
use OCA\OrgSuite\PublicApi\V1\RegisterSuiteViewProvidersEvent;
use OCA\BrStunden\Listener\DemoContentStateChangedListener;
use OCA\BrStunden\Listener\StandaloneNavigationListener;
use OCA\BrStunden\Privacy\BrStundenPrivacyProviderListener;
use OCA\BrStunden\Privacy\BrStundenProcessingMetadataProviderListener;
use OCA\BrStunden\Permission\BrStundenPermissionChangeHandlerListener;
use OCA\BrStunden\Permission\BrStundenPermissionProviderListener;
use OCA\BrStunden\Permission\BrStundenPermissionSourceInterface;
use OCA\BrStunden\Permission\NextcloudBrStundenPermissionSource;
use OCA\BrStunden\Service\BrRoleGroupFallbackInterface;
use OCA\BrStunden\Service\FlzOrganizationBrRoleFallback;
use OCA\FlzDataProtection\PublicApi\V1\RegisterPersonalDataProvidersEvent;
use OCA\FlzDataProtection\PublicApi\V1\RegisterProcessingMetadataProvidersEvent;
use OCA\BrStunden\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionProvidersEvent;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;

class Application extends App implements IBootstrap {
    public const APP_ID = 'brstunden';

    public function __construct(array $urlParams = []) {
        require_once dirname(__DIR__, 2) . '/vendor/flz-shared/php/vendor/autoload.php';
        parent::__construct(self::APP_ID, $urlParams);
    }

    public function register(IRegistrationContext $context): void {
        $context->registerEventListener(RegisterSuiteViewProvidersEvent::class, SuiteViewListener::class);
        $context->registerCapability(\OCA\BrStunden\Capability\ProductFamilyCapability::class);
        // Optionale Provider-Verträge: Event-Klassen werden nur als String
        // registriert; ohne die jeweilige Kategorie-B-App feuert das Event nie.
        $context->registerEventListener(RegisterPersonalDataProvidersEvent::class, BrStundenPrivacyProviderListener::class);
        $context->registerEventListener(RegisterProcessingMetadataProvidersEvent::class, BrStundenProcessingMetadataProviderListener::class);
        $context->registerEventListener(RegisterPermissionProvidersEvent::class, BrStundenPermissionProviderListener::class);
        $context->registerEventListener(RegisterPermissionChangeHandlersEvent::class, BrStundenPermissionChangeHandlerListener::class);
        $context->registerEventListener(LoadAdditionalEntriesEvent::class, StandaloneNavigationListener::class);
        // Gemeinsamer Demo-Content-Vertrag V1 (DC-01): zentraler Aktiv-/Deaktivierungs-Status wird app-eigen abgebildet.
        $context->registerEventListener(DemoContentStateChangedEvent::class, DemoContentStateChangedListener::class);
        $context->registerServiceAlias(BrStundenPermissionSourceInterface::class, NextcloudBrStundenPermissionSource::class);
        $context->registerServiceAlias(BrRoleGroupFallbackInterface::class, FlzOrganizationBrRoleFallback::class);
    }

    public function boot(IBootContext $context): void {
    }
}
