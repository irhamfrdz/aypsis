<div class="mt-7">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Rincian {{ \App\Models\InvoiceAtb::JENIS_BIAYA[$invoice->jenis_biaya] }} per Kontainer</h2>
        <button type="button" id="buruh-add" disabled class="rounded border border-pink-600 px-3 py-2 text-sm text-pink-700 disabled:opacity-50">Tambah Kontainer</button>
    </div>
    <p class="mt-2 text-xs text-gray-500">Ketik nomor kontainer pada pencarian dropdown untuk memilih kontainer.</p>
    <p id="buruh-items-status" class="my-3 text-sm text-gray-500" aria-live="polite">Pilih kapal dan voyage terlebih dahulu.</p>
    <div id="buruh-items" class="space-y-3"></div>
    <p class="mt-4 text-right font-semibold">Total: <span id="buruh-total">Rp 0</span></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ship = document.getElementById('buruh-kapal');
    const voyage = document.getElementById('buruh-voyage');
    const rows = document.getElementById('buruh-items');
    const add = document.getElementById('buruh-add');
    const status = document.getElementById('buruh-items-status');
    const initial = @json(old('items', $invoice->exists ? $invoice->items->toArray() : []));
    const isDeliveryTerminal = @json($invoice->jenis_biaya === 'delivery_terminal');
    let options = [], index = 0, requestId = 0;
    const currency = value => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(value);
    function destroySearch(root) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
        jQuery(root).find('select').each(function () {
            jQuery(this).off('.buruh');
            if (jQuery(this).hasClass('select2-hidden-accessible')) jQuery(this).select2('destroy');
        });
    }
    function update() {
        const selected = [...rows.querySelectorAll('select')].map(el => el.value);
        rows.querySelectorAll('select').forEach(select => {
            [...select.options].forEach(option => option.disabled = !!option.value && option.value !== select.value && selected.includes(option.value));
        });
        document.getElementById('buruh-total').textContent = currency([...rows.querySelectorAll('input[type="number"]')].reduce((sum, el) => sum + (Number(el.value) || 0), 0));
        add.disabled = !options.length || rows.children.length >= (isDeliveryTerminal ? options.length : Math.min(options.length, 50));
        if (isDeliveryTerminal) document.getElementById('invoice-save').disabled = !options.length || !rows.children.length;
    }
    function addRow(saved = {}) {
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 md:grid-cols-3';
        row.innerHTML = `<label class="text-sm font-medium">Kontainer<select required name="items[${index}][nomor_kontainer]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></select></label><label class="text-sm font-medium">Biaya per Kontainer (Rp)<input required type="number" min="0" step="0.01" max="999999999999.99" name="items[${index}][harga_satuan]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2" placeholder="0"></label><div class="flex items-end"><button type="button" class="rounded border border-red-300 px-3 py-2 text-sm text-red-700">Hapus</button></div>`;
        const select = row.querySelector('select');
        select.add(new Option('Pilih kontainer', ''));
        options.forEach(value => select.add(new Option(value, value)));
        const previous = String(saved.nomor_kontainer || saved.uraian || '').replace(/[ -]/g, '').trim().toUpperCase();
        if (previous && !options.includes(previous)) select.add(new Option(previous + ' (tidak tersedia)', previous));
        select.value = previous;
        select.setCustomValidity(previous && !options.includes(previous) ? 'Pilih kontainer yang tersedia pada voyage ini.' : '');
        select.addEventListener('change', () => { select.setCustomValidity(''); update(); });
        row.querySelector('input').value = saved.harga_satuan ?? (isDeliveryTerminal ? 20000 : '');
        row.querySelector('button').addEventListener('click', () => { destroySearch(row); row.remove(); update(); });
        rows.append(row);
        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
            jQuery(select).select2({
                width: '100%',
                dropdownParent: jQuery(document.getElementById('page-content') || rows),
                placeholder: 'Cari nomor kontainer',
                minimumResultsForSearch: 0,
                language: { noResults: () => 'Kontainer tidak ditemukan.' },
                matcher: (params, data) => {
                    if (data.element && data.element.disabled) return null;
                    const normalize = value => String(value || '').replace(/[\s-]/g, '').toUpperCase();
                    return normalize(data.text).includes(normalize(params.term)) ? {...data, disabled: false} : null;
                },
            }).on('change.buruh', () => { select.setCustomValidity(''); update(); })
                .on('select2:open.buruh', () => {
                    const search = document.querySelector('.select2-container--open .select2-search__field');
                    if (search) {
                        search.placeholder = 'Ketik nomor kontainer...';
                        search.focus({preventScroll: true});
                    }
                });
        }
        index++; update();
    }
    async function load(saved = []) {
        const current = ++requestId;
        options = []; destroySearch(rows); rows.replaceChildren(); add.disabled = true; update();
        if (!ship.value || !voyage.value) { status.textContent = 'Pilih kapal dan voyage terlebih dahulu.'; return; }
        status.textContent = 'Memuat kontainer...';
        try {
            const query = new URLSearchParams({nama_kapal: ship.value, no_voyage: voyage.value});
            const response = await fetch(@json(route('invoice-atb.buruh-kontainer')) + '?' + query, {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (current !== requestId) return;
            options = data;
            status.textContent = options.length ? (isDeliveryTerminal ? `${options.length} kontainer tersedia. Isi biaya per kontainer.` : `${options.length} kontainer tersedia. Pilih kontainer dan isi biayanya.`) : 'Tidak ada kontainer pada voyage ini.';
            if (saved.length) saved.forEach(addRow);
            else if (isDeliveryTerminal) options.forEach(nomor_kontainer => addRow({nomor_kontainer}));
            else if (options.length) addRow();
            update();
        } catch (_) { if (current === requestId) status.textContent = 'Gagal memuat kontainer. Pilih ulang voyage untuk mencoba kembali.'; }
    }
    add.addEventListener('click', () => addRow());
    ship.addEventListener('change', () => load());
    voyage.addEventListener('change', () => load());
    load(Object.values(initial));
});
</script>
