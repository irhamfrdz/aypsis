<div id="palka_driver_ship" class="hidden grid grid-cols-1 gap-5 md:grid-cols-2">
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
    <div class="md:col-span-2">
        <label for="palka_kapal_id" class="block text-sm font-medium text-gray-700 mb-2">Pilih Kapal <span class="text-red-500">*</span></label>
        <select name="palka_kapal_id" id="palka_kapal_id" disabled class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
            <option value="">Pilih Kapal</option>
            @foreach($palkaShips ?? [] as $ship)
                <option value="{{ $ship->id }}" @selected((string) old('palka_kapal_id', $payment?->palka_kapal_id) === (string) $ship->id)>{{ $ship->nama_kapal }}</option>
            @endforeach
        </select>
        @error('palka_kapal_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    </div>
</div>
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
    const recipient = recipientSection?.querySelector('#penerima_input')?.parentElement.parentElement;
    const recipientHome = recipient?.parentElement;
    function updatePlate() {
        plate.value = driver.selectedOptions[0]?.dataset.plat || '';
        plate.placeholder = driver.value ? 'Belum ada kendaraan yang ditugaskan' : 'Pilih supir terlebih dahulu';
    }
    function updatePalkaInfo() {
        const active = activity.value === 'Pembayaran Pengantaran Palka';
        field.classList.toggle('hidden', !active);
        [driver, ship].forEach(select => { select.disabled = !active; select.required = active; });
        if (title) title.textContent = active ? 'Informasi Supir & Tempat' : 'Nilai pembayaran & pajak';
        if (hint) hint.textContent = active ? 'Pilih supir, periksa plat kendaraan, pilih kapal, lalu isi keterangan.' : 'Masukkan jumlah dan periksa nominal PPh bila berlaku.';
        if (notes && notesHome) {
            (active ? field : notesHome).appendChild(notes);
        }
        if (recipient && recipientHome) {
            if (active) {
                field.insertBefore(recipient, notes || null);
            } else {
                recipientHome.insertBefore(recipient, notes || null);
            }
            recipientSection.classList.toggle('hidden', active);
        }
        if (amounts && amountsTarget) {
            (active ? amountsTarget : amountsHome).appendChild(amounts);
            amountsTarget.classList.toggle('hidden', !active);
        }
        updatePlate();
    }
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
