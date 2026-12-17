document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('bpjs-print-selection');
    if (!form) return;
    const boxes = Array.from(document.querySelectorAll('[data-print-pranota]'));
    const all = document.getElementById('bpjs-print-all');
    const button = document.getElementById('bpjs-print-selected');
    const update = () => {
        const count = boxes.filter(box => box.checked).length;
        button.disabled = count === 0;
        all.disabled = boxes.length === 0;
        all.checked = count > 0 && count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
        document.getElementById('bpjs-print-count').textContent = count + ' pranota dipilih';
    };
    boxes.forEach(box => box.addEventListener('change', update));
    all.addEventListener('change', () => {
        boxes.forEach(box => { box.checked = all.checked; });
        update();
    });
    update();
});
