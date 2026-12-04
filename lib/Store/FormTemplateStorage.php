<?php

declare(strict_types=1);

namespace OCA\BrStunden\Store;

use OCA\BrStunden\AppInfo\Application;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;

/**
 * Ablage hochgeladener PDF-Formularvorlagen in der app-eigenen Nextcloud-AppData.
 * Content-addressiert: Dateiname ist der SHA-256-Hash des Inhalts (<hash>.pdf).
 */
final class FormTemplateStorage
{
    public const ROOT_FOLDER = 'form-templates';
    private const FILE_PATTERN = '/^[a-f0-9]{64}\.pdf$/';

    public function __construct(private readonly IAppDataFactory $appDataFactory) {}

    /**
     * @return array{file:string,sha256:string,size:int}
     */
    public function store(string $bytes): array
    {
        $sha256 = hash('sha256', $bytes);
        $file = $sha256 . '.pdf';
        $folder = $this->folder();
        if (!$folder->fileExists($file)) {
            $folder->newFile($file, $bytes);
        }

        return [
            'file' => self::ROOT_FOLDER . '/' . $file,
            'sha256' => $sha256,
            'size' => strlen($bytes),
        ];
    }

    public function read(string $file): string
    {
        $name = $this->validateFile($file);
        try {
            return $this->folder()->getFile($name)->getContent();
        } catch (NotFoundException) {
            throw new \InvalidArgumentException('Die Formular-Datei wurde nicht gefunden.');
        }
    }

    public function exists(string $file): bool
    {
        $name = $this->validateFile($file);

        return $this->folder()->fileExists($name);
    }

    public function delete(string $file): void
    {
        $name = $this->validateFile($file);
        if ($this->folder()->fileExists($name)) {
            $this->folder()->getFile($name)->delete();
        }
    }

    /** @return list<string> Dateinamen (ohne Verzeichnis) aller gespeicherten Formulare */
    public function listFiles(): array
    {
        $files = [];
        foreach ($this->folder()->getDirectoryListing() as $entry) {
            if ($entry instanceof \OCP\Files\SimpleFS\ISimpleFile && preg_match(self::FILE_PATTERN, $entry->getName()) === 1) {
                $files[] = $entry->getName();
            }
        }
        sort($files);

        return $files;
    }

    private function validateFile(string $file): string
    {
        $prefix = self::ROOT_FOLDER . '/';
        if (!str_starts_with($file, $prefix)) {
            throw new \InvalidArgumentException('Ungültiger Formular-Dateipfad.');
        }
        $name = substr($file, strlen($prefix));
        if (preg_match(self::FILE_PATTERN, $name) !== 1) {
            throw new \InvalidArgumentException('Ungültiger Formular-Dateiname.');
        }

        return $name;
    }

    private function folder(): ISimpleFolder
    {
        $appData = $this->appDataFactory->get(Application::APP_ID);
        try {
            return $appData->getFolder(self::ROOT_FOLDER);
        } catch (NotFoundException) {
            return $appData->newFolder(self::ROOT_FOLDER);
        }
    }
}
