<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$template = (string)file_get_contents($root . '/templates/admin.php');
$partialPath = $root . '/templates/partials/backend/demo-panel.php';
$partial = is_file($partialPath) ? (string)file_get_contents($partialPath) : '';
$adminJs = (string)file_get_contents($root . '/js/admin-demo.js');
$routes = (string)file_get_contents($root . '/appinfo/routes.php');

// Demo-Sektion als Partial mit Template-Variablen, eingebunden aus admin.php.
if (!str_contains($template, "require __DIR__ . '/partials/backend/demo-panel.php'")) {
    throw new RuntimeException('Das Admin-Template muss das Demo-Partial über templates/partials/ einbinden.');
}
if (!str_contains($template, "script(Application::APP_ID, 'admin-demo')")) {
    throw new RuntimeException('Das Admin-Template muss das Demo-Admin-JS laden.');
}
foreach (['id="brstunden-demo-section"', 'id="brstunden-demo-status"', 'id="brstunden-demo-notice"', 'id="brstunden-demo-confirm"', 'id="brstunden-demo-install"', 'id="brstunden-demo-cleanup-confirm"', 'id="brstunden-demo-cleanup"'] as $id) {
    if (!str_contains($partial, $id)) {
        throw new RuntimeException('Demo-Adminoberfläche fehlt: ' . $id);
    }
}
foreach (['aria-live="polite"', 'role="status"', 'type="checkbox"', 'type="button"'] as $contract) {
    if (!str_contains($partial, $contract)) {
        throw new RuntimeException('Demo-Adminoberfläche muss semantisch und barrierefrei sein: ' . $contract);
    }
}
if (!str_contains($partial, '$_[') || !str_contains($partial, 'demoActive')) {
    throw new RuntimeException('Das Demo-Partial muss den Status über die Template-Variable demoActive erhalten.');
}
// Routen additiv registriert.
foreach (['demo_admin#install', 'demo_admin#cleanup', '/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup'] as $contract) {
    if (!str_contains($routes, $contract)) {
        throw new RuntimeException('Demo-Route fehlt: ' . $contract);
    }
}
// JS nutzt CSRF-Token und die bestätigte Admin-Endpunkte.
foreach (['requesttoken', '/apps/brstunden/api/admin/demo-pack/install', '/apps/brstunden/api/admin/demo-pack/cleanup', 'confirmed'] as $contract) {
    if (!str_contains($adminJs, $contract)) {
        throw new RuntimeException('Demo-Admin-JS-Vertrag fehlt: ' . $contract);
    }
}

// Partial rendern (Status-Variable als Template-Variable).
final class DemoTemplateApp
{
    public const APP_ID = 'brstunden';
}
class_alias(DemoTemplateApp::class, OCA\BrStunden\AppInfo\Application::class);
function p(string $value): void
{
    echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
$l = new class
{
    public function t(string $key, array $params = []): string
    {
        return vsprintf($key, $params);
    }
};
foreach ([true, false] as $active) {
    $_ = ['demoActive' => $active];
    ob_start();
    require $partialPath;
    $html = (string)ob_get_clean();
    $expected = $active ? 'Demo-Pack ist aktiv.' : 'Demo-Pack ist nicht aktiv.';
    if (!str_contains($html, $expected)) {
        throw new RuntimeException('Die Statusanzeige muss den Demo-Status anzeigen: ' . $expected);
    }
    $dom = new DOMDocument();
    $dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    $xpath = new DOMXPath($dom);
    foreach (['//*[@id="brstunden-demo-status" and @role="status" and @aria-live="polite"]', '//button[@id="brstunden-demo-install" and @type="button" and @disabled]', '//button[@id="brstunden-demo-cleanup" and @type="button" and @disabled]', '//input[@id="brstunden-demo-confirm" and @type="checkbox"]', '//input[@id="brstunden-demo-cleanup-confirm" and @type="checkbox"]'] as $control) {
        if ($xpath->query($control)->length !== 1) {
            throw new RuntimeException('Demo-Steuerelement fehlt oder ist nicht barrierefrei: ' . $control);
        }
    }
}

echo "DemoAdminSectionSmokeTest: OK\n";
