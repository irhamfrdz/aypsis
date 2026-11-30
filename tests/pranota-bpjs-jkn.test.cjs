const test = require('node:test');
const assert = require('node:assert/strict');
require('../public/js/pranota-bpjs-jkn.js');
const { split, syncRow } = globalThis.BpjsJknColumns;

test('JKN-KIS-REIMBURSEMENT uses full DPP based on group regardless of employee type', () => {
    const { calculate, isReimbursement } = globalThis.BpjsJknColumns;
    const employee = { group_jkn: ' jkn-kis-reimbursement ', tipe_jkn: 'Crew' };
    for (const type of ['Crew', 'KANTOR', '', 'REIMBURSEMENT']) {
        const candidate = { ...employee, tipe_jkn: type };
        assert.equal(isReimbursement(candidate), true);
        assert.deepEqual(calculate(null, 87500, candidate), { contribution: 87500, debt: 0 });
    }
    assert.deepEqual(calculate({ group_name: 'JKN-KIS-REIMBURSEMENT', tipe: 'Crew', tunjangan_persen: 4, hutang_persen: 1 }, 87500),
        { contribution: 87500, debt: 0 });
    const ordinary = { group_jkn: 'JKN-KIS', tipe_jkn: 'REIMBURSEMENT' };
    assert.equal(isReimbursement(ordinary), false);
    assert.deepEqual(calculate({ tunjangan_persen: 4, hutang_persen: 1 }, 87500, ordinary),
        { contribution: 3500, debt: 875 });
    assert.equal(isReimbursement({ ...employee, group_jkn: 'OTHER' }), false);
});

test('termination label follows refreshed employee data and clears for active or empty rows', () => {
    const badge = { classList: { toggle(name, enabled) { this.hidden = enabled; } } };
    const row = { querySelector: () => badge, classList: { toggle(name, active) { this[name] = active; } } };
    const sync = globalThis.BpjsJknColumns.syncEmploymentStatus;
    sync(row, { tanggal_berhenti: '2026-10-01', is_special_case: false });
    assert.equal(badge.textContent, 'Sudah Berhenti');
    assert.equal(badge.classList.hidden, false);
    assert.match(badge.title, /nominal BPJS menjadi 0/);
    assert.equal(row.classList['bpjs-stopped-employee'], true);
    for (const employee of [{ tanggal_berhenti: null }, null]) {
        sync(row, employee);
        assert.equal(badge.classList.hidden, true);
        assert.equal(badge.textContent, '');
        assert.equal(badge.title, '');
    }
});

test('JKN-KIS NON KARY uses its own percentage with no debt from another type', () => {
    const { findFormula, calculate } = globalThis.BpjsJknColumns;
    const records = [
        { jenis: 'jkn', group_name: 'JKN-KIS', tipe: 'KARYAWAN', tunjangan_persen: 4, hutang_persen: 1 },
        { jenis: 'jkn', group_name: 'JKN-KIS', tipe: 'NON KARY', tunjangan_persen: 5, hutang_persen: null },
    ];
    const employee = { group_jkn: 'JKN-KIS', tipe_jkn: ' non kary ' };
    const formula = findFormula(records, employee);
    assert.equal(formula, records[1]);
    assert.deepEqual(calculate(formula, 5729880), { contribution: 286494, debt: 0 });
    assert.deepEqual(calculate(records[0], 5729880), { contribution: 229195.2, debt: 57298.8 });
    assert.equal(findFormula(records, { ...employee, tipe_jkn: 'UNKNOWN' }), null);
    assert.equal(findFormula(records, { group_jkn: 'JKN-KIS' }), null);
    assert.deepEqual(calculate(null, 5729880), { contribution: 0, debt: 0 });
});

test('mixed employee types split the 4% share without changing JKN debt or total', () => {
    const permanent = split(214319, 'App\\Models\\Karyawan');
    const temporary = split(229195, 'App\\Models\\KaryawanTidakTetap', true);
    assert.deepEqual(permanent, { tunjangan: 214319, biaya: 0 });
    assert.deepEqual(temporary, { tunjangan: 0, biaya: 229195 });
    assert.equal(permanent.tunjangan + temporary.biaya + 53580 + 57299, 554393);
});

