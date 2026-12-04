<?php

declare(strict_types=1);

namespace OCA\BrStunden\Controller;

use DomainException;
use InvalidArgumentException;
use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Service\BrGroupsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * App-lokale BR-Rollen-Gruppen-Konfiguration. Bewusst ohne Admin-Freigabe-
 * oder CSRF-Ausnahme-Attribut: Schreibzugriff nur für native
 * Nextcloud-Admins und CSRF-geschützt im AppFramework-Standard.
 */
final class RoleSettingsController extends Controller {
    public function __construct(IRequest $request,
        private BrGroupsService $groups,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    /** @param array<string,mixed> $groups */
    public function update(array $groups): DataResponse {
        try {
            $this->groups->configure($groups);
            return new DataResponse(['ok' => true, 'roleSource' => $this->groups->snapshot(), 'configured' => $this->groups->configuredGroups()]);
        } catch (InvalidArgumentException|DomainException $error) {
            return new DataResponse(['ok' => false, 'message' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('BR-Stunden role settings update failed', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new DataResponse(['ok' => false, 'message' => $this->t('Die BR-Rollen-Gruppen konnten nicht gespeichert werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }
}
