<div id="palka_driver_ship" class="hidden grid grid-cols-1 gap-5 rounded-xl border border-indigo-200 bg-white p-4 md:grid-cols-2 sm:p-5">
    <div class="md:col-span-2 flex flex-wrap items-center gap-3 border-b border-slate-100 pb-4">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-bold text-indigo-700">01</span>
        <div><h3 class="font-semibold text-slate-900">Pengantaran 1</h3><p class="mt-1 text-xs text-slate-500">Lengkapi barang, lokasi, supir, dan kapal untuk pengantaran ini.</p></div>
        <button type="button" id="copy_first_palka" aria-label="Salin pengantaran 1" class="ml-auto rounded-lg border border-indigo-200 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Salin Pengantaran</button>
    </div>
    <div>
        <label for="palka_supir_id" class="block text-sm font-medium text-gray-700 mb-2">Pilih Supir <span class="text-red-500">*</span></label>
        <select name="palka_supir_id" id="palka_supir_id" disabled class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            <option value="">Pilih Supir</option>
            @foreach($palkaDrivers ?? [] as $driver)
                <option value="{{ $driver['id'] }}" data-plat="{{ $driver['plat'] }}" @selected((string) old('palka_supir_id', $payment?->palka_supir_id) === (string) $driver['id'])>{{ $driver['nama'] }} ({{ $driver['nik'] }})</option>
            @endforeach
        </select>
        @error('palka_supir_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="palka_plat_display" class="block text-sm font-medium text-gray-700 mb-2">Plat Kendaraan</label>
        <input type="text" id="palka_plat_display" readonly value="{{ $payment?->palka_plat }}" placeholder="Pilih supir terlebih dahulu" class="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50 text-sm">
        <p class="text-xs text-gray-500 mt-1">Plat mengikuti kendaraan yang ditugaskan kepada supir pada master kendaraan.</p>
    </div>
    <div>
        <label for="palka_gudang_id" class="block text-sm font-medium text-gray-700 mb-2">Dari Gudang</label>
        <select name="palka_gudang_id" id="palka_gudang_id" disabled class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            <option value="">Pilih atau cari gudang</option>
            @foreach($palkaWarehouses ?? [] as $warehouse)
                <option value="{{ $warehouse->id }}" @selected((string) old('palka_gudang_id', $payment?->palka_gudang_id) === (string) $warehouse->id)>{{ $warehouse->nama_gudang }}{{ $warehouse->lokasi ? ' - '.$warehouse->lokasi : '' }}</option>
            @endforeach
        </select>
        @error('palka_gudang_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="palka_kapal_id" class="block text-sm font-medium text-gray-700 mb-2"><span data-ship-label>Pilih Kapal</span> <span class="text-red-500">*</span></label>
        <select name="palka_kapal_id" id="palka_kapal_id" disabled class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            <option value="">Pilih Kapal</option>
            @foreach($palkaShips ?? [] as $ship)
                <option value="{{ $ship->id }}" @selected((string) old('palka_kapal_id', $payment?->palka_kapal_id) === (string) $ship->id)>{{ $ship->nama_kapal }}</option>
            @endforeach
        </select>
        @error('palka_kapal_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
    <div id="palka_area_field" class="hidden">
        <label for="palka_ke_area" class="block text-sm font-medium text-gray-700 mb-2">Ke Area <span class="text-red-500">*</span></label>
        <input type="text" name="palka_ke_area" id="palka_ke_area" value="{{ old('palka_ke_area', $payment?->palka_ke_area) }}" disabled maxlength="255" placeholder="Masukkan area tujuan" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
        @error('palka_ke_area')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
</div>
@include('pembayaran-aktivitas-lain._palka-details')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const activity = document.getElementById('jenis_aktivitas');
    const field = document.getElementById('palka_driver_ship');
    const driver = document.getElementById('palka_supir_id');
    const ship = document.getElementById('palka_kapal_id');
    const plate = document.getElementById('palka_plat_display');
    const title = document.getElementById('payment_section_two_title');
    const hint = document.getElementById('payment_section_two_hint');
    const amounts = document.getElementById('payment_amount_fields');
    const amountsHome = amounts?.parentElement;
    const amountsTarget = document.getElementById('palka_amount_target');
    const notes = document.querySelector('textarea[name="keterangan"]')?.parentElement;
    const notesHome = notes?.parentElement;
    const recipientSection = document.getElementById('payment_recipient_section');
    const recipientInput = document.getElementById('penerima_input');
    const recipient = recipientInput?.parentElement.parentElement;
    const recipientDropdown = document.getElementById('penerima_dropdown');
    const deliveryFields = [
        document.querySelector('input[name="tanggal"]')?.parentElement,
        document.getElementById('barang_palka_field'),
        document.getElementById('qty_palka_field'),
        document.getElementById('kartu_ob_field'),
        document.getElementById('lokasi_kendaraan_field'),
    ].filter(Boolean).map(element => {
        const anchor = document.createComment('palka-field-home');
        element.before(anchor);
        return { element, anchor };
    });
    const firstDriverField = driver.parentElement;
    function updatePlate() {
        plate.value = driver.selectedOptions[0]?.dataset.plat || '';
        plate.placeholder = driver.value ? 'Belum ada kendaraan yang ditugaskan' : 'Pilih supir terlebih dahulu';
    }
    function updatePalkaInfo() {
        const active = activity.value === 'Pembayaran Pengantaran Palka';
        field.classList.toggle('hidden', !active);
        [driver, ship].forEach(select => { select.disabled = !active; select.required = active; });
        document.getElementById('palka_gudang_id').disabled = !active;
        if (title) title.textContent = active ? 'Data pengantaran palka' : 'Nilai pembayaran & pajak';
        if (hint) hint.textContent = active ? 'Isi satu kartu untuk setiap pengantaran. Gunakan tombol Tambah Pengantaran untuk menambah data.' : 'Masukkan jumlah dan periksa nominal PPh bila berlaku.';
        deliveryFields.forEach(({ element, anchor }) => {
            if (active) field.insertBefore(element, firstDriverField);
            else anchor.after(element);
        });
        if (notes && notesHome) {
            (active ? field : notesHome).appendChild(notes);
            notes.classList.toggle('md:col-span-2', active);
        }
        if (recipient) {
            recipient.classList.toggle('hidden', active);
            recipientInput.required = !active;
            recipientInput.disabled = active;
            if (recipientDropdown) recipientDropdown.disabled = active;
        }
        if (recipientSection) recipientSection.classList.toggle('hidden', active);
        if (amounts && amountsTarget) {
            (active ? amountsTarget : amountsHome).appendChild(amounts);
            amountsTarget.classList.toggle('hidden', !active);
        }
        window.updatePalkaRoute(
            document.getElementById('jenis_barang_palka'),
            document.getElementById('palka_gudang_id'), ship,
            document.getElementById('palka_ke_area'), active
        );
        updatePlate();
    }
    document.getElementById('jenis_barang_palka').addEventListener('change', updatePalkaInfo);
    if (window.jQuery) window.jQuery('#jenis_barang_palka').on('change', updatePalkaInfo);
    driver.addEventListener('change', updatePlate);
    activity.addEventListener('change', updatePalkaInfo);
    if (window.jQuery) {
        window.jQuery(activity).on('change', updatePalkaInfo);
        window.jQuery(driver).on('change', updatePlate);
    }
    updatePalkaInfo();
});
</script>
@endpush
