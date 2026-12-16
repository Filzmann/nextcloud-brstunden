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
        get textContent()
        {
            return this.content || '';
        },
        set textContent(value)
        {
            this.content = value;
            this.children = [];
        },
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
        focus() { global.document.activeElement = this; },
        reportValidity()
        {
            return Number.isInteger(Number(this.value)) && Number(this.value) >= Number(this.min) && Number(this.value) <= Number(this.max);
        },
        addEventListener(type, listener) { (this.listeners[type] = this.listeners[type] || []).push(listener); },
        dispatch(type, event = {})
        {
            // The browser keeps the event path even when Apply removes the picker.
            const path = [];
            for (let node = this; node; node = node.parentNode) path.push(node);
            for (const node of path)
            {
                for (const listener of node.listeners[type] || []) listener({...event, target: this});
            }
        },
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
        getBoundingClientRect() { return {left: 0, top: 0, width: 595.28, height: 841.89}; },
        setAttribute() {},
    };
    el.classList = {
        add(...names) {
            const set = new Set(String(el.className).split(' ').filter(Boolean));
            for (const name of names) set.add(name);
            el.className = [...set].join(' ');
        },
        remove(...names) {
            const set = new Set(String(el.className).split(' ').filter(Boolean));
            for (const name of names) set.delete(name);
            el.className = [...set].join(' ');
        },
        contains(name) { return String(el.className).split(' ').includes(name); },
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
        Object.assign(mkInput('anchor-size', anchor ? anchor.size : 12), {min: '6', max: '28'}),
        mkInput('anchor-width', anchor?.width || ''),
        mkInput('anchor-height', anchor?.height || ''),
        Object.assign(mkSelect('anchor-font', 'Helvetica'), {
            options: ['Helvetica', 'Times-Roman', 'Courier'].map(value => ({value, textContent: value})),
        }),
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

const FIELDS = ['member_last_name', 'member_first_name', 'member_name', 'member_address', 'month_label', 'issue_place', 'issue_date', 'organization_name', 'organization_address', 'intro_text', 'footer_text', 'br_hours', 'released_hours', 'fobi_hours', 'total_hours', 'signature'];
const rows = FIELDS.map((f) => makeAnchorRow(f, f === 'br_hours' ? {page: 1, x: 455, y: 603, size: 12, align: 'right'} : null));

const uploaded = new File(['%PDF-new'], 'formular.pdf');
const elements = {
    'brstunden-form-settings': makeElement('form'),
    'brstunden-form-file': Object.assign(makeElement('input'), {files: [uploaded]}),
    'brstunden-form-upload': makeElement('button'),
    'brstunden-form-upload-status': makeElement('p'),
    'brstunden-form-preview': makeElement('div'),
    'brstunden-form-pages': makeElement('div'),
    'brstunden-form-active-field': Object.assign(makeElement('select'), {value: 'br_hours'}),
    'brstunden-anchor-table': Object.assign(makeElement('table'), {rows}),
    'brstunden-form-status': makeElement('p'),
    'brstunden-form-sidepanel': Object.assign(makeElement('aside'), {hidden: true}),
    'brstunden-form-sidepanel-field': makeElement('p'),
    'brstunden-marker-font': Object.assign(makeElement('select'), {options: ['Helvetica', 'Times-Roman', 'Courier'].map((value) => ({value, textContent: value}))}),
    'brstunden-marker-size': Object.assign(makeElement('input'), {min: '6', max: '28'}),
    'brstunden-marker-remove': makeElement('button'),
    'brstunden-form-state': Object.assign(makeElement('div'), {dataset: {formState: JSON.stringify({
        mode: 'custom-pdf',
        file: 'form-templates/' + 'a'.repeat(64) + '.pdf',
        pages: [{width: 595.28, height: 841.89}],
        anchors: {br_hours: {page: 1, x: 455, y: 603, size: 12, align: 'right'}},
        fields: FIELDS,
        required: [],
    })}}),
};
const labels = ['Nachname', 'Vorname', 'Name, Vorname', 'Adresse', 'Monat', 'Ausstellungsort', 'Ausstellungsdatum', 'Organisationsname', 'Organisationsanschrift', 'Optionaler Einleitungstext', 'Optionaler Fußtext', 'BR-Stunden', 'davon freigestellt', 'Fortbildungsstunden', 'Stunden insgesamt', 'Unterschrift'];
elements['brstunden-form-active-field'].options = FIELDS.map((value, i) => ({value, textContent: labels[i]}));
const radios = ['builtin', 'custom-pdf'].map((value) => Object.assign(makeElement('input'), {value}));
elements['brstunden-form-settings'].querySelectorAll = (selector) => {
    if (selector === '[name="formMode"]') {
        return radios;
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
let rejectUpload = false;
let storedPreview = async () => ({ok: true, arrayBuffer: async () => new TextEncoder().encode('%PDF-saved').buffer});
const fakeFetch = async (url, options = {}) => {
    requests.push({url, options});
    if (String(url).endsWith('/form') && options.method === 'POST') {
        if (rejectUpload) return {ok: false, json: async () => ({message: 'Ungültiges PDF'})};
        return {ok: true, json: async () => ({ok: true, form: {file: 'form-templates/' + 'b'.repeat(64) + '.pdf', sha256: 'b'.repeat(64), size: 1234, pages: [{width: 595.28, height: 841.89}]}, state: {form: {mode: 'builtin'}}})};
    }
    if (String(url).endsWith('/form')) {
        return storedPreview();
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
const rendered = [];
const fakePdfjs = {
    GlobalWorkerOptions: {},
    getDocument({data}) {
        const source = new TextDecoder().decode(data);
        return {
            promise: Promise.resolve({
                numPages: 1,
                getPage: async () => ({
                    getViewport: () => fakeViewport,
                    render: () => ({promise: Promise.resolve(rendered.push(source))}),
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
    initialState: JSON.parse(elements['brstunden-form-state'].dataset.formState),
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
    const canvas = wrapper.querySelector('canvas');
    const marker = field => wrapper.querySelector('.brs-form-markers').children.find(el => el.dataset.field === field);
    assert.strictEqual(marker('br_hours').tagName, 'BUTTON', 'Historic point anchors must be keyboard accessible');
    const oldHandle = marker('br_hours').querySelector('.brs-form-resize');
    assert.ok(oldHandle, 'A point can be turned into a frame by resizing');
    oldHandle.dispatch('pointerdown', {button: 0, clientX: 455, clientY: 239});
    oldHandle.dispatch('pointerup', {clientX: 465, clientY: 249});
    assert.strictEqual(instance.payload().anchors.br_hours.x, 465);
    assert.ok(instance.payload().anchors.br_hours.width > 10);
    canvas.dispatch('click', {clientX: 100, clientY: 200});
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 100, y: 641.9, size: 12, align: 'right', font: 'Helvetica'}, 'Click must set the anchor in PDF points (origin bottom-left)');
    const row = rows.find((r) => r.dataset.anchorField === 'br_hours');
    assert.strictEqual(row.querySelector('[name="anchor-x"]').value, '100');
    assert.strictEqual(row.querySelector('[name="anchor-y"]').value, '641.9');

    // 2b. Rahmen ziehen: pointerdown -> pointermove -> pointerup mit Bewegung
    // öffnet die Feld-Auswahl; die linke untere Ecke des Rahmens wird in PDF-Punkte umgerechnet.
    canvas.dispatch('pointerdown', {clientX: 50, clientY: 100, button: 0});
    canvas.dispatch('pointermove', {clientX: 150, clientY: 260});
    canvas.dispatch('pointerup', {clientX: 150, clientY: 260});
    const picker = wrapper.children.find((c) => String(c.className).split(' ').includes('brs-form-picker'));
    assert.ok(picker, 'Dragging a rectangle must open the field picker');
    const pickerSelect = picker.children.find((c) => c.tagName === 'SELECT');
    assert.ok(pickerSelect, 'The field picker must contain a field select');
    assert.deepStrictEqual(pickerSelect.children.map((option) => option.textContent), labels, 'The picker must show translated names and required fields');
    assert.ok(wrapper.querySelector('.brs-form-rect'), 'The rectangle must remain visible while assigning a field');
    canvas.dispatch('click', {clientX: 150, clientY: 260});
    pickerSelect.value = 'month_label';
    const applyButton = picker.children.find((c) => c.tagName === 'BUTTON' && String(c.className).includes('primary'));
    applyButton.dispatch('click');
    assert.deepStrictEqual(instance.state.anchors.month_label, {page: 1, x: 50, y: 581.9, size: 12, align: 'left', font: 'Helvetica', width: 100, height: 160}, 'The rectangle bottom-left corner must become the anchor in PDF points');
    assert.strictEqual(instance.payload().anchors.month_label.page, 1);
    assert.ok(!wrapper.children.some((c) => String(c.className).split(' ').includes('brs-form-picker')), 'The picker must close after applying');
    assert.strictEqual(wrapper.querySelector('.brs-form-rect'), null);
    assert.ok(wrapper.querySelector('.brs-form-markers').children.some((marker) => marker.querySelector('.brs-form-sample').textContent === 'Januar 2026'), 'Frames must show the sample text of their field');
    assert.strictEqual(elements['brstunden-form-status'].textContent, 'Markierung für Monat auf Seite 1 gesetzt.');
    // Neither the drag click nor the bubbling Apply click may overwrite a different field.
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 100, y: 641.9, size: 12, align: 'right', font: 'Helvetica'}, 'A finished drag must not trigger the plain click anchor');

    // 2c. Rahmen ziehen und verwerfen: kein Anker, kein Picker
    canvas.dispatch('pointerdown', {clientX: 10, clientY: 10, button: 0});
    canvas.dispatch('pointermove', {clientX: 90, clientY: 90});
    canvas.dispatch('pointerup', {clientX: 90, clientY: 90});
    const picker2 = wrapper.children.find((c) => String(c.className).split(' ').includes('brs-form-picker'));
    assert.ok(picker2, 'Second drag must open the picker again');
    const cancelButton = picker2.children.find((c) => c.tagName === 'BUTTON' && !String(c.className).includes('primary'));
    canvas.dispatch('click', {clientX: 90, clientY: 90});
    const beforeCancel = instance.payload();
    cancelButton.dispatch('click');
    assert.deepStrictEqual(instance.payload(), beforeCancel, 'Cancel must not change any field');
    assert.strictEqual(instance.state.anchors.total_hours, undefined, 'Discarding the picker must not set an anchor');
    assert.ok(!wrapper.children.some((c) => String(c.className).split(' ').includes('brs-form-picker')), 'The picker must close after discarding');

    // 2d. Reverse drag on a half-width page. The export aligns from the selected edge.
    canvas.getBoundingClientRect = () => ({left: 20, top: 10, width: 595.28 / 2, height: 841.89 / 2});
    for (const [align, x] of [['right', 300], ['center', 200], ['left', 100]])
    {
        row.querySelector('[name="anchor-align"]').value = align;
        canvas.dispatch('pointerdown', {clientX: 170, clientY: 140, button: 0});
        canvas.dispatch('pointerup', {clientX: 70, clientY: 60});
        canvas.dispatch('click', {clientX: 70, clientY: 60});
        const choice = wrapper.querySelector('.brs-form-picker');
        choice.querySelector('select').value = 'br_hours';
        choice.querySelector('.primary').dispatch('click');
        assert.deepStrictEqual(instance.payload().anchors.br_hours, {page: 1, x, y: 581.9, size: 12, align, font: 'Helvetica', width: 200, height: 160});
    }
    row.querySelector('[name="anchor-align"]').value = 'right';
    canvas.dispatch('pointerdown', {clientX: 100, clientY: 150, button: 0});
    canvas.dispatch('pointermove', {clientX: 150, clientY: 200});
    canvas.dispatch('pointercancel');
    assert.strictEqual(wrapper.querySelector('.brs-form-rect'), null);
    assert.strictEqual(wrapper.querySelector('.brs-form-picker'), null);
    assert.strictEqual(instance.payload().anchors.br_hours.x, 100);

    const original = instance.payload().anchors.br_hours;
    let badge = marker('br_hours');
    badge.dispatch('pointerdown', {button: 0, pointerId: 5, clientX: 80, clientY: 80});
    badge.dispatch('pointermove', {pointerId: 5, clientX: 95, clientY: 115});
    badge.dispatch('pointercancel', {pointerId: 5});
    assert.deepStrictEqual(instance.payload().anchors.br_hours, original, 'Cancelled drags must leave the coordinates intact');
    badge = marker('br_hours');
    badge.dispatch('pointerdown', {button: 0, pointerId: 6, clientX: 80, clientY: 80});
    badge.dispatch('pointerup', {pointerId: 6, clientX: 95, clientY: 115});
    badge.dispatch('click', {detail: 1});
    const moved = {...original, x: 130, y: 511.9};
    assert.deepStrictEqual(instance.payload().anchors.br_hours, moved, 'The scaled delta must preserve grab offset and dimensions');
    assert.strictEqual(elements['brstunden-form-sidepanel'].hidden, true, 'Dragging must not open the menu column');
    assert.strictEqual(row.querySelector('[name="anchor-y"]').value, '511.9');
    const handle = marker('br_hours').querySelector('.brs-form-resize');
    handle.dispatch('pointerdown', {button: 0, clientX: 185, clientY: 175});
    handle.dispatch('pointermove', {clientX: 205, clientY: 160});
    handle.dispatch('pointerup', {clientX: 205, clientY: 160});
    const resized = {...moved, width: 240, height: 130, y: 541.9};
    assert.deepStrictEqual(instance.payload().anchors.br_hours, resized, 'Resizing must fix the top left corner');
    assert.strictEqual(row.querySelector('[name="anchor-width"]').value, '240');

    // 2e. Menüspalte rechts vom Dokument: Optionen der ausgewählten Markierung
    const panel = elements['brstunden-form-sidepanel'];
    assert.strictEqual(panel.hidden, true, 'The menu column starts hidden');
    assert.strictEqual(marker('br_hours').querySelector('.brs-form-sample').textContent, '6,0', 'The frame shows the sample text of its field');
    marker('br_hours').dispatch('click');
    assert.strictEqual(panel.hidden, false, 'Selecting a marker must open the menu column');
    assert.strictEqual(elements['brstunden-form-sidepanel-field'].textContent, 'BR-Stunden');
    assert.strictEqual(elements['brstunden-marker-font'].value, 'Helvetica');
    assert.strictEqual(elements['brstunden-marker-size'].value, '12');
    assert.strictEqual(marker('br_hours').ariaPressed, 'true', 'The selected marker must be marked as pressed');
    elements['brstunden-marker-font'].value = 'Times-Roman';
    elements['brstunden-marker-font'].dispatch('change');
    assert.deepStrictEqual(instance.payload().anchors.br_hours, {...resized, font: 'Times-Roman'}, 'Font changes in the menu column must apply immediately');
    assert.ok(String(marker('br_hours').querySelector('.brs-form-sample').style.fontFamily).toLowerCase().includes('times'), 'The sample text must use the selected font family');
    elements['brstunden-marker-size'].value = '29';
    elements['brstunden-marker-size'].dispatch('change');
    assert.deepStrictEqual(instance.payload().anchors.br_hours, {...resized, font: 'Times-Roman'}, 'An invalid size must not update the marker');
    elements['brstunden-marker-size'].value = '16';
    elements['brstunden-marker-size'].dispatch('change');
    assert.deepStrictEqual(instance.payload().anchors.br_hours, {...resized, font: 'Times-Roman', size: 16});
    assert.strictEqual(marker('br_hours').querySelector('.brs-form-sample').style.fontSize, '16px', 'The sample text size follows the anchor size');
    assert.strictEqual(row.querySelector('[name="anchor-font"]').value, 'Times-Roman');
    panel.dispatch('keydown', {key: 'Escape'});
    assert.strictEqual(panel.hidden, true, 'Escape must close the menu column');
    assert.strictEqual(document.activeElement, marker('br_hours'), 'Escape must return focus to the marker');
    marker('month_label').dispatch('click');
    assert.strictEqual(elements['brstunden-form-sidepanel-field'].textContent, 'Monat');
    assert.strictEqual(marker('month_label').querySelector('.brs-form-sample').textContent, 'Januar 2026');
    elements['brstunden-marker-remove'].dispatch('click');
    assert.strictEqual(instance.payload().anchors.month_label, undefined);
    assert.strictEqual(marker('month_label'), undefined);
    assert.strictEqual(panel.hidden, true, 'Removing the selected marker must close the menu column');
    assert.strictEqual(document.activeElement, elements['brstunden-form-active-field']);

    // A captured drag can end outside the canvas. Rounding must stay inside the page.
    row.querySelector('[name="anchor-align"]').value = 'right';
    canvas.dispatch('pointerdown', {clientX: 100, clientY: 100, button: 0});
    canvas.dispatch('pointerup', {clientX: 520, clientY: 160});
    const edgePicker = wrapper.querySelector('.brs-form-picker');
    edgePicker.querySelector('select').value = 'br_hours';
    edgePicker.querySelector('.primary').dispatch('click');
    assert.strictEqual(instance.payload().anchors.br_hours.x, 595.2, 'The right edge must fit the 595.28 pt page');

    const edge = marker('br_hours');
    edge.dispatch('pointerdown', {button: 0, clientX: 180, clientY: 130});
    edge.dispatch('pointerup', {clientX: -500, clientY: 600});
    const clamped = instance.payload().anchors.br_hours;
    assert.strictEqual(clamped.x, clamped.width, 'A right aligned frame must stay on the page even when dragged past the left edge');
    assert.strictEqual(clamped.y, 0);
    const corner = marker('br_hours').querySelector('.brs-form-resize');
    corner.dispatch('pointerdown', {button: 0, clientX: 180, clientY: 400});
    corner.dispatch('pointerup', {clientX: 500, clientY: 500});
    assert.strictEqual(instance.payload().anchors.br_hours.width, 595.2);
    assert.strictEqual(instance.payload().anchors.br_hours.y, 0);

    // Zehntelpunkt-Rahmen haben Mittelpunkte in halben Zehnteln.
    row.querySelector('[name="anchor-align"]').value = 'center';
    canvas.dispatch('pointerdown', {clientX: 20.05, clientY: 10, button: 0});
    canvas.dispatch('pointerup', {clientX: 20.2, clientY: 20});
    const narrow = wrapper.querySelector('.brs-form-picker');
    narrow.querySelector('select').value = 'br_hours';
    narrow.querySelector('.primary').dispatch('click');
    assert.strictEqual(row.querySelector('[name="anchor-x"]').value, '0.25');
    const fine = marker('br_hours');
    fine.dispatch('pointerdown', {button: 0, clientX: 21, clientY: 15});
    fine.dispatch('pointerup', {clientX: 25.05, clientY: 15});
    assert.strictEqual(row.querySelector('[name="anchor-x"]').value, '8.35');
    row.querySelector('[name="anchor-align"]').value = 'right';

    // 3. Markierung entfernen
    row.remove.dispatch('click');
    assert.strictEqual(row.remove.disabled, true, 'Removed markers must no longer appear assigned');
    assert.strictEqual(instance.payload().anchors.br_hours, undefined);
    instance.removeAnchor('month_label');
    assert.strictEqual(instance.payload().anchors.month_label, undefined);

    // 4. Numerische Nachbearbeitung über die Tabellenzeile
    row.querySelector('[name="anchor-x"]').value = '300';
    row.querySelector('[name="anchor-y"]').value = '500';
    row.querySelector('[name="anchor-width"]').value = '80';
    row.querySelector('[name="anchor-height"]').value = '24';
    for (const input of row.named) input.dispatch('change');
    assert.deepStrictEqual(instance.state.anchors.br_hours, {page: 1, x: 300, y: 500, size: 16, align: 'right', font: 'Times-Roman', width: 80, height: 24});

    // 5. Upload lädt ein neues Formular und wechselt in den custom-Modus
    const upload = elements['brstunden-form-upload'].listeners.click[0];
    const flush = () => new Promise((resolve) => setImmediate(resolve));
    assert.deepStrictEqual(rendered, ['%PDF-saved']);
    storedPreview = async () => ({ok: false, status: 404});
    await upload();
    assert.deepStrictEqual(rendered, ['%PDF-saved', '%PDF-new'], 'Preview must render the accepted upload even without a saved draft');
    assert.strictEqual(requests.length, 2, 'The saved preview endpoint cannot resolve an unsaved upload');
    assert.strictEqual(pagesEl.children.length, 1);
    assert.strictEqual(elements['brstunden-form-status'].textContent, '');
    radios[0].dispatch('change');
    radios[1].dispatch('change');
    await flush();
    assert.strictEqual(rendered.at(-1), '%PDF-new');
    assert.strictEqual(requests.length, 2, 'Switching modes must retain the local preview source');

    rejectUpload = true;
    elements['brstunden-form-file'].files = [new File(['bad'], 'invalid.pdf')];
    await upload();
    assert.strictEqual(elements['brstunden-form-upload-status'].textContent, 'Ungültiges PDF');
    assert.strictEqual(rendered.at(-1), '%PDF-new', 'Rejected uploads must not replace the displayed document');
    rejectUpload = false;
    assert.strictEqual(instance.state.formFile, 'form-templates/' + 'b'.repeat(64) + '.pdf', 'Upload must store the returned form file');
    assert.strictEqual(instance.state.mode, 'custom-pdf');
    assert.ok(requests.some((r) => String(r.url).endsWith('/form') && r.options.method === 'POST'), 'Upload must POST multipart to the form endpoint');

    // 5b. Marker-Aenderungen werden automatisch persistent gespeichert (PUT /form)
    const beforeSaves = requests.length;
    instance.setAnchor('br_hours', {page: 1, x: 50, y: 100, size: 12, align: 'left'});
    await new Promise((resolve) => setTimeout(resolve, 600));
    const saveReq = requests.slice(beforeSaves).filter((r) => String(r.url).endsWith('/api/document-settings/form') && r.options.method === 'PUT').at(-1);
    assert.ok(saveReq, 'Anchor changes must auto-save the form draft via PUT /api/document-settings/form');
    const savedBody = JSON.parse(saveReq.options.body);
    assert.strictEqual(savedBody.form.formMode, 'custom-pdf');
    assert.strictEqual(savedBody.form.anchors.br_hours.x, 50, 'The auto-saved markers must contain the change');

    // 6. Builtin-Modus liefert kein eigenes Formular
    instance.state.mode = 'builtin';
    assert.deepStrictEqual(instance.payload(), {formMode: 'builtin'});

    // 7. Server-State übernehmen (z. B. nach Entwurf speichern/Freigabe)
    instance.applyServerState({form: {mode: 'custom-pdf', file: 'form-templates/' + 'c'.repeat(64) + '.pdf', pages: [{width: 595.28, height: 841.89}], anchors: {total_hours: {page: 1, x: 538, y: 226, size: 12, align: 'right'}}}});
    assert.strictEqual(instance.state.formFile, 'form-templates/' + 'c'.repeat(64) + '.pdf');
    assert.strictEqual(row.remove.disabled, true, 'A server response without the frame must clear its editable state');
    assert.strictEqual(row.querySelector('[name="anchor-width"]').value, '');
    assert.deepStrictEqual(instance.payload().anchors.total_hours, {page: 1, x: 538, y: 226, size: 12, align: 'right'});

    await flush();
    assert.strictEqual(pagesEl.children.length, 0, 'A missing saved template must not keep the previous upload visible');
    assert.strictEqual(elements['brstunden-form-status'].textContent, 'Die Vorschau konnte nicht geladen werden.');

    let finishSaved;
    storedPreview = () => new Promise((resolve) => { finishSaved = resolve; });
    instance.applyServerState({form: {mode: 'custom-pdf', file: instance.state.formFile}});
    elements['brstunden-form-file'].files = [uploaded];
    await upload();
    finishSaved({ok: true, arrayBuffer: async () => new TextEncoder().encode('%PDF-outdated').buffer});
    await flush();
    assert.strictEqual(rendered.at(-1), '%PDF-new', 'A delayed saved response must not overwrite the newer upload');
    assert.strictEqual(pagesEl.children.length, 1);
    console.log('admin-form smoke passed');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
