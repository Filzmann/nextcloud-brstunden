<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$info = (string)file_get_contents($root . '/appinfo/info.xml');
$template = (string)file_get_contents($root . '/templates/admin.php');
$script = (string)file_get_contents($root . '/js/admin-settings.js');
$routes = (string)file_get_contents($root . '/appinfo/routes.php');
$documentController = (string)file_get_contents($root . '/lib/Controller/DocumentSettingsController.php');

foreach ([
    'hours.overview.read-own',
    'hours.overview.read',
    'hours.entry.read-own',
    'hours.entry.manage-own',
    'hours.payroll.export-own',
    'hours.payroll.export-foreign',
    'hours.reminders.read',
    'hours.entry.manage-foreign',
] as $capability) {
    if (!str_contains($template, $capability)) {
        throw new RuntimeException('Admin settings are missing capability ' . $capability);
    }
}
foreach (['member', 'chair', 'deputy'] as $role) {
    if (!str_contains($template, $role)) throw new RuntimeException('Admin settings are missing semantic role ' . $role);
    // Gruppenzuweisungen in Adminbereichen sind immer Comboboxen (Gruppensuche), nie Freitext.
    if (preg_match('/<input[^>]*name="role_' . $role . '"[^>]*type="text"/', $template) === 1
        || preg_match('/<input[^>]*type="text"[^>]*name="role_' . $role . '"/', $template) === 1) {
        throw new RuntimeException('BR-Rollen-Gruppen müssen als Combobox (select) gestaltet sein, nicht als Freitext: role_' . $role);
    }
    if (preg_match('/<select[^>]*name="role_' . $role . '"/', $template) !== 1) {
        throw new RuntimeException('BR-Rollen-Gruppe fehlt als select-Combobox: role_' . $role);
    }
}
if (!str_contains($template, '$groupOptions')) {
    throw new RuntimeException('Die Combobox-Optionen müssen serverseitig aus den Nextcloud-Gruppen befüllt werden (groupOptions).');
}
if (!str_contains($template, 'type="checkbox"') || !str_contains($template, 'data-capability')) {
    throw new RuntimeException('Capability assignments must use selection controls and never free-text groups.');
}
foreach (['<table', '<caption', 'scope="col"', 'scope="row"', 'Berechtigungsmatrix', "'Berechtigung'"] as $contract) {
    if (!str_contains($template, $contract)) {
        throw new RuntimeException('Capability assignments need the shared matrix contract (Berechtigungen als Zeilen, Gruppen als Spalten): ' . $contract);
    }
}
if (!str_contains($script, 'requesttoken') || !str_contains($script, 'PUT')) {
    throw new RuntimeException('Admin settings writes must use the CSRF-protected update endpoint.');
}
if (!str_contains($info, '<admin>OCA\BrStunden\Settings\Admin</admin>') || !str_contains($info, '<admin-section>OCA\BrStunden\Settings\AdminSection</admin-section>')) {
    throw new RuntimeException('BR-Stunden capability settings must be registered in native Nextcloud administration.');
}
foreach (['organizationName', 'organizationAddress', 'issuePlace', 'introText', 'footerText'] as $field) {
    if (!str_contains($template, 'name="' . $field . '"')) {
        throw new RuntimeException('Document administration is missing field ' . $field);
    }
}
foreach (['brstunden-document-settings', 'brstunden-document-preview', 'brstunden-document-approve'] as $id) {
    if (!str_contains($template, 'id="' . $id . '"')) {
        throw new RuntimeException('Document administration is missing accessible control ' . $id);
    }
}
if (!str_contains($template, 'Ausgabelocale') || !str_contains($template, 'Feste Formularbestandteile')) {
    throw new RuntimeException('Document administration must explain fixed semantics and the retained output locale.');
}
if (!str_contains($script, '/api/document-settings') || !str_contains($script, '/approve')) {
    throw new RuntimeException('Document draft and approval actions must use dedicated CSRF-protected admin endpoints.');
}
if (!str_contains($routes, "documentSettings#saveDraft") || !str_contains($routes, "documentSettings#approve")) {
    throw new RuntimeException('Document administration routes are missing.');
}
if (str_contains($documentController, 'NoAdminRequired') || str_contains($documentController, 'NoCSRFRequired')) {
    throw new RuntimeException('Document configuration must remain in the native admin and CSRF protection boundary.');
}
foreach (['brstunden-form-settings', 'brstunden-form-upload', 'brstunden-form-preview', 'brstunden-anchor-table', 'brstunden-form-state'] as $id) {
    if (!str_contains($template, 'id="' . $id . '"')) {
        throw new RuntimeException('Custom PDF form administration is missing accessible control ' . $id);
    }
}
foreach (['formMode', 'anchor-page', 'anchor-x', 'anchor-y', 'anchor-size', 'anchor-align'] as $field) {
    if (!str_contains($template, 'name="' . $field . '"')) {
        throw new RuntimeException('Custom PDF form administration is missing field ' . $field);
    }
}
if (!str_contains($template, "script(Application::APP_ID, 'admin-form')") || !is_file($root . '/js/admin-form.js')) {
    throw new RuntimeException('The custom form module must be loaded in the admin template.');
}
$loaderInclude = "script('brstunden', 'shared/pdfjs-loader')";
$loaderPos = strpos($template, $loaderInclude);
$formPos = strpos($template, "script(Application::APP_ID, 'admin-form')");
if ($loaderPos === false || $formPos === false || $loaderPos > $formPos || !is_file($root . '/js/shared/pdfjs-loader.js')) {
    throw new RuntimeException('The admin template must load the shared pdfjs-loader before the admin-form consumer.');
}
$adminFormScript = (string)file_get_contents($root . '/js/admin-form.js');
if (!str_contains($adminFormScript, 'window.OCA.BrStunden.Shared.pdfjs.load') || str_contains($adminFormScript, 'js/vendor/pdfjs/pdf.min.mjs')) {
    throw new RuntimeException('admin-form.js must use the central shared pdfjs-loader instead of a local pdf.min.mjs import.');
}
if (!str_contains($routes, "api#payrollPdfSigned") || !str_contains($routes, "'verb' => 'POST'")) {
    throw new RuntimeException('The signed payroll PDF route (POST) is missing.');
}
foreach (["documentSettings#uploadForm", "documentSettings#formPreview", "documentSettings#state", "documentSettings#saveForm"] as $route) {
    if (!str_contains($routes, $route)) {
        throw new RuntimeException('Custom form routes are missing: ' . $route);
    }
}

