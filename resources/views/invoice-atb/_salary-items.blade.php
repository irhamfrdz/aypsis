<div class="mt-7">
    <div class="flex items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">Rincian Gaji Karyawan Tidak Tetap</h2>
        <button type="button" id="salary-add" class="rounded border border-pink-600 px-3 py-2 text-sm text-pink-700 disabled:opacity-50">Tambah Karyawan</button>
    </div>
    <p class="my-3 text-sm text-gray-500">Pilih karyawan tidak tetap dan masukkan nominal gaji masing-masing.</p>
    <div id="salary-items" class="space-y-3"></div>
    <p id="salary-empty" class="hidden py-3 text-sm text-gray-500">Belum ada data karyawan yang tersedia.</p>
    <p class="mt-4 text-right font-semibold">Total Gaji: <span id="salary-total">Rp 0</span></p>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const employees = @json($karyawanOptions);
    const saved = @json(old('items', $invoice->exists ? $invoice->items->toArray() : []));
    const rows = document.getElementById('salary-items');
    const add = document.getElementById('salary-add');
    let index = 0;
    function update() {
        const selected = [...rows.querySelectorAll('select')].map(select => select.value);
        rows.querySelectorAll('select').forEach(select => {
            [...select.options].forEach(option => {
                option.disabled = !!option.value && option.value !== select.value && selected.includes(option.value);
            });
        });
        const total = [...rows.querySelectorAll('input')].reduce((sum, input) => sum + (Number(input.value) || 0), 0);
        document.getElementById('salary-total').textContent = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(total);
        add.disabled = !employees.length || rows.children.length >= Math.min(50, employees.length);
    }
    function addRow(item = {}) {
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-lg border border-gray-200 bg-gray-50 p-4 md:grid-cols-3';
        row.innerHTML = `<label class="text-sm font-medium">Karyawan<select required name="items[${index}][karyawan_tidak_tetap_id]" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></select></label><label class="text-sm font-medium">Nominal Gaji (Rp)<input required type="number" min="0.01" step="0.01" max="999999999999.99" name="items[${index}][harga_satuan]" placeholder="0" class="mt-2 w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></label><div class="flex items-end"><button type="button" class="rounded border border-red-300 px-3 py-2 text-sm text-red-700">Hapus</button></div>`;
        const select = row.querySelector('select');
        select.add(new Option('Pilih karyawan tidak tetap', ''));
        employees.forEach(employee => select.add(new Option(`${employee.nama_lengkap} (${employee.nik || employee.id})`, String(employee.id))));
        select.value = item.karyawan_tidak_tetap_id ? String(item.karyawan_tidak_tetap_id) : '';
        row.querySelector('input').value = item.harga_satuan ?? '';
        row.querySelector('input').addEventListener('input', update);
        select.addEventListener('change', update);
        row.querySelector('button').addEventListener('click', () => { row.remove(); update(); });
        rows.append(row); index++; update();
    }
    add.addEventListener('click', () => addRow());
    document.getElementById('salary-empty').classList.toggle('hidden', employees.length > 0);
    if (Object.values(saved).length) Object.values(saved).forEach(addRow);
    else if (employees.length) addRow();
    update();
});
</script>
