@extends('layouts.app')

@section('title', ($record->exists ? 'Ubah' : 'Tambah').' OB Palka/Pipa')

@section('content')
<div class="mx-auto max-w-5xl p-6">
    <div class="mb-6 flex items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-gray-800">{{ $record->exists ? 'Ubah' : 'Tambah' }} OB Palka/Pipa</h1>
        <a href="{{ route('ob-palka-pipa.index') }}" class="text-sm text-purple-700 hover:underline">Kembali</a>
    </div>
    @if($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ $record->exists ? route('ob-palka-pipa.update', $record) : route('ob-palka-pipa.store') }}" class="rounded-lg border bg-white p-6 shadow-sm">
        @csrf
        @if($record->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="tanggal" class="mb-1 block text-sm font-medium">Tanggal *</label>
                <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $record->tanggal?->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label for="jenis" class="mb-1 block text-sm font-medium">Jenis *</label>
                <select id="jenis" name="jenis" required class="w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Pilih jenis</option>
                    @foreach(\App\Models\ObPalkaPipa::JENIS as $key => $label)
                        <option value="{{ $key }}" @selected(old('jenis', $record->jenis) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @foreach(['nama_kapal' => 'Kapal', 'no_voyage' => 'Voyage', 'nama_supir' => 'Supir', 'nomor_polisi' => 'Nomor Polisi', 'asal' => 'Asal', 'tujuan' => 'Tujuan'] as $field => $label)
                <div>
                    <label for="{{ $field }}" class="mb-1 block text-sm font-medium">{{ $label }} *</label>
                    <input id="{{ $field }}" name="{{ $field }}" required maxlength="{{ $field === 'nomor_polisi' ? 30 : ($field === 'no_voyage' ? 100 : 255) }}" value="{{ old($field, $record->$field) }}" class="w-full rounded-lg border-gray-300 text-sm">
                </div>
            @endforeach
            <div>
                <label for="jumlah" class="mb-1 block text-sm font-medium">Jumlah *</label>
                <input id="jumlah" name="jumlah" type="number" required min="0.01" max="9999999999.99" step="0.01" value="{{ old('jumlah', $record->jumlah) }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div>
                <label for="tarif" class="mb-1 block text-sm font-medium">Tarif per Unit (Rp) *</label>
                <input id="tarif" name="tarif" type="number" required min="0" max="9999999999999.99" step="0.01" value="{{ old('tarif', $record->tarif) }}" class="w-full rounded-lg border-gray-300 text-sm">
            </div>
            <div class="md:col-span-2">
                <label for="keterangan" class="mb-1 block text-sm font-medium">Keterangan</label>
                <textarea id="keterangan" name="keterangan" maxlength="5000" rows="3" class="w-full rounded-lg border-gray-300 text-sm">{{ old('keterangan', $record->keterangan) }}</textarea>
            </div>
        </div>
        <p class="mt-5 text-right font-semibold">Total: <output id="ob-total" aria-live="polite">Rp 0</output></p>
        <div class="mt-6 flex justify-end gap-3">
            <a href="{{ route('ob-palka-pipa.index') }}" class="rounded-lg border px-4 py-2 text-sm">Batal</a>
            <button type="submit" class="rounded-lg bg-purple-600 px-4 py-2 text-sm font-medium text-white hover:bg-purple-700">Simpan</button>
        </div>
    </form>
</div>
<script>
(() => {
    const jumlah = document.getElementById('jumlah');
    const tarif = document.getElementById('tarif');
    const update = () => {
        const total = Math.round((Number(jumlah.value) || 0) * (Number(tarif.value) || 0) * 100) / 100;
        document.getElementById('ob-total').textContent = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(total);
    };
    jumlah.addEventListener('input', update);
    tarif.addEventListener('input', update);
    update();
})();
</script>
@endsection