// Unabhängige Berechtigungen: Die drei BR-Rollen-Gruppen werden app-lokal im
// Adminbereich konfiguriert (keine Abhängigkeit von flz_permission_matrix).
foreach (['brstunden-role-settings', 'brstunden-role-status'] as $id) {
    if (!str_contains($template, 'id="' . $id . '"')) {
        throw new RuntimeException('Role group administration is missing accessible control ' . $id);
    }
}
foreach (['member', 'chair', 'deputy'] as $role) {
    if (!str_contains($template, 'name="role_' . $role . '"')) {
        throw new RuntimeException('Role group administration is missing input for role ' . $role);
    }
}
if (!str_contains($routes, 'roleSettings#update')) {
    throw new RuntimeException('The role group administration route is missing.');
}
if (!str_contains($script, '/api/role-settings')) {
    throw new RuntimeException('The admin script must persist role groups via the CSRF-protected role-settings endpoint.');
}
$roleController = (string)file_get_contents($root . '/lib/Controller/RoleSettingsController.php');
if (str_contains($roleController, 'NoAdminRequired') || str_contains($roleController, 'NoCSRFRequired')) {
    throw new RuntimeException('Role group configuration must remain in the native admin and CSRF protection boundary.');
}
if (str_contains($info, '<app>')) {
    throw new RuntimeException('info.xml must not declare hard app dependencies for store-ready standalone installation.');
}

// Render the actual template with Nextcloud's HTML escaping contract. A script's
// raw text retains &quot; while attribute values are decoded by the browser.
final class AdminTemplateApp
{
    public const APP_ID = 'brstunden';
}
class_alias(AdminTemplateApp::class, OCA\BrStunden\AppInfo\Application::class);
function script(string $app, string $asset): void
{
}
function style(string $app, string $asset): void
{
}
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
$stored = [
    'mode' => 'custom-pdf',
    'file' => 'form-templates/' . str_repeat('a', 64) . '.pdf',
    'anchors' => [
        'br_hours' => [
            'page' => 1,
            'x' => 210,
            'y' => 360,
            'size' => 12,
            'align' => 'right',
            'width' => 140,
            'height' => 26,
            'font' => 'Courier',
        ],
    ],
];
$_ = ['documentState' => ['form' => $stored]];
ob_start();
require $root . '/templates/admin.php';
$html = (string)ob_get_clean();
$dom = new DOMDocument();
$dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
$node = $dom->getElementById('brstunden-form-state');
$encoded = $node->hasAttribute('data-form-state') ? $node->getAttribute('data-form-state') : $node->textContent;
if (json_decode($encoded, true) !== $stored)
{
    throw new RuntimeException('The browser must receive decodable JSON for the saved PDF and its markers.');
}
$xpath = new DOMXPath($dom);
if ($xpath->query('//details[not(@open) and summary]//table[@id="brstunden-anchor-table"]')->length !== 1)
{
    throw new RuntimeException('Manual PDF coordinates must be accessible in a collapsed disclosure.');
}

foreach ([
    '//tr[@data-anchor-field="released_hours"]//select[@name="anchor-font"]',
    '//tr[@data-anchor-field="br_hours"]//select[@name="anchor-font"]/option[@selected and @value="Courier"]',
    '//tr[@data-anchor-field="br_hours"]//input[@name="anchor-x" and @step="0.05"]',
    '//tr[@data-anchor-field="br_hours"]//input[@name="anchor-width" and @value="140"]',
    '//tr[@data-anchor-field="br_hours"]//input[@name="anchor-height" and @value="26"]',
] as $control)
{
    if ($xpath->query($control)->length !== 1)
    {
        throw new RuntimeException('Keyboard editing must include the saved and optional fields: ' . $control);
    }
}

echo "AdminSettingsSmokeTest: OK\n";
