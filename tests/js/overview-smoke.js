const assert = require('assert');

global.window = {
    BRStunden: {}
};

require('../../js/shared/ui.js');
require('../../js/shared/model.js');
require('../../js/models/hour-entry.js');
require('../../js/modules/format.js');
require('../../js/modules/overview.js');

const html = window.BRStunden.overview.render({
    year: 2026,
    currentUser: { uid: 'simon' },
    permissions: {
        'hours.entry.manage-own': true,
        'hours.entry.manage-foreign': false,
        'hours.payroll.export-own': true,
        'hours.payroll.export-foreign': true
    },
    editableUntilMonth: 2,
    months: [
        { number: 1, label: 'Januar' },
        { number: 2, label: 'Februar' }
    ],
    rows: [
        {
            member: { uid: 'simon', displayName: 'Simon <Test>' },
            months: {
                1: {
                    id: 1,
                    userId: 'simon',
                    year: 2026,
                    month: 1,
                    brHours: 1.5,
                    releasedHours: 0,
                    fobiHours: 0.5,
                    totalHours: 2,
                    note: '<Notiz & "wichtig">'
                },
                2: null
            },
            brTotalHours: 1.5,
            fobiTotalHours: 0.5,
            totalHours: 2
        },
        {
            member: { uid: 'alex', displayName: 'Alex Test' },
            months: {
                1: null,
                2: {
                    id: 2,
                    userId: 'alex',
                    year: 2026,
                    month: 2,
                    brHours: 1,
                    fobiHours: 0,
                    totalHours: 1,
                    note: ''
                }
            },
            brTotalHours: 1,
            fobiTotalHours: 0,
            totalHours: 1
        }
    ]
});

assert(html.includes('Jahresübersicht 2026'));
assert(html.includes('Simon &lt;Test&gt;'));
assert(!html.includes('Simon <Test>'));
assert(html.includes('class="brs-cell-button"'));
assert(html.includes('data-released-hours="0"'));
assert(html.includes('data-released-hours=""'));
assert(html.includes('data-year="2026"'));
assert(html.includes('data-month="1"'));
assert(html.includes('data-exists="1"'));
assert(html.includes('data-note="&lt;Notiz &amp; &quot;wichtig&quot;&gt;"'));
assert(html.includes('data-user-id="simon"'));
assert(html.includes('data-user-id="alex"'));
assert(html.includes('data-can-edit="0"'));
assert(html.includes('data-can-export="1"'));
assert(!html.includes('<Notiz & "wichtig">'));
assert(html.includes('BR 1,5'));
assert(html.includes('FoBi 0,5'));
assert(html.includes('is-current-user'));
assert(html.includes('is-own-missing'));
// Gefüllte Monate müssen markiert sein (is-filled), fehlende nicht
assert(html.includes('brs-month-cell is-filled has-action'));
assert(html.includes('class="brs-month-cell is-missing is-own-missing has-action"'));
assert(!html.includes('brs-month-cell is-filled is-missing'));
assert(!html.includes('<td class="brs-month-cell is-missing">-</td>'.replace('is-missing','is-filled is-missing')));
assert(html.includes('>Fehlt</button>'));
assert(html.includes('<td class="brs-month-cell is-missing">-</td>'));
assert(!html.includes('nur Ihre eigene Zeile'));

const ownOnlyHtml = window.BRStunden.overview.render({
    year: 2026,
    currentUser: { uid: 'simon' },
    ownRowOnly: true,
    permissions: {
        'hours.entry.manage-own': true,
        'hours.entry.manage-foreign': false,
        'hours.payroll.export-own': true,
        'hours.payroll.export-foreign': false
    },
    editableUntilMonth: 2,
    months: [{ number: 1, label: 'Januar' }],
    rows: [
        {
            member: { uid: 'simon', displayName: 'Simon Test' },
            months: { 1: null },
            brTotalHours: 0,
            fobiTotalHours: 0,
            totalHours: 0
        }
    ]
});
assert(ownOnlyHtml.includes('Jahresübersicht 2026'));
assert(ownOnlyHtml.includes('nur Ihre eigene Zeile'));
assert(ownOnlyHtml.includes('Fremde Zeilen sehen'));
assert(ownOnlyHtml.includes('Simon Test'));
assert(!ownOnlyHtml.includes('Alex Test'));

const noAccessHtml = window.BRStunden.overview.render({
    year: 2026,
    currentUser: { uid: 'simon' },
    ownRowOnly: false,
    permissions: {
        'hours.entry.manage-own': true,
        'hours.entry.manage-foreign': false,
        'hours.payroll.export-own': true,
        'hours.payroll.export-foreign': false
    },
    editableUntilMonth: 2,
    months: [{ number: 1, label: 'Januar' }],
    rows: []
});
assert(noAccessHtml.includes('Eigene Zeile sehen'));
assert(!noAccessHtml.includes('Fremde Zeilen sehen'));

console.log('BRStunden overview smoke test passed.');
