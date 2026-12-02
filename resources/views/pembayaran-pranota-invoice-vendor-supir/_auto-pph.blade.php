<script>
window.calculateVendorPranotaPph = function (pranotas) {
    return pranotas.reduce((sum, item) => {
        const net = Number(item.net) || 0;
        const ratio = net > 0 ? Math.min(Math.max(Number(item.paid) || 0, 0) / net, 1) : 0;
        return sum + Math.round((Number(item.pph) || 0) * ratio * 100);
    }, 0) / 100;
};
window.vendorAccountSignedAmount = function (row) {
    const amount = Number(row.querySelector('input[type="number"]').value) || 0;
    return row.querySelector('select').selectedOptions[0]?.dataset.pph === '1' ? -Math.abs(amount) : amount;
};
window.fillVendorPranotaPph = function () {
    const selected = [...document.querySelectorAll('.pranota-checkbox:checked, .pranota-check:checked')];
    const pph = window.calculateVendorPranotaPph(selected.map(check => ({
        net: check.dataset.total, pph: check.dataset.pph,
        paid: document.querySelector(`[name="nominal_bayar[${check.value}]"]`)?.value,
    })));
    let used = false;
    document.querySelectorAll('.vendor-account-row, .expense-account-row').forEach(row => {
        const select = row.querySelector('select');
        const amount = row.querySelector('input[type="number"]');
        const isPph = select.selectedOptions[0]?.dataset.pph === '1';
        select.setCustomValidity(isPph && used ? 'Gunakan satu baris akun PPh untuk total potongan pranota.' : '');
        if (isPph && !used) {
            amount.value = String(pph);
            amount.readOnly = true;
            amount.dataset.autoPph = '1';
            amount.title = 'PPh otomatis dari pranota terpilih; pembayaran sebagian dihitung proporsional.';
            used = true;
        } else if (!isPph && amount.dataset.autoPph === '1') {
            amount.value = '';
            amount.readOnly = false;
            delete amount.dataset.autoPph;
            amount.title = '';
        }
    });
};
</script>
