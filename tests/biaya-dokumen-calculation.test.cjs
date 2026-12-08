const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const source = fs.readFileSync(path.join(__dirname, '../resources/views/biaya-kapal/create/_js-dokumen.blade.php'), 'utf8')
    .replace(/\{\{[\s\S]*?\}\}/g, 'blade');

function element(value = '') {
    const classes = new Set();
    return {
        value, disabled: false, options: [], selectedOptions: [], selectedIndex: 0, dataset: {}, events: {}, textContent: '',
        classList: { add(name) { classes.add(name); }, remove(name) { classes.delete(name); }, contains(name) { return classes.has(name); } },
        setAttribute(name, value) { this[name] = value; },
        removeAttribute(name) { delete this[name]; },
        addEventListener(type, callback) { (this.events[type] ??= []).push(callback); },
        dispatchEvent(event) { for (const callback of this.events[event.type] ?? []) callback.call(this, event); },
    };
}

function setup() {
    const sections = [];
    const container = { appendChild(section) { sections.push(section); } };
    const mainNominal = element('0');
    const document = {
        getElementById(id) { return id === 'dokumen_sections_container' ? container : id === 'nominal' ? mainNominal : null; },
        querySelectorAll() { return sections; },
        createElement() {
            const fields = {};
            for (const name of ['kapal-select', 'voyage-select', 'voyage-input', 'voyage-manual-btn', 'vendor-select', 'bl-select', 'bl-input', 'bl-manual-btn', 'nominal-input', 'pph-input', 'total-input', 'pricelist-info']) {
                fields['.dokumen-' + name] = element();
            }
            for (const name of ['nominal-input', 'pph-input', 'total-input']) fields['.dokumen-' + name].value = '0';
            for (const name of ['bl-input', 'voyage-input']) {
                fields['.dokumen-' + name].disabled = true;
                fields['.dokumen-' + name].classList.add('hidden');
            }
            fields['.dokumen-vendor-select'].options = [{ value: '', dataset: {} }, { value: '1', dataset: { biaya: '500000.00' } }];
            fields['.dokumen-bl-select'].disabled = true;
            return Object.assign(element(), { fields, querySelector(selector) { return fields[selector]; } });
        },
    };
    function jQuery(el) {
        return { select2() { return this; }, on(type, callback) { el.addEventListener(type, callback); return this; } };
    }
    jQuery.fn = { select2() {} };
    const context = { document, jQuery, window: {}, Event: class { constructor(type) { this.type = type; } }, console,
        fetch: async () => ({ json: async () => ({ success: true, bls: {
            1: { nomor_bl: 'BL-1', kontainer: 'CONT-1' },
            2: { nomor_bl: 'BL-1', kontainer: 'CONT-2' },
            3: { nomor_bl: 'BL-1', kontainer: 'CONT-1' },
            4: { nomor_bl: 'BL-2', kontainer: 'CONT-3' },
        } }) }),
    };
    vm.createContext(context);
    vm.runInContext(source, context);
    context.addDokumenSection();
    const section = sections[0];
    const field = name => section.fields['.dokumen-' + name];
    field('vendor-select').selectedIndex = 1;
    field('vendor-select').value = '1';
    field('voyage-select').value = 'V-1';
    field('bl-select').disabled = false;
    return { context, field, mainNominal };
}

function selectBls(field, quantities) {
    field('bl-select').selectedOptions = quantities.map((count, index) => ({ value: 'BL-' + index, dataset: { containerCount: String(count) } }));
    field('bl-select').dispatchEvent({ type: 'change' });
}

test('vendor tariff multiplies two selected containers and recalculates tax and grand total', () => {
    const { field, mainNominal } = setup();
    selectBls(field, [1, 1]);
    assert.equal(field('nominal-input').value, '1.000.000');
    assert.equal(field('pph-input').value, '20.000');
    assert.equal(field('total-input').value, '980.000');
    assert.equal(mainNominal.value, '980.000');
    assert.match(field('pricelist-info').textContent, /× 2/);
});

test('one BL containing multiple containers counts every container', () => {
    const { field } = setup();
    selectBls(field, [2, 1]);
    assert.equal(field('nominal-input').value, '1.500.000');
    assert.equal(field('total-input').value, '1.470.000');
});

test('changing vendor recalculates from its unit tariff without compounding totals', () => {
    const { field } = setup();
    selectBls(field, [1, 1]);
    field('vendor-select').options[1].dataset.biaya = '250000.00';
    field('vendor-select').dispatchEvent({ type: 'change' });
    field('vendor-select').dispatchEvent({ type: 'change' });
    assert.equal(field('nominal-input').value, '500.000');
    assert.equal(field('pph-input').value, '10.000');
});

test('manual BL input counts unique nonempty entries and mode switches recalculate', () => {
    const { field } = setup();
    selectBls(field, [3]);
    field('bl-manual-btn').dispatchEvent({ type: 'click' });
    field('bl-input').value = 'BL-1, BL-2, BL-1,\n ,';
    field('bl-input').dispatchEvent({ type: 'input' });
    assert.equal(field('nominal-input').value, '1.000.000');
    field('bl-manual-btn').dispatchEvent({ type: 'click' });
    assert.equal(field('nominal-input').value, '1.500.000');
});

test('clearing the BL selection or vendor resets nominal and tax', () => {
    const { field } = setup();
    selectBls(field, [1, 1]);
    selectBls(field, []);
    assert.equal(field('nominal-input').value, '0');
    assert.equal(field('pph-input').value, '0');
    selectBls(field, [1]);
    field('vendor-select').selectedIndex = 0;
    field('vendor-select').value = '';
    field('vendor-select').dispatchEvent({ type: 'change' });
    assert.equal(field('total-input').value, '0');
});

test('BL without container metadata falls back to one unit per BL', () => {
    const { field } = setup();
    field('bl-select').selectedOptions = [{ value: 'BL-1', dataset: {} }];
    field('bl-select').dispatchEvent({ type: 'change' });
    assert.equal(field('nominal-input').value, '500.000');
});

test('loaded BL options store distinct container counts for pricing', async () => {
    const { field } = setup();
    field('voyage-select').value = 'V-1';
    field('voyage-select').dispatchEvent({ type: 'change' });
    await new Promise(resolve => setImmediate(resolve));
    assert.match(field('bl-select').innerHTML, /value="BL-1" data-container-count="2"/);
    assert.match(field('bl-select').innerHTML, /value="BL-2" data-container-count="1"/);
});
