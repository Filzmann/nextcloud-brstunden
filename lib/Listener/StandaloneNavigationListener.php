<?php

declare(strict_types=1);

namespace OCA\BrStunden\Listener;

use OCA\BrStunden\Vendor\Filzmann\Shared\SuiteNavigation\StandaloneNavigationListener as SuiteStandaloneNavigationListener;
use OCA\BrStunden\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
use OCP\App\IAppManager;
use OCP\Capabilities\ICapabilitiesManager;
use OCP\IL10N;
use OCP\INavigationManager;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Dünne app-spezifische Hülle um das Kategorie-A-Modul SuiteNavigation aus
 * dem gebündelten flz_shared 0.5.0 (Vendor-Autoloader). Die Consumer-Regel
 * des öffentlichen orgsuite-SuiteMenuCapability-Vertrags (Fallback-Regel
 * Simon 2026-12-01) liegt zentral im Vendor-Modul: eigener Hauptnavigationseintrag
 * nur, wenn orgsuite nicht aktiviert ist, das Suite-Menü deaktiviert ist
 * (menu_enabled === false) oder die eigene App-ID fehlt in menu_apps der
 * eigenen Suite. App-lokal bleiben nur App-ID, Suite und der Eintrag selbst.
 * Navigation erteilt keine Rechte.
 */
final class StandaloneNavigationListener extends SuiteStandaloneNavigationListener {
    public const ORDER = 90;
    private const APP_ID = 'brstunden';
    private const SUITE = 'br';

    public function __construct(
        IUserSession $userSession,
        IAppManager $appManager,
        INavigationManager $navigation,
        ?ICapabilitiesManager $capabilities,
        IURLGenerator $url,
        IL10N $l10n,
    ) {
        parent::__construct(
            $userSession,
            $appManager,
            $navigation,
            new SuiteMenuReader($capabilities ?? new class implements ICapabilitiesManager {
                public function getCapabilities(): array {
                    return [];
                }
            }),
            self::APP_ID,
            self::SUITE,
            static fn (): array => [
                'id' => self::APP_ID,
                'type' => INavigationManager::TYPE_APPS,
                'app' => self::APP_ID,
                'href' => $url->linkToRoute('brstunden.page#index'),
                'icon' => $url->imagePath(self::APP_ID, 'app.svg'),
                'name' => $l10n->t('BR-Stunden'),
                'order' => self::ORDER,
            ],
        );
    }
}
