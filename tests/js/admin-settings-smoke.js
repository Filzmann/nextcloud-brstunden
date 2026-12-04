const assert = require('assert');

let domReady = null;
let submit = null;
let documentSubmit = null;
let previewClick = null;
let approveClick = null;
let response = {ok: true, payload: {ok: true}};
const requests = [];

const fieldsets = [
    {
        dataset: {capability: 'hours.overview.read'},
        querySelectorAll() {
            return [{value: 'member'}, {value: 'chair'}];
        },
    },
    {
        dataset: {capability: 'hours.entry.manage-foreign'},
        querySelectorAll() {
            return [];
        },
    },
];
const form = {
    addEventListener(type, listener) {
        if (type === 'submit') submit = listener;
    },
    querySelectorAll(selector) {
        return selector === '[data-capability]' ? fieldsets : [];
    },
};
const status = {textContent: ''};
const roleStatus = {textContent: ''};
let roleSubmit = null;
const roleForm = {
    elements: {
        role_member: {value: 'BR-Mitglieder'},
        role_chair: {value: ' BR-Vorsitz '},
        role_deputy: {value: 'BR-Stellvertretung'},
    },
    addEventListener(type, listener) {
        if (type === 'submit') roleSubmit = listener;
    },
};
const documentStatus = {textContent: ''};
const approveButton = {
    disabled: true,
    addEventListener(type, listener) {
        if (type === 'click') approveClick = listener;
    },
};
const previewButton = {
    addEventListener(type, listener) {
        if (type === 'click') previewClick = listener;
    },
};
const documentElements = {
    organizationName: {value: 'Beispiel <Organisation>'},
    organizationAddress: {value: 'Musterweg 4\n12345 Beispielstadt'},
    issuePlace: {value: 'Beispielstadt'},
    introText: {value: 'Für {{member_name}}'},
    footerText: {value: 'Vorlage {{template_version}}'},
};
const documentForm = {
    elements: documentElements,
    addEventListener(type, listener) {
        if (type === 'submit') documentSubmit = listener;
    },
};
const previewElements = new Map([
    ['brstunden-preview-organization', {textContent: ''}],
    ['brstunden-preview-address', {textContent: ''}],
    ['brstunden-preview-intro', {textContent: ''}],
    ['brstunden-preview-issue', {textContent: ''}],
    ['brstunden-preview-footer', {textContent: ''}],
]);

global.CustomEvent = class CustomEvent {
    constructor(type, init) { this.type = type; this.detail = init && init.detail; }
};
const dispatchedEvents = [];
global.document = {
    addEventListener(type, listener) {
        if (type === 'DOMContentLoaded') domReady = listener;
    },
    dispatchEvent(event) { dispatchedEvents.push(event); return true; },
    getElementById(id) {
        if (id === 'brstunden-capability-settings') return form;
        if (id === 'brstunden-capability-status') return status;
        if (id === 'brstunden-role-settings') return roleForm;
        if (id === 'brstunden-role-status') return roleStatus;
        if (id === 'brstunden-document-settings') return documentForm;
        if (id === 'brstunden-document-status') return documentStatus;
        if (id === 'brstunden-document-preview') return previewButton;
        if (id === 'brstunden-document-approve') return approveButton;
        if (previewElements.has(id)) return previewElements.get(id);
        return null;
    },
};
global.OC = {
    requestToken: 'csrf-token',
    generateUrl(path) {
        return '/nextcloud' + path;
    },
};
global.fetch = async (url, options) => {
    requests.push({url, options});
    return {
        ok: response.ok,
        async json() {
            return response.payload;
        },
    };
};

require('../../js/admin-settings.js');

