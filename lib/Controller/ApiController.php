<?php

declare(strict_types=1);

namespace OCA\BrStunden\Controller;

use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Service\BrMemberService;
use OCA\BrStunden\Exception\BrGroupsNotConfiguredException;
use OCA\BrStunden\Service\AuthorizationService;
use OCA\BrStunden\Service\CapabilitySettingsService;
use OCA\BrStunden\Service\BrStundenLogger;
use OCA\BrStunden\Service\HoursService;
use OCA\BrStunden\Service\PayrollPdfService;
use OCA\BrStunden\Service\ReminderService;
use OCA\BrStunden\Vendor\Filzmann\Shared\Controller\ApiResponder;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\IL10N;
use OCP\IRequest;

class ApiController extends Controller {
    public function __construct(IRequest $request,
        private HoursService $hours,
        private ReminderService $reminders,
        private PayrollPdfService $payrollPdf,
        private BrMemberService $members,
        private AuthorizationService $authorization,
        private BrStundenLogger $logger,
        private ApiResponder $responder,
        private ?IL10N $l10n = null) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    #[NoAdminRequired]
    public function state(): DataResponse {
        return $this->responder->respond(
            fn(): array => $this->hours->state(),
            [$this->logger, 'error'],
            'state'
        );
    }

    #[NoAdminRequired]
    public function year(int $year): DataResponse {
        return $this->responder->respond(
            fn(): array => $this->hours->yearOverview($year),
            [$this->logger, 'error'],
            'year',
            ['year' => $year]
        );
    }

    #[NoAdminRequired]
    public function saveEntry(
        int $year,
        int $month,
        string $hours = '',
        string $fobiHours = '',
        string $note = '',
        ?string $userId = null,
        ?string $releasedHours = null,
    ): DataResponse
    {
        return $this->responder->respond(
            function () use ($year, $month, $hours, $fobiHours, $note, $userId, $releasedHours): array|DataResponse
            {
                try
                {
                    return $this->hours->saveEntry($year, $month, $hours, $fobiHours, $note, $userId, $releasedHours);
                }
                catch (\InvalidArgumentException $e)
                {
                    return $this->responder->error($this->t($e->getMessage()), Http::STATUS_BAD_REQUEST);
                }
            },
            [$this->logger, 'error'],
            'save_entry',
            ['year' => $year, 'month' => $month]
        );
    }

    #[NoAdminRequired]
    public function deleteEntry(int $year, int $month, ?string $userId = null): DataResponse {
        return $this->responder->respond(
            fn(): array => $this->hours->deleteEntry($year, $month, $userId),
            [$this->logger, 'error'],
            'delete_entry',
            ['year' => $year, 'month' => $month]
        );
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function payrollPdf(int $year, int $month, ?string $userId = null): Response {
        try {
            $pdf = $this->payrollPdf->createForUser($userId ?? $this->members->currentUserId(), $year, $month);

            return new DataDownloadResponse($pdf['content'], $pdf['filename'], $pdf['contentType']);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['ok' => false, 'message' => $this->t($e->getMessage())], Http::STATUS_BAD_REQUEST);
        } catch (\DomainException $e) {
            $payload = ['ok' => false, 'message' => $this->t($e->getMessage())];
            if ($e instanceof BrGroupsNotConfiguredException) {
                $payload['code'] = BrGroupsNotConfiguredException::CODE;
            }
            return new DataResponse($payload, Http::STATUS_FORBIDDEN);
        } catch (\Throwable $e) {
            $this->logger->error('payroll_pdf', $e, ['year' => $year, 'month' => $month]);

            return new DataResponse([
                'ok' => false,
                'message' => $this->t('Die Abrechnung konnte nicht erzeugt werden. Details stehen im Nextcloud-Log.'),
            ], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * PDF-Abrechnung mit optionaler grafischer Unterschrift (JPEG, max. 1 MiB).
     * Die Unterschrift wird ausschließlich im Speicher der laufenden Anfrage verarbeitet
     * und nirgends dauerhaft abgelegt (PHP-Upload-Tempfile wird nach der Antwort entfernt).
     */
    #[NoAdminRequired]
    public function payrollPdfSigned(int $year, int $month, ?string $userId = null): Response {
        $file = $_FILES['signature'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
            return new DataResponse(['ok' => false, 'message' => $this->t('Es wurde keine Unterschrift übertragen.')], Http::STATUS_BAD_REQUEST);
        }
        if ((int)$file['size'] > 1048576) {
            return new DataResponse(['ok' => false, 'message' => $this->t('Die Unterschrift darf maximal 1 MiB groß sein.')], Http::STATUS_BAD_REQUEST);
        }
        $bytes = file_get_contents((string)$file['tmp_name']);
        if ($bytes === false || $bytes === '') {
            return new DataResponse(['ok' => false, 'message' => $this->t('Die Unterschrift konnte nicht gelesen werden.')], Http::STATUS_BAD_REQUEST);
        }
        try {
            $pdf = $this->payrollPdf->createForUser($userId ?? $this->members->currentUserId(), $year, $month, $bytes);

            return new DataDownloadResponse($pdf['content'], $pdf['filename'], $pdf['contentType']);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['ok' => false, 'message' => $this->t($e->getMessage())], Http::STATUS_BAD_REQUEST);
        } catch (\DomainException $e) {
            $payload = ['ok' => false, 'message' => $this->t($e->getMessage())];
            if ($e instanceof BrGroupsNotConfiguredException) {
                $payload['code'] = BrGroupsNotConfiguredException::CODE;
            }
            return new DataResponse($payload, Http::STATUS_FORBIDDEN);
        } catch (\Throwable $e) {
            $this->logger->error('payroll_pdf_signed', $e, ['year' => $year, 'month' => $month]);

            return new DataResponse([
                'ok' => false,
                'message' => $this->t('Die Abrechnung konnte nicht erzeugt werden. Details stehen im Nextcloud-Log.'),
            ], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Speichert die Profil-Adresse des angemeldeten BR-Mitglieds.
     * Bewusst ohne NoCSRFRequired: schreibender Endpunkt im AppFramework-Standard.
     */
    #[NoAdminRequired]
    public function saveAddress(string $address = ''): DataResponse {
        try {
            $saved = $this->members->saveCurrentUserAddress($address);

            return new DataResponse(['ok' => true, 'address' => $saved['address'], 'place' => $saved['place']]);
        } catch (\DomainException $e) {
            $payload = ['ok' => false, 'message' => $this->t($e->getMessage())];
            if ($e instanceof BrGroupsNotConfiguredException) {
                $payload['code'] = BrGroupsNotConfiguredException::CODE;
            }
            return new DataResponse($payload, Http::STATUS_BAD_REQUEST);
        } catch (\Throwable $e) {
            $this->logger->error('save_address', $e);

            return new DataResponse([
                'ok' => false,
                'message' => $this->t('Die Adresse konnte nicht gespeichert werden. Details stehen im Nextcloud-Log.'),
            ], Http::STATUS_INTERNAL_SERVER_ERROR);
        }
    }

    #[NoAdminRequired]
    public function reminderPreview(): DataResponse {
        return $this->responder->respond(function(): array {
            $this->authorization->assertCan(CapabilitySettingsService::REMINDER_DASHBOARD);

            return $this->reminders->previewMonthlyReminders();
        }, [$this->logger, 'error'], 'reminder_preview');
    }
}
