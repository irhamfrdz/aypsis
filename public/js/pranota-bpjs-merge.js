(() => {
    const form = document.getElementById('bpjs-merge-form');
    if (!form) return;
    const rows = Array.from(form.querySelectorAll('[data-merge-row]'));
    const search = document.getElementById('merge-search');
    const period = document.getElementById('merge-period');
    const submit = document.getElementById('merge-submit');
    function update() {
        const selected = rows.filter(row => row.querySelector('input').checked);
        const periods = new Set(selected.map(row => row.dataset.period));
        const valid = selected.length >= 2 && selected.length <= 100 && periods.size === 1;
        document.getElementById('merge-summary').textContent = `${selected.length} pranota dipilih: ${selected.map(row => row.querySelector('[data-merge-label]').textContent.trim()).join(', ')}`;
        document.getElementById('merge-warning').textContent = periods.size > 1
            ? 'Periode pranota terpilih harus sama.' : selected.length > 100 ? 'Maksimal 100 pranota dalam satu penggabungan.' : '';
        submit.disabled = !valid;
        let visible = 0;
        rows.forEach(row => {
            row.hidden = !row.textContent.toLowerCase().includes(search.value.trim().toLowerCase())
                || (period.value !== '' && row.dataset.period !== period.value);
            if (!row.hidden) visible++;
        });
        document.getElementById('merge-empty').hidden = visible > 0;
        return valid;
    }
    rows.forEach((row, index) => {
        const checkbox = row.querySelector('input');
        checkbox.id = `merge-pranota-${index}`;
        row.querySelector('label').htmlFor = checkbox.id;
        checkbox.addEventListener('change', update);
    });
    search.addEventListener('input', update);
    period.addEventListener('change', update);
    document.getElementById('merge-clear').addEventListener('click', () => {
        rows.forEach(row => { row.querySelector('input').checked = false; });
        update();
    });
    form.addEventListener('submit', event => {
        if (!update() || !window.confirm('Gabungkan pranota yang dipilih? Pranota asal akan diarsipkan dan digantikan satu pranota baru.')) event.preventDefault();
    });
    update();
})();
