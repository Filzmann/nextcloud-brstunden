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
        <details id="brs-signature" class="flz-details">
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

