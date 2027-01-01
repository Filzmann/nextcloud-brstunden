<?php

declare(strict_types=1);

use OCA\BrStunden\AppInfo\Application;
use OCA\BrStunden\Pdf\PdfOverlayRenderer;
use OCA\BrStunden\Service\DocumentTemplateSettingsService;

script(Application::APP_ID, 'admin-settings');
script(Application::APP_ID, 'admin-demo');
script('brstunden', 'shared/pdfjs-loader');
script('brstunden', 'shared/components');
script(Application::APP_ID, 'admin-form');
style(Application::APP_ID, 'style');
$assignments = is_array($_['assignments'] ?? null) ? $_['assignments'] : [];
$source = is_array($_['roleSource'] ?? null) ? $_['roleSource'] : [];
$roles = [
    'member' => 'BR-Mitglied',
    'chair' => 'BR-Vorsitz',
    'deputy' => 'Stellvertretender BR-Vorsitz',
];
// Die Rechteunterscheidung kennt nur Mitglied und Vorsitz; die
// Stellvertretung wird wie der Vorsitz gewertet.
$permissionRoles = [
    'member' => 'BR-Mitglied',
    'chair' => 'BR-Vorsitz (inkl. Stellvertretung)',
];
$capabilities = [
    'hours.overview.read-own' => ['Eigene Zeile sehen', 'Zeigt die eigene Zeile in der Jahresübersicht.'],
    'hours.overview.read' => ['Fremde Zeilen sehen', 'Zeigt die Zeilen aller anderen BR-Mitglieder in der Jahresübersicht.'],
    'hours.entry.read-own' => ['Eigene Stunden lesen', 'Erlaubt das Lesen eigener Monatswerte.'],
    'hours.entry.manage-own' => ['Eigene Stunden anlegen/ändern', 'Erlaubt das Anlegen und Ändern eigener Monatswerte.'],
    'hours.entry.delete-own' => ['Eigene Stunden löschen', 'Erlaubt das Löschen eigener Monatswerte.'],
    'hours.entry.delete-foreign' => ['Fremde Stunden löschen', 'Erlaubt das Löschen von Monatswerten anderer BR-Mitglieder; standardmäßig deaktiviert.'],
    'hours.payroll.export-own' => ['Eigene Abrechnung exportieren', 'Erzeugt die eigene monatliche PDF-Abrechnung.'],
    'hours.payroll.export-foreign' => ['Fremde Abrechnung exportieren', 'Erzeugt eine PDF-Abrechnung für ein anderes BR-Mitglied.'],
    'hours.reminders.read' => ['Reminder-Vorschau lesen', 'Zeigt fehlende Monate und den aktuellen Mailstatus.'],
    'hours.entry.manage-foreign' => ['Fremde Stunden korrigieren', 'Erlaubt Änderungen bei anderen BR-Mitgliedern; standardmäßig deaktiviert.'],
];
$documentState = is_array($_['documentState'] ?? null) ? $_['documentState'] : [];
$approvedDocument = is_array($documentState['approved'] ?? null) ? $documentState['approved'] : [];
$draftDocument = is_array($documentState['draft'] ?? null) ? $documentState['draft'] : null;
$editedDocument = $draftDocument ?? $approvedDocument;
$allowedPlaceholders = is_array($documentState['allowedPlaceholders'] ?? null) ? $documentState['allowedPlaceholders'] : [];
$formState = is_array($documentState['form'] ?? null) ? $documentState['form'] : [];
$formAnchors = is_array($formState['anchors'] ?? null) ? $formState['anchors'] : [];
$configuredGroups = is_array($_['configuredGroups'] ?? null) ? $_['configuredGroups'] : [];
$detectedGroups = is_array($_['detectedGroups'] ?? null) ? $_['detectedGroups'] : [];
$preselect = static function (string $role, string $gid) use ($configuredGroups, $detectedGroups): bool {
    $configured = (string)($configuredGroups[$role] ?? '');
    if ($configured !== '') return $configured === $gid;
    return (string)($detectedGroups[$role] ?? '') === $gid;
};
$outputLocale = (string)($_['outputLocale'] ?? 'de-DE');
$configuredLocale = (string)($_['configuredLocale'] ?? '');
$supportedLocales = is_array($_['supportedLocales'] ?? null) && $_['supportedLocales'] !== [] ? $_['supportedLocales'] : ['de-DE', 'en-GB', 'en-US'];
$formMode = ($formState['mode'] ?? 'builtin') === 'custom-pdf' ? 'custom-pdf' : 'builtin';
$anchorFields = is_array($formState['fields'] ?? null) && $formState['fields'] !== [] ? $formState['fields'] : DocumentTemplateSettingsService::ANCHOR_FIELDS;
$anchorRequired = is_array($formState['required'] ?? null) ? $formState['required'] : [];
$anchorLabels = DocumentTemplateSettingsService::ANCHOR_LABELS;
$anchorDefaults = [
    'member_last_name' => ['align' => 'left', 'size' => 12],
    'member_first_name' => ['align' => 'left', 'size' => 12],
    'member_name' => ['align' => 'left', 'size' => 12],
    'member_address' => ['align' => 'left', 'size' => 11],
    'month_label' => ['align' => 'left', 'size' => 12],
    'issue_place' => ['align' => 'left', 'size' => 12],
    'issue_date' => ['align' => 'left', 'size' => 12],
    'organization_name' => ['align' => 'left', 'size' => 12],
    'organization_address' => ['align' => 'left', 'size' => 11],
    'intro_text' => ['align' => 'left', 'size' => 10],
    'footer_text' => ['align' => 'left', 'size' => 10],
    'br_hours' => ['align' => 'right', 'size' => 12],
    'released_hours' => ['align' => 'right', 'size' => 12],
    'fobi_hours' => ['align' => 'right', 'size' => 12],
    'total_hours' => ['align' => 'right', 'size' => 12],
    'signature' => ['align' => 'left', 'size' => 12],
];
?>
<section id="brstunden-role-admin" class="section brs-admin" aria-labelledby="brstunden-role-heading">
    <h2 id="brstunden-role-heading"><?php p($l->t('BR-Stunden: BR-Rollen-Gruppen')); ?></h2>
    <p><?php p($l->t('Ordne jeder BR-Rolle eine vorhandene Nextcloud-Gruppe zu. Ohne app-lokale Zuordnung übernimmt BR-Stunden die BR-Identitätsgruppen der Organisationsdefinition (flz_organization V1), sofern dort hinterlegt; eine app-lokale Zuordnung hat Vorrang. Die Berechtigungsmatrix (flz_permission_matrix) ist optional und zeigt die Rechte nur an. Gruppen werden in der Nextcloud-Benutzerverwaltung gepflegt; fehlende Gruppen können hier beim Speichern neu angelegt werden. BR-Stunden ändert keine Mitgliedschaften.')); ?></p>
    <?php if (($source['status'] ?? '') === 'VALID' && ($source['source'] ?? '') === 'flz_organization'): ?>
        <p role="status"><?php p($l->t('Die BR-Rollen-Gruppen werden aktuell aus der Organisationsdefinition (flz_organization V1) übernommen. Speichern Sie dieses Formular, um die Gruppen app-lokal zu hinterlegen und die Übernahme zu überschreiben.')); ?></p>
    <?php endif; ?>
    <?php if (($source['status'] ?? '') !== 'VALID'): ?>
        <p role="alert"><?php p((string)($source['warning'] ?? 'Die BR-Rollen-Gruppen sind nicht konfiguriert.')); ?> <?php p($l->t('Bis zur Behebung bleiben Fachzugriffe gesperrt.')); ?></p>
    <?php endif; ?>
    <p class="brs-hint"><?php p($l->t('Vorhandene passende Gruppen (z. B. „Betriebsrat*“) werden automatisch erkannt und vorausgewählt, damit keine Duplikate entstehen.')); ?></p>
    <form id="brstunden-role-settings">
        <label for="brstunden-role-member"><?php p($roles['member']); ?>
            <select id="brstunden-role-member" name="role_member" required>
                <option value=""><?php p($l->t('Bitte Gruppe wählen …')); ?></option>
                <?php foreach (($groupOptions ?? []) as $option): ?>
                    <option value="<?php p(empty($option['exists']) ? 'new:' . (string)$option['groupId'] : (string)$option['groupId']); ?>"<?php if ($preselect('member', (string)$option['groupId'])): ?> selected<?php endif; ?>><?php p((string)$option['label']); ?><?php if (empty($option['exists'])): ?> (<?php p($l->t('Gruppe fehlt in Nextcloud – wird beim Speichern neu angelegt')); ?>)<?php endif; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label for="brstunden-role-chair"><?php p($roles['chair']); ?>
            <select id="brstunden-role-chair" name="role_chair" required>
                <option value=""><?php p($l->t('Bitte Gruppe wählen …')); ?></option>
                <?php foreach (($groupOptions ?? []) as $option): ?>
                    <option value="<?php p(empty($option['exists']) ? 'new:' . (string)$option['groupId'] : (string)$option['groupId']); ?>"<?php if ($preselect('chair', (string)$option['groupId'])): ?> selected<?php endif; ?>><?php p((string)$option['label']); ?><?php if (empty($option['exists'])): ?> (<?php p($l->t('Gruppe fehlt in Nextcloud – wird beim Speichern neu angelegt')); ?>)<?php endif; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label for="brstunden-role-deputy"><?php p($roles['deputy']); ?> (<?php p($l->t('wie Vorsitz')); ?>)
            <select id="brstunden-role-deputy" name="role_deputy" required>
                <option value=""><?php p($l->t('Bitte Gruppe wählen …')); ?></option>
                <?php foreach (($groupOptions ?? []) as $option): ?>
                    <option value="<?php p(empty($option['exists']) ? 'new:' . (string)$option['groupId'] : (string)$option['groupId']); ?>"<?php if ($preselect('deputy', (string)$option['groupId'])): ?> selected<?php endif; ?>><?php p((string)$option['label']); ?><?php if (empty($option['exists'])): ?> (<?php p($l->t('Gruppe fehlt in Nextcloud – wird beim Speichern neu angelegt')); ?>)<?php endif; ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="primary"><?php p($l->t('Rollen-Gruppen speichern')); ?></button>
        <p id="brstunden-role-status" role="status" aria-live="polite"></p>
    </form>
