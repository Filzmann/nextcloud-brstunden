<?php
script('brstunden', 'shared/api-client');
script('brstunden', 'shared/pdfjs-loader');
script('brstunden', 'modules/api');
script('brstunden', 'shared/model');
script('brstunden', 'models/hour-entry');
script('brstunden', 'shared/repository');
script('brstunden', 'repositories/hour-repository');
script('brstunden', 'shared/ui');
script('brstunden', 'modules/format');
script('brstunden', 'modules/overview');
script('brstunden', 'modules/persistent-horizontal-scroll');
script('brstunden', 'main');
style('brstunden', 'style');
?>

<div id="brstunden-app">
    <div class="orgsuite-host" data-orgsuite data-suite="br" data-current-app="brstunden"></div>
    <header class="brs-head">
        <h1><?php p($l->t('BR-Stunden')); ?></h1>
        <div class="brs-controls">
            <label>
                <?php p($l->t('Jahr')); ?>
                <select id="brs-year"></select>
            </label>
        </div>
    </header>

    <div role="tablist" aria-label="<?php p($l->t('BR-Stunden')); ?>" id="brs-tabs">
        <button type="button" role="tab" id="brs-tab-stunden" aria-selected="true" aria-controls="brs-panel-stunden"><?php p($l->t('BR-Stunden')); ?></button>
        <button type="button" role="tab" id="brs-tab-einstellungen" aria-selected="false" aria-controls="brs-panel-einstellungen" tabindex="-1"><?php p($l->t('Einstellungen')); ?></button>
    </div>

    <div id="brs-notice" class="brs-notice" hidden></div>

    <section id="brs-panel-stunden" role="tabpanel" aria-labelledby="brs-tab-stunden">
    <section class="brs-entry">
        <h2><?php p($l->t('Stunden eintragen oder korrigieren')); ?></h2>
        <form id="brs-entry-form">
            <label>
                <?php p($l->t('Monat')); ?>
                <select id="brs-entry-month"></select>
            </label>
            <label>
                <?php p($l->t('BR-Stunden')); ?>
                <input id="brs-entry-hours" type="number" min="0" max="744" step="0.25" inputmode="decimal">
            </label>
            <label>
                <?php p($l->t('davon freigestellt')); ?>
                <input id="brs-entry-released-hours" type="number" min="0" max="744" step="0.25" inputmode="decimal">
            </label>
            <label>
                <?php p($l->t('FoBi-Stunden')); ?>
                <input id="brs-entry-fobi-hours" type="number" min="0" max="744" step="0.25" inputmode="decimal" value="0">
            </label>
            <label>
                Notiz
                <input id="brs-entry-note" type="text" maxlength="1000">
            </label>
            <button type="submit" id="brs-save-entry"><?php p($l->t('Speichern')); ?></button>
            <button type="button" id="brs-delete-entry" disabled><?php p($l->t('Löschen')); ?></button>
            <button type="button" id="brs-download-payroll" disabled>PDF</button>
        </form>
        <details id="brs-signature">
            <summary><?php p($l->t('Grafische Unterschrift hinzufügen (optional)')); ?></summary>
            <p class="brs-signature-hint"><?php p($l->t('Die Unterschrift wird nur für diese eine PDF verwendet und nicht auf dem Server gespeichert.')); ?></p>
            <label for="brs-signature-file"><?php p($l->t('Bilddatei auswählen')); ?>
                <input type="file" id="brs-signature-file" accept="image/*">
            </label>
            <div class="brs-signature-pad-wrap">
                <span id="brs-signature-pad-label"><?php p($l->t('Oder hier zeichnen')); ?></span>
                <canvas id="brs-signature-pad" width="320" height="120" aria-labelledby="brs-signature-pad-label"></canvas>
                <button type="button" id="brs-signature-clear"><?php p($l->t('Unterschrift löschen')); ?></button>
            </div>
        </details>
    </section>

    <section id="brs-overview" class="brs-overview"></section>

    <section id="brs-reminders" class="brs-reminders" hidden>
        <div class="brs-section-head">
            <h2>Erinnerungen</h2>
            <button type="button" id="brs-load-reminders"><?php p($l->t('Prüfen')); ?></button>
        </div>
        <div id="brs-reminder-preview" class="brs-reminder-preview"></div>
    </section>
    <div class="brs-persistent-scroll-track" data-persistent-horizontal-scroll-track tabindex="0" role="region" aria-label="Tabelle horizontal scrollen" hidden><div data-persistent-horizontal-scroll-spacer></div></div>
    </section>

    <section id="brs-panel-einstellungen" role="tabpanel" aria-labelledby="brs-tab-einstellungen" hidden>
        <section class="brs-profile">
            <h2><?php p($l->t('Meine Adresse')); ?></h2>
            <p class="brs-hint"><?php p($l->t('Tragen Sie hier die vollständige Postanschrift ein (Straße und Hausnummer, PLZ, Ort). Sie wird im Nextcloud-Profil gespeichert und erscheint dort unter „Einstellungen“ → „Profil & Kontakt“ im Feld „Ort“ (Platzhalter „Your city“) — auch wenn dort nur „Ort“ steht, gehört die ganze Adresse hinein. Sichtbarkeit: „nur ich“.')); ?></p>
            <p class="brs-hint"><?php p($l->t('Aus der Adresse wird der Ausstellungsort (PLZ + Ort) für die Abrechnung ermittelt.')); ?></p>
            <form id="brs-address-form">
                <label for="brs-address"><?php p($l->t('Adresse')); ?></label>
                <textarea id="brs-address" name="address" rows="3" maxlength="500" placeholder="<?php p($l->t('Musterstraße 1, 12345 Musterstadt')); ?>"></textarea>
                <button type="submit" id="brs-save-address"><?php p($l->t('Adresse im Profil speichern')); ?></button>
            </form>
        </section>
    </section>
</div>
