@php
    $palkaActivity = old('jenis_aktivitas', $payment?->jenis_aktivitas ?? '') === 'Pembayaran Pengantaran Palka';
@endphp
<div id="barang_palka_field" @class(['hidden' => !$palkaActivity])>
    <label for="jenis_barang_palka" class="block text-sm font-medium text-gray-700 mb-2">Pilih Barang <span class="text-red-500">*</span></label>
    <select name="jenis_barang_palka" id="jenis_barang_palka" @required($palkaActivity) @disabled(!$palkaActivity) class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
        <option value="">Pilih Barang</option>
        @foreach(['PIPA', 'GENERAL'] as $barang)
            <option value="{{ $barang }}" @selected(old('jenis_barang_palka', $payment?->jenis_barang_palka ?? '') === $barang)>{{ $barang }}</option>
        @endforeach
    </select>
    @error('jenis_barang_palka')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
</div>
<div id="kartu_ob_field" @class(['hidden' => !$palkaActivity])>
    <label for="no_kartu_ob" class="block text-sm font-medium text-gray-700 mb-2">No Kartu OB</label>
    <input type="text" name="no_kartu_ob" id="no_kartu_ob" value="{{ old('no_kartu_ob', $payment?->no_kartu_ob ?? '') }}" maxlength="100" @disabled(!$palkaActivity) placeholder="Masukkan No Kartu OB" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
    @error('no_kartu_ob')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const activity = document.getElementById('jenis_aktivitas');
    const field = document.getElementById('barang_palka_field');
    const select = document.getElementById('jenis_barang_palka');
    function updatePalkaGoods() {
        const active = activity.value === 'Pembayaran Pengantaran Palka';
        field.classList.toggle('hidden', !active);
        select.required = active;
        select.disabled = !active;
        document.getElementById('kartu_ob_field').classList.toggle('hidden', !active);
        document.getElementById('no_kartu_ob').disabled = !active;
    }
    activity.addEventListener('change', updatePalkaGoods);
    if (window.jQuery) window.jQuery(activity).on('change', updatePalkaGoods);
    updatePalkaGoods();
});
</script>
@endpush