</section>

<section id="brstunden-admin" class="section brs-admin" aria-labelledby="brstunden-admin-heading">
    <h2 id="brstunden-admin-heading"><?php p($l->t('BR-Stunden: Berechtigungen')); ?></h2>
    <p><?php p($l->t('Ordne die sieben Fachberechtigungen den BR-Rollen Mitglied und Vorsitz zu. Die Stellvertretung wird wie der Vorsitz gewertet. Die Berechtigungsmatrix zeigt Berechtigungen als Zeilen und BR-Rollen als Spalten. Die Gruppen-IDs der Rollen werden app-lokal in dieser App gespeichert (siehe BR-Rollen-Gruppen oben).')); ?></p>
    <form id="brstunden-capability-settings">
        <div class="brs-table-wrap flz-table-wrap">
            <table class="brs-matrix flz-table">
                <caption><?php p($l->t('Berechtigungsmatrix')); ?></caption>
                <thead><tr>
                    <th scope="col"><?php p($l->t('Berechtigung')); ?></th>
                    <?php foreach ($permissionRoles as $role => $roleLabel): ?>
                        <th scope="col"><?php p($roleLabel); ?></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                <?php foreach ($capabilities as $capability => [$label, $description]): ?>
                    <?php $selected = is_array($assignments[$capability] ?? null) ? $assignments[$capability] : []; ?>
                    <tr data-capability="<?php p($capability); ?>">
                        <th scope="row"><?php p($label); ?> <small><?php p($description); ?></small></th>
                        <?php foreach ($permissionRoles as $role => $roleLabel): ?>
                            <td><label>
                                <input type="checkbox" name="<?php p($capability); ?>[]" value="<?php p($role); ?>" <?php if (in_array($role, $selected, true)): ?>checked<?php endif; ?> aria-label="<?php p($l->t('%1$s: %2$s', [$label, $roleLabel])); ?>">
                                <?php p($roleLabel); ?>
                            </label></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <button type="submit" class="primary"><?php p($l->t('Berechtigungen speichern')); ?></button>
        <p id="brstunden-capability-status" role="status" aria-live="polite"></p>
    </form>
