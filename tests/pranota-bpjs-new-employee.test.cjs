const assert = require('node:assert/strict');
const test = require('node:test');
require('../public/js/pranota-bpjs-new-employee.js');

test('NEW follows the selected period, including year boundaries', () => {
    const employee = { created_at: '2026-11-25T09:00:00.000000Z' };
    assert.equal(BpjsNewEmployee.matches(employee, '11', '2026'), true);
    assert.equal(BpjsNewEmployee.matches(employee, '10', '2026'), false);
    assert.equal(BpjsNewEmployee.matches(employee, '11', '2025'), false);
    assert.equal(BpjsNewEmployee.matches({ created_at: '2025-12-31 23:59:59' }, 1, 2026), false);
});

test('older snapshots without creation dates do not receive NEW', () => {
    for (const employee of [undefined, {}, { created_at: null }, { created_at: 'invalid' }]) {
        assert.equal(BpjsNewEmployee.matches(employee, 11, 2026), false);
    }
});

test('new employees come first and changing period restores priority without dropping rows', () => {
    const old = { id: 'old', created_at: '2026-10-03' };
    const first = { id: 'first', created_at: '2026-11-02' };
    const second = { id: 'second', created_at: '2026-11-20' };
    const rows = [old, first, {}, second].map(employee => ({ employee, voucher: employee.id }));
    const sorted = BpjsNewEmployee.prioritize(rows, row => row.employee, 11, 2026);
    assert.deepEqual(sorted.map(row => row.voucher), ['first', 'second', 'old', undefined]);
    assert.equal(sorted[0], rows[1]);
    assert.deepEqual(rows.map(row => row.voucher), ['old', 'first', undefined, 'second']);
    assert.equal(BpjsNewEmployee.prioritize(sorted, row => row.employee, 10, 2026)[0], rows[0]);
});
