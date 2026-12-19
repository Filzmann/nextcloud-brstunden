<?php

declare(strict_types=1);

$css = file_get_contents(__DIR__ . '/../../css/style.css');
if ($css === false) {
    throw new RuntimeException('BRStunden-Stylesheet konnte nicht gelesen werden.');
}
// Shell-Basis (Vollbreite, Hintergrund, Scrolling, [hidden], Fokus) kommt aus
// .flz-app-shell (js/shared/app-shell.js): Die App-Root-Regel enthaelt nur noch
// das app-spezifische padding und dupliziert keine Basis-Deklarationen.
if (preg_match('/#brstunden-app\s*\{\s*padding:\s*24px;\s*\}/s', $css) !== 1) {
    throw new RuntimeException('BRStunden-App-Root muss sein app-spezifisches padding behalten.');
}
if (preg_match('/#brstunden-app\s*\{[^}]*(box-sizing|width|max-width|height|min-height|overflow-y|overflow-x|background)\s*:/s', $css) === 1) {
    throw new RuntimeException('BRStunden-App-Root dupliziert die Shell-Basis aus .flz-app-shell.');
}
if (str_contains($css, '#brstunden-app section[hidden]')) {
    throw new RuntimeException('Die [hidden]-Regel des App-Roots kommt aus .flz-app-shell [hidden].');
}

echo "LayoutSmokeTest: OK\n";
