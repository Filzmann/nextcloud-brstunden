<?php
script('brstunden', 'shared/app-shell');
script('brstunden', 'shared/components');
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

<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/tabs.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-stunden.php'; ?>
<?php require __DIR__ . '/partials/frontend/panel-einstellungen.php'; ?>
</div>
