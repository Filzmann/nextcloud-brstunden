<?php

declare(strict_types=1);

namespace OCA\BrStunden\Controller;

use DomainException;
use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Service\LocaleService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataResponse;
use OCP\IAppConfig;
use OCP\IL10N;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * App-lokale Ausgabelocale (ZM-06/BRS-L10N). Bewusst ohne Admin-Freigabe-
 * oder CSRF-Ausnahme-Attribut: Schreibzugriff nur für native Nextcloud-Admins
 * und CSRF-geschützt im AppFramework-Standard.
 */
final class LocaleSettingsController extends Controller {
    public function __construct(IRequest $request,
        private IAppConfig $config,
        private LocaleService $locale,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function update(string $locale = ''): DataResponse {
        try {
            $normalized = LocaleService::normalizeLocale($locale);
            if ($normalized !== '' && !in_array($normalized, LocaleService::SUPPORTED_LOCALES, true)) {
                throw new DomainException($this->t('Die Ausgabelocale muss „System übernehmen“ oder eine der angebotenen Locales sein.'));
            }
            $this->config->setValueString(Application::APP_ID, LocaleService::CONFIG_KEY, $normalized);
            return new DataResponse(['ok' => true, 'outputLocale' => $this->locale->outputLocale(), 'configured' => $normalized]);
        } catch (DomainException $error) {
            return new DataResponse(['ok' => false, 'message' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('BR-Stunden locale settings update failed', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);
            return new DataResponse(['ok' => false, 'message' => $this->t('Die Ausgabelocale konnte nicht gespeichert werden.')], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }
}
