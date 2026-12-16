<?php

declare(strict_types=1);

namespace OCA\BrStunden\Controller;

use DomainException;
use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Pdf\PdfParser;
use OCA\BrStunden\Service\DocumentTemplateSettingsService;
use OCA\BrStunden\Store\FormTemplateStorage;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\IL10N;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Endpunkte für die Dokument-/Formular-Konfiguration: Sie bleiben ohne
 * Admin-Freigabe-Attribut im nativen Nextcloud-Adminbereich, und Schreibzugriffe
 * bleiben ohne CSRF-Ausnahme token-geschützt.
 */
final class DocumentSettingsController extends Controller {
    public function __construct(IRequest $request,
        private DocumentTemplateSettingsService $settings,
        private FormTemplateStorage $formStorage,
        private PdfParser $pdfParser,
        private LoggerInterface $logger,
        private ?IL10N $l10n = null) {
        parent::__construct(Application::APP_ID, $request);
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function state(): DataResponse {
        return $this->execute(fn(): array => $this->settings->state(), 'state');
    }

    /** @param array<string,mixed> $document @param array<string,mixed>|null $form */
    public function saveDraft(array $document, ?array $form = null): DataResponse {
        return $this->execute(fn(): array => $this->settings->saveDraft($document, $form), 'save_draft');
    }

    public function approve(): DataResponse {
        return $this->execute(fn(): array => $this->settings->approveDraft(), 'approve');
    }

    /** Nimmt ein eigenes PDF-Formular entgegen, speichert es content-addressiert und liefert Seiten-Metadaten. */
    public function uploadForm(): DataResponse {
        try {
            $payload = $this->doUploadForm();

            return new DataResponse(['ok' => true, 'form' => $payload['form'], 'state' => $payload['state']]);
        } catch (DomainException|\InvalidArgumentException $error) {
            return new DataResponse(['ok' => false, 'message' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('BR-Stunden document settings failed', [
                'app' => Application::APP_ID,
                'operation' => 'upload_form',
                'exceptionClass' => $error::class,
            ]);

            return new DataResponse(
                ['ok' => false, 'message' => $this->t('Das Formular konnte nicht verarbeitet werden.')],
                Http::STATUS_INTERNAL_SERVER_ERROR,
            );
        }
    }

    /** @return array{form:array<string,mixed>,state:array<string,mixed>} */
    private function doUploadForm(): array {
        $file = $this->request->getUploadedFile('form');
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new DomainException('Es wurde keine PDF-Datei hochgeladen.');
        }
        $tmpName = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmpName === '' || $size <= 0 || $size > PdfParser::MAX_BYTES) {
            throw new DomainException('Die PDF-Datei ist leer oder zu groß (maximal 5 MiB).');
        }
        $bytes = @file_get_contents($tmpName);
        if ($bytes === false || strlen($bytes) !== $size) {
            throw new DomainException('Die hochgeladene Datei konnte nicht gelesen werden.');
        }
        $stored = $this->formStorage->store($bytes);
        // Der Upload wird sofort persistent als Draft-Referenz hinterlegt,
        // damit Formular und Datei auch ohne manuelles Speichern erhalten bleiben.
        $state = $this->settings->useUploadedForm($stored['file']);
        $document = $this->pdfParser->parse($bytes);
        if ($document->isEncrypted()) {
            throw new DomainException('Verschlüsselte PDF-Formulare werden nicht unterstützt.');
        }
        $pages = [];
        foreach ($document->pages() as $page) {
            if ($page->rotate !== 0) {
                throw new DomainException('Gedrehte Seiten (/Rotate ungleich 0) werden nicht unterstützt.');
            }
            $pages[] = [
                'width' => $page->width(),
                'height' => $page->height(),
            ];
        }
        if ($pages === []) {
            throw new DomainException('Das PDF-Formular enthält keine Seite.');
        }

        return [
            'form' => [
                'file' => $stored['file'],
                'sha256' => $stored['sha256'],
                'size' => $stored['size'],
                'pages' => $pages,
            ],
            'state' => $state,
        ];
    }

    /** Persistiert nur die Formular-Konfiguration (Modus, Datei, Markierungen) im Entwurf. @param array<string,mixed>|null $form */
    public function saveForm(?array $form = null): DataResponse {
        return $this->execute(fn(): array => $this->settings->saveFormDraft($form), 'save_form');
    }

    /** Liefert das aktuell bearbeitete (Entwurf, sonst freigegeben) eigene PDF-Formular zur Vorschau aus. */
    public function formPreview(): Response {
        try {
            $state = $this->settings->state();
            $document = is_array($state['draft'] ?? null) ? $state['draft'] : $state['approved'];
            $file = $document['formFile'] ?? null;
            if (($document['formMode'] ?? null) !== DocumentTemplateSettingsService::FORM_MODE_CUSTOM
                || !is_string($file) || !$this->formStorage->exists($file)) {
                return new DataResponse(
                    ['ok' => false, 'message' => $this->t('Es ist kein eigenes PDF-Formular hinterlegt.')],
                    Http::STATUS_NOT_FOUND,
                );
            }
            $response = new DataDownloadResponse($this->formStorage->read($file), 'formular.pdf', 'application/pdf');
            // Das Formular wird nur per fetch durch pdf.js geladen; direkter Aufruf bleibt sandbox-isoliert.
            $response->addHeader('Content-Disposition', 'inline; filename="formular.pdf"');
            $response->addHeader('X-Content-Type-Options', 'nosniff');
            $response->addHeader('Content-Security-Policy', 'sandbox');

            return $response;
        } catch (InvalidArgumentException|DomainException $error) {
            return new DataResponse(['ok' => false, 'message' => $this->t($error->getMessage())], Http::STATUS_NOT_FOUND);
        } catch (Throwable $error) {
            $this->logger->error('BR-Stunden form preview failed', [
                'app' => Application::APP_ID,
                'exceptionClass' => $error::class,
            ]);

            return new DataResponse(
                ['ok' => false, 'message' => $this->t('Das Formular konnte nicht geladen werden.')],
                Http::STATUS_INTERNAL_SERVER_ERROR,
            );
        }
    }

    /** @param callable():array<string,mixed> $operation */
    private function execute(callable $operation, string $operationName): DataResponse {
        try {
            return new DataResponse(['ok' => true, 'state' => $operation()]);
        } catch (DomainException|\InvalidArgumentException $error) {
            return new DataResponse(['ok' => false, 'message' => $this->t($error->getMessage())], 422);
        } catch (Throwable $error) {
            $this->logger->error('BR-Stunden document settings failed', [
                'app' => Application::APP_ID,
                'operation' => $operationName,
                'exceptionClass' => $error::class,
            ]);

            return new DataResponse(
                ['ok' => false, 'message' => $this->t('Die Dokumentkonfiguration konnte nicht verarbeitet werden.')],
                Http::STATUS_INTERNAL_SERVER_ERROR,
            );
        }
    }
}
