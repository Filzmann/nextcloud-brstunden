import { readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import assert from 'node:assert/strict';
import { brstundenTemplateSource } from '../Support/template-source.mjs';

// Szenarien für den zentralen pdfjs-Loader aus dem Kategorie-A-Bundle
// (js/shared/pdfjs-loader.js -> window.OCA.BrStunden.Shared.pdfjs):
// Asset-URLs, lazy load, Worker-/Font-/CMap-Konfiguration, Caching und der
// Fehler, wenn OC.linkTo fehlt. Außerdem Vertragschecks, dass der App-Code
// (js/admin-form.js) den Loader nicht mehr app-lokal importiert.

const appRoot = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const loaderFile = resolve(appRoot, 'js/shared/pdfjs-loader.js');
const loaderSource = readFileSync(loaderFile, 'utf8');
const stubUrl = pathToFileURL(resolve(appRoot, 'tests/js/fixtures/pdfjs-module-stub.mjs')).href;

function createLoader({ withLinkTo = true, stubModule = false } = {}) {
    const moduleImports = [];
    const window = {};
    window.window = window;
    window.OC = {};
    if (withLinkTo) {
        window.OC.linkTo = (app, path) => {
            assert.equal(app, 'brstunden', 'assetUrl muss die eigene App-Adresse verwenden.');
            if (stubModule && path === 'js/vendor/pdfjs/pdf.min.mjs') {
                moduleImports.push(path);
                return stubUrl; // im Test importierbar
            }
            return `/index.php/apps/${app}/${path}`;
        };
    }
    // Das Bundle ist eine IIFE über dem globalen window; dynamic import() bleibt
    // echt und wird über die linkTo-Abbildung auf das Stub-Modul geleitet.
    new Function('window', loaderSource)(window);
    return { window, moduleImports, pdfjs: window.OCA.BrStunden.Shared.pdfjs };
}

// 1. Export und Asset-URLs
{
    const { pdfjs } = createLoader();
    assert.equal(typeof pdfjs.load, 'function');
    assert.equal(typeof pdfjs.assetUrl, 'function');
    assert.equal(pdfjs.assetUrl('pdf.min.mjs'), '/index.php/apps/brstunden/js/vendor/pdfjs/pdf.min.mjs');
    assert.equal(pdfjs.assetUrl('pdf.worker.min.mjs'), '/index.php/apps/brstunden/js/vendor/pdfjs/pdf.worker.min.mjs');
    assert.equal(pdfjs.assetUrl('standard_fonts/'), '/index.php/apps/brstunden/js/vendor/pdfjs/standard_fonts/');
    assert.equal(pdfjs.assetUrl('cmaps/'), '/index.php/apps/brstunden/js/vendor/pdfjs/cmaps/');
}

// 2. Lazy load + Worker-/Font-/CMap-URLs + Caching
{
    const { pdfjs, moduleImports } = createLoader({ stubModule: true });
    assert.equal(moduleImports.length, 0, 'Vor dem ersten load() darf kein Import stattfinden.');
    const module = await pdfjs.load();
    assert.equal(moduleImports.length, 1, 'load() muss pdf.min.mjs genau einmal importieren.');
    assert.equal(moduleImports[0], 'js/vendor/pdfjs/pdf.min.mjs');
    assert.equal(module.GlobalWorkerOptions.workerSrc, '/index.php/apps/brstunden/js/vendor/pdfjs/pdf.worker.min.mjs');
    assert.equal(module.GlobalWorkerOptions.standardFontDataUrl, '/index.php/apps/brstunden/js/vendor/pdfjs/standard_fonts/');
    assert.equal(module.GlobalWorkerOptions.cMapUrl, '/index.php/apps/brstunden/js/vendor/pdfjs/cmaps/');
    assert.equal(module.GlobalWorkerOptions.cMapPacked, true);
    const again = await pdfjs.load();
    assert.equal(again, module, 'load() muss das Modul gecacht zurückgeben.');
    assert.equal(moduleImports.length, 1, 'Ein wiederholtes load() darf nicht erneut importieren.');
    await pdfjs.load({ fresh: true });
    assert.equal(moduleImports.length, 2, 'load({fresh:true}) muss erneut importieren.');
}

// 3. Fehler, wenn OC.linkTo fehlt
{
    const { pdfjs } = createLoader({ withLinkTo: false });
    assert.throws(() => pdfjs.assetUrl('pdf.min.mjs'), /Die lokale PDF\.js-Adresse konnte nicht erzeugt werden\./);
    assert.throws(() => pdfjs.load(), /Die lokale PDF\.js-Adresse konnte nicht erzeugt werden\./);
}

// 4. App-Code-Vertrag: zentraler Loader statt app-lokalem pdf.min.mjs-Import
{
    const adminForm = readFileSync(resolve(appRoot, 'js/admin-form.js'), 'utf8');
    assert.ok(adminForm.includes('window.OCA.BrStunden.Shared.pdfjs.load'), 'admin-form.js muss den zentralen Shared-pdfjs-Loader verwenden.');
    assert.ok(!adminForm.includes('js/vendor/pdfjs/pdf.min.mjs'), 'admin-form.js darf pdf.min.mjs nicht mehr direkt importieren.');
    assert.ok(!adminForm.includes('GlobalWorkerOptions'), 'admin-form.js darf GlobalWorkerOptions nicht mehr selbst konfigurieren.');

    const adminTemplate = readFileSync(resolve(appRoot, 'templates/admin.php'), 'utf8');
    const loaderPos = adminTemplate.indexOf("script('brstunden', 'shared/pdfjs-loader')");
    const consumerPos = adminTemplate.indexOf("script(Application::APP_ID, 'admin-form')");
    assert.ok(loaderPos >= 0, 'admin.php muss shared/pdfjs-loader laden.');
    assert.ok(consumerPos >= 0 && loaderPos < consumerPos, 'admin.php muss shared/pdfjs-loader vor admin-form laden.');

    const indexTemplate = brstundenTemplateSource(appRoot);
    const indexLoaderPos = indexTemplate.indexOf("script('brstunden', 'shared/pdfjs-loader')");
    const indexConsumerPos = indexTemplate.indexOf("script('brstunden', 'modules/api')");
    assert.ok(indexLoaderPos >= 0 && indexConsumerPos >= 0 && indexLoaderPos < indexConsumerPos, 'index.php muss shared/pdfjs-loader vor dem ersten Konsumenten laden.');
}

console.log('pdfjs-loader smoke passed');
