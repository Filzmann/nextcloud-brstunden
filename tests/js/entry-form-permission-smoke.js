const assert = require('assert');
const {
    createElementMap,
} = require('../../../test-harness/js/helpers/fake-dom.js');

const ELEMENT_IDS = [
    'brs-notice',
    'brs-year',
    'brs-entry-form',
    'brs-entry-month',
    'brs-entry-hours',
    'brs-entry-released-hours',
    'brs-entry-fobi-hours',
    'brs-entry-note',
    'brs-save-entry',
    'brs-delete-entry',
    'brs-download-payroll',
    'brs-overview',
    'brs-load-reminders',
    'brs-reminder-preview',
    'brs-reminders',
];

const MODULES = [
    '../../js/shared/ui.js',
    '../../js/modules/format.js',
    '../../js/main.js',
];

function freshScenario(permissions) {
    const elements = createElementMap(ELEMENT_IDS);
    for (const element of elements.values()) {
        element.hidden = true;
    }

    let domReady = null;
    global.window = {
        BRStunden: {
            api: {},
            persistentHorizontalScroll: { bind() {} },
            overview: { render() { return ''; } }
        },
        location: { href: '' }
    };
    global.document = {
        getElementById(id) {
            return elements.get(id) || null;
        },
        addEventListener(type, listener) {
            if (type === 'DOMContentLoaded') {
                domReady = listener;
            }
        }
    };
    global.OC = {
        generateUrl(path) {
            return '/nextcloud' + path;
        }
    };

    for (const mod of MODULES) {
        delete require.cache[require.resolve(mod)];
    }
    require('../../js/shared/ui.js');
    require('../../js/modules/format.js');

    class FakeHourRepository {
        async state() {
            return {
                currentUser: { uid: 'simon' },
                months: [
                    { number: 1, label: 'Januar' },
                    { number: 2, label: 'Februar' }
                ],
                defaultYear: 2026,
                defaultMonth: 2,
                currentYear: 2026,
                currentMonth: 2,
                years: [2026],
                permissions
            };
        }

        async yearOverview(year) {
            return { year, rows: [] };
        }
    }
    window.BRStunden.repositories = { HourRepository: FakeHourRepository };

    require('../../js/main.js');

    assert.strictEqual(typeof domReady, 'function');
    return { elements, run: () => domReady() };
}

(async () => {
    // BR-Mitglied mit hours.entry.manage-own: eigenes Eintragsformular ist ohne
    // Zellklick bedienbar; die Mitgliedschaft entscheidet, nicht die UI.
    const member = freshScenario({
        'hours.entry.manage-own': true,
        'hours.payroll.export-own': true
    });
    await member.run();
    assert.strictEqual(member.elements.get('brs-entry-month').disabled, false);
    assert.strictEqual(member.elements.get('brs-entry-hours').disabled, false);
    assert.strictEqual(member.elements.get('brs-entry-released-hours').disabled, false);
    assert.strictEqual(member.elements.get('brs-entry-fobi-hours').disabled, false);
    assert.strictEqual(member.elements.get('brs-entry-note').disabled, false);
    assert.strictEqual(member.elements.get('brs-save-entry').disabled, false);

    // Ohne hours.entry.manage-own (kein BR-Mitglied): Formular bleibt deaktiviert.
    const outsider = freshScenario({
        'hours.entry.manage-own': false,
        'hours.payroll.export-own': false
    });
    await outsider.run();
    assert.strictEqual(outsider.elements.get('brs-entry-hours').disabled, true);
    assert.strictEqual(outsider.elements.get('brs-entry-released-hours').disabled, true);
    assert.strictEqual(outsider.elements.get('brs-entry-fobi-hours').disabled, true);
    assert.strictEqual(outsider.elements.get('brs-entry-note').disabled, true);
    assert.strictEqual(outsider.elements.get('brs-save-entry').disabled, true);

    console.log('BRStunden entry form permission smoke test passed.');
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
