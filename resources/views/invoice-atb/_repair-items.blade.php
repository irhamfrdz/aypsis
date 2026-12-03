<div class="mt-7">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Rincian Perbaikan Alat Berat dan Kendaraan</h2>
        <button type="button" id="repair-add" class="rounded border border-pink-600 px-3 py-2 text-sm text-pink-700 disabled:opacity-50">Tambah Unit</button>
    </div>
    <p class="my-3 text-sm text-gray-500">Pilih unit dari Master Mobil atau Master Alat Berat, lalu masukkan biaya perbaikannya.</p>
    <div id="repair-items" class="space-y-3"></div>
    <p id="repair-empty" class="hidden py-3 text-sm text-gray-500">Belum ada unit yang tersedia.</p>
    <p class="mt-4 text-right font-semibold">Total Biaya: <span id="repair-total">Rp 0</span></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const units = @json($repairOptions);
    const saved = @json(old('items', $invoice->exists ? $invoice->items->toArray() : []));
    const rows = document.getElementById('repair-items');
    const add = document.getElementById('repair-add');
    let index = 0;
    function update() {
        const selected = [...rows.querySelectorAll('select')].map(select => select.value);
        rows.querySelectorAll('select').forEach(select => {
            [...select.options].forEach(option => {
                option.disabled = !!option.value && option.value !== select.value && selected.includes(option.value);
            });
        });
        const total = [...rows.querySelectorAll('input')].reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        document.getElementById('repair-total').textContent = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(total);
        add.disabled = !units.length || rows.children.length >= Math.min(50, units.length);
    }
    function addRow(item = {}) {
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 md:grid-cols-3';
        row.innerHTML = `<label class="text-sm font-medium">Unit<select required name="items[${index}][unit]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></select></label><label class="text-sm font-medium">Biaya Perbaikan (Rp)<input required type="number" min="0.01" step="0.01" max="999999999999.99" name="items[${index}][harga_satuan]" placeholder="0" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></label><div class="flex items-end"><button type="button" class="rounded border border-red-300 px-3 py-2 text-sm text-red-700">Hapus</button></div><label class="text-sm font-medium md:col-span-3">Catatan Perbaikan<textarea name="items[${index}][catatan_perbaikan]" rows="3" maxlength="2000" placeholder="Contoh: ganti oli, perbaikan rem, atau penggantian suku cadang" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></textarea></label>`;
        const select = row.querySelector('select');
        select.add(new Option('Pilih kendaraan / alat berat', ''));
        units.forEach(unit => select.add(new Option(unit.label, String(unit.id))));
        select.value = item.unit || (item.mobil_id ? `mobil:${item.mobil_id}` : item.alat_berat_id ? `alat_berat:${item.alat_berat_id}` : '');
        row.querySelector('input').value = item.harga_satuan ?? '';
        row.querySelector('textarea').value = item.catatan_perbaikan ?? '';
        row.querySelector('input').addEventListener('input', update);
        select.addEventListener('change', update);
        row.querySelector('button').addEventListener('click', () => { row.remove(); update(); });
        rows.append(row); index++; update();
    }
    add.addEventListener('click', () => addRow());
    document.getElementById('repair-empty').classList.toggle('hidden', units.length > 0);
    if (Object.values(saved).length) Object.values(saved).forEach(addRow);
    else if (units.length) addRow();
    update();
});
</script>
