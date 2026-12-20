<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use OCA\LocalBase\Tests\Support\PhpTestRunner;

PhpTestRunner::run(
    root: dirname(__DIR__),
    lintDirectories: ['appinfo', 'lib', 'templates', 'tests'],
    testDirectories: ['tests/Contract', 'tests/Controller', 'tests/Listener', 'tests/Privacy', 'tests/Repository', 'tests/Service', 'tests/Ui', 'tests/unit'],
    testSuffixes: ['Test.php'],
    successMessage: 'BRStunden PHP tests passed',
    prependBootstrap: true,
);
