@extends('layouts.app')

@section('title', ($editing ? 'Edit' : 'Tambah').' Pricelist Langsir Batam')

@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <h1 class="text-2xl font-bold text-gray-900">{{ $editing ? 'Edit' : 'Tambah' }} Pricelist Langsir Batam</h1>
    <form method="POST" action="{{ $editing ? route('master.pricelist-langsir-batam.update', $pricelist) : route('master.pricelist-langsir-batam.store') }}" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        @if($editing) @method('PUT') @endif
        @if($errors->any())
            <ul class="mb-5 list-disc rounded-lg bg-red-50 p-4 pl-8 text-sm text-red-700">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        @php($fieldClass = 'mt-1 block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500')
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="md:col-span-2">
                <label for="mode" class="block text-sm font-medium">Jenis tarif</label>
                <select name="mode" id="mode" class="{{ $fieldClass }}" required>
                    <option value="RUTE" @selected(old('mode', $pricelist->mode) === 'RUTE')>Rute dua arah</option>
                    <option value="OB" @selected(old('mode', $pricelist->mode) === 'OB')>OB Dalam Pelabuhan</option>
                </select>
            </div>
            <div id="rute-fields" class="grid gap-5 md:grid-cols-2 md:col-span-2">
                @foreach(['dari' => 'Lokasi asal', 'ke' => 'Lokasi tujuan'] as $key => $label)
                    <div>
                        <label for="{{ $key }}" class="block text-sm font-medium">{{ $label }}</label>
                        <input id="{{ $key }}" name="{{ $key }}" list="locations" class="{{ $fieldClass }}" maxlength="100" value="{{ old($key, $pricelist->$key) }}" placeholder="Pilih atau ketik lokasi">
                    </div>
                @endforeach
                <p class="text-xs text-gray-500 md:col-span-2">Tarif berlaku dua arah. Gunakan tanda * pada salah satu lokasi untuk semua lokasi lainnya.</p>
                <datalist id="locations"><option value="SRIMAS"><option value="PELABUHAN"><option value="TPK/RTG"><option value="*"></datalist>
            </div>
            <div>
                <label for="size" class="block text-sm font-medium">Ukuran</label>
                <select id="size" name="size" class="{{ $fieldClass }}" required>
                    @foreach(['20FT' => '20 FT', '40FT' => '40 FT', '45FT' => '45 FT', '*' => 'Semua ukuran'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('size', $pricelist->size) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status_kontainer" class="block text-sm font-medium">Status kontainer</label>
                <select id="status_kontainer" name="status_kontainer" class="{{ $fieldClass }}" required>
                    @foreach(['FULL' => 'Full', 'EMPTY' => 'Empty', '*' => 'Semua status'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('status_kontainer', $pricelist->status_kontainer) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tarif" class="block text-sm font-medium">Tarif (Rp)</label>
                <input type="number" id="tarif" name="tarif" class="{{ $fieldClass }}" min="0" max="999999999999" step="1" value="{{ old('tarif', $pricelist->tarif) }}" required>
            </div>
            <div>
                <label for="status" class="block text-sm font-medium">Status pricelist</label>
                <select id="status" name="status" class="{{ $fieldClass }}" required>
                    <option value="aktif" @selected(old('status', $pricelist->status ?? 'aktif') === 'aktif')>Aktif</option>
                    <option value="non-aktif" @selected(old('status', $pricelist->status) === 'non-aktif')>Tidak aktif</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label for="keterangan" class="block text-sm font-medium">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000" class="{{ $fieldClass }}">{{ old('keterangan', $pricelist->keterangan) }}</textarea>
            </div>
        </div>
        <div class="mt-6 flex justify-end gap-3 border-t pt-5">
            <a href="{{ route('master.pricelist-langsir-batam.index') }}" class="rounded-lg border px-4 py-2 text-sm">Batal</a>
            <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white">Simpan</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const mode = document.getElementById('mode');
    function toggleRoute() {
        const isRoute = mode.value === 'RUTE';
        document.getElementById('rute-fields').classList.toggle('hidden', !isRoute);
        ['dari', 'ke'].forEach(key => {
            document.getElementById(key).required = isRoute;
            document.getElementById(key).disabled = !isRoute;
        });
    }
    mode.addEventListener('change', toggleRoute);
    toggleRoute();
</script>
@endpush
