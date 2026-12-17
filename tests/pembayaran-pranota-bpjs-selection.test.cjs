const assert = require('node:assert/strict');
const test = require('node:test');
const fs = require('node:fs');
const vm = require('node:vm');

test('combined payment enables submission and selects all eligible pranotas', () => {
    const element = () => ({ checked: false, disabled: false, handlers: {},
        addEventListener(name, handler) { this.handlers[name] = handler; } });
    const boxes = [element(), element(), element()];
    const all = element();
    const button = element();
    const summary = element();
    const elements = { 'pay-selected-pranotas': button, 'select-all-pranotas': all, 'selected-pranotas-summary': summary };
    const document = {
        querySelectorAll: () => boxes,
        getElementById: id => elements[id] || null,
        addEventListener: (_, handler) => handler(),
    };
    vm.runInNewContext(fs.readFileSync('public/js/pembayaran-pranota-bpjs.js', 'utf8'), { document });
    assert.equal(button.disabled, true);
    boxes[0].checked = true;
    boxes[0].handlers.change();
    assert.equal(button.disabled, false);
    assert.equal(all.indeterminate, true);
    all.checked = true;
    all.handlers.change();
    assert.ok(boxes.every(box => box.checked));
    assert.match(summary.textContent, /3 pranota dipilih/);
    all.checked = false;
    all.handlers.change();
    assert.ok(boxes.every(box => !box.checked));
    assert.equal(button.disabled, true);
});