</section>

<section class="section brs-admin" aria-labelledby="brstunden-document-heading">
    <h2 id="brstunden-document-heading">Abrechnungsdokument</h2>
    <p><?php p($l->t('Pflege hier ausschließlich die organisationsbezogenen Stammdaten und optionalen Texte. Feste Formularbestandteile wie Mitglied, Monat, BR-/Fortbildungsstunden, Gesamtsumme und Unterschrift sowie alle Berechnungen bleiben unveränderlich.')); ?></p>
    <p><?php p($l->t('Freigegeben ist Vorlage v')); ?><?php p((string)($approvedDocument['version'] ?? 1)); ?>. Ausgabelocale: <strong><?php p((string)($approvedDocument['outputLocale'] ?? 'de-DE')); ?></strong>. <?php p($l->t('Ein Entwurf verändert laufende PDF-Exporte erst nach ausdrücklicher Freigabe.')); ?></p>
    <?php if ($draftDocument !== null): ?>
        <p role="status"><?php p($l->t('Entwurf für Vorlage v')); ?><?php p((string)$draftDocument['version']); ?> vorhanden.</p>
    <?php endif; ?>

    <form id="brstunden-document-settings">
        <div class="brs-document-grid">
            <label>Organisationsname
                <input name="organizationName" type="text" maxlength="160" required value="<?php p((string)($editedDocument['organizationName'] ?? '')); ?>">
            </label>
            <label>Ausstellungsort
                <input name="issuePlace" type="text" maxlength="120" required value="<?php p((string)($editedDocument['issuePlace'] ?? '')); ?>">
            </label>
            <label class="brs-document-wide">Organisationsanschrift
                <textarea name="organizationAddress" maxlength="500" rows="2" required><?php p((string)($editedDocument['organizationAddress'] ?? '')); ?></textarea>
            </label>
            <label>Optionaler Einleitungstext
                <textarea name="introText" maxlength="800" rows="2"><?php p((string)($editedDocument['introText'] ?? '')); ?></textarea>
            </label>
            <label><?php p($l->t('Optionaler Fußtext')); ?>
                <textarea name="footerText" maxlength="800" rows="2"><?php p((string)($editedDocument['footerText'] ?? '')); ?></textarea>
            </label>
        </div>
        <p class="brs-document-hint"><?php p($l->t('Zulässige, nicht ausführbare Platzhalter:')); ?> <?php p(implode(', ', array_map(static fn(string $name): string => '{{' . $name . '}}', $allowedPlaceholders))); ?></p>
        <div class="brs-document-actions">
            <button type="button" id="brstunden-document-preview"><?php p($l->t('Vorschau aktualisieren')); ?></button>
            <button type="submit" class="primary"><?php p($l->t('Entwurf speichern')); ?></button>
            <button type="button" id="brstunden-document-approve" <?php if ($draftDocument === null): ?>disabled<?php endif; ?>><?php p($l->t('Entwurf freigeben')); ?></button>
        </div>
        <p id="brstunden-document-status" role="status" aria-live="polite"></p>
    </form>

    <form id="brstunden-locale-settings">
        <label for="brstunden-output-locale"><?php p($l->t('Ausgabelocale für Abrechnungen, Reminder und Datumsangaben')); ?>
            <select id="brstunden-output-locale" name="output_locale">
                <option value="" <?php if ($configuredLocale === ''): ?>selected<?php endif; ?>><?php p($l->t('System übernehmen')); ?> (<?php p($outputLocale); ?>)</option>
                <?php foreach ($supportedLocales as $locale): ?>
                    <option value="<?php p((string)$locale); ?>" <?php if ($configuredLocale === (string)$locale): ?>selected<?php endif; ?>><?php p((string)$locale); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="primary"><?php p($l->t('Ausgabelocale speichern')); ?></button>
        <p id="brstunden-locale-status" role="status" aria-live="polite"></p>
    </form>

    <section class="brs-document-preview" aria-labelledby="brstunden-document-preview-heading">
        <h3 id="brstunden-document-preview-heading"><?php p($l->t('Vorschau mit synthetischen Beispieldaten')); ?></h3>
        <p><strong id="brstunden-preview-organization"></strong></p>
        <p id="brstunden-preview-address"></p>
        <p id="brstunden-preview-intro"></p>
        <p><?php p($l->t('Abrechnung für Beispielmitglied')); ?> · Juli 2026 · <?php p($l->t('BR 1,5 Stunden')); ?> · <?php p($l->t('Fortbildung 0,5 Stunden')); ?> · <?php p($l->t('Gesamt 2 Stunden')); ?></p>
        <p id="brstunden-preview-issue"></p>
        <p id="brstunden-preview-footer"></p>
    </section>
