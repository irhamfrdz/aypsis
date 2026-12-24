<div id="palka_extra_section" class="hidden mt-4 md:col-span-2">
    <div id="palka_extra_rows" class="space-y-4"></div>
    <div class="mt-4 flex flex-col gap-3 rounded-xl border border-dashed border-indigo-300 bg-indigo-50 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div><p id="palka_delivery_count" class="text-sm font-semibold text-indigo-900" aria-live="polite">1 pengantaran</p><p class="mt-1 text-xs text-indigo-700">Tambahkan kartu baru jika ada pengantaran lain dalam pembayaran ini.</p></div>
        <button type="button" id="add_palka_detail" class="shrink-0 inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"><span aria-hidden="true">+</span> Tambah Pengantaran</button>
    </div>
    @foreach($errors->getMessages() as $key => $messages)
        @if(str_starts_with($key, 'palka_details'))
            @foreach($messages as $message)<p class="text-sm text-red-600">{{ $message }}</p>@endforeach
        @endif
    @endforeach
</div>
<template id="palka_extra_template">
    <fieldset class="border border-indigo-200 rounded-xl p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-5 bg-white">
        <legend class="sr-only" data-card-legend>Data pengantaran tambahan</legend>
        <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="flex items-center gap-3"><span data-card-number class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700"></span><div><h3 data-card-title class="font-semibold text-slate-900"></h3><p class="mt-1 text-xs text-slate-500">Lengkapi barang, lokasi, supir, dan kapal untuk pengantaran ini.</p></div></div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-copy class="rounded-lg border border-indigo-200 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Salin Pengantaran</button>
                <button type="button" data-remove class="shrink-0 rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50">Hapus</button>
            </div>
        </div>
        @foreach(['tanggal' => 'Tanggal', 'jenis_barang_palka' => 'Pilih Barang', 'palka_qty' => 'Qty', 'no_kartu_ob' => 'No Kartu OB', 'lokasi' => 'Lokasi', 'palka_supir_id' => 'Pilih Supir', 'palka_plat' => 'Plat Kendaraan', 'palka_gudang_id' => 'Dari Gudang', 'palka_kapal_id' => 'Pilih Kapal', 'palka_ke_area' => 'Ke Area', 'keterangan' => 'Keterangan'] as $key => $label)
            <label @class(['block text-sm font-medium text-gray-700', 'md:col-span-2' => in_array($key, ['keterangan'])])><span @if($key === 'palka_kapal_id') data-ship-label @endif>{{ $label }}</span> @if(!in_array($key, ['no_kartu_ob', 'palka_plat', 'palka_gudang_id', 'palka_qty']))<span class="text-red-500">*</span>@endif
                @if(in_array($key, ['jenis_barang_palka', 'lokasi', 'palka_supir_id', 'palka_kapal_id', 'palka_gudang_id']))
                    <select data-field="{{ $key }}" @required($key !== 'palka_gudang_id') class="mt-2 w-full border border-gray-300 rounded-md px-3 py-2">
                        <option value="">{{ $label }}</option>
                        @if($key === 'jenis_barang_palka')
                            <option value="PALKA">PALKA</option><option value="GENERAL">Cargo General</option>
                        @elseif($key === 'lokasi')
                            <option value="jakarta">Jakarta</option><option value="batam">Batam</option>
                        @elseif($key === 'palka_supir_id')
                            @foreach($palkaDrivers ?? [] as $driver)
                                <option value="{{ $driver['id'] }}" data-plat="{{ $driver['plat'] }}">{{ $driver['nama'] }} ({{ $driver['nik'] }})</option>
                            @endforeach
                        @elseif($key === 'palka_gudang_id')
                            @foreach($palkaWarehouses ?? [] as $warehouse)<option value="{{ $warehouse->id }}">{{ $warehouse->nama_gudang }}{{ $warehouse->lokasi ? ' - '.$warehouse->lokasi : '' }}</option>@endforeach
                        @else
                            @foreach($palkaShips ?? [] as $ship)<option value="{{ $ship->id }}">{{ $ship->nama_kapal }}</option>@endforeach
                        @endif
                    </select>
                @elseif($key === 'palka_ke_area')
                    <input data-field="palka_ke_area" type="text" maxlength="255" placeholder="Masukkan area tujuan" disabled class="mt-2 w-full border border-gray-300 rounded-md px-3 py-2">
                @elseif($key === 'palka_qty')
                    <input data-field="{{ $key }}" type="number" min="0.001" max="999999999.999" step="0.001" placeholder="Masukkan jumlah barang" class="mt-2 w-full border border-gray-300 rounded-md px-3 py-2">
                @elseif($key === 'keterangan')
                    <textarea data-field="{{ $key }}" required rows="3" class="mt-2 w-full border border-gray-300 rounded-md px-3 py-2"></textarea>
                @else
                    <input data-field="{{ $key }}" type="{{ $key === 'tanggal' ? 'date' : 'text' }}" @required($key === 'tanggal') @readonly($key === 'palka_plat') @if($key === 'no_kartu_ob') maxlength="100" @endif class="mt-2 w-full border border-gray-300 rounded-md px-3 py-2">
                @endif
            </label>
        @endforeach
    </fieldset>
