<?php

declare(strict_types=1);

namespace OCP { interface IRequest {} }
namespace OCP\AppFramework { class Controller { public function __construct(string $appName, \OCP\IRequest $request) {} } class Http { public const STATUS_BAD_REQUEST = 400; public const STATUS_FORBIDDEN = 403; public const STATUS_NOT_FOUND = 404; public const STATUS_INTERNAL_SERVER_ERROR = 500; } }
namespace OCP\AppFramework\Http { class Response {} class DataResponse extends Response { public function __construct(mixed $data = [], int $status = 200) {} } class DataDownloadResponse extends Response { public function __construct(string $data, string $filename, string $contentType) {} } }
namespace OCP\AppFramework\Http\Attribute { #[\Attribute(\Attribute::TARGET_METHOD)] class NoAdminRequired {} #[\Attribute(\Attribute::TARGET_METHOD)] class NoCSRFRequired {} }
namespace {
}

namespace OCA\BrStunden\AppInfo {
    if (!class_exists(Application::class, false)) {
        final class Application {
            public const APP_ID = 'brstunden';
        }
    }
}

namespace {

    use OCA\BrStunden\Controller\ApiController;
    use OCA\BrStunden\Controller\CapabilitySettingsController;
    use OCA\BrStunden\Controller\RoleSettingsController;
    use OCP\AppFramework\Http\Attribute\NoAdminRequired;
    use OCP\AppFramework\Http\Attribute\NoCSRFRequired;

    $payrollPdf = new \ReflectionMethod(ApiController::class, 'payrollPdf');

    if ($payrollPdf->getAttributes(NoAdminRequired::class) === []) {
        throw new \RuntimeException('payrollPdf should be available to regular users.');
    }

    if ($payrollPdf->getAttributes(NoCSRFRequired::class) === []) {
        throw new \RuntimeException('payrollPdf is a direct browser download and must not require a CSRF header.');
    }

    $payrollParameters = array_map(static fn(\ReflectionParameter $parameter): string => $parameter->getName(), $payrollPdf->getParameters());
    if (!in_array('userId', $payrollParameters, true)) {
        throw new \RuntimeException('payrollPdf must accept an explicitly authorized target user.');
    }

    $settingsUpdate = new \ReflectionMethod(CapabilitySettingsController::class, 'update');
    if ($settingsUpdate->getAttributes(NoAdminRequired::class) !== []) {
        throw new \RuntimeException('Capability assignments must remain in the native Nextcloud admin boundary.');
    }
    if ($settingsUpdate->getAttributes(NoCSRFRequired::class) !== []) {
        throw new \RuntimeException('Capability assignment writes must remain CSRF protected.');
    }

    $roleUpdate = new \ReflectionMethod(RoleSettingsController::class, 'update');
    if ($roleUpdate->getAttributes(NoAdminRequired::class) !== []) {
        throw new \RuntimeException('The app-local BR role group configuration must remain in the native Nextcloud admin boundary.');
    }
    if ($roleUpdate->getAttributes(NoCSRFRequired::class) !== []) {
        throw new \RuntimeException('Role group writes must remain CSRF protected.');
    }
    $roleParameters = array_map(static fn(\ReflectionParameter $parameter): string => $parameter->getName(), $roleUpdate->getParameters());
    if (!in_array('groups', $roleParameters, true)) {
        throw new \RuntimeException('RoleSettingsController::update must accept the groups payload.');
    }

    $documentController = OCA\BrStunden\Controller\DocumentSettingsController::class;
    foreach (['state', 'saveDraft', 'approve', 'uploadForm', 'formPreview'] as $method) {
        $reflection = new \ReflectionMethod($documentController, $method);
        if ($reflection->getAttributes(NoAdminRequired::class) !== []) {
            throw new \RuntimeException($method . ' must remain in the native Nextcloud admin boundary.');
        }
    }
    foreach (['saveDraft', 'approve', 'uploadForm'] as $method) {
        $reflection = new \ReflectionMethod($documentController, $method);
        if ($reflection->getAttributes(NoCSRFRequired::class) !== []) {
            throw new \RuntimeException($method . ' writes must remain CSRF protected.');
        }
    }
    $saveDraftParams = array_map(static fn(\ReflectionParameter $parameter): string => $parameter->getName(), (new \ReflectionMethod($documentController, 'saveDraft'))->getParameters());
    if (!in_array('form', $saveDraftParams, true)) {
        throw new \RuntimeException('saveDraft must accept the optional custom form payload.');
    }

    echo 'ApiController attribute smoke tests passed' . PHP_EOL;
}