(async () => {
    assert.strictEqual(typeof domReady, 'function');
    domReady();
    assert.strictEqual(typeof submit, 'function');
    assert.strictEqual(typeof documentSubmit, 'function');
    assert.strictEqual(typeof previewClick, 'function');
    assert.strictEqual(typeof approveClick, 'function');
    assert.strictEqual(previewElements.get('brstunden-preview-organization').textContent, 'Beispiel <Organisation>');
    assert.strictEqual(previewElements.get('brstunden-preview-intro').textContent, 'Für Beispielmitglied');

    let prevented = false;
    await submit({preventDefault() { prevented = true; }});
    assert.strictEqual(prevented, true);
    assert.strictEqual(requests[0].url, '/nextcloud/apps/brstunden/api/capability-settings');
    assert.strictEqual(requests[0].options.method, 'PUT');
    assert.strictEqual(requests[0].options.headers.requesttoken, 'csrf-token');
    assert.deepStrictEqual(JSON.parse(requests[0].options.body), {
        assignments: {
            'hours.overview.read': ['member', 'chair'],
            'hours.entry.manage-foreign': [],
        },
    });
    assert.strictEqual(status.textContent, 'Die Berechtigungszuordnung wurde gespeichert.');

    response = {ok: false, payload: {message: 'Ungültige Zuordnung'}};
    await submit({preventDefault() {}});
    assert.strictEqual(status.textContent, 'Ungültige Zuordnung');

    response = {ok: true, payload: {ok: true, state: {draft: {version: 2}}}};
    await documentSubmit({preventDefault() {}});
    assert.strictEqual(requests[2].url, '/nextcloud/apps/brstunden/api/document-settings');
    assert.strictEqual(requests[2].options.method, 'PUT');
    assert.strictEqual(requests[2].options.headers.requesttoken, 'csrf-token');
    assert.deepStrictEqual(JSON.parse(requests[2].options.body), {document: {
        organizationName: 'Beispiel <Organisation>',
        organizationAddress: 'Musterweg 4\n12345 Beispielstadt',
        issuePlace: 'Beispielstadt',
        introText: 'Für {{member_name}}',
        footerText: 'Vorlage {{template_version}}',
    }});
    assert.strictEqual(approveButton.disabled, false);

    // Mit installiertem AdminForm-Modul wird das Formular-Payload mitgesendet
    globalThis.OCA = {BrStunden: {AdminForm: {instance: {payload: () => ({formMode: 'custom-pdf', formFile: 'form-templates/x.pdf', anchors: {br_hours: {page: 1, x: 1, y: 2, size: 12, align: 'right'}}})}}}};
    response = {ok: true, payload: {ok: true, state: {draft: {version: 3, form: {mode: 'custom-pdf'}}}}};
    await documentSubmit({preventDefault() {}});
    const bodyWithForm = JSON.parse(requests[3].options.body);
    assert.strictEqual(bodyWithForm.form.formMode, 'custom-pdf');
    assert.deepStrictEqual(bodyWithForm.form.anchors.br_hours, {page: 1, x: 1, y: 2, size: 12, align: 'right'});
    assert.ok(bodyWithForm.document.organizationName, 'Document payload must stay alongside the form payload');
    delete globalThis.OCA;
    const approveIndex = 4;

    response = {ok: true, payload: {ok: true, state: {approved: {version: 2}}}};
    await approveClick();
    assert.strictEqual(requests[approveIndex].url, '/nextcloud/apps/brstunden/api/document-settings/approve');
    assert.strictEqual(requests[approveIndex].options.method, 'POST');
    assert.strictEqual(approveButton.disabled, true);
    assert.strictEqual(documentStatus.textContent, 'Vorlage v2 wurde freigegeben.');
    assert.ok(dispatchedEvents.some((event) => event.type === 'brstunden-document-state' && event.detail && event.detail.approved), 'State changes must be published for the form module');

    assert.strictEqual(typeof roleSubmit, 'function');
    let rolePrevented = false;
    await roleSubmit({preventDefault() { rolePrevented = true; }});
    assert.strictEqual(rolePrevented, true);
    const roleRequest = requests[5];
    assert.strictEqual(roleRequest.url, '/nextcloud/apps/brstunden/api/role-settings');
    assert.strictEqual(roleRequest.options.method, 'PUT');
    assert.strictEqual(roleRequest.options.headers.requesttoken, 'csrf-token');
    assert.deepStrictEqual(JSON.parse(roleRequest.options.body), {
        groups: {member: 'BR-Mitglieder', chair: 'BR-Vorsitz', deputy: 'BR-Stellvertretung'},
    });
    assert.strictEqual(roleStatus.textContent, 'Die BR-Rollen-Gruppen wurden gespeichert.');

    response = {ok: false, payload: {message: 'Bitte für jede BR-Rolle eine vorhandene Nextcloud-Gruppe auswählen.'}};
    await roleSubmit({preventDefault() {}});
    assert.strictEqual(roleStatus.textContent, 'Bitte für jede BR-Rolle eine vorhandene Nextcloud-Gruppe auswählen.');

    console.log('BRStunden admin settings smoke test passed.');
})().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