</template>
@push('scripts')
<script>
window.updatePalkaRoute = function (goods, warehouse, ship, area, active) {
    const general = goods.value === 'GENERAL';
    const warehouseField = warehouse.parentElement;
    const shipField = ship.parentElement;
    if (!ship.palkaHome) {
        ship.palkaHome = document.createComment('palka-ship-home');
        shipField.before(ship.palkaHome);
    }
    if (general) warehouseField.before(shipField);
    else ship.palkaHome.after(shipField);
    warehouseField.classList.toggle('hidden', general);
    warehouse.disabled = !active || general;
    shipField.querySelector('[data-ship-label]').textContent = general ? 'Dari Kapal' : 'Pilih Kapal';
    area.parentElement.classList.toggle('hidden', !general);
    area.disabled = !active || !general;
    area.required = active && general;
};
window.initializePalkaSearchSelects = function (root = document) {
    const $ = window.jQuery;
    if (!$?.fn.select2) return;
    root.querySelectorAll('#palka_supir_id, #palka_kapal_id, #palka_gudang_id, select[data-field="palka_gudang_id"], select[data-field="palka_supir_id"], select[data-field="palka_kapal_id"]').forEach(select => {
        if ($(select).hasClass('select2-hidden-accessible')) return;
        const isDriver = select.id === 'palka_supir_id' || select.dataset.field === 'palka_supir_id';
        const isWarehouse = select.id === 'palka_gudang_id' || select.dataset.field === 'palka_gudang_id';
        $(select).select2({
            width: '100%',
            placeholder: isDriver ? 'Pilih atau cari supir' : (isWarehouse ? 'Pilih atau cari gudang' : 'Pilih atau cari kapal'),
            allowClear: true,
            minimumResultsForSearch: 0,
            language: {
                noResults: () => 'Data tidak ditemukan',
                searching: () => 'Mencari...',
            },
        });
    });
};
document.addEventListener('DOMContentLoaded', function () {
    const activity = document.getElementById('jenis_aktivitas');
    const section = document.getElementById('palka_extra_section');
    const rows = document.getElementById('palka_extra_rows');
    let nextIndex = 0;
    const active = () => activity.value === 'Pembayaran Pengantaran Palka';
    function updateNumbers() {
        Array.from(rows.children).forEach((row, index) => {
            const number = index + 2;
            row.querySelector('[data-card-number]').textContent = String(number).padStart(2, '0');
            row.querySelector('[data-card-title]').textContent = `Pengantaran ${number}`;
            row.querySelector('[data-card-legend]').textContent = `Pengantaran ${number}`;
            row.querySelector('[data-remove]').setAttribute('aria-label', `Hapus pengantaran ${number}`);
            row.querySelector('[data-copy]').setAttribute('aria-label', `Salin pengantaran ${number}`);
        });
        document.getElementById('palka_delivery_count').textContent = `${rows.children.length + 1} pengantaran`;
    }
    function toggle() {
        section.classList.toggle('hidden', !active());
        rows.querySelectorAll('input, select, textarea').forEach(input => input.disabled = !active());
        Array.from(rows.children).forEach(updateRoute);
    }
    function updateRoute(row) {
        window.updatePalkaRoute(
            row.querySelector('[data-field="jenis_barang_palka"]'),
            row.querySelector('[data-field="palka_gudang_id"]'),
            row.querySelector('[data-field="palka_kapal_id"]'),
            row.querySelector('[data-field="palka_ke_area"]'), active()
        );
    }
    function focusRow(row) {
        row.scrollIntoView({ behavior: 'smooth', block: 'start' });
        row.querySelector('input').focus({ preventScroll: true });
    }
    function copyRow(source = null) {
        const data = {};
        const fields = document.getElementById('palka_extra_template').content.querySelectorAll('[data-field]');
        fields.forEach(field => {
            const key = field.dataset.field;
            if (key === 'palka_plat') return; // Plate is derived from the copied driver.
            const input = source
                ? source.querySelector(`[data-field="${key}"]`)
                : document.querySelector(`[name="${key}"]`);
            data[key] = input?.value ?? '';
        });
        focusRow(addRow(data));
    }
    function addRow(data = {}) {
        const row = document.getElementById('palka_extra_template').content.firstElementChild.cloneNode(true);
        const index = nextIndex++;
        row.querySelectorAll('[data-field]').forEach(input => {
            const key = input.dataset.field;
            if (key !== 'palka_plat') input.name = `palka_details[${index}][${key}]`;
            if (key === 'jenis_barang_palka' && data[key] === 'PIPA') data[key] = 'PALKA';
            input.value = data[key] ?? (key === 'tanggal' ? document.querySelector('[name="tanggal"]').value : '');
        });
        row.querySelector('[data-field="jenis_barang_palka"]').addEventListener('change', () => updateRoute(row));
        const driver = row.querySelector('[data-field="palka_supir_id"]');
        const plate = row.querySelector('[data-field="palka_plat"]');
        const updatePlate = () => plate.value = driver.selectedOptions[0]?.dataset.plat || '';
        driver.addEventListener('change', updatePlate);
        if (window.jQuery) window.jQuery(driver).on('change.palkaPlate', updatePlate);
        updatePlate();
        row.querySelector('[data-copy]').addEventListener('click', () => copyRow(row));
        row.querySelector('[data-remove]').addEventListener('click', () => {
            if (window.jQuery?.fn.select2) {
                window.jQuery(row).find('.select2-hidden-accessible').select2('destroy');
                window.jQuery(driver).off('.palkaPlate');
            }
            row.remove();
            updateNumbers();
        });
        rows.appendChild(row);
        updateNumbers();
        toggle();
        window.initializePalkaSearchSelects(row);
        return row;
    }
    const saved = @json(array_values(old('palka_details', $payment?->palka_details ?? [])));
    saved.forEach(addRow);
    document.getElementById('copy_first_palka').addEventListener('click', () => copyRow());
    document.getElementById('add_palka_detail').addEventListener('click', () => {
        focusRow(addRow());
    });
    activity.addEventListener('change', toggle);
    if (window.jQuery) window.jQuery(activity).on('change', toggle);
    toggle();
    window.initializePalkaSearchSelects();
});
</script>
@endpush