test('changing employee type moves the same editable input and preserves its submitted name and value', () => {
    const input = { name: 'details[1][bpjs_kesehatan]', value: '229.195', setAttribute(key, value) { this[key] = value; } };
    const zero = {};
    const type = { value: 'App\\Models\\KaryawanTidakTetap' };
    const tunjangan = { changes: 0, replaceChildren(child) { this.child = child; child.parentElement = this; this.changes++; } };
    const biaya = { changes: 0, replaceChildren(child) { this.child = child; child.parentElement = this; this.changes++; } };
    const selectors = { '.input-kes': input, '.jkn-zero': zero, '.tipe-karyawan-hidden-input': type, '[data-jkn-tunjangan]': tunjangan, '[data-jkn-biaya]': biaya };
    const row = { dataset: { isSpecialCase: '1' }, querySelector(selector) { return selectors[selector]; } };
    syncRow(row);
    assert.equal(biaya.child, input);
    assert.equal(tunjangan.child, zero);
    assert.equal(input['aria-label'], 'KIS 4% (BIAY)');
    syncRow(row);
    assert.equal(biaya.changes, 1, 'recalculating must preserve the focused input');
    row.dataset.isSpecialCase = '0';
    syncRow(row);
    assert.equal(tunjangan.child, input);
    assert.equal(biaya.child, zero);
    assert.equal(input['aria-label'], 'KIS 4% (TUNJ)');
    row.dataset.isSpecialCase = '1';
    syncRow(row);
    assert.equal(biaya.child, input);
    type.value = 'App\\Models\\Karyawan';
    row.dataset.isSpecialCase = '0';
    syncRow(row);
    assert.equal(tunjangan.child, input);
    assert.equal(biaya.child, zero);
    assert.equal(input.value, '229.195');
    assert.equal(input.name, 'details[1][bpjs_kesehatan]');
});

test('only enabled special case routes temporary JKN to biaya', () => {
    const type = 'App\\Models\\KaryawanTidakTetap';
    for (const status of [true, 1, '1']) {
        assert.deepEqual(split(214319, type, status), { tunjangan: 0, biaya: 214319 });
    }
    for (const status of [false, 0, '0', null, undefined]) {
        assert.deepEqual(split(214319, type, status), { tunjangan: 214319, biaya: 0 });
    }
});

test('permanent employee special case uses biaya only while enabled', () => {
    assert.deepEqual(split(229195, 'App\\Models\\Karyawan', true), { tunjangan: 0, biaya: 229195 });
    assert.deepEqual(split(229195, 'App\\Models\\Karyawan', false), { tunjangan: 229195, biaya: 0 });
});

 test('stopped employee amounts are zero and readonly, while identity and voucher remain intact', () => {
    const amounts = ['bpjs_kesehatan', 'jht_biaya', 'bpu_jkm', 'jp_hutang'].map(key => ({ name: `details[0][${key}]`, value: '500' }));
    const voucher = { name: 'details[0][no_voucher]', value: 'TEST' };
    const row = { bpjsEmployeeSnapshot: { tanggal_berhenti: '2026-11-01' }, allowanceOverrides: { ppu: 100 },
        querySelectorAll: () => [...amounts, voucher] };
    assert.equal(globalThis.BpjsJknColumns.zeroStoppedRow(row), true);
    assert.ok(amounts.every(input => input.value === '0' && input.readOnly));
    assert.equal(voucher.value, 'TEST');
    assert.deepEqual(row.allowanceOverrides, {});
    row.bpjsEmployeeSnapshot = { tanggal_berhenti: null };
    globalThis.BpjsJknColumns.zeroStoppedRow(row);
    assert.ok(amounts.every(input => !input.readOnly));
});

test('Special Case remains editable and calculated after termination', () => {
    for (const special of [true, 1, '1']) {
        const employee = { tanggal_berhenti: '2017-08-31', is_special_case: special };
        const input = { name: 'details[0][bpjs_kesehatan]', value: '229195' };
        const row = { bpjsEmployeeSnapshot: employee, querySelectorAll: () => [input], allowanceOverrides: { jkn: 10 } };
        assert.equal(BpjsJknColumns.zeroStoppedRow(row), false);
        assert.equal(input.value, '229195');
        assert.equal(input.readOnly, false);
        assert.deepEqual(BpjsJknColumns.calculate({ tunjangan_persen: 4, hutang_persen: 1 }, 1000000, employee), { contribution: 40000, debt: 10000 });
    }
});
