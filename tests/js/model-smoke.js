const assert = require('assert');

global.window = {};

require('../../js/shared/model.js');
require('../../js/models/hour-entry.js');

const { HourEntry } = window.BRStunden.models;

const entry = HourEntry.get({
    id: 1,
    user_id: 'simon',
    entry_year: 2026,
    entry_month: 7,
    brMinutes: 90,
    released_minutes: 45,
    fobi_minutes: 30,
    note: 'Monatsabschluss'
});

assert(entry instanceof HourEntry);
assert.strictEqual(entry.userId, 'simon');
assert.strictEqual(entry.year, 2026);
assert.strictEqual(entry.month, 7);
assert.strictEqual(entry.brHours, 1.5);
assert.strictEqual(entry.fobiHours, 0.5);
assert.strictEqual(entry.toArray().releasedMinutes, 45);
assert.strictEqual(entry.toArray().releasedHours, 0.75);
assert.strictEqual(entry.toArray().totalHours, 2);
assert.strictEqual(HourEntry.get({ brMinutes: 0 }).releasedHours, null);
assert.strictEqual(HourEntry.get({ releasedMinutes: 0 }).releasedHours, 0);
assert.strictEqual(entry.toArray().note, 'Monatsabschluss');

console.log('BRStunden model smoke test passed.');
