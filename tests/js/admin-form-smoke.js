const assert = require('assert');

// --- Minimaler DOM-/Fetch-Fake für admin-form.js ---

function makeElement(tag = 'div') {
    const el = {
        tagName: tag.toUpperCase(),
        children: [],
        listeners: {},
        style: {},
        dataset: {},
        value: '',
        textContent: '',
        hidden: false,
        disabled: false,
        checked: false,
        files: [],
        className: '',
        width: 0,
        height: 0,
        appendChild(child) { child.parentNode = this; this.children.push(child); return child; },
        removeChild(child) { this.children = this.children.filter((c) => c !== child); child.parentNode = null; return child; },
        remove() { if (this.parentNode) this.parentNode.removeChild(this); },
        focus() {},
        addEventListener(type, listener) { (this.listeners[type] = this.listeners[type] || []).push(listener); },
        dispatch(type, event) { for (const l of this.listeners[type] || []) l(event || {}); },
        querySelector(selector) { return this.querySelectorAll(selector)[0] || null; },
        querySelectorAll(selector) {
            const attrMatch = selector.match(/^tr\[data-anchor-field(?:="([^"]+)")?\]$/);
            if (attrMatch) return attrMatch[1] ? (this.rows || []).filter((r) => r.dataset.anchorField === attrMatch[1]) : (this.rows || []);
            const wanted = selector.startsWith('[name=') ? 'name:' + selector.slice(7, -2) : selector.startsWith('.') ? 'class:' + selector.slice(1) : 'tag:' + selector;
            if (wanted === 'rows') return this.rows || [];
            if (wanted.startsWith('name:')) return (this.named || []).filter((e) => e.name === wanted.slice(5));
            if (wanted.startsWith('class:')) return this.children.filter((c) => String(c.className).split(' ').includes(wanted.slice(6)));
            if (wanted.startsWith('tag:')) return this.children.filter((c) => c.tagName === wanted.slice(4).toUpperCase());
            return [];
        },
        getContext() { return {}; },
        getBoundingClientRect() { return {left: 0, top: 0, width: 640, height: 800}; },
        setAttribute() {},
    };
    return el;
}

function makeAnchorRow(field, anchor) {
    const row = makeElement('tr');
    row.dataset.anchorField = field;
    const mkInput = (name, value) => { const i = makeElement('input'); i.name = name; i.value = String(value); return i; };
    const mkSelect = (name, value) => { const s = makeElement('select'); s.name = name; s.value = String(value); return s; };
    const remove = makeElement('button');
    remove.className = 'brs-anchor-remove';
    remove.disabled = !anchor;
    row.named = [
        mkInput('anchor-page', anchor ? anchor.page : 1),
        mkInput('anchor-x', anchor ? anchor.x : 0),
        mkInput('anchor-y', anchor ? anchor.y : 0),
        mkInput('anchor-size', anchor ? anchor.size : 12),
        mkSelect('anchor-align', anchor ? anchor.align : 'left'),
    ];
    row.rows = [];
    row.children = [...row.named, remove];
    row.querySelectorAll = (selector) => {
        if (selector === 'input, select') return row.named;
        if (selector === '.brs-anchor-remove') return [remove];
        if (selector.startsWith('[name=')) return row.named.filter((e) => e.name === selector.slice(7, -2));
        return [];
    };
    row.querySelector = (selector) => row.querySelectorAll(selector)[0] || null;
    row.remove = remove;
    return row;
}

const FIELDS = ['member_name', 'member_address', 'month_label', 'issue_date', 'br_hours', 'fobi_hours', 'total_hours'];
const rows = FIELDS.map((f) => makeAnchorRow(f, f === 'br_hours' ? {page: 1, x: 455, y: 603, size: 12, align: 'right'} : null));

const elements = {
    'brstunden-form-settings': makeElement('form'),
    'brstunden-form-file': Object.assign(makeElement('input'), {files: [{name: 'formular.pdf'}]}),
    'brstunden-form-upload': makeElement('button'),
    'brstunden-form-upload-status': makeElement('p'),
    'brstunden-form-preview': makeElement('div'),
    'brstunden-form-pages': makeElement('div'),
    'brstunden-form-active-field': Object.assign(makeElement('select'), {value: 'br_hours'}),
    'brstunden-anchor-table': Object.assign(makeElement('table'), {rows}),
    'brstunden-form-status': makeElement('p'),
    'brstunden-form-state': Object.assign(makeElement('script'), {textContent: JSON.stringify({
        mode: 'custom-pdf',
        file: 'form-templates/' + 'a'.repeat(64) + '.pdf',
        pages: [{width: 595.28, height: 841.89}],
        anchors: {br_hours: {page: 1, x: 455, y: 603, size: 12, align: 'right'}},
        fields: FIELDS,
        required: ['member_name', 'month_label', 'br_hours', 'fobi_hours', 'total_hours'],
    })}),
};
elements['brstunden-form-settings'].querySelectorAll = (selector) => {
    if (selector === '[name="formMode"]') {
        const builtin = makeElement('input'); builtin.value = 'builtin'; builtin.checked = false;
        const custom = makeElement('input'); custom.value = 'custom-pdf'; custom.checked = true;
        return [builtin, custom];
    }
    return [];
};

let domReady = null;
global.document = {
    addEventListener(type, listener) { if (type === 'DOMContentLoaded') domReady = listener; },
    getElementById(id) { return elements[id] || null; },
    createElement(tag) { return makeElement(tag); },
    dispatchEvent() {},
};
global.window = global;
global.OC = {
    requestToken: 'token',
    generateUrl: (url) => url,
    linkTo: (app, path) => '/apps/' + app + '/' + path,
};

const requests = [];
const fakeFetch = async (url, options = {}) => {
    requests.push({url, options});
    if (String(url).endsWith('/form') && options.method === 'POST') {
        return {ok: true, json: async () => ({ok: true, form: {file: 'form-templates/' + 'b'.repeat(64) + '.pdf', sha256: 'b'.repeat(64), size: 1234, pages: [{width: 595.28, height: 841.89}]}, state: {form: {mode: 'builtin'}}})};
    }
    if (String(url).endsWith('/form')) {
        return {ok: true, arrayBuffer: async () => new ArrayBuffer(8)};
    }
    return {ok: true, json: async () => ({ok: true})};
};

// Fake pdf.js: eine Seite, Viewport 595.28x841.89 bei scale 1, convertToPdfPoint ist identity-ish
const fakeViewport = {
    width: 595.28,
    height: 841.89,
    convertToPdfPoint(x, y) { return [x, 841.89 - y]; },
    convertToViewportPoint(x, y) { return [x, 841.89 - y]; },
};
const fakePdfjs = {
    GlobalWorkerOptions: {},
    getDocument() {
        return {
            promise: Promise.resolve({
                numPages: 1,
                getPage: async () => ({
                    getViewport: () => fakeViewport,
                    render: () => ({promise: Promise.resolve()}),
                }),
            }),
        };
    },
};

require('../../js/admin-form.js');
assert.ok(global.OCA.BrStunden.AdminForm, 'AdminForm module must be exposed');
assert.strictEqual(typeof domReady, 'function', 'DOMContentLoaded handler must be registered');

// Der zentrale pdfjs-Loader aus dem Kategorie-A-Bundle steht bereit; der
// App-Code nutzt window.OCA.BrStunden.Shared.pdfjs statt eines lokalen Imports.
require('../../js/shared/pdfjs-loader.js');
assert.ok(global.OCA.BrStunden.Shared?.pdfjs?.load, 'Shared.pdfjs.load must be exposed by js/shared/pdfjs-loader.js');
assert.strictEqual(global.OCA.BrStunden.Shared.pdfjs.assetUrl('pdf.min.mjs'), '/apps/brstunden/js/vendor/pdfjs/pdf.min.mjs');
const adminFormSource = require('fs').readFileSync(require('path').resolve(__dirname, '../../js/admin-form.js'), 'utf8');
assert.ok(adminFormSource.includes('window.OCA.BrStunden.Shared.pdfjs.load'), 'admin-form.js must use the shared pdfjs loader');
assert.ok(!adminFormSource.includes('js/vendor/pdfjs/pdf.min.mjs'), 'admin-form.js must not import pdf.min.mjs locally anymore');

const instance = global.OCA.BrStunden.AdminForm.create({
    document: global.document,
    fetch: fakeFetch,
    oc: global.OC,
    pdfjsLoader: async () => fakePdfjs,
    initialState: JSON.parse(elements['brstunden-form-state'].textContent),
});
instance.init();

// 1. Initialer Zustand: custom-pdf mit bestehender Markierung
assert.strictEqual(instance.state.mode, 'custom-pdf');
assert.deepStrictEqual(instance.payload().anchors.br_hours, {page: 1, x: 455, y: 603, size: 12, align: 'right'});
assert.strictEqual(instance.payload().formMode, 'custom-pdf');

// 2. Vorschau rendert eine Seite und Klick setzt eine Markierung
(async () => {
    await new Promise((resolve) => setTimeout(resolve, 10));
    const pagesEl = elements['brstunden-form-pages'];
    assert.strictEqual(pagesEl.children.length, 1, 'Preview must render one page wrapper');
    const wrapper = pagesEl.children[0];
    wrapper.dispatch('click', {clientX: 100, clientY: 200});
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 100, y: 641.9, size: 12, align: 'right'}, 'Click must set the anchor in PDF points (origin bottom-left)');
    const row = rows.find((r) => r.dataset.anchorField === 'br_hours');
    assert.strictEqual(row.querySelector('[name="anchor-x"]').value, '100');
    assert.strictEqual(row.querySelector('[name="anchor-y"]').value, '641.9');

    // 2b. Rahmen ziehen: pointerdown -> pointermove -> pointerup mit Bewegung
    // öffnet die Feld-Auswahl; die linke untere Ecke des Rahmens wird in PDF-Punkte umgerechnet.
    wrapper.dispatch('pointerdown', {clientX: 50, clientY: 100, button: 0});
    wrapper.dispatch('pointermove', {clientX: 150, clientY: 260});
    wrapper.dispatch('pointerup', {clientX: 150, clientY: 260});
    const picker = wrapper.children.find((c) => String(c.className).split(' ').includes('brs-form-picker'));
    assert.ok(picker, 'Dragging a rectangle must open the field picker');
    const pickerSelect = picker.children.find((c) => c.tagName === 'SELECT');
    assert.ok(pickerSelect, 'The field picker must contain a field select');
    pickerSelect.value = 'month_label';
    const applyButton = picker.children.find((c) => c.tagName === 'BUTTON' && String(c.className).includes('primary'));
    applyButton.dispatch('click');
    assert.deepStrictEqual(instance.state.anchors.month_label, {page: 1, x: 50, y: 581.9, size: 12, align: 'left'}, 'The rectangle bottom-left corner must become the anchor in PDF points');
    assert.strictEqual(instance.payload().anchors.month_label.page, 1);
    assert.ok(!wrapper.children.some((c) => String(c.className).split(' ').includes('brs-form-picker')), 'The picker must close after applying');
    // Ein Drag darf nicht zusätzlich den Klick-Punkt setzen.
    wrapper.dispatch('click', {clientX: 150, clientY: 260});
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 100, y: 641.9, size: 12, align: 'right'}, 'A finished drag must not trigger the plain click anchor');

    // 2c. Rahmen ziehen und verwerfen: kein Anker, kein Picker
    wrapper.dispatch('pointerdown', {clientX: 10, clientY: 10, button: 0});
    wrapper.dispatch('pointermove', {clientX: 90, clientY: 90});
    wrapper.dispatch('pointerup', {clientX: 90, clientY: 90});
    const picker2 = wrapper.children.find((c) => String(c.className).split(' ').includes('brs-form-picker'));
    assert.ok(picker2, 'Second drag must open the picker again');
    const cancelButton = picker2.children.find((c) => c.tagName === 'BUTTON' && !String(c.className).includes('primary'));
    cancelButton.dispatch('click');
    assert.strictEqual(instance.state.anchors.total_hours, undefined, 'Discarding the picker must not set an anchor');
    assert.ok(!wrapper.children.some((c) => String(c.className).split(' ').includes('brs-form-picker')), 'The picker must close after discarding');

    // 3. Markierung entfernen
    instance.removeAnchor('br_hours');
    assert.strictEqual(instance.payload().anchors.br_hours, undefined);
    instance.removeAnchor('month_label');
    assert.strictEqual(instance.payload().anchors.month_label, undefined);

    // 4. Numerische Nachbearbeitung über die Tabellenzeile
    row.querySelector('[name="anchor-x"]').value = '300';
    row.querySelector('[name="anchor-y"]').value = '500';
    for (const input of row.named) input.dispatch('change');
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 300, y: 500, size: 12, align: 'right'});

    // 5. Upload lädt ein neues Formular und wechselt in den custom-Modus
    await instance.state; // no-op await
    elements['brstunden-form-settings'].dispatch ? null : null;
    await elements['brstunden-form-upload'].listeners.click[0]();
    assert.strictEqual(instance.state.formFile, 'form-templates/' + 'b'.repeat(64) + '.pdf', 'Upload must store the returned form file');
    assert.strictEqual(instance.state.mode, 'custom-pdf');
    assert.ok(requests.some((r) => String(r.url).endsWith('/form') && r.options.method === 'POST'), 'Upload must POST multipart to the form endpoint');

    // 6. Builtin-Modus liefert kein eigenes Formular
    instance.state.mode = 'builtin';
    assert.deepStrictEqual(instance.payload(), {formMode: 'builtin'});

    // 7. Server-State übernehmen (z. B. nach Entwurf speichern/Freigabe)
    instance.applyServerState({form: {mode: 'custom-pdf', file: 'form-templates/' + 'c'.repeat(64) + '.pdf', pages: [{width: 595.28, height: 841.89}], anchors: {total_hours: {page: 1, x: 538, y: 226, size: 12, align: 'right'}}}});
    assert.strictEqual(instance.state.formFile, 'form-templates/' + 'c'.repeat(64) + '.pdf');
    assert.deepStrictEqual(instance.payload().anchors.total_hours, {page: 1, x: 538, y: 226, size: 12, align: 'right'});

    console.log('admin-form smoke passed');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
