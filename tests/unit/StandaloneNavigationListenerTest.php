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
        public const TYPE_APPS = 'apps';
        public function add(callable $entry): void;
    }
}
namespace OCP\App { interface IAppManager { public function isEnabledForUser(string $appId, \OCP\IUser $user): bool; } }
namespace OCP\EventDispatcher {
    class Event {}
    interface IEventListener { public function handle(Event $event): void; }
}
namespace OCP\Navigation\Events { class LoadAdditionalEntriesEvent extends \OCP\EventDispatcher\Event {} }

namespace {
    use OCA\BrStunden\Listener\StandaloneNavigationListener;
    use OCA\BrStunden\Service\SuiteMenuGateway;
    use OCP\App\IAppManager;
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
    final class NavTestNavigation implements INavigationManager {
        public array $entries = [];
        public function add(callable $entry): void { $this->entries[] = $entry(); }
    }
    final class NavTestUrl implements IURLGenerator {
        public function linkToRoute(string $route, array $params = []): string { return '/index.php/apps/brstunden/'; }
        public function imagePath(string $app, string $file): string { return "/apps/{$app}/img/{$file}"; }
    }
    final class NavTestL10n implements IL10N { public function t(string $text, array $parameters = []): string { return $text; } }
    final class NavTestSuiteMenu extends SuiteMenuGateway {
        public function __construct(public ?array $menu) {}
        public function suiteMenu(): ?array { return $this->menu; }
    }

    $run = static function (?IUser $user, bool $orgsuiteEnabled, ?array $menu) use (&$entries): array {
        $navigation = new NavTestNavigation();
        $listener = new StandaloneNavigationListener(
            new NavTestSession($user),
            new NavTestApps($orgsuiteEnabled),
            $navigation,
            new NavTestUrl(),
            new NavTestL10n(),
            new NavTestSuiteMenu($menu),
        );
        $listener->handle(new LoadAdditionalEntriesEvent());
        return $navigation->entries;
    };

    $user = new NavTestUser();

    assertSameValue([], $run(null, false, null), 'Ohne angemeldeten Benutzer darf kein Menüeintrag erscheinen.');
    assertSameValue([], $run($user, true, null), 'OrgSuite aktiv ohne Capability-Vertrag: OrgSuite übernimmt die Navigation, kein eigener Eintrag.');
    assertSameValue([], $run($user, true, ['menu_enabled' => true, 'menu_apps_br' => ['brstunden', 'brsprechstundenbuch']]), 'OrgSuite-Menü mit eigener App in menu_apps: kein eigener Eintrag.');
    assertSameValue([], $run($user, true, ['menu_enabled' => true, 'menu_apps_br' => null]), 'OrgSuite-Menü ohne menu_apps-Liste: kein eigener Eintrag.');

    $standalone = $run($user, false, null);
    assertSameValue(1, count($standalone), 'Ohne OrgSuite muss genau ein eigener Menüeintrag registriert werden.');
    assertSameValue('brstunden', $standalone[0]['id'] ?? null, 'Der Menüeintrag muss die eigene App-ID verwenden.');
    assertSameValue('brstunden', $standalone[0]['app'] ?? null, 'Der Menüeintrag muss den App-Typ apps verwenden.');
    assertSameValue('BR-Stunden', $standalone[0]['name'] ?? null, 'Der Menüeintrag muss den lokalisierten Namen tragen.');

    $menuDisabled = $run($user, true, ['menu_enabled' => false, 'menu_apps_br' => null]);
    assertSameValue(1, count($menuDisabled), 'Deaktiviertes Suite-Menü muss den eigenen Eintrag freigeben.');

    $appMissing = $run($user, true, ['menu_enabled' => true, 'menu_apps_br' => ['brsprechstundenbuch']]);
    assertSameValue(1, count($appMissing), 'Fehlt die eigene App in menu_apps, darf die App nicht stillschweigend verschwinden.');

    // Fremde Events dürfen ignoriert werden.
    $navigation = new NavTestNavigation();
    $listener = new StandaloneNavigationListener(new NavTestSession($user), new NavTestApps(false), $navigation, new NavTestUrl(), new NavTestL10n(), new NavTestSuiteMenu(null));
    $listener->handle(new Event());
    assertSameValue([], $navigation->entries, 'Fremde Events dürfen keinen Menüeintrag auslösen.');

    // SuiteMenuGateway::normalizeCapabilities
    assertSameValue(['menu_enabled' => true, 'menu_apps_br' => ['brstunden']], SuiteMenuGateway::normalizeCapabilities(['orgsuite' => ['menu_enabled' => true, 'menu_apps' => ['br' => ['brstunden', 5]]]]), 'menu_apps.br muss auf Strings gefiltert werden.');
    assertSameValue(['menu_enabled' => false, 'menu_apps_br' => null], SuiteMenuGateway::normalizeCapabilities(['orgsuite' => ['menu_enabled' => false]]), 'Fehlende menu_apps-Liste ist ein gültiger Zustand.');
    assertSameValue(null, SuiteMenuGateway::normalizeCapabilities(['orgsuite' => ['menu_apps' => []]]), 'Ohne menu_enabled ist die Capability ungültig.');
    assertSameValue(null, SuiteMenuGateway::normalizeCapabilities([]), 'Fehlender orgsuite-Schlüssel ist ungültig.');

    echo "StandaloneNavigationListener tests passed\n";
}
