<?php

declare(strict_types=1);

namespace OCA\BrStunden\Service;

use OCA\BrStunden\Model\HourEntry;
use OCA\BrStunden\Pdf\PdfOverlayRenderer;
use OCA\BrStunden\Pdf\PdfTextOps;
use OCA\BrStunden\Store\FormTemplateStorage;
use OCA\BrStunden\Store\HourEntryStore;
use OCP\IL10N;

class PayrollPdfService {
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;

    public function __construct(private BrMemberService $members,
        private HourEntryStore $entries,
        private CalendarService $calendar,
        private AuthorizationService $authorization,
        private ?DocumentTemplateSettingsService $templateSettings = null,
        private ?IL10N $l10n = null,
        private ?FormTemplateStorage $formStorage = null,
        private ?PdfOverlayRenderer $overlayRenderer = null) {
    }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    public function createForCurrentUser(int $year, int $month, ?string $signature = null): array {
        return $this->createForUser($this->members->currentUserId(), $year, $month, $signature);
    }

    public function createForUser(string $uid, int $year, int $month, ?string $signature = null): array {
        $template = $this->templateSettings?->approved() ?? DocumentTemplateSettingsService::bundledApproved();

        return $this->createForUserWithTemplate($uid, $year, $month, $template, $signature);
    }

    public function createForUserUsingVersion(string $uid, int $year, int $month, int $templateVersion): array {
        if ($this->templateSettings === null) {
            if ($templateVersion !== 1) {
                throw new \DomainException('Die angeforderte freigegebene Vorlagenversion ist nicht verfügbar.');
            }
            $template = DocumentTemplateSettingsService::bundledApproved();
        } else {
            $template = $this->templateSettings->version($templateVersion);
        }

        return $this->createForUserWithTemplate($uid, $year, $month, $template);
    }

    /**
     * @param array<string,mixed> $template
     * @param string|null $signature JPEG bytes; nur im Speicher, wird nie persistiert
     */
    private function createForUserWithTemplate(string $uid, int $year, int $month, array $template, ?string $signature = null): array {
        $uid = trim($uid);
        $this->authorization->assertCanExportPayrollFor($uid);
        $this->calendar->assertValidYear($year);
        $this->calendar->assertValidMonth($month);
        if ($this->calendar->isFutureMonth($year, $month)) {
            throw new \InvalidArgumentException('Zukuenftige Monate koennen noch nicht abgerechnet werden.');
        }

        $entry = $this->entries->findForUserMonth($uid, $year, $month);
        if (!$entry instanceof HourEntry) {
            throw new \InvalidArgumentException('Bitte den eigenen Eintrag zuerst speichern, bevor die Abrechnung erzeugt wird.');
        }

        $member = $this->member($uid);
        $filename = sprintf('br-stunden-abrechnung-%s-%04d-%02d.pdf', $uid, $year, $month);

        $image = $signature === null ? null : $this->validateSignature($signature);
        $content = ($template['formMode'] ?? DocumentTemplateSettingsService::FORM_MODE_BUILTIN) === DocumentTemplateSettingsService::FORM_MODE_CUSTOM
            ? $this->renderCustomFormPdf($member, $entry, $template, $image)
            : $this->renderPdf($member, $entry, $template, $image);

        return [
            'filename' => $filename,
            'content' => $content,
            'contentType' => 'application/pdf',
            'templateVersion' => $template['version'],
            'outputLocale' => $template['outputLocale'],
        ];
    }

    /**
     * Prüft die hochgeladene Unterschrift im Speicher (JPEG). Rückgabe: Bilddaten + Pixelmaße.
     *
     * @return array{data:string,width:int,height:int}
     */
    private function validateSignature(string $bytes): array {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ($info['mime'] ?? '') !== 'image/jpeg') {
            throw new \InvalidArgumentException('Die Unterschrift muss ein gültiges JPEG-Bild sein.');
        }

