<?php

declare(strict_types=1);

namespace OCP\App { interface IAppManager {
    public function getAppInstalledVersions(bool $withDependencies = false): array;
    public function getEnabledApps(): array;
} }
namespace OCP {
    final class Server {
        public static mixed $service = null;
        public static function get(string $name): mixed { return self::$service; }
    }
}
namespace Psr\Log {
    interface LoggerInterface {
        public function emergency($message, array $context = []): void;
        public function alert($message, array $context = []): void;
        public function critical($message, array $context = []): void;
        public function error($message, array $context = []): void;
        public function warning($message, array $context = []): void;
        public function notice($message, array $context = []): void;
        public function info($message, array $context = []): void;
        public function debug($message, array $context = []): void;
        public function log($level, $message, array $context = []): void;
    }
}
namespace OCA\FlzOrganization\PublicApi\V1 {
    final class Contract {
        public const VERSION = '1.0';
        public static function supports(string $requestedVersion): bool { return $requestedVersion === self::VERSION; }
    }
    final class OrganizationSnapshot {
        public function __construct(
            private bool $valid,
            private array $identityGroups,
        ) {}
        public function contractVersion(): string { return Contract::VERSION; }
        public function isValid(): bool { return $this->valid; }
        public function definitionVersion(): int { return 5; }
        public function checksum(): string { return str_repeat('a', 64); }
        public function identityGroupId(string $identityKey): ?string { return $this->identityGroups[$identityKey]['groupId'] ?? null; }
    }
    final class OrganizationSnapshotService {
        public function __construct(private ?OrganizationSnapshot $snapshot) {}
        public function snapshot(): OrganizationSnapshot {
            if ($this->snapshot === null) throw new \RuntimeException('provider broken');
            return $this->snapshot;
        }
    }
}

namespace {
    use OCA\BrStunden\Service\BrGroupsService;
    use OCA\BrStunden\Service\FlzOrganizationBrRoleFallback;
    use OCA\FlzOrganization\PublicApi\V1\OrganizationSnapshot;
    use OCP\App\IAppManager;
    use Psr\Log\LoggerInterface;
    use function OCA\BrStunden\Tests\assertSameValue;

    final class FallbackTestApps implements IAppManager {
        public function __construct(private bool $installed, private bool $enabled) {}
        public function getAppInstalledVersions(bool $withDependencies = false): array {
            return $this->installed ? ['flz_organization' => '1.0'] : [];
        }
        public function getEnabledApps(): array {
            return $this->enabled ? ['flz_organization'] : [];
        }
    }
    final class FallbackTestLogger implements LoggerInterface {
        public array $warnings = [];
        public function emergency($message, array $context = []): void {}
        public function alert($message, array $context = []): void {}
        public function critical($message, array $context = []): void {}
        public function error($message, array $context = []): void {}
        public function warning($message, array $context = []): void { $this->warnings[] = $message; }
        public function notice($message, array $context = []): void {}
        public function info($message, array $context = []): void {}
        public function debug($message, array $context = []): void {}
        public function log($level, $message, array $context = []): void {}
    }
    final class TestFallback extends FlzOrganizationBrRoleFallback {
        public function __construct(private bool $available, private mixed $snapshot, FallbackTestLogger $logger) {
            parent::__construct(new FallbackTestApps(true, true), $logger);
        }
        protected function isProviderAvailable(): bool { return $this->available; }
        protected function readProviderSnapshot(): object {
            if ($this->snapshot instanceof \Throwable) throw $this->snapshot;
            return $this->snapshot;
        }
    }

    $orgSnapshot = new OrganizationSnapshot(true, [
        'works_council_member' => ['groupId' => 'Org-Mitglieder', 'label' => 'BR-Mitglieder'],
        'works_council_chair' => ['groupId' => 'Org-Vorsitz', 'label' => 'BR-Vorsitz'],
        'works_council_deputy' => ['groupId' => 'Org-Stellvertretung', 'label' => 'BR-Stellvertretung'],
    ]);

    // 1. Gültiger org-Snapshot: alle drei Rollen-Gruppen werden gemeldet.
    $ok = new TestFallback(true, $orgSnapshot, new FallbackTestLogger());
    $state = $ok->snapshot();
    assertSameValue(true, $state['available'], 'A valid flz_organization V1 snapshot must be available.');
    assertSameValue([
        BrGroupsService::ROLE_MEMBER => 'Org-Mitglieder',
        BrGroupsService::ROLE_CHAIR => 'Org-Vorsitz',
        BrGroupsService::ROLE_DEPUTY => 'Org-Stellvertretung',
    ], $state['groups'], 'The identity groups must map to the semantic BR roles.');

    // 2. Provider nicht aktiv: unavailable, kein Fehler.
    $missing = new TestFallback(false, null, new FallbackTestLogger());
    assertSameValue(false, $missing->snapshot()['available'], 'A missing provider must be a valid standalone state.');
    assertSameValue([], $missing->snapshot()['groups'], 'A missing provider must not expose groups.');

    // 3. Ungültiger org-Snapshot (valid=false): unavailable.
    $invalid = new TestFallback(true, new OrganizationSnapshot(false, []), new FallbackTestLogger());
    assertSameValue(false, $invalid->snapshot()['available'], 'An invalid org snapshot must not provide groups.');

    // 4. Unvollständige Identitätsgruppen: unavailable.
    $partial = new TestFallback(true, new OrganizationSnapshot(true, [
        'works_council_member' => ['groupId' => 'Org-Mitglieder', 'label' => 'BR-Mitglieder'],
    ]), new FallbackTestLogger());
    assertSameValue(false, $partial->snapshot()['available'], 'Incomplete identity groups must not be used.');
    assertSameValue([], $partial->snapshot()['groups'], 'Incomplete identity groups must not leak partial groups.');

    // 5. Provider-Fehler: unavailable + Log-Eintrag, keine privaten Details in der Warnung.
    $logger = new FallbackTestLogger();
    $broken = new TestFallback(true, new \RuntimeException('private detail'), $logger);
    $state = $broken->snapshot();
    assertSameValue(false, $state['available'], 'Provider failures must fail closed.');
    assertSameValue(1, count($logger->warnings), 'Provider failures must be diagnosable in the log.');
    assertSameValue(false, str_contains((string)$state['warning'], 'private detail'), 'Provider details must not leak.');

    echo "FlzOrganizationBrRoleFallback tests passed\n";
}
