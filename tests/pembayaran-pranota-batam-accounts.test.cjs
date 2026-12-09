const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const view = fs.readFileSync(path.join(__dirname, '../resources/views/pembayaran-pranota-batam/create.blade.php'), 'utf8');
const script = view.match(/<script>([\s\S]*?)<\/script>/)[1];

function setup() {
    const controls = {};
    for (const id of ['batam-total', 'batam-total-input', 'batam-documents-total', 'batam-documents-total-input', 'batam-submit', 'batam-accounts-total', 'batam-accounts-difference', 'batam-accounts-status', 'batam-add-account', 'batam-selected-count', 'batam-selection-hint']) {
        controls[id] = { listeners: {}, addEventListener(type, callback) { this.listeners[type] = callback; } };
    }
    const rows = [];
    function makeRow(index) {
        const amount = {
            value: '', validity: { valid: true },
            setCustomValidity(message) { this.validationMessage = message; },
            setAttribute(name, value) { this[name] = value; },
        };
        const row = {
            index, amount, button: {},
            querySelector() { return {}; },
            remove() { rows.splice(rows.indexOf(row), 1); },
        };
        rows.push(row);
        return row;
    }
    makeRow(0);
    const container = {
        listeners: {},
        addEventListener(type, callback) { this.listeners[type] = callback; },
        querySelectorAll(selector) {
            if (selector === '.batam-account-row') return rows;
            if (selector === '.batam-account-amount') return rows.map(row => row.amount);
            if (selector === '.batam-remove-account') return rows.map(row => row.button);
            throw new Error(selector);
        },
        insertAdjacentHTML(position, html) { makeRow(Number(html)); },
        get lastElementChild() { return rows.at(-1); },
    };
    controls['batam-account-rows'] = container;
    controls['batam-account-template'] = { innerHTML: '__INDEX__' };
    const documents = [{ checked: false, disabled: false, dataset: { cents: '40050' }, closest() { return { classList: { toggle() {} } }; } }];
    const form = {
        listeners: {},
        addEventListener(type, callback) { this.listeners[type] = callback; },
        querySelectorAll(selector) { return selector.includes(':checked') ? documents.filter(item => item.checked && !item.disabled) : documents; },
    };
    controls['batam-payment-form'] = form;
    const document = {
        getElementById(id) { assert.ok(controls[id], id); return controls[id]; },
        addEventListener(type, callback) { callback(); },
    };
    vm.runInNewContext(script, { document, window: {} });
    return { controls, rows, form, container, documents };
}

test('submit requires positive valid amounts while allowing optional documents and adjustments', () => {
    const { controls, rows, form, documents } = setup();
    assert.equal(controls['batam-submit'].disabled, true);
    documents[0].checked = true;
    rows[0].amount.value = '400.49';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '400.49');
    assert.equal(controls['batam-documents-total-input'].value, '400.50');
    assert.match(controls['batam-accounts-status'].textContent, /penyesuaian/);
    rows[0].amount.value = '400.50';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '400.50');
    rows[0].amount.value = '';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
});

test('adding and removing allocations recalculates totals and preserves unique indices', () => {
    const { controls, rows, form, container, documents } = setup();
    documents[0].checked = true;
    rows[0].amount.value = '250.10';
    controls['batam-add-account'].listeners.click();
    rows[1].amount.value = '150.40';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(rows[0].button.disabled, false);
    const removed = rows[1];
    container.listeners.click({ target: { closest(selector) { return selector === '.batam-remove-account' ? { closest() { return removed; } } : null; } } });
    assert.equal(rows.length, 1);
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '250.10');
    assert.equal(rows[0].button.disabled, true);
    controls['batam-add-account'].listeners.click();
    assert.equal(rows[1].index, 2);
});

