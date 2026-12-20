<?php

declare(strict_types=1);

namespace OCP\AppFramework {
    if (!class_exists(Controller::class)) {
        class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} }
    }
    if (!class_exists(Http::class)) {
        final class Http {
            public const STATUS_BAD_REQUEST = 400;
            public const STATUS_FORBIDDEN = 403;
            public const STATUS_INTERNAL_SERVER_ERROR = 500;
        }
    }
}

namespace OCP\AppFramework\Http {
    if (!class_exists(JSONResponse::class)) {
        final class JSONResponse {
            public function __construct(public array $data = [], public int $status = 200) {}
            public function getData(): array { return $this->data; }
            public function getStatus(): int { return $this->status; }
        }
    }
}

namespace OCP {
    if (!interface_exists(IRequest::class)) {
        interface IRequest {}
    }
    if (!interface_exists(IUserSession::class)) {
        interface IUserSession { public function getUser(); }
    }
    if (!interface_exists(IGroupManager::class)) {
        interface IGroupManager { public function isAdmin($uid); }
    }
    if (!interface_exists(IL10N::class)) {
        interface IL10N { public function t(string $text, array $params = []): string; }
    }
}

namespace Psr\Log {
    if (!interface_exists(LoggerInterface::class)) {
        interface LoggerInterface { public function error(string|\Stringable $message, array $context = []): void; }
    }
}

namespace OCA\BrStunden\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application { public const APP_ID = 'brstunden'; }
    }
}

namespace OCA\BrStunden\Service {
    if (!class_exists(BrStundenDemoPackService::class, false)) {
        class BrStundenDemoPackService {
            public int $installCalls = 0;
            public int $cleanupCalls = 0;
            public bool $throwOnInstall = false;
            public bool $throwOnCleanup = false;
            public function install(): array {
                $this->installCalls++;
                if ($this->throwOnInstall) {
                    throw new \RuntimeException('SQL password=synthetic-secret');
                }
                return ['entries' => 24, 'demoUsers' => ['flz-demo-brstunden-mitglied-1']];
            }
            public function cleanup(): array {
                $this->cleanupCalls++;
                if ($this->throwOnCleanup) {
                    throw new \RuntimeException('SQL password=synthetic-secret');
                }
                return ['deletedUsers' => 2, 'deletedEntries' => 24];
            }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\BrStunden\Controller\DemoAdminController;
    use OCA\BrStunden\Service\BrStundenDemoPackService;
    use OCP\IGroupManager;
    use OCP\IRequest;
    use OCP\IUserSession;
    use Psr\Log\LoggerInterface;

    $request = new class implements IRequest {};
    $session = new class implements IUserSession {
        public function getUser(): object {
            return new class {
                public function getUID(): string { return 'admin-test'; }
            };
        }
    };
    $groups = new class implements IGroupManager {
        public bool $admin = true;
        public function isAdmin($uid): bool { return $this->admin && $uid === 'admin-test'; }
    };
    $logger = new class implements LoggerInterface {
        public array $errors = [];
        public function error(string|\Stringable $message, array $context = []): void {
            $this->errors[] = compact('message', 'context');
        }
    };
    $demoPack = new BrStundenDemoPackService();
    $controller = new DemoAdminController($request, $session, $groups, $demoPack, $logger);

    // 400: unbestätigt, keine Mutation.
    $unconfirmed = $controller->install(false);
    if ($unconfirmed->getStatus() !== 400 || $demoPack->installCalls !== 0) {
        throw new RuntimeException('Eine unbestätigte Demo-Installation muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }
    $unconfirmedCleanup = $controller->cleanup(false);
    if ($unconfirmedCleanup->getStatus() !== 400 || $demoPack->cleanupCalls !== 0) {
        throw new RuntimeException('Ein unbestätigtes Demo-Cleanup muss ohne Mutation mit HTTP 400 abgewiesen werden.');
    }

    // 200: bestätigt, genau eine Ausführung.
    $confirmed = $controller->install(true);
    if ($confirmed->getStatus() !== 200 || $demoPack->installCalls !== 1 || ($confirmed->getData()['result']['demoUsers'] ?? []) === []) {
        throw new RuntimeException('Eine bestätigte Admin-Installation muss den Demo-Pack genau einmal ausführen.');
    }
    $confirmedCleanup = $controller->cleanup(true);
    if ($confirmedCleanup->getStatus() !== 200 || $demoPack->cleanupCalls !== 1) {
        throw new RuntimeException('Ein bestätigtes Admin-Cleanup muss den Demo-Pack genau einmal ausführen.');
    }

    // Manipulierte Bestätigungswerte dürfen nicht als true gelten.
    foreach (['true', '1', 1, null, 'yes'] as $manipulatedConfirmation) {
        $manipulated = $controller->install($manipulatedConfirmation);
        if ($manipulated->getStatus() !== 400 || $demoPack->installCalls !== 1) {
            throw new RuntimeException('Nur das JSON-Boolean true darf die Demo-Installation bestätigen.');
        }
    }

    // 403: Nicht-Admin, keine Mutation.
    $groups->admin = false;
    $forbidden = $controller->install(true);
    if ($forbidden->getStatus() !== 403 || $demoPack->installCalls !== 1) {
        throw new RuntimeException('Eine bestätigte Nicht-Admin-Anfrage muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }
    $forbiddenCleanup = $controller->cleanup(true);
    if ($forbiddenCleanup->getStatus() !== 403 || $demoPack->cleanupCalls !== 1) {
        throw new RuntimeException('Ein bestätigtes Nicht-Admin-Cleanup muss ohne Mutation mit HTTP 403 abgewiesen werden.');
    }

    // 500: interne Fehler ohne technische Details in der Antwort, nur im Log.
    $groups->admin = true;
    $demoPack->throwOnInstall = true;
    $demoPack->throwOnCleanup = true;
    $failed = $controller->install(true);
    if ($failed->getStatus() !== 500 || ($failed->getData()['error'] ?? '') === '') {
        throw new RuntimeException('Interne Demo-Fehler müssen als generische HTTP-500-Antwort erscheinen.');
    }
    $failedCleanup = $controller->cleanup(true);
    if ($failedCleanup->getStatus() !== 500) {
        throw new RuntimeException('Interne Cleanup-Fehler müssen als HTTP 500 erscheinen.');
    }
    if (str_contains(json_encode($failed->getData()), 'synthetic-secret') || count($logger->errors) !== 2) {
        throw new RuntimeException('Interne Fehlermeldungen dürfen nur im Serverlog und nie in der API-Antwort landen.');
    }

    echo 'BrStunden demo admin controller tests passed' . PHP_EOL;
}
