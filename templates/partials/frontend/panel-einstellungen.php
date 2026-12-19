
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
