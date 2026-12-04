<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$template = file_get_contents($root . '/templates/index.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
if ($template === false || $info === false || $application === false) throw new RuntimeException('BRStunden-Vertragsdatei konnte nicht gelesen werden.');

// Store-Readiness: keine harten App-Abhängigkeiten mehr (unabhängige Installation,
// flz_permission_matrix und orgsuite sind optionale Integrationen).
if (str_contains($info, '<app>') || str_contains($info, '<navigations>')) throw new RuntimeException('info.xml darf keine hart kodierten App- oder Navigationsabhängigkeiten mehr deklarieren.');
if (!str_contains($info, '<nextcloud min-version="33" max-version="35"/>')) throw new RuntimeException('Die Nextcloud-Plattformabhängigkeit muss deklariert bleiben.');
if (preg_match('/<version>\d+\.\d+\.\d+<\/version>/', $info) !== 1) throw new RuntimeException('info.xml benötigt eine semantische Version.');
foreach (['<website>', '<bugs>', '<repository'] as $storeField) {
    if (!str_contains($info, $storeField)) throw new RuntimeException("Store-Metadaten fehlen in info.xml: {$storeField}");
}

// Das OrgSuite-Host-Element bleibt für die Suite-Integration erhalten; die
// orgsuite-Assets dürfen aber nicht hart aus dem App-Template geladen werden
// (orgsuite injiziert sie global, sobald es aktiv ist).
foreach (["script('orgsuite', 'suite-navigation')", "style('orgsuite', 'suite-navigation')"] as $forbidden) {
    if (str_contains($template, $forbidden)) throw new RuntimeException("Hart kodierte OrgSuite-Asset-Referenz im Template: {$forbidden}");
}
if (!str_contains($template, 'data-orgsuite data-suite="br" data-current-app="brstunden"')) throw new RuntimeException('Der OrgSuite-Host-Vertrag (data-orgsuite) fehlt im Template.');

// Standalone-Navigation: eigener Menüeintrag nur ohne aktives OrgSuite-Menü.
if (!str_contains($application, 'LoadAdditionalEntriesEvent') || !str_contains($application, 'StandaloneNavigationListener')) throw new RuntimeException('Der StandaloneNavigationListener muss in Application registriert sein.');
$listener = $root . '/lib/Listener/StandaloneNavigationListener.php';
if (!is_file($listener)) throw new RuntimeException('lib/Listener/StandaloneNavigationListener.php fehlt.');
$listenerSource = (string)file_get_contents($listener);
if (!str_contains($listenerSource, 'brstunden.page#index') || !str_contains($listenerSource, "'brstunden'")) throw new RuntimeException('Der Standalone-Eintrag muss die eigene App-Route und -ID verwenden.');

echo "BRStunden suite navigation test passed\n";