test('submission is blocked without amounts and protected from repeated submit', () => {
    const { rows, form, documents, controls } = setup();
    let blocked = false;
    form.listeners.submit({ preventDefault() { blocked = true; } });
    assert.equal(blocked, true);
    documents[0].checked = true;
    rows[0].amount.value = '400.50';
    form.listeners.input();
    blocked = false;
    form.listeners.submit({ preventDefault() { blocked = true; } });
    assert.equal(blocked, false);
    assert.equal(controls['batam-submit'].disabled, true);
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
    form.listeners.submit({ preventDefault() { blocked = true; } });
    assert.equal(blocked, true);
});

test('large matching amount can be saved without relying on browser step validity', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    documents[0].dataset.cents = '1911000000';
    rows[0].amount.value = '19110000';
    rows[0].amount.validity = { valid: false, stepMismatch: true };
    form.listeners.input();
    assert.equal(controls['batam-total-input'].value, '19110000.00');
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(rows[0].amount.validationMessage, '');
    assert.match(controls['batam-accounts-status'].textContent, /sudah sesuai/);
});

test('zero difference with an unused row explains which row is blocking save', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    rows[0].amount.value = '400.50';
    controls['batam-add-account'].listeners.click();
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
    assert.match(controls['batam-accounts-status'].textContent, /baris 2 belum diisi/);
    assert.match(rows[1].amount.validationMessage, /hapus baris/);
});

test('invalid amounts are explained and valid edits clear previous validation errors', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    for (const value of ['0', '-0.00', '400.501', '1e2', '10000000000000', '-10000000000000']) {
        rows[0].amount.value = value;
        form.listeners.input();
        assert.equal(controls['batam-submit'].disabled, true, value);
        assert.notEqual(rows[0].amount.validationMessage, '', value);
        assert.match(controls['batam-accounts-status'].textContent, /baris 1/);
    }
    rows[0].amount.value = '400.50';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(rows[0].amount.validationMessage, '');
    assert.equal(rows[0].amount['aria-invalid'], 'false');
});

test('admin fee of 2500 is included in final payment automatically', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    documents[0].dataset.cents = '1911000000';
    rows[0].amount.value = '19110000';
    controls['batam-add-account'].listeners.click();
    rows[1].amount.value = '2500';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '19112500.00');
    assert.equal(controls['batam-documents-total-input'].value, '19110000.00');
    assert.match(controls['batam-accounts-status'].textContent, /penyesuaian/);
    assert.match(controls['batam-accounts-difference'].textContent, /2\.500/);
});

test('negative tax deduction reduces payment while preserving admin adjustment', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    documents[0].dataset.cents = '1911000000';
    rows[0].amount.value = '19500000';
    controls['batam-add-account'].listeners.click();
    rows[1].amount.value = '2500';
    controls['batam-add-account'].listeners.click();
    rows[2].amount.value = '-390000';
    form.listeners.input();
    assert.equal(rows[2].amount.validationMessage, '');
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '19112500.00');
    assert.equal(controls['batam-documents-total-input'].value, '19110000.00');
    assert.match(controls['batam-accounts-difference'].textContent, /2\.500/);
});

test('negative fractional amounts use correct sign and net payment must stay positive', () => {
    const { rows, form, documents, controls } = setup();
    documents[0].checked = true;
    rows[0].amount.value = '400.50';
    controls['batam-add-account'].listeners.click();
    rows[1].amount.value = '-0.25';
    form.listeners.input();
    assert.equal(controls['batam-total-input'].value, '400.25');
    assert.equal(controls['batam-submit'].disabled, false);
    rows[1].amount.value = '-400.50';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
    assert.match(controls['batam-accounts-status'].textContent, /lebih dari nol/);
    rows[1].amount.value = '-500';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
});

test('admin payment without documents can be saved and still validates account amounts', () => {
    const { rows, form, controls } = setup();
    rows[0].amount.value = '30000';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, false);
    assert.equal(controls['batam-total-input'].value, '30000.00');
    assert.equal(controls['batam-documents-total-input'].value, '0.00');
    assert.match(controls['batam-accounts-status'].textContent, /tanpa pranota/);
    rows[0].amount.value = '0';
    form.listeners.input();
    assert.equal(controls['batam-submit'].disabled, true);
});
