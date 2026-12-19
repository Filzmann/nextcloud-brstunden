<?php

declare(strict_types=1);

$workspaceRoot = dirname(__DIR__, 2);
require_once dirname(__DIR__) . '/vendor/flz-shared/php/vendor/autoload.php';
$appRoot = dirname(__DIR__);

spl_autoload_register(static function (string $class) use ($workspaceRoot, $appRoot): void {
    $prefixes = [
        'OCA\\LocalBase\\Tests\\Support\\' => $workspaceRoot . '/test-harness/Support/',
        'OCA\\FlzPermissionMatrix\\' => $workspaceRoot . '/flz_permission_matrix/lib/',
        'OCA\\FlzDataProtection\\' => $appRoot . '/tests/stubs/FlzDataProtection/',
        'OCA\\BrStunden\\' => $appRoot . '/lib/',
    ];

    foreach ($prefixes as $prefix => $directory) {
        if (!str_starts_with($class, $prefix)) continue;
        $file = $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) require_once $file;
        return;
    }
});

require_once $workspaceRoot . '/test-harness/Support/assertions.php';
require_once __DIR__ . '/Support/template_source.php';
require_once __DIR__ . '/unit/helpers.php';
