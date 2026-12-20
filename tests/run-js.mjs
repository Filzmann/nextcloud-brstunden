import { dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { runJavaScriptSuite } from '../../test-harness/Support/js-runner.mjs';

const root = dirname(dirname(fileURLToPath(import.meta.url)));

runJavaScriptSuite({
    root,
    testFiles: [
        'tests/js/category-a-browser-consumer-smoke.mjs',
        'tests/js/pdfjs-loader-smoke.mjs',
        'tests/js/admin-demo-smoke.js',
        'tests/js/admin-settings-smoke.js',
        'tests/js/admin-form-smoke.js',
        'tests/js/model-smoke.js',
        'tests/js/hour-repository-smoke.js',
        'tests/js/main-workflow-smoke.js',
        'tests/js/entry-form-permission-smoke.js',
        'tests/js/overview-smoke.js',
        'tests/js/persistent-horizontal-scroll-smoke.js',
    ],
    successMessage: 'BRStunden JavaScript tests passed',
});
