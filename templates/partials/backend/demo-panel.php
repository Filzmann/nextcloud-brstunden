<?php

declare(strict_types=1);

/** @var array $_ Template-Variablen aus OCA\BrStunden\Settings\Admin::getForm() */
$demoActive = (bool)($_['demoActive'] ?? false);
?>
<section id="brstunden-demo-section" class="section brs-admin" aria-labelledby="brstunden-demo-heading">
    <h2 id="brstunden-demo-heading"><?php p($l->t('BR-Stunden: Demo-Pack')); ?></h2>
    <p><?php p($l->t('Das Pack legt zwei synthetische Demo-BR-Mitglieder (flz-demo-brstunden-*) mit Demo-Zeiteinträgen des laufenden Jahres an. Es wird ausschließlich nach dieser Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Fremde Konten und schreibgeschützte Gruppen werden vor der ersten Änderung abgewiesen.')); ?></p>
    <p id="brstunden-demo-status" class="brs-admin-status" role="status" aria-live="polite"><?php p($demoActive ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="brstunden-demo-notice" class="brs-admin-notice" role="status" aria-live="polite" hidden></p>
    <label class="brs-demo-confirm"><input id="brstunden-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    <button id="brstunden-demo-install" type="button" class="primary" disabled><?php p($l->t('BR-Stunden-Demo-Pack installieren')); ?></button>
    <label class="brs-demo-confirm"><input id="brstunden-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    <button id="brstunden-demo-cleanup" type="button" disabled><?php p($l->t('BR-Stunden-Demo-Pack entfernen')); ?></button>
</section>
