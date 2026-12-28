@extends('layouts.app')

@section('title', 'Tambah Data Premi ABK')
@section('page_title', 'Tambah Data Premi ABK')

@push('styles')
<style>
    #karyawan_id + .select2-container .select2-selection--single {
        height: 42px;
        border-color: #cbd5e1;
        border-radius: 0.5rem;
    }
    #karyawan_id + .select2-container .select2-selection__rendered {
        line-height: 40px;
        font-size: 0.875rem;
    }
    #karyawan_id + .select2-container .select2-selection__arrow { height: 40px; }
</style>
@endpush

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8">
    <a href="{{ route('rekap-premi-abk.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-700"><i class="fas fa-arrow-left" aria-hidden="true"></i>Kembali ke rekap premi</a>
    <h1 class="text-2xl font-bold text-slate-900">Tambah Data Premi ABK</h1>
    <p class="mt-1 mb-6 text-sm text-slate-600">Catat penerima, nilai premi, dan dokumen pelayaran. Kolom bertanda * wajib diisi.</p>
    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ route('rekap-premi-abk.store') }}" class="rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        <section class="border-b border-slate-200 p-6 sm:p-8" aria-labelledby="penerima-title">
        <h2 id="penerima-title" class="text-base font-bold text-slate-900">1. Penerima premi</h2>
        <p class="mt-1 mb-5 text-sm text-slate-500">Pilih ABK untuk mengisi NIK dan bagian secara otomatis.</p>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="karyawan_id" class="mb-1 block text-sm font-medium text-slate-700">Nama ABK *</label>
                <select id="karyawan_id" name="karyawan_id" required class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">-- Pilih ABK --</option>
                    @foreach($abks as $abk)
                        <option value="{{ $abk->id }}" data-nik="{{ $abk->nik }}" data-pekerjaan="{{ $abk->pekerjaan }}" @selected(old('karyawan_id') == $abk->id)>{{ $abk->nik }} - {{ $abk->nama_lengkap }}</option>
                    @endforeach
                </select>
                @if($abks->isEmpty())<p class="mt-1 text-sm text-amber-700">Belum ada karyawan ABK aktif. Lengkapi data karyawan terlebih dahulu.</p>@endif
            </div>
            <div>
                <label for="nik" class="mb-1 block text-sm font-medium text-slate-700">NIK</label>
                <input id="nik" type="text" readonly class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm" placeholder="Otomatis mengikuti ABK">
            </div>
            <div>
                <label for="bagian" class="mb-1 block text-sm font-medium text-slate-700">Bagian</label>
                <input id="bagian" type="text" readonly class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm" placeholder="Otomatis mengikuti pekerjaan ABK">
            </div>
        </div>
        </section>
        <section class="p-6 sm:p-8" aria-labelledby="premi-title">
        <h2 id="premi-title" class="text-base font-bold text-slate-900">2. Premi &amp; dokumen pelayaran</h2>
        <p class="mt-1 mb-5 text-sm text-slate-500">Masukkan nominal dalam rupiah dan referensi dokumen premi.</p>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="jumlah" class="mb-1 block text-sm font-medium text-slate-700">Jumlah premi (Rp) *</label>
                <input id="jumlah" name="jumlah" type="number" min="0.01" max="9999999999999.99" step="0.01" value="{{ old('jumlah') }}" placeholder="Contoh: 125000.50" required class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal premi *</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal', now()->format('Y-m-d')) }}" required class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label for="no_kbj" class="mb-1 block text-sm font-medium text-slate-700">Nomor KBJ *</label>
                <input id="no_kbj" name="no_kbj" value="{{ old('no_kbj') }}" placeholder="Contoh: KBJ-001" required maxlength="100" class="w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label for="nama_kapal" class="mb-1 block text-sm font-medium text-slate-700">Nama kapal <span class="text-red-600">*</span></label>
                <input id="nama_kapal" name="nama_kapal" type="text" value="{{ old('nama_kapal') }}" required maxlength="255" placeholder="Contoh: KM. Alexindo Jaya" class="w-full rounded-lg border-slate-300 text-sm" aria-describedby="kapal-help">
                <p id="kapal-help" class="mt-2 text-xs text-slate-500">Ketik nama kapal sesuai dokumen KBJ.</p>
            </div>
            <div>
                <label for="masa" class="mb-1 block text-sm font-medium text-slate-700">Masa (bulan)</label>
                <input id="masa" type="text" readonly placeholder="Otomatis dari tanggal premi" class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm">
            </div>
            <div class="md:col-span-2">
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000" placeholder="Tambahkan catatan jika diperlukan" class="w-full rounded-lg border-slate-300 text-sm">{{ old('keterangan') }}</textarea>
            </div>
        </div>
        </section>
        <div class="flex flex-wrap items-center justify-end gap-3 rounded-b-xl border-t border-slate-200 bg-slate-50 px-6 py-4">
            <a href="{{ route('rekap-premi-abk.index') }}" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Simpan Premi</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const abkSelect = document.getElementById('karyawan_id');
    function updateAbk() {
        document.getElementById('nik').value = abkSelect.selectedOptions[0]?.dataset.nik || '';
        document.getElementById('bagian').value = abkSelect.selectedOptions[0]?.dataset.pekerjaan || '';
    }
    if (window.jQuery && jQuery.fn.select2) {
        jQuery(abkSelect).select2({
            width: '100%',
            placeholder: '-- Pilih ABK --',
            allowClear: true,
            minimumResultsForSearch: 0,
            language: {
                noResults: () => 'ABK tidak ditemukan',
                searching: () => 'Mencari ABK...',
                search: () => 'Cari nama atau NIK ABK',
            },
        }).on('change', updateAbk);
    } else {
        abkSelect.addEventListener('change', updateAbk);
    }
    updateAbk();

    const tanggalInput = document.getElementById('tanggal');
    function updateMasa() {
        const parts = tanggalInput.value.split('-');
        const bulan = Number(parts[1]);
        document.getElementById('masa').value = tanggalInput.value && bulan >= 1 && bulan <= 12 ? bulan : '';
    }
    tanggalInput.addEventListener('input', updateMasa);
    tanggalInput.addEventListener('change', updateMasa);
    updateMasa();
</script>
@endpush
