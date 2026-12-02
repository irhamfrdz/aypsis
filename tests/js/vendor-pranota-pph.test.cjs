const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const script = fs.readFileSync('resources/views/pembayaran-pranota-invoice-vendor-supir/_auto-pph.blade.php', 'utf8').replace('<script>', '').replace('</script>', '');
let selected = [];
let rows = [];
let paid = {};
const context = {window: {}, document: {
    querySelectorAll(selector) { return selector.includes(':checked') ? selected : rows; },
    querySelector(selector) { return {value: paid[selector]}; },
}};
vm.runInNewContext(script, context);
const calc = context.window.calculateVendorPranotaPph;
assert.equal(calc([{net: 8085000, paid: 8085000, pph: 165000}]), 165000);
assert.equal(calc([{net: 8085000, paid: 4042500, pph: 165000}]), 82500);
assert.equal(calc([{net: 8085000, paid: 8085000, pph: 165000}, {net: 490000, paid: 490000, pph: 10000}]), 175000);
assert.equal(calc([]), 0);
assert.equal(calc([{net: 0, paid: 0, pph: 165000}]), 0);
function makeRow(isPph) {
    const select = {selectedOptions: [{dataset: {pph: isPph ? '1' : '0'}}], setCustomValidity(message) { this.error = message; }};
    const amount = {value: '', dataset: {}};
    return {select, amount, querySelector(selector) { return selector === 'select' ? select : amount; }};
}
selected = [{value: 1, dataset: {total: 8085000, pph: 165000}}];
paid['[name="nominal_bayar[1]"]'] = 8085000;
rows = [makeRow(true)];
context.window.fillVendorPranotaPph();
assert.equal(rows[0].amount.value, '165000');
assert.equal(rows[0].amount.readOnly, true);
assert.equal(context.window.vendorAccountSignedAmount(rows[0]), -165000);
rows.push(makeRow(true));
context.window.fillVendorPranotaPph();
assert.ok(rows[1].select.error);
rows[0].select.selectedOptions[0].dataset.pph = '0';
context.window.fillVendorPranotaPph();
assert.equal(rows[0].amount.value, '');
assert.equal(rows[0].amount.readOnly, false);
assert.equal(rows[1].amount.value, '165000');
console.log('PPh calculation and autofill checks passed.');