</section>

<section class="section brs-admin brs-admin-wide" aria-labelledby="brstunden-form-heading">
    <h2 id="brstunden-form-heading"><?php p($l->t('Eigenes PDF-Formular')); ?></h2>
    <p><?php p($l->t('Optional kann statt des integrierten Standardformulars ein eigenes PDF-Formular verwendet werden. Lade es hoch und markiere pro Feld die Stelle, an die der Wert eingetragen wird.')); ?></p>
    <form id="brstunden-form-settings">
        <fieldset class="brs-form-mode">
            <legend><?php p($l->t('Formularmodus')); ?></legend>
            <label><input type="radio" name="formMode" value="builtin" <?php if ($formMode === 'builtin'): ?>checked<?php endif; ?>> <?php p($l->t('Integriertes Standardformular')); ?></label>
            <label><input type="radio" name="formMode" value="custom-pdf" <?php if ($formMode === 'custom-pdf'): ?>checked<?php endif; ?>> <?php p($l->t('Eigenes PDF-Formular')); ?></label>
        </fieldset>
        <div class="brs-form-upload">
            <label for="brstunden-form-file"><?php p($l->t('PDF-Formular auswählen (maximal 5 MiB)')); ?></label>
            <input type="file" id="brstunden-form-file" accept="application/pdf,.pdf">
            <button type="button" id="brstunden-form-upload"><?php p($l->t('Formular hochladen')); ?></button>
            <p id="brstunden-form-upload-status" role="status" aria-live="polite"></p>
        </div>
        <div id="brstunden-form-preview" class="brs-form-preview" <?php if ($formMode !== 'custom-pdf'): ?>hidden<?php endif; ?>>
            <h3><?php p($l->t('Vorschau: Eintragsstellen markieren')); ?></h3>
            <p><?php p($l->t('Ziehe einen Rahmen um die Eintragsstelle. Wähle anschließend das Feld und bestätige mit „Übernehmen“. Die Rahmen zeigen Beispieltexte.')); ?></p>
            <p><?php p($l->t('Ziehe die Markierung zum Verschieben oder die Ecke zum Ändern der Größe. Klicke auf die Markierung, um in der Spalte rechts vom Dokument Schriftart und Schriftgröße zu ändern oder die Markierung zu entfernen.')); ?></p>
            <p id="brstunden-form-status" role="status" aria-live="polite"></p>
            <label for="brstunden-form-active-field"><?php p($l->t('Aktives Feld')); ?></label>
            <select id="brstunden-form-active-field">
                <?php foreach ($anchorFields as $field): ?>
                    <option value="<?php p($field); ?>"><?php p($l->t($anchorLabels[$field] ?? $field)); ?><?php if (in_array($field, $anchorRequired, true)): ?> *<?php endif; ?></option>
                <?php endforeach; ?>
            </select>
            <div class="brs-form-workbench">
                <div id="brstunden-form-pages" class="brs-form-pages"></div>
                <aside id="brstunden-form-sidepanel" class="brs-form-sidepanel" aria-labelledby="brstunden-form-sidepanel-heading" hidden>
                    <h4 id="brstunden-form-sidepanel-heading"><?php p($l->t('Markierung bearbeiten')); ?></h4>
                    <p id="brstunden-form-sidepanel-field" class="brs-form-sidepanel-field"></p>
                    <label for="brstunden-marker-font"><?php p($l->t('Schriftart')); ?></label>
                    <select id="brstunden-marker-font">
                        <?php foreach (PdfOverlayRenderer::FONTS as $font): ?>
                            <option value="<?php p($font); ?>"><?php p($font); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="brstunden-marker-size"><?php p($l->t('Schriftgröße')); ?></label>
                    <input id="brstunden-marker-size" type="number" min="<?php p((string)PdfOverlayRenderer::MIN_FONT_SIZE); ?>" max="<?php p((string)PdfOverlayRenderer::MAX_FONT_SIZE); ?>" step="1" value="12">
                    <button type="button" id="brstunden-marker-remove" class="brs-anchor-remove"><?php p($l->t('Markierung entfernen')); ?></button>
                    <p class="brs-form-sidepanel-hint"><?php p($l->t('Die Rahmen in der Vorschau zeigen Beispieltexte. Die Optionen gelten für die ausgewählte Markierung.')); ?></p>
                </aside>
            </div>
        </div>
        <details class="brs-form-coordinates flz-details">
            <summary><?php p($l->t('Koordinaten und Ausrichtung bearbeiten')); ?></summary>
            <p><?php p($l->t('Alternativ setzt ein Klick in die Vorschau das aktive Feld. Die Koordinaten gelten in PDF-Punkten ab der linken unteren Ecke.')); ?></p>
            <div class="brs-table-wrap flz-table-wrap">
                <table class="brs-anchor-table flz-table" id="brstunden-anchor-table">
                    <caption><?php p($l->t('Markierungen (* = Pflichtfeld)')); ?></caption>
                    <thead><tr>
                        <th scope="col"><?php p($l->t('Feld')); ?></th>
                        <th scope="col"><?php p($l->t('Seite')); ?></th>
                        <th scope="col">x (pt)</th>
                        <th scope="col">y (pt)</th>
                        <th scope="col"><?php p($l->t('Breite (pt)')); ?></th>
                        <th scope="col"><?php p($l->t('Höhe (pt)')); ?></th>
                        <th scope="col"><?php p($l->t('Schriftart')); ?></th>
                        <th scope="col"><?php p($l->t('Schriftgröße')); ?></th>
                        <th scope="col"><?php p($l->t('Ausrichtung')); ?></th>
                        <th scope="col"><?php p($l->t('Aktionen')); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($anchorFields as $field): ?>
                        <?php $anchor = is_array($formAnchors[$field] ?? null) ? $formAnchors[$field] : null; ?>
                        <?php $defaults = $anchorDefaults[$field] ?? ['align' => 'left', 'size' => 12]; ?>
                        <tr data-anchor-field="<?php p($field); ?>">
                            <th scope="row"><?php p($l->t($anchorLabels[$field] ?? $field)); ?><?php if (in_array($field, $anchorRequired, true)): ?> *<?php endif; ?></th>
                            <td><input type="number" name="anchor-page" min="1" step="1" value="<?php p((string)($anchor['page'] ?? 1)); ?>" aria-label="<?php p($l->t('Seite für %s', [$anchorLabels[$field] ?? $field])); ?>"></td>
                            <td><input type="number" name="anchor-x" min="0" step="0.05" value="<?php p((string)($anchor['x'] ?? 0)); ?>" aria-label="x (pt) <?php p($l->t('für %s', [$anchorLabels[$field] ?? $field])); ?>"></td>
                            <td><input type="number" name="anchor-y" min="0" step="0.1" value="<?php p((string)($anchor['y'] ?? 0)); ?>" aria-label="y (pt) <?php p($l->t('für %s', [$anchorLabels[$field] ?? $field])); ?>"></td>
                            <td><input type="number" name="anchor-width" min="0.1" step="0.1" value="<?php p((string)($anchor['width'] ?? '')); ?>" aria-label="<?php p($l->t('Breite für %s', [$l->t($anchorLabels[$field] ?? $field)])); ?>"></td>
                            <td><input type="number" name="anchor-height" min="0.1" step="0.1" value="<?php p((string)($anchor['height'] ?? '')); ?>" aria-label="<?php p($l->t('Höhe für %s', [$l->t($anchorLabels[$field] ?? $field)])); ?>"></td>
                            <td><select name="anchor-font" aria-label="<?php p($l->t('Schriftart für %s', [$l->t($anchorLabels[$field] ?? $field)])); ?>">
                                <?php foreach (PdfOverlayRenderer::FONTS as $font): ?>
                                    <option value="<?php p($font); ?>" <?php if (($anchor['font'] ?? PdfOverlayRenderer::FONTS[0]) === $font): ?>selected<?php endif; ?>><?php p($font); ?></option>
                                <?php endforeach; ?>
                            </select></td>
                            <td><input type="number" name="anchor-size" min="<?php p((string)PdfOverlayRenderer::MIN_FONT_SIZE); ?>" max="<?php p((string)PdfOverlayRenderer::MAX_FONT_SIZE); ?>" step="1" value="<?php p((string)($anchor['size'] ?? $defaults['size'])); ?>" aria-label="<?php p($l->t('Schriftgröße für %s', [$anchorLabels[$field] ?? $field])); ?>"></td>
                            <td><select name="anchor-align" aria-label="<?php p($l->t('Ausrichtung für %s', [$anchorLabels[$field] ?? $field])); ?>">
                                <option value="left" <?php if (($anchor['align'] ?? $defaults['align']) === 'left'): ?>selected<?php endif; ?>><?php p($l->t('links')); ?></option>
                                <option value="right" <?php if (($anchor['align'] ?? $defaults['align']) === 'right'): ?>selected<?php endif; ?>><?php p($l->t('rechts')); ?></option>
                                <option value="center" <?php if (($anchor['align'] ?? $defaults['align']) === 'center'): ?>selected<?php endif; ?>><?php p($l->t('zentriert')); ?></option>
                            </select></td>
                            <td><button type="button" class="brs-anchor-remove" <?php if ($anchor === null): ?>disabled<?php endif; ?>><?php p($l->t('Markierung entfernen')); ?></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
        <p><?php p($l->t('Die Markierungen werden mit dem Entwurf gespeichert und erst nach Freigabe für Abrechnungen verwendet.')); ?></p>
    </form>
    <div hidden id="brstunden-form-state" data-form-state="<?php p(json_encode($formState, JSON_THROW_ON_ERROR)); ?>"></div>
</section>
<?php require __DIR__ . '/partials/backend/demo-panel.php'; ?>
