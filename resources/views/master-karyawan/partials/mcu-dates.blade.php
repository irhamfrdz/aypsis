@php($showMcuDates = strcasecmp(trim((string) old('divisi', $karyawan->divisi ?? '')), 'ABK') === 0)

<fieldset id="mcu-dates" @class(['md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4', 'hidden' => !$showMcuDates]) @disabled(!$showMcuDates)>
    <div>
        <label for="tanggal_terbit_mcu" class="{{ $labelClasses }}">Tanggal Terbit MCU</label>
        <input type="date" name="tanggal_terbit_mcu" id="tanggal_terbit_mcu" class="{{ $inputClasses }}"
               value="{{ old('tanggal_terbit_mcu', ($karyawan->tanggal_terbit_mcu ?? null)?->format('Y-m-d')) }}">
        @error('tanggal_terbit_mcu')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="tanggal_akhir_mcu" class="{{ $labelClasses }}">Tanggal Akhir Berlaku MCU</label>
        <input type="date" name="tanggal_akhir_mcu" id="tanggal_akhir_mcu" class="{{ $inputClasses }}"
               value="{{ old('tanggal_akhir_mcu', ($karyawan->tanggal_akhir_mcu ?? null)?->format('Y-m-d')) }}">
        @error('tanggal_akhir_mcu')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>
</fieldset>

@push('scripts')
<script>
    (() => {
        const divisi = document.getElementById('divisi');
        const dates = document.getElementById('mcu-dates');
        const issued = document.getElementById('tanggal_terbit_mcu');
        const expires = document.getElementById('tanggal_akhir_mcu');

        const updateVisibility = () => {
            const isAbk = divisi.value.trim().toUpperCase() === 'ABK';
            dates.classList.toggle('hidden', !isAbk);
            dates.disabled = !isAbk;
        };
        const updateMinimum = () => {
            expires.min = issued.value;
        };

        divisi.addEventListener('change', updateVisibility);
        issued.addEventListener('input', updateMinimum);
        updateVisibility();
        updateMinimum();
    })();
</script>
@endpush
