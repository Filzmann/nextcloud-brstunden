<?php

declare(strict_types=1);

namespace OCP {
    interface IUser { public function getUID(); }
    interface IUserSession { public function getUser(); }
    interface IURLGenerator {
        public function linkToRoute(string $route, array $params = []): string;
        public function imagePath(string $app, string $file): string;
    }
    interface IL10N { public function t(string $text, array $parameters = []): string; }
    interface INavigationManager {
        public const TYPE_APPS = 'link';
        public function add(callable $entry): void;
    }
}
namespace OCP\App { interface IAppManager { public function isEnabledForUser(string $appId, \OCP\IUser $user): bool; } }
namespace OC { class CapabilitiesManager { public function getCapabilities(bool $public = false, bool $initialState = false): array { return []; } } }
namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCP\Navigation\Events { class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {} }

namespace {
    use OCA\BrStunden\Listener\StandaloneNavigationListener;
    use OCA\BrStunden\Vendor\Filzmann\Shared\SuiteNavigation\SuiteMenuReader;
    use OCP\App\IAppManager;
    use OC\CapabilitiesManager;
    use OCP\EventDispatcher\Event;
    use OCP\IL10N;
    use OCP\INavigationManager;
    use OCP\IURLGenerator;
    use OCP\IUser;
    use OCP\IUserSession;
    use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
    use function OCA\BrStunden\Tests\assertSameValue;

