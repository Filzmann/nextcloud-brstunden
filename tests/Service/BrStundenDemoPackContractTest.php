<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$service = file_get_contents($root . '/lib/Service/BrStundenDemoPackService.php');
$command = file_get_contents($root . '/lib/Command/SeedDemoCommand.php');
$cleanupCommand = file_get_contents($root . '/lib/Command/CleanupDemoCommand.php');
$controller = file_get_contents($root . '/lib/Controller/DemoAdminController.php');
$routes = file_get_contents($root . '/appinfo/routes.php');
$info = file_get_contents($root . '/appinfo/info.xml');
$application = file_get_contents($root . '/lib/AppInfo/Application.php');
$listener = file_get_contents($root . '/lib/Listener/DemoContentStateChangedListener.php');
$template = file_get_contents($root . '/templates/admin.php');
$partial = file_get_contents($root . '/templates/partials/backend/demo-panel.php');
$adminSettings = file_get_contents($root . '/lib/Settings/Admin.php');
$adminJs = file_get_contents($root . '/js/admin-demo.js');
if (in_array(false, [$service, $command, $cleanupCommand, $controller, $routes, $info, $application, $listener, $template, $partial, $adminSettings, $adminJs], true)) throw new RuntimeException('BRStunden-Demo-Pack ist unvollständig.');

// DemoContentPackInterface-Vertrag (flz_shared V1, DC-01).
foreach (['DemoContentPackInterface', 'function packId(', 'function install(', 'function cleanup(', 'function isActive(', 'function setActive(', 'demo_content_active'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("DemoContentPackInterface-Vertrag fehlt: {$contract}");
foreach (['DemoAccountProvisioningService', '->provision(self::PACK_ID', '->cleanup(self::PACK_ID)', "PACK_ID = 'brstunden-demo'", 'flz-demo-brstunden-'] as $contract) if (!str_contains($service, $contract)) throw new RuntimeException("Demo-Pack-Vertrag fehlt: {$contract}");
// Nur synthetische Demo-Daten; keine SQL-Fragmente aus Requestdaten.
if (!str_contains($service, 'brs_hour_entries') && !str_contains($service, 'HourEntryRepository')) throw new RuntimeException('Das Demo-Pack muss app-eigene Demo-Zeiteinträge anlegen.');
foreach (['->install()', 'brstunden:demo:seed'] as $contract) if (!str_contains($command, $contract)) throw new RuntimeException("Seed-Command delegiert nicht: {$contract}");
foreach (['->cleanup()', 'brstunden:demo:cleanup'] as $contract) if (!str_contains($cleanupCommand, $contract)) throw new RuntimeException("Cleanup-Command delegiert nicht: {$contract}");
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', "'verb' => 'POST'"] as $contract) if (!str_contains($routes, $contract)) throw new RuntimeException("Demo-Route fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'DemoContentStateChangedListener'] as $contract) if (!str_contains($application, $contract)) throw new RuntimeException("DemoContentStateChangedEvent-Listener-Registrierung fehlt: {$contract}");
foreach (['DemoContentStateChangedEvent', 'setActive($event->isActive())'] as $contract) if (!str_contains($listener, $contract)) throw new RuntimeException("Demo-Event-Listener fehlt: {$contract}");
foreach (['<command>OCA\\BrStunden\\Command\\SeedDemoCommand</command>', '<command>OCA\\BrStunden\\Command\\CleanupDemoCommand</command>', '<admin>OCA\\BrStunden\\Settings\\Admin</admin>', '<admin-section>OCA\\BrStunden\\Settings\\AdminSection</admin-section>'] as $contract) if (!str_contains($info, $contract)) throw new RuntimeException("Admin-/Command-Registrierung fehlt: {$contract}");
foreach (['private function isAdmin()', '$this->groups->isAdmin(', 'Http::STATUS_FORBIDDEN', 'Http::STATUS_BAD_REQUEST', '$confirmed !== true', 'function install(', 'function cleanup('] as $contract) if (!str_contains($controller, $contract)) throw new RuntimeException("Adminschutz fehlt: {$contract}");
if (str_contains($controller, 'NoCSRFRequired') || str_contains($controller, 'NoAdminRequired')) throw new RuntimeException('Demo-Admin-Endpunkte müssen CSRF- und Admin-Schutz behalten.');
foreach (['id="brstunden-demo-status"', 'id="brstunden-demo-install"', 'id="brstunden-demo-cleanup"', 'id="brstunden-demo-confirm"', 'id="brstunden-demo-cleanup-confirm"', 'aria-live="polite"', 'role="status"'] as $contract) if (!str_contains($partial, $contract)) throw new RuntimeException("Demo-Adminoberfläche fehlt: {$contract}");
if (!str_contains($template, "partials/backend/demo-panel.php") || !str_contains($template, "script(Application::APP_ID, 'admin-demo')")) throw new RuntimeException('Das Admin-Template muss das Demo-Partial und das Demo-JS einbinden.');
if (!str_contains($adminSettings, 'demoActive')) throw new RuntimeException('Der Admin-Settings-Service muss den Demo-Status an das Template übergeben.');
foreach (['/api/admin/demo-pack/install', '/api/admin/demo-pack/cleanup', 'requesttoken', 'confirmed'] as $contract) if (!str_contains($adminJs, $contract)) throw new RuntimeException("Demo-Admin-JS fehlt: {$contract}");

echo "BrStundenDemoPackContractTest: OK\n";
