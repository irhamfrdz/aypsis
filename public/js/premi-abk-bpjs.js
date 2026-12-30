(function () {
    const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });
    window.PremiBpjsTk = {
        init(card) {
            const employee = card.querySelector('[data-field="karyawan_id"]');
            const date = card.querySelector('[data-field="tanggal"]');
            const gross = card.querySelector('[data-field="jumlah"]');
            const active = card.querySelector('[data-field="bpjs_tk_aktif"]');
            const status = card.querySelector('[data-bpjs-status]');
            let cents = 0, version = 0, message = '', sourceMessage = '';
            function render() {
                const bruto = Math.round((Number(gross.value) || 0) * 100);
                const deduction = active.checked ? cents : 0;
                const error = active.checked && deduction > bruto ? 'Potongan BPJS TK melebihi premi bruto.' : message;
                active.setCustomValidity(active.checked ? error : '');
                card.querySelector('[data-bpjs-bruto]').textContent = money.format(bruto / 100);
                card.querySelector('[data-bpjs-potongan]').textContent = money.format(deduction / 100);
                card.querySelector('[data-bpjs-netto]').textContent = money.format((bruto - deduction) / 100);
                card.dataset.bpjsCents = String(deduction);
                status.textContent = active.checked ? (error || sourceMessage) : 'Potongan BPJS TK nonaktif.';
                card.dispatchEvent(new Event('premi-bpjs-updated', { bubbles: true }));
            }
            async function load() {
                const current = ++version;
                cents = 0;
                message = '';
                sourceMessage = '';
                if (!active.checked) { render(); return; }
                message = !employee.value || !date.value ? 'Pilih ABK dan tanggal premi terlebih dahulu.' : 'Memuat potongan BPJS TK...';
                render();
                if (!employee.value || !date.value) return;
                const url = new URL(card.dataset.bpjsUrl, window.location.origin);
                url.searchParams.set('karyawan_id', employee.value);
                url.searchParams.set('tanggal', date.value);
                if (card.dataset.premiId) url.searchParams.set('premi_id', card.dataset.premiId);
                try {
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    const data = await response.json();
                    if (current !== version) return;
                    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'Potongan BPJS TK tidak dapat dimuat.');
                    cents = Math.round(Number(data.potongan_bpjs_tk) * 100);
                    message = '';
                    sourceMessage = 'Sumber: ' + data.bpjs_tk_snapshot.nomor_pranota + ' (' + data.bpjs_tk_snapshot.tanggal_pranota + ').';
                } catch (error) {
                    if (current !== version) return;
                    message = error.message || 'Potongan BPJS TK tidak dapat dimuat.';
                }
                render();
            }
            active.addEventListener('change', load);
            date.addEventListener('change', load);
            if (window.jQuery) window.jQuery(employee).on('change.premiBpjs', load);
            else employee.addEventListener('change', load);
            gross.addEventListener('input', render);
            load();
        }
    };
})();
