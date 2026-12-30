@php
    $pranotaRecords = $records->getCollection()->filter(fn ($record) => ! $record->pranota_ob_palka_pipa_id && (float) $record->total > 0)
        ->map(fn ($record) => [
            'id' => $record->id, 'tanggal' => $record->tanggal->format('d/m/Y'),
            'no_kartu_ob' => $record->no_kartu_ob, 'jenis' => \App\Models\ObPalkaPipa::JENIS[$record->jenis],
            'nama_supir' => $record->nama_supir, 'nomor_polisi' => $record->nomor_polisi,
            'asal' => $record->asal, 'tujuan' => $record->tujuan,
            'jumlah' => $record->jumlah, 'tarif' => $record->tarif, 'total' => $record->total,
            'keterangan' => $record->keterangan,
        ])->values();
@endphp
<dialog id="ob-pranota-modal" aria-labelledby="ob-pranota-title" class="m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-6xl overflow-y-auto rounded-2xl border-0 bg-white p-0 text-gray-900 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ route('ob-palka-pipa.pranota.store') }}" id="ob-pranota-form">
        @csrf
        <div class="flex items-start justify-between gap-4 border-b p-5 sm:p-6">
            <div><h2 id="ob-pranota-title" class="text-xl font-semibold">Masukkan Pranota OB Palka/Pipa</h2><p class="mt-1 text-sm text-gray-500">Periksa transaksi yang dipilih, lalu tentukan tanggal pranota.</p></div>
            <button type="button" data-close-pranota aria-label="Tutup modal" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg text-xl text-gray-500 hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-purple-500">&times;</button>
        </div>
        <div class="space-y-5 p-5 sm:p-6">
            <div class="grid gap-5 rounded-xl border bg-gray-50 p-4 sm:grid-cols-2">
                <div>
                    <label for="tanggal_pranota" class="mb-2 block text-sm font-medium">Tanggal pranota <span class="text-red-500">*</span></label>
                    <input id="tanggal_pranota" name="tanggal_pranota" type="date" required value="{{ old('tanggal_pranota', today()->format('Y-m-d')) }}" class="min-h-[44px] w-full rounded-lg border-gray-300 text-sm focus:border-purple-500 focus:ring-purple-500">
                </div>
                <div><span class="mb-2 block text-sm font-medium">Nomor pranota</span><p class="text-sm font-semibold text-purple-700">Dibuat otomatis saat disimpan</p><p class="mt-1 text-xs text-gray-500">Format: POPP-YYYYMM-000001</p></div>
            </div>
            <p class="text-sm font-medium"><span id="ob-modal-count">0</span> transaksi dipilih</p>
            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-600"><tr>
                        @foreach(['Tanggal', 'Kartu OB', 'Jenis Barang', 'Supir', 'Nomor Polisi', 'Asal', 'Tujuan', 'Jumlah', 'Tarif', 'Total', 'Keterangan'] as $label)
                            <th class="whitespace-nowrap px-3 py-3">{{ $label }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody id="ob-pranota-details" class="divide-y"></tbody>
                </table>
            </div>
            <div id="ob-pranota-inputs"></div>
            <div class="flex flex-wrap justify-between gap-3 rounded-xl border border-purple-100 bg-purple-50 p-4 font-semibold text-purple-900"><span>Total pranota</span><output id="ob-pranota-total" class="tabular-nums">Rp 0</output></div>
            <p class="text-xs leading-5 text-gray-500">Transaksi yang sudah masuk pranota tidak dapat dipilih kembali, diubah, atau dihapus.</p>
        </div>
        <div class="flex flex-wrap justify-end gap-3 border-t p-5 sm:px-6">
            <button type="button" data-close-pranota class="min-h-[44px] rounded-lg border px-4 py-2 text-sm font-medium hover:bg-gray-50">Batal</button>
            <button type="submit" id="ob-pranota-save" class="min-h-[44px] rounded-lg bg-purple-600 px-5 py-2 text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-50">Simpan Pranota</button>
        </div>
    </form>
</dialog>
<script>
(() => {
    const records = @json($pranotaRecords);
    const previous = @json(old('ob_ids', []));
    const modal = document.getElementById('ob-pranota-modal');
    const form = document.getElementById('ob-pranota-form');
    const all = document.getElementById('ob-select-all');
    const boxes = [...document.querySelectorAll('.ob-row-checkbox:not(:disabled)')];
    const currency = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', minimumFractionDigits: 2, maximumFractionDigits: 2});
    const number = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
    const selected = () => {
        const ids = new Set(boxes.filter(box => box.checked).map(box => box.value));
        return records.filter(record => ids.has(String(record.id)));
    };
    const total = rows => rows.reduce((sum, row) => sum + Math.round(Number(row.total) * 100), 0) / 100;
    function update() {
        const rows = selected();
        document.getElementById('ob-selection-bar').hidden = !rows.length;
        document.getElementById('ob-selected-count').textContent = rows.length;
        document.getElementById('ob-selected-total').textContent = currency.format(total(rows));
        all.disabled = !boxes.length;
        all.checked = !!boxes.length && rows.length === boxes.length;
        all.indeterminate = rows.length > 0 && rows.length < boxes.length;
        boxes.forEach(box => box.closest('tr').classList.toggle('bg-purple-50', box.checked));
    }
    function open() {
        const rows = selected();
        if (!rows.length) return;
        const details = document.getElementById('ob-pranota-details');
        const inputs = document.getElementById('ob-pranota-inputs');
        details.replaceChildren();
        inputs.replaceChildren();
        rows.forEach(record => {
            const tr = document.createElement('tr');
            const values = [record.tanggal, record.no_kartu_ob, record.jenis, record.nama_supir, record.nomor_polisi, record.asal, record.tujuan, number.format(Number(record.jumlah)), currency.format(Number(record.tarif)), currency.format(Number(record.total)), record.keterangan];
            values.forEach((value, index) => {
                const td = document.createElement('td');
                td.className = index >= 7 && index <= 9 ? 'whitespace-nowrap px-3 py-3 text-right tabular-nums' : 'px-3 py-3 whitespace-pre-wrap';
                td.textContent = value || '-';
                tr.append(td);
            });
            details.append(tr);
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'ob_ids[]'; input.value = record.id;
            inputs.append(input);
        });
        document.getElementById('ob-modal-count').textContent = rows.length;
        document.getElementById('ob-pranota-total').textContent = currency.format(total(rows));
        document.getElementById('ob-pranota-save').disabled = false;
        modal.showModal();
        document.getElementById('tanggal_pranota').focus();
    }
    boxes.forEach(box => {
        box.checked = Array.isArray(previous) && previous.map(String).includes(box.value);
        box.addEventListener('change', update);
    });
    all.addEventListener('change', () => { boxes.forEach(box => box.checked = all.checked); update(); });
    document.getElementById('ob-open-pranota').addEventListener('click', open);
    modal.querySelectorAll('[data-close-pranota]').forEach(button => button.addEventListener('click', () => modal.close()));
    form.addEventListener('submit', event => {
        if (!selected().length) { event.preventDefault(); return; }
        const save = document.getElementById('ob-pranota-save');
        save.disabled = true;
        save.textContent = 'Menyimpan...';
    });
    window.addEventListener('pageshow', () => {
        const save = document.getElementById('ob-pranota-save');
        save.disabled = false; save.textContent = 'Simpan Pranota';
    });
    update();
    if (Array.isArray(previous) && previous.length && selected().length) open();
})();
</script>