        return ['data' => $bytes, 'width' => (int)$info[0], 'height' => (int)$info[1]];
    }

    /**
     * Überlagert die Abrechnungswerte auf das hochgeladene PDF-Formular des Mitglieds.
     *
     * @param array<string,mixed> $member @param array<string,mixed> $template
     * @param array{data:string,width:int,height:int}|null $image
     */
    private function renderCustomFormPdf(array $member, HourEntry $entry, array $template, ?array $image = null): string {
        $file = $template['formFile'] ?? null;
        if ($this->formStorage === null || $this->overlayRenderer === null
            || !is_string($file) || !$this->formStorage->exists($file)) {
            throw new \DomainException('Die freigegebene PDF-Formularvorlage ist nicht verfügbar.');
        }
        $anchors = [];
        foreach (($template['anchors'] ?? []) as $field => $anchor) {
            if (is_string($field) && is_array($anchor)) {
                $anchors[] = $anchor + ['field' => $field];
            }
        }
        $monthLabel = $this->calendar->monthYearLabel($entry->month, $entry->year);
        $today = $this->calendar->formatDate($this->calendar->today());
        $issuePlace = trim((string)($template['issuePlace'] ?? ''));
        $profilePlace = $this->members->placeForUser((string)$member['uid']);
        if ($profilePlace !== '') {
            $issuePlace = $profilePlace;
        }
        $values = self::nameValues((string)($member['displayName'] ?: $member['uid']));
        $values += [
            'organization_name' => (string)($template['organizationName'] ?? ''),
            'organization_address' => str_replace("\n", ', ', (string)($template['organizationAddress'] ?? '')),
            'member_address' => $this->members->addressForUser((string)$member['uid']),
            'month_label' => $monthLabel,
            'issue_place' => $issuePlace,
            'issue_date' => $today,
            'br_hours' => $this->formatHours($entry->minutes),
            'released_hours' => $entry->releasedMinutes === null ? '' : $this->formatHours($entry->releasedMinutes),
            'fobi_hours' => $this->formatHours($entry->fobiMinutes),
            'total_hours' => $this->formatHours($entry->minutes + $entry->fobiMinutes),
        ];
        $values['intro_text'] = $this->resolveConfiguredText((string)($template['introText'] ?? ''), $values);
        $values['footer_text'] = $this->resolveConfiguredText((string)($template['footerText'] ?? ''), $values);

        $imageBox = null;
        if ($image !== null && isset($template['anchors']['signature']) && is_array($template['anchors']['signature'])) {
            $sig = $template['anchors']['signature'];
            $imageBox = $image + [
                'page' => (int)($sig['page'] ?? 1),
                'x' => (float)($sig['x'] ?? 0),
                'y' => (float)($sig['y'] ?? 0),
                'w' => (float)($sig['width'] ?? 200.0),
                'h' => (float)($sig['height'] ?? 50.0),
            ];
        }

        return $this->overlayRenderer->render($this->formStorage->read($file), $anchors, $values, $imageBox);
    }

    private function member(string $uid): array {
        foreach ($this->members->members() as $member) {
            if (($member['uid'] ?? '') === $uid) {
                return $member;
            }
        }

        return ['uid' => $uid, 'displayName' => $uid, 'email' => ''];
    }

    /** @param array<string,mixed> $template */
    /**
     * @param array<string,mixed> $member @param array<string,mixed> $template
     * @param array{data:string,width:int,height:int}|null $image
     */
    private function renderPdf(array $member, HourEntry $entry, array $template, ?array $image = null): string {
        $commands = [];
        $headerPath = null;
        if (($template['headerMode'] ?? 'text') === 'legacy-image') {
            $candidate = __DIR__ . '/../../img/abrechnung-header.jpg';
            if (is_file($candidate)) {
                $headerPath = $candidate;
                $commands[] = $this->image('Im1', 72, 790, 452, 35);
            }
        }

        $monthLabel = $this->calendar->monthYearLabel($entry->month, $entry->year);
        $name = (string)($member['displayName'] ?: $member['uid']);
        $memberAddress = $this->members->addressForUser((string)$member['uid']);
        $profilePlace = $this->members->placeForUser((string)$member['uid']);
        $issuePlace = $profilePlace !== '' ? $profilePlace : trim((string)$template['issuePlace']);
        $brHours = $this->formatHours($entry->minutes);
        $fobiHours = $this->formatHours($entry->fobiMinutes);
        $totalHours = $this->formatHours($entry->minutes + $entry->fobiMinutes);
        $today = $this->calendar->formatDate($this->calendar->today());
        $values = self::nameValues($name) + [
            'organization_name' => (string)$template['organizationName'],
            'organization_address' => str_replace("\n", ', ', (string)$template['organizationAddress']),
            'issue_place' => $issuePlace,
            'issue_date' => $today,
            'month_label' => $monthLabel,
            'member_address' => $memberAddress,
            'template_version' => (string)$template['version'],
            'output_locale' => (string)$template['outputLocale'],
        ];

        if ($headerPath === null) {
            $commands[] = $this->text(43, 810, (string)$template['organizationName'], 12, true);
            foreach (explode("\n", (string)$template['organizationAddress']) as $offset => $line) {
                $commands[] = $this->text(43, 794 - ($offset * 12), $line, 9);
            }
        }

        $commands[] = $this->textCentered(297.64, 754, $this->t('Abrechnung - Betriebsrat'), 20, true);
        $commands[] = $this->textCentered(285, 724, $this->t('für den Monat:'), 13, true);
        $commands[] = $this->text(386, 724, $monthLabel, 12);

        $commands[] = $this->text(43, 686, $this->t('Name, Vorname:'), 12, true);
        $commands[] = $this->text(155, 686, $name, 12);
        $commands[] = $this->text(43, 671, $this->t('Adresse:'), 12, true);
        $commands[] = $this->text(155, 671, $memberAddress, 11);

        $introText = $this->resolveConfiguredText((string)$template['introText'], $values);
        if ($introText !== '') {
            foreach ($this->textLines($introText) as $offset => $line) {
                $commands[] = $this->text(43, 642 - ($offset * 12), $line, 9);
            }
        }

        $commands[] = $this->text(43, 600, $this->t('Stunden Betriebsrat'), 17, true);
        $commands[] = $this->text(270, 600, $this->t('Summe der Stunden:'), 12);
        $commands[] = $this->line(395, 597, 459, 597);
        $commands[] = $this->line(395, 595, 459, 595);
        $commands[] = $this->textRight(455, 603, $brHours, 12);
        $commands[] = $this->line(478, 597, 540, 597);
        $commands[] = $this->line(478, 595, 540, 595);

        $commands[] = $this->text(188, 554, $this->t('davon freigestellt'), 12);
        $commands[] = $this->rect(343, 544, 80, 20);
        if ($entry->releasedMinutes !== null)
        {
            $commands[] = $this->textRight(418, 550, $this->formatHours($entry->releasedMinutes), 12);
        }
        $commands[] = $this->text(188, 524, $this->t('Mehrarbeitsstunden'), 12);
        $commands[] = $this->rect(343, 514, 80, 20);

        $commands[] = $this->text(43, 455, $this->t('Fortbildungen'), 17, true);
        $commands[] = $this->line(43, 423, 313, 423);
        $commands[] = $this->text(326, 426, $this->t('FoBi-Stunden'), 12);
        $commands[] = $this->line(395, 423, 462, 423);
        $commands[] = $this->line(395, 421, 462, 421);
        $commands[] = $this->textRight(458, 429, $fobiHours, 12);
        $commands[] = $this->line(477, 423, 542, 423);
        $commands[] = $this->line(477, 421, 542, 421);

        $commands[] = $this->line(43, 395, 316, 395);
        $commands[] = $this->text(331, 398, $this->t('Stunden'), 12);
        $commands[] = $this->line(395, 395, 462, 395);
        $commands[] = $this->line(395, 393, 462, 393);
        $commands[] = $this->line(477, 395, 542, 395);
        $commands[] = $this->line(477, 393, 542, 393);

        $commands[] = $this->text(250, 366, $this->t('Summe der Stunden'), 13, true);
        $commands[] = $this->line(250, 363, 368, 363);
        $commands[] = $this->line(395, 364, 462, 364);
        $commands[] = $this->textRight(458, 370, $fobiHours, 12);
        $commands[] = $this->line(477, 364, 542, 364);

        $commands[] = $this->text(43, 304, $this->t('Sonstiges'), 17, true);
        $commands[] = $this->line(43, 272, 316, 272);
        $commands[] = $this->text(331, 276, $this->t('Stunden'), 12);
        $commands[] = $this->line(477, 272, 542, 272);

        $commands[] = $this->text(43, 211, $this->t('Stunden insgesamt'), 17, true);
        $commands[] = $this->rect(463, 220, 80, 20);
        $commands[] = $this->textRight(538, 226, $totalHours, 12);

        $commands[] = $this->text(64, 159, $issuePlace . ', ' . $today, 12);
        $footerText = $this->resolveConfiguredText((string)$template['footerText'], $values);
        if ($footerText !== '') {
            foreach ($this->textLines($footerText) as $offset => $line) {
                $commands[] = $this->text(64, 132 - ($offset * 11), $line, 8);
            }
        }
        if ($image !== null) {
            // Feste Signaturfläche oberhalb der Unterschrift-Linie.
            $commands[] = $this->image('Im2', 64, 84, 200, 50);
        }
        $commands[] = $this->text(64, 74, $this->t('Unterschrift'), 12);
        $commands[] = $this->text(43, 30, sprintf('Vorlage v%d / %s', $template['version'], $template['outputLocale']), 7);

        return $this->pdf(implode("\n", $commands) . "\n", $headerPath, $image);
    }

    /** @param array<string,string> $values */
    /**
     * Zerlegt den Anzeigenamen in Vor- und Nachname (erstes Leerzeichen trennt).
     * @return array{member_first_name:string,member_last_name:string,member_name:string}
     */
    private static function nameValues(string $displayName): array {
        $parts = preg_split('/\s+/u', $displayName, 2);
        $firstName = trim((string)($parts[0] ?? ''));
        $lastName = trim((string)($parts[1] ?? ''));
        return [
            'member_first_name' => $firstName,
            'member_last_name' => $lastName !== '' ? $lastName : $displayName,
            'member_name' => $displayName,
        ];
    }

    private function resolveConfiguredText(string $text, array $values): string {
        if ($text === '') {
            return '';
        }

        return $this->templateSettings?->resolveText($text, $values) ?? $text;
    }

    /** @return list<string> */
    private function textLines(string $text): array {
        return explode("\n", $text);
    }

    private function formatHours(int $minutes): string {
        $value = number_format($minutes / 60, 2, ',', '');

        return rtrim(rtrim($value, '0'), ',');
    }

    private function text(float $x, float $y, string $text, int $size = 11, bool $bold = false): string {
        return sprintf(
            'BT /%s %d Tf %s %s Td (%s) Tj ET',
            $bold ? 'F2' : 'F1',
            $size,
            $this->number($x),
            $this->number($y),
            $this->escape($text)
        );
    }

    private function textRight(float $rightX, float $y, string $text, int $size = 11, bool $bold = false): string {
        $width = $this->textWidth($text, $size, $bold);

        return $this->text($rightX - $width, $y, $text, $size, $bold);
    }

    private function textCentered(float $centerX, float $y, string $text, int $size = 11, bool $bold = false): string {
        $width = $this->textWidth($text, $size, $bold);

        return $this->text($centerX - ($width / 2), $y, $text, $size, $bold);
    }

    private function textWidth(string $text, int $size, bool $bold): float {
        return PdfTextOps::textWidth($text, $size, $bold);
    }

    private function line(float $x1, float $y1, float $x2, float $y2): string {
        return sprintf(
            'q 0.75 w %s %s m %s %s l S Q',
            $this->number($x1),
            $this->number($y1),
            $this->number($x2),
            $this->number($y2)
        );
    }

    private function rect(float $x, float $y, float $width, float $height): string {
        return sprintf(
            'q 0.75 w %s %s %s %s re S Q',
            $this->number($x),
            $this->number($y),
            $this->number($width),
            $this->number($height)
        );
    }

    private function image(string $name, float $x, float $y, float $width, float $height): string {
        return sprintf(
            'q %s 0 0 %s %s %s cm /%s Do Q',
            $this->number($width),
            $this->number($height),
            $this->number($x),
            $this->number($y),
            $name
        );
    }

    /**
     * @param array{data:string,width:int,height:int}|null $signature JPEG bytes; nur im Speicher, nie persistiert
     */
    private function pdf(string $content, ?string $imagePath, ?array $signature = null): string {
        $objects = [];
        $resources = '<< /Font << /F1 4 0 R /F2 5 0 R >>';
        $xobjects = [];
        if ($imagePath !== null) {
            $xobjects['Im1'] = 6;
        }
        if ($signature !== null) {
            $xobjects['Im2'] = 8;
        }
        if ($xobjects !== []) {
            $resources .= ' /XObject << ' . implode(' ', array_map(static fn(string $n, int $r): string => '/' . $n . ' ' . $r . ' 0 R', array_keys($xobjects), $xobjects)) . ' >>';
        }
        $resources .= ' >>';

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        // Signatur-XObject liegt immer auf Objekt 8; Contents rückt entsprechend aus.
        $contentRefId = $signature !== null ? 9 : ($imagePath !== null ? 7 : 6);
        $objects[3] = sprintf(
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources %s /Contents %d 0 R >>',
            $this->number(self::PAGE_WIDTH),
            $this->number(self::PAGE_HEIGHT),
            $resources,
            $contentRefId
        );
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        if ($imagePath !== null) {
            $image = file_get_contents($imagePath);
            $size = getimagesize($imagePath);
            if ($image === false || $size === false) {
                throw new \RuntimeException('PDF-Kopf konnte nicht geladen werden.');
            }

            $objects[6] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                (int)$size[0],
                (int)$size[1],
                strlen($image),
                $image
            );
        }
        if ($signature !== null) {
            $objects[8] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                (int)$signature['width'],
                (int)$signature['height'],
                strlen($signature['data']),
                $signature['data']
            );
        }

        $objects[$contentRefId] = sprintf(
            "<< /Length %d >>\nstream\n%s\nendstream",
            strlen($content),
            $content
        );

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 " . $count . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($id = 1; $id < $count; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . $count . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF\n";

        return $pdf;
    }

    private function escape(string $text): string {
        return PdfTextOps::escape($text);
    }

    private function encodeText(string $text): string {
        return PdfTextOps::encodeText($text);
    }

    private function number(float $value): string {
        return PdfTextOps::number($value);
    }
}
