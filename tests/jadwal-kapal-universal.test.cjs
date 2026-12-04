const test = require('node:test');
const assert = require('node:assert/strict');
require('../public/js/jadwal-kapal-universal.js');

function formFixture(schedule = null) {
    const element = () => ({ value: '', dataset: {}, handlers: {},
        addEventListener(name, handler) { this.handlers[name] = handler; },
        setAttribute() {}, focus() {}, scrollIntoView() {},
        fire(name, event = {}) { this.handlers[name]?.(event); } });
    const ids = ['universal-schedule-form', 'universal-ships', 'universal-add-ships', 'universal-editor',
        'universal-confirm', 'universal-feedback', 'universal-record-id', 'universal-method',
        'universal-editor-title', 'universal-cancel', 'universal-voyage-value',
        'draft-voyage', 'draft-etd', 'draft-days', 'draft-position', 'draft-notes', 'draft-voyage-help', 'draft-eta'];
    const nodes = Object.fromEntries(ids.map(id => [id, element()]));
    const form = nodes['universal-schedule-form'];
    form.dataset = { createUrl: '/universal', updateTemplate: '/universal/__ID__' };
    const edit = element();
    edit.dataset.schedule = JSON.stringify(schedule);
    const doc = { getElementById: id => nodes[id], querySelectorAll: () => schedule ? [edit] : [] };
    initUniversalSchedule(doc, [{ id: 1, nama_kapal: 'KM ALKEN PESONA', last_voyage: 'AS22PJ26' }]);
    return { nodes, form, edit };
}

test('Tambahkan submits one record immediately with canonical voyage and calculated ETA', () => {
    const { nodes, form } = formFixture();
    nodes['universal-add-ships'].fire('click');
    nodes['universal-ships'].value = '1';
    nodes['universal-ships'].fire('change');
    assert.equal(nodes['draft-voyage'].value, '22 PJ');
    assert.equal(nodes['draft-days'].value, 3);
    nodes['draft-etd'].value = '2026-12-04';
    form.fire('submit');
    assert.equal(form.action, '/universal');
    assert.equal(nodes['universal-method'].value, 'POST');
    assert.equal(nodes['universal-voyage-value'].value, 'AS22PJ26');
    assert.equal(nodes['draft-eta'].value, '2026-12-07');
    assert.equal(nodes['universal-confirm'].disabled, true);
    let blocked = false;
    form.fire('submit', { preventDefault() { blocked = true; } });
    assert.equal(blocked, true);
});

test('Edit submits changes to the saved record and retains its original voyage', () => {
    const { nodes, form, edit } = formFixture({ id: 42, master_kapal_id: 1, no_voyage: 'AS21PJ26',
        tanggal_etd: '2026-12-04', estimasi_hari: 3, posisi: 'BATAM' });
    edit.fire('click');
    assert.equal(nodes['draft-voyage'].value, '21 PJ');
    nodes['draft-days'].value = '5';
    form.fire('submit');
    assert.equal(form.action, '/universal/42');
    assert.equal(nodes['universal-method'].value, 'PUT');
    assert.equal(nodes['universal-voyage-value'].value, 'AS21PJ26');
    assert.equal(nodes['draft-eta'].value, '2026-12-09');
});

test('voyage display omits ship prefix and year and preserves the route', () => {
    assert.equal(UniversalSchedule.formatVoyage('AS22PJ26'), '22 PJ');
    assert.equal(UniversalSchedule.formatVoyage('AS22JP26'), '22 JP');
    assert.equal(UniversalSchedule.formatVoyage('AS09BJ26'), '09 BJ');
    assert.equal(UniversalSchedule.formatVoyage('SR21BJ26'), '21 BJ');
    assert.equal(UniversalSchedule.formatVoyage('22 JP'), '22 JP');
    assert.equal(UniversalSchedule.formatVoyage('009/JKT'), '009/JKT');
    assert.equal(UniversalSchedule.formatVoyage(null), '');
});

test('ETA uses three days by default and accepts changes, including zero days', () => {
    const { calculateEta } = UniversalSchedule;
    assert.equal(calculateEta('2026-12-04'), '2026-12-07');
    assert.equal(calculateEta('2026-12-04', '5'), '2026-12-09');
    assert.equal(calculateEta('2026-12-04', '0'), '2026-12-04');
});

test('ETA handles month, leap year and year boundaries using calendar dates', () => {
    const { calculateEta } = UniversalSchedule;
    assert.equal(calculateEta('2026-12-30', 3), '2027-01-02');
    assert.equal(calculateEta('2028-02-28', 1), '2028-02-29');
    assert.equal(calculateEta('2026-02-28', 1), '2026-03-01');
});

test('invalid or incomplete inputs clear ETA', () => {
    for (const [etd, days] of [['', 3], ['2026-02-30', 3], ['2026-12-04', ''],
        ['2026-12-04', -1], ['2026-12-04', 1.5], ['2026-12-04', 3651]]) {
        assert.equal(UniversalSchedule.calculateEta(etd, days), '');
    }
});
