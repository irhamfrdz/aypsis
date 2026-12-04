<div class="mt-7">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Rincian Biaya Trucking</h2>
        <button type="button" id="trucking-add" disabled class="rounded border border-pink-600 px-3 py-2 text-sm text-pink-700 disabled:opacity-50">Tambah Rincian</button>
    </div>
    <p class="mt-2 text-xs text-gray-500">Ketik nomor BL atau kontainer pada pencarian dropdown, lalu isi tanggal kirim dan harga per trip.</p>
    <p class="mt-1 text-xs text-gray-500">Saat disimpan, kontainer dicatat masuk ke Depo Tanjung Pinang sesuai tanggal kirim. Rincian BL tanpa kontainer tidak membuat history kontainer.</p>
    <p id="trucking-status" class="my-3 text-sm text-gray-500" aria-live="polite">Pilih kapal dan voyage terlebih dahulu.</p>
    <button type="button" id="trucking-retry" hidden class="mb-3 text-sm text-pink-700 underline">Coba muat kembali</button>
    <div id="trucking-items" class="space-y-3"></div>
    <p class="mt-4 text-right font-semibold">Total: <span id="trucking-total">Rp 0,00</span></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ship = document.getElementById('buruh-kapal');
    const voyage = document.getElementById('buruh-voyage');
    const rows = document.getElementById('trucking-items');
    const add = document.getElementById('trucking-add');
    const save = document.getElementById('invoice-save');
    const status = document.getElementById('trucking-status');
    const retry = document.getElementById('trucking-retry');
    const initial = @json(old('items', $invoice->exists ? $invoice->items->toArray() : []));
    let options = [], retryRows = [], index = 0, requestId = 0;
    const currency = value => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(value);
    function destroySearch(root) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
        jQuery(root).find('select').each(function () {
            jQuery(this).off('.trucking');
            if (jQuery(this).hasClass('select2-hidden-accessible')) jQuery(this).select2('destroy');
        });
    }
    function update() {
        const cents = [...rows.querySelectorAll('.trucking-price')].reduce((sum, input) => sum + Math.round((Number(input.value) || 0) * 100), 0);
        document.getElementById('trucking-total').textContent = currency(cents / 100);
        add.disabled = !options.length || rows.children.length >= 50;
        save.disabled = !options.length || !rows.children.length;
    }
    function addRow(saved = {}) {
        if (rows.children.length >= 50) return;
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 md:grid-cols-12';
        row.innerHTML = `<label class="text-sm font-medium md:col-span-5">Nomor BL / Kontainer *<select required name="items[${index}][manifest_id]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></select></label><label class="text-sm font-medium md:col-span-3">Tanggal Kirim *<input required type="date" name="items[${index}][tanggal_kirim]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></label><label class="text-sm font-medium md:col-span-3">Harga per Trip (Rp) *<input required type="number" min="0" step="0.01" max="999999999999.99" name="items[${index}][harga_satuan]" class="trucking-price mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2" placeholder="0"></label><div class="flex items-end md:col-span-1"><button type="button" class="rounded px-2 py-2 text-sm text-red-700" aria-label="Hapus rincian trucking">Hapus</button></div>`;
        const select = row.querySelector('select');
        select.add(new Option('Pilih nomor BL / kontainer', ''));
        options.forEach(item => select.add(new Option(`BL: ${item.nomor_bl || '-'} / Kontainer: ${item.nomor_kontainer || '-'}`, item.id)));
        const previous = String(saved.manifest_id ?? '');
        if (previous && !options.some(item => String(item.id) === previous)) {
            select.add(new Option(`BL: ${saved.nomor_bl || '-'} / Kontainer: ${saved.nomor_kontainer || '-'} (tidak tersedia)`, previous));
            select.setCustomValidity('Pilih BL/kontainer yang tersedia pada kapal dan voyage ini.');
        }
        select.value = previous;
        select.addEventListener('change', () => select.setCustomValidity(''));
        row.querySelector('[type="date"]').value = String(saved.tanggal_kirim ?? '').slice(0, 10);
        row.querySelector('.trucking-price').value = saved.harga_satuan ?? '';
        row.querySelector('button').addEventListener('click', () => { destroySearch(row); row.remove(); update(); });
        rows.append(row);
        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
            jQuery(select).select2({
                width: '100%',
                dropdownParent: jQuery(document.getElementById('page-content') || rows),
                placeholder: 'Cari nomor BL / kontainer',
                minimumResultsForSearch: 0,
                language: { noResults: () => 'Nomor BL/kontainer tidak ditemukan.' },
            }).on('change.trucking', () => select.setCustomValidity(''))
                .on('select2:open.trucking', () => {
                    const search = document.querySelector('.select2-container--open .select2-search__field');
                    if (search) {
                        search.placeholder = 'Ketik nomor BL atau kontainer...';
                        search.focus({preventScroll: true});
                    }
                });
        }
        index++;
        update();
    }
    async function load(saved = []) {
        retryRows = saved;
        const current = ++requestId;
        options = [];
        destroySearch(rows);
        rows.replaceChildren();
        retry.hidden = true;
        update();
        if (!ship.value || !voyage.value) {
            status.textContent = 'Pilih kapal dan voyage terlebih dahulu.';
            return;
        }
        status.textContent = 'Memuat nomor BL/kontainer...';
        try {
            const query = new URLSearchParams({nama_kapal: ship.value, no_voyage: voyage.value});
            const response = await fetch(@json(route('invoice-atb.trucking-manifest')) + '?' + query, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (current !== requestId) return;
            options = data;
            status.textContent = options.length ? `${options.length} pilihan BL/kontainer tersedia pada manifest.` : 'Tidak ada nomor BL/kontainer pada kapal dan voyage ini.';
            if (saved.length) saved.forEach(addRow); else if (options.length) addRow();
            update();
        } catch (_) {
            if (current !== requestId) return;
            status.textContent = 'Gagal memuat nomor BL/kontainer. Silakan coba kembali.';
            retry.hidden = false;
        }
    }
    add.addEventListener('click', () => addRow());
    rows.addEventListener('input', update);
    ship.addEventListener('change', () => load());
    voyage.addEventListener('change', () => load());
    retry.addEventListener('click', () => load(retryRows));
    load(Object.values(initial));
});
</script>
