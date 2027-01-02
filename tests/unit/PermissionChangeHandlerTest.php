<?php

declare(strict_types=1);

namespace OCA\BrStunden\AppInfo { final class Application { public const APP_ID = 'brstunden'; } }

namespace OCP {
    if (!interface_exists(IAppConfig::class)) {
        interface IAppConfig {
            public function getValueString(string $appId, string $key, string $default = ''): string;
            public function setValueString(string $appId, string $key, string $value): void;
        }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager {
            public function groupExists(string $gid): bool;
            public function createGroup(string $gid): void;
        }
    }
}

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\FlzPermissionMatrix\PublicApi\V1 {
    if (!interface_exists(PermissionChangeHandler::class)) {
        interface PermissionChangeHandler {
            public function descriptor(): PermissionChangeHandlerDescriptor;
            public function supports(string $objectType, string $object, string $appId): bool;
            public function grant(string $object, string $appId, string $group): array;
            public function revoke(string $object, string $appId, string $group): array;
        }
    }
    if (!interface_exists(DetailedPermissionChangeHandler::class)) {
        interface DetailedPermissionChangeHandler extends PermissionChangeHandler {
            public function supportsDetailed(string $objectType, string $object, string $permission, string $appId): bool;
            public function grantDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
            public function revokeDetailed(string $objectType, string $object, string $permission, string $appId, string $group): array;
        }
    }
    if (!class_exists(PermissionChangeHandlerDescriptor::class)) {
        final class PermissionChangeHandlerDescriptor {
            public function __construct(private string $appId, private string $displayName, private string $contractVersion, private array $capabilities) {}
            public function appId(): string { return $this->appId; }
            public function contractVersion(): string { return $this->contractVersion; }
            public function capabilities(): array { return $this->capabilities; }
        }
    }
    if (!class_exists(RegisterPermissionChangeHandlersEvent::class)) {
        final class RegisterPermissionChangeHandlersEvent extends \OCP\EventDispatcher\Event {
            public array $registered = [];
            public function register(PermissionChangeHandler $handler): void { $this->registered[$handler->descriptor()->appId()] = $handler; }
            public function handlers(): array { return $this->registered; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';
    require_once __DIR__ . '/helpers.php';

    use OCA\BrStunden\Permission\BrStundenPermissionChangeHandler;
    use OCA\BrStunden\Permission\BrStundenPermissionChangeHandlerListener;
    use OCA\BrStunden\Service\BrGroupsService;
    use OCA\BrStunden\Service\BrRoleGroupFallbackInterface;
    use OCA\BrStunden\Service\CapabilitySettingsService;
    use OCA\FlzPermissionMatrix\PublicApi\V1\RegisterPermissionChangeHandlersEvent;
    use OCP\EventDispatcher\Event;
    use OCP\IAppConfig;
    use OCP\IGroupManager;
    use function OCA\BrStunden\Tests\assertSameValue;

    final class PchAppConfig implements IAppConfig {
        public array $values = [];
        public function getValueString(string $appId, string $key, string $default = ''): string { return $this->values[$appId][$key] ?? $default; }
        public function setValueString(string $appId, string $key, string $value): void { $this->values[$appId][$key] = $value; }
    }
    final class PchGroupManager implements IGroupManager {
        public function groupExists(string $gid): bool { return in_array($gid, ['BR-Mitglieder', 'BR-Vors.', 'BR-Stv.'], true); }
        public function createGroup(string $gid): void {}
    }
    final class PchFallback implements BrRoleGroupFallbackInterface {
        public function snapshot(): array {
            return ['available' => true, 'groups' => [
                BrGroupsService::ROLE_MEMBER => 'BR-Mitglieder',
                BrGroupsService::ROLE_CHAIR => 'BR-Vors.',
                BrGroupsService::ROLE_DEPUTY => 'BR-Stv.',
            ], 'warning' => null];
        }
    }

    $makeHandler = static function () use (&$config): BrStundenPermissionChangeHandler {
        $config = new PchAppConfig();
        $groups = new BrGroupsService($config, new PchGroupManager(), new PchFallback());
        return new BrStundenPermissionChangeHandler(new CapabilitySettingsService($config), $groups);
    };

    // Invariante: Capability-Zeilen (Permission-Key hours.*) sind schreibbar; grant/revoke
    // bildet die Gruppe auf die native Rolle ab und schreibt die permission_roles_*-Liste.
    // Unbekannte Capability-Keys und unbekannte Gruppen werden abgelehnt.

    // 1) Deskriptor + supports
    $handler = $makeHandler();
    $d = $handler->descriptor();
    assertSameValue('brstunden', $d->appId(), 'Handler-App-ID');
    assertSameValue(['right-change'], $d->capabilities(), 'Handler-Fähigkeiten');
    assertSameValue(true, $handler->supports('Stundeneintrag', 'Eigener Monatswert', 'brstunden'), 'eigene App-Zeile unterstützt');
    assertSameValue(false, $handler->supports('Stundeneintrag', 'Eigener Monatswert', 'brtop'), 'fremde App nicht unterstützt');
    assertSameValue(true, $handler->supportsDetailed('Stundeneintrag', 'Eigener Monatswert', 'hours.entry.manage-own', 'brstunden'), 'bekannter Permission-Key unterstützt');
    assertSameValue(false, $handler->supportsDetailed('Stundeneintrag', 'Eigener Monatswert', 'hours.unknown', 'brstunden'), 'unbekannter Permission-Key nicht unterstützt');

    // 2) grant: BR-Vors. auf foreign-payroll fügt chair hinzu (Default ist chair bereits? Default foreign-payroll = chair)
    $result = $handler->grantDetailed('Abrechnung', 'Fremde PDF-Abrechnung', CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN, 'brstunden', 'BR-Mitglieder');
    assertSameValue('["chair"]', $result['before'], 'Vorher: Default chair');
    assertSameValue('["member","chair"]', $result['after'], 'Nachher: member+chair');
    assertSameValue('["member","chair"]', $config->values['brstunden'][CapabilitySettingsService::CONFIG_KEYS[CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN]], 'native Ablage geschrieben');

    // 3) grant derselben Gruppe ist No-Op
    $result = $handler->grantDetailed('Abrechnung', 'Fremde PDF-Abrechnung', CapabilitySettingsService::PAYROLL_EXPORT_FOREIGN, 'brstunden', 'BR-Mitglieder');
    assertSameValue('["member","chair"]', $result['after'], 'erneuter grant ist No-Op');

    // 4) Stellvertretungs-Gruppe wird wie Vorsitz gewertet (deputy → chair)
    $result = $handler->grantDetailed('Stundeneintrag', 'Fremder Monatswert', CapabilitySettingsService::ENTRY_MANAGE_FOREIGN, 'brstunden', 'BR-Stv.');
    assertSameValue('[]', $result['before'], 'Vorher: leer');
    assertSameValue('["chair"]', $result['after'], 'BR-Stv. bildet auf chair ab');

    // 5) revoke entfernt die Rolle wieder
    $result = $handler->revokeDetailed('Stundeneintrag', 'Fremder Monatswert', CapabilitySettingsService::ENTRY_MANAGE_FOREIGN, 'brstunden', 'BR-Vors.');
    assertSameValue('["chair"]', $result['before'], 'Vorher chair');
    assertSameValue('[]', $result['after'], 'Nachher leer');

    // 6) revoke einer nicht zugeordneten Gruppe ist No-Op
    $result = $handler->revokeDetailed('Stundeneintrag', 'Fremder Monatswert', CapabilitySettingsService::ENTRY_MANAGE_FOREIGN, 'brstunden', 'BR-Mitglieder');
    assertSameValue('[]', $result['after'], 'revoke ohne Zuordnung ist No-Op');

    // 7) unbekannte Gruppe wird abgelehnt, nichts geschrieben
    $thrown = false;
    try {
        $handler->grantDetailed('Stundeneintrag', 'Eigener Monatswert', CapabilitySettingsService::ENTRY_MANAGE_OWN, 'brstunden', 'Unbekannt');
    } catch (InvalidArgumentException) {
        $thrown = true;
    }
    assertSameValue(true, $thrown, 'unbekannte Gruppe muss abgelehnt werden');
    assertSameValue(null, $config->values['brstunden'][CapabilitySettingsService::CONFIG_KEYS[CapabilitySettingsService::ENTRY_MANAGE_OWN]] ?? null, 'keine Schreibwirkung bei Ablehnung');

    // 8) Basis-grant ohne Permission-Key ist nicht eindeutig und wird abgelehnt
    $thrown = false;
    try {
        $handler->grant('Eigener Monatswert', 'brstunden', 'BR-Mitglieder');
    } catch (DomainException) {
        $thrown = true;
    }
    assertSameValue(true, $thrown, 'Basis-grant ohne Permission-Key muss abgelehnt werden');

    // 9) Listener registriert den Handler am Event
    $listener = new BrStundenPermissionChangeHandlerListener($makeHandler());
    $event = new RegisterPermissionChangeHandlersEvent();
    $listener->handle($event);
    assertSameValue(true, isset($event->handlers()['brstunden']), 'Listener registriert Handler');
    $listener->handle(new Event());
    assertSameValue(1, count($event->handlers()), 'fremde Events registrieren nicht');

    echo 'PermissionChangeHandlerTest passed' . PHP_EOL;
}