    final class NavTestUser implements IUser { public function getUID(): string { return 'admin'; } }
    final class NavTestSession implements IUserSession {
        public function __construct(public ?IUser $user) {}
        public function getUser(): ?IUser { return $this->user; }
    }
    final class NavTestApps implements IAppManager {
        public function __construct(public bool $orgsuiteEnabled) {}
        public function isEnabledForUser(string $appId, IUser $user): bool { return $appId === 'orgsuite' && $this->orgsuiteEnabled; }
    }
    final class NavTestCapabilities extends CapabilitiesManager {
        public function __construct(public array $capabilities, public bool $throws = false) {}
        public function getCapabilities(bool $public = false, bool $initialState = false): array {
            if ($this->throws) { throw new RuntimeException('capabilities broken'); }
            return $this->capabilities;
        }
    }
    final class NavTestNavigation implements \OCP\INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry(); }
    }
    final class NavTestUrl implements IURLGenerator {
        public function linkToRoute(string $route, array $params = []): string { return '/route/' . $route; }
        public function imagePath(string $app, string $file): string { return "/apps/{$app}/img/{$file}"; }
    }
    final class NavTestL10n implements IL10N { public function t(string $text, array $parameters = []): string { return $text; } }

    $expectedEntry = [
        'id' => 'brstunden',
        'type' => INavigationManager::TYPE_APPS,
        'app' => 'brstunden',
        'href' => '/route/brstunden.page.index',
        'icon' => '/apps/brstunden/img/app.svg',
        'name' => 'BR-Stunden',
        'order' => 90,
    ];

    $run = static function (?IUser $user, bool $orgsuiteEnabled, ?CapabilitiesManager $capabilities) use (&$expectedEntry): array {
        $navigation = new NavTestNavigation();
        $listener = new StandaloneNavigationListener(
            new NavTestSession($user),
            new NavTestApps($orgsuiteEnabled),
            $navigation,
            $capabilities,
            new NavTestUrl(),
            new NavTestL10n(),
        );
        $listener->handle(new LoadAdditionalEntriesEvent());
        return $navigation->entries;
    };

    $user = new NavTestUser();
    $caps = static fn (array $capabilities, bool $throws = false): CapabilitiesManager => new NavTestCapabilities($capabilities, $throws);

    assertSameValue([], $run(null, false, $caps([])), 'Ohne angemeldeten Benutzer darf kein Menüeintrag erscheinen.');
    assertSameValue([], $run($user, true, $caps([])), 'OrgSuite aktiv ohne Capability-Vertrag: OrgSuite übernimmt die Navigation, kein eigener Eintrag.');
    assertSameValue([], $run($user, true, $caps([], throws: true)), 'Fehlerhafte Capability: OrgSuite übernimmt die Navigation, kein eigener Eintrag.');
    assertSameValue([], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brstunden', 'brsprechstundenbuch']]]])), 'OrgSuite-Menü mit eigener App in menu_apps.br: kein eigener Eintrag.');
    assertSameValue([], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brstunden'], 'flz' => []]]])), 'OrgSuite-Menü mit eigener App in menu_apps.br (mit flz-Suite): kein eigener Eintrag.');
    assertSameValue([], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => true]])), 'OrgSuite-Menü ohne menu_apps-Liste: kein eigener Eintrag (Altvertrag).');
    assertSameValue([], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['flz' => ['flzurlaub']]]])), 'menu_apps ohne br-Schlüssel: menu_apps der eigenen Suite fehlt, kein eigener Eintrag.');
    assertSameValue([], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => 'yes', 'menu_apps' => ['br' => []]]])), 'menu_enabled nicht bool ist ungültig: kein eigener Eintrag.');
    assertSameValue([], $run($user, true, null), 'Null-CapabilitiesManager (defensiv) mit aktivem OrgSuite: kein eigener Eintrag.');

    // Regression: NC registriert App-Routen als "app.controller.method" (Punkte, lowercase).
    // linkToRoute mit "#" wirft RouteNotFoundException und liefert '' — der Menülink wäre klick-tot.
    assertSameValue(false, str_contains($expectedEntry['href'], '#'), 'Der href-Routenname darf kein "#" enthalten (sonst leerer href in NC 33–35).');
    assertSameValue([$expectedEntry], $run($user, false, $caps([])), 'Ohne OrgSuite muss genau der eigene Menüeintrag registriert werden.');
    assertSameValue([$expectedEntry], $run($user, false, null), 'Ohne OrgSuite muss der Eintrag auch ohne CapabilitiesManager erscheinen.');
    assertSameValue([$expectedEntry], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => false, 'menu_apps' => ['br' => ['brstunden']]]])), 'Deaktiviertes Suite-Menü muss den eigenen Eintrag freigeben.');
    assertSameValue([$expectedEntry], $run($user, true, $caps(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brsprechstundenbuch']]]])), 'Fehlt die eigene App in menu_apps.br, darf die App nicht stillschweigend verschwinden.');

    // Fremde Events dürfen ignoriert werden.
    $navigation = new NavTestNavigation();
    $listener = new StandaloneNavigationListener(new NavTestSession($user), new NavTestApps(false), $navigation, $caps([]), new NavTestUrl(), new NavTestL10n());
    $listener->handle(new Event());
    assertSameValue([], $navigation->entries, 'Fremde Events dürfen keinen Menüeintrag auslösen.');

    // Vendor SuiteMenuReader: Normalisierung des öffentlichen orgsuite-Capability-Vertrags.
    $reader = static fn (array $capabilities, bool $throws = false): SuiteMenuReader => new SuiteMenuReader(new NavTestCapabilities($capabilities, $throws));
    assertSameValue(['menu_enabled' => true, 'menu_apps' => ['brstunden']], $reader(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brstunden', 5]]]])->read('br'), 'menu_apps.br muss auf Strings gefiltert werden.');
    assertSameValue(['menu_enabled' => true, 'menu_apps' => []], $reader(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brstunden'], 'flz' => []]]])->read('flz'), 'Die andere Suite muss separat gelesen werden.');
    assertSameValue(['menu_enabled' => false, 'menu_apps' => null], $reader(['orgsuite' => ['menu_enabled' => false]])->read('br'), 'Fehlende menu_apps-Liste ist ein gültiger Zustand.');
    assertSameValue(null, $reader(['orgsuite' => ['menu_apps' => []]])->read('br'), 'Ohne menu_enabled ist die Capability ungültig.');
    assertSameValue(null, $reader([])->read('br'), 'Fehlender orgsuite-Schlüssel ist ungültig.');
    assertSameValue(null, $reader([], throws: true)->read('br'), 'Fehler beim Lesen der Capabilities liefert null.');

    echo "StandaloneNavigationListener tests passed\n";
}
