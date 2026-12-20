const assert = require('assert');

// Minimaler DOM-/Fetch-Stub für js/admin-demo.js.
let domReady = null;
const requests = [];
let response = {ok: true, payload: {result: {demoUsers: ['flz-demo-brstunden-mitglied-1'], entries: 24, deletedUsers: 2, deletedEntries: 24}}};

const confirmBox = {checked: false, listeners: {}, addEventListener(type, listener) { this.listeners[type] = listener; }};
const installButton = {disabled: true, listeners: {}, addEventListener(type, listener) { this.listeners[type] = listener; }};
const cleanupConfirmBox = {checked: false, listeners: {}, addEventListener(type, listener) { this.listeners[type] = listener; }};
const cleanupButton = {disabled: true, listeners: {}, addEventListener(type, listener) { this.listeners[type] = listener; }};
const status = {textContent: 'Demo-Pack ist nicht aktiv.'};
const notice = {hidden: true, className: '', textContent: '', classList: {add() {}}};

global.document = {
    addEventListener(type, listener) {
        if (type === 'DOMContentLoaded') domReady = listener;
    },
    getElementById(id) {
        return {
            'brstunden-demo-confirm': confirmBox,
            'brstunden-demo-install': installButton,
            'brstunden-demo-cleanup-confirm': cleanupConfirmBox,
            'brstunden-demo-cleanup': cleanupButton,
            'brstunden-demo-status': status,
            'brstunden-demo-notice': notice,
        }[id] || null;
    },
};
global.OC = {
    generateUrl: (path) => '/index.php' + path,
    requestToken: 'token',
};
global.translate = (_app, text) => text;
global.fetch = async (url, options) => {
    requests.push({url, options});
    return {
        ok: response.ok,
        json: async () => response.payload,
    };
};

require('../../js/admin-demo.js');
assert.strictEqual(typeof domReady, 'function', 'admin-demo.js muss auf DOMContentLoaded warten');
domReady();

// Ohne bestätigte Checkbox bleibt der Button deaktiviert.
assert.strictEqual(installButton.disabled, true);
confirmBox.checked = true;
confirmBox.listeners.change();
assert.strictEqual(installButton.disabled, false, 'Erst die Bestätigung aktiviert den Installations-Button');

(async () => {
    await installButton.listeners.click();
    assert.strictEqual(requests.length, 1);
    assert.strictEqual(requests[0].url, '/index.php/apps/brstunden/api/admin/demo-pack/install');
    assert.strictEqual(requests[0].options.method, 'POST');
    assert.strictEqual(requests[0].options.headers.requesttoken, 'token', 'Demo-Admin-JS muss das CSRF-Token senden');
    assert.strictEqual(JSON.parse(requests[0].options.body).confirmed, true);
    assert.strictEqual(status.textContent, 'Demo-Pack ist aktiv.');
    assert.strictEqual(confirmBox.checked, false, 'Die Bestätigung wird nach Erfolg zurückgesetzt');

    cleanupConfirmBox.checked = true;
    cleanupConfirmBox.listeners.change();
    assert.strictEqual(cleanupButton.disabled, false);
    await cleanupButton.listeners.click();
    assert.strictEqual(requests.length, 2);
    assert.strictEqual(requests[1].url, '/index.php/apps/brstunden/api/admin/demo-pack/cleanup');
    assert.strictEqual(status.textContent, 'Demo-Pack ist nicht aktiv.');

    // Fehlerpfad: HTTP-Fehler landet als generische Meldung im Notice.
    response = {ok: false, payload: {error: 'Demo-Daten konnten nicht installiert werden.'}};
    confirmBox.checked = true;
    confirmBox.listeners.change();
    await installButton.listeners.click();
    assert.strictEqual(notice.textContent, 'Demo-Daten konnten nicht installiert werden.');
    assert.strictEqual(installButton.disabled, false, 'Nach einem Fehler muss der Button wieder bedienbar sein');

    console.log('admin-demo-smoke: OK');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
