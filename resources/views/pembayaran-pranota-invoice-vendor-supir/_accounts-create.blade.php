<div class="mt-4 rounded-lg border p-4">
    <h3 class="font-semibold">Rincian Akun COA</h3>
    <p class="my-2 text-sm text-gray-600">Contoh: Biaya Trucking 8.250.000 dan Utang PPh 23 165.000 menghasilkan pembayaran Bank 8.085.000. Nominal akun PPh terisi otomatis dari pranota terpilih. Masukkan nominal biaya tanpa pemisah ribuan.</p>
    <div id="vendor-account-rows" class="space-y-3">
        @foreach(old('akun_biaya', [['akun_coa_id' => '', 'nominal' => '', 'memo' => '']]) as $index => $item)
        <div class="vendor-account-row flex flex-wrap gap-2">
            <select name="akun_biaya[{{ $index }}][akun_coa_id]" required class="rounded border-gray-300 flex-1 min-w-48" aria-label="Akun COA">
                <option value="">Pilih akun COA</option>
                @foreach($akunBiaya as $akun)
                <option data-pph="{{ preg_match('/pph|pajak penghasilan/i', $akun->nama_akun) ? '1' : '0' }}" value="{{ $akun->id }}" @selected((string) ($item['akun_coa_id'] ?? '') === (string) $akun->id)>{{ $akun->nomor_akun }} - {{ $akun->nama_akun }}</option>
                @endforeach
            </select>
            <input type="number" min="0.01" step="0.01" required name="akun_biaya[{{ $index }}][nominal]" value="{{ isset($item['nominal']) && $item['nominal'] !== '' ? abs((float) $item['nominal']) : '' }}" placeholder="Nominal" aria-label="Nominal COA" class="rounded border-gray-300 w-56">
            <input name="akun_biaya[{{ $index }}][memo]" value="{{ $item['memo'] ?? '' }}" maxlength="500" placeholder="Memo akun" aria-label="Memo akun" class="rounded border-gray-300 flex-1">
            <button type="button" class="vendor-remove-account text-red-600">Hapus</button>
        </div>
        @endforeach
    </div>
    <div class="mt-3 flex justify-between"><button type="button" id="vendor-add-account" class="text-indigo-700">+ Tambah Akun</button><span>Total rincian: <strong id="vendor-account-total">Rp 0</strong></span></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const list = document.getElementById('vendor-account-rows');
    const template = list.firstElementChild.cloneNode(true);
    function refresh() {
        window.fillVendorPranotaPph();
        let total = 0;
        [...list.children].forEach((row, index) => {
            row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace(/akun_biaya\[\d+\]/, `akun_biaya[${index}]`));
            total += window.vendorAccountSignedAmount(row);
        });
        document.getElementById('vendor-account-total').textContent = 'Rp ' + total.toLocaleString('id-ID');
    }
    document.getElementById('vendor-add-account').addEventListener('click', () => {
        const row = template.cloneNode(true);
        row.querySelectorAll('input, select').forEach(input => input.value = '');
        list.append(row); refresh();
    });
    list.addEventListener('click', event => {
        if (event.target.closest('.vendor-remove-account') && list.children.length > 1) { event.target.closest('.vendor-account-row').remove(); refresh(); }
    });
    window.updateVendorAccountRows = refresh;
    list.addEventListener('input', refresh);
    list.addEventListener('change', refresh);
    document.querySelectorAll('.pranota-checkbox, .nominal-input').forEach(input => {
        input.addEventListener('change', refresh);
        input.addEventListener('input', refresh);
    });
    refresh();
});
</script>
