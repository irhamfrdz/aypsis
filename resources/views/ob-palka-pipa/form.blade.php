@extends('layouts.app')

@section('title', ($record->exists ? 'Ubah' : 'Tambah').' OB Palka/Pipa')

@section('content')
@php
    $editing = $record->exists;
    $inputClass = 'block min-h-[46px] w-full rounded-lg border bg-white px-3.5 py-3 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-purple-500 focus:outline-none focus:ring-2 focus:ring-purple-100 transition-colors';
    $groups = [
        ['title' => 'Pengangkutan', 'description' => 'Lengkapi pengemudi, kendaraan, dan rute pengantaran.', 'icon' => 'fa-truck', 'fields' => [
            'tujuan' => ['label' => 'Lokasi tujuan', 'placeholder' => 'Gudang atau lokasi pengantaran', 'max' => 255],
        ]],
    ];
@endphp
<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
    <a href="{{ route('ob-palka-pipa.index') }}" class="mb-5 inline-flex min-h-[44px] items-center gap-2 rounded-lg text-sm font-medium text-slate-500 hover:text-purple-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500">
        <i class="fas fa-arrow-left text-xs" aria-hidden="true"></i> Kembali ke daftar OB
    </a>
    <div class="mb-7 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="mb-1 text-xs font-semibold uppercase tracking-widest text-purple-600">Aktivitas Kapal</p>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">{{ $editing ? 'Ubah' : 'Tambah' }} OB Palka/Pipa</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">Catat pekerjaan, rute pengangkutan, dan biaya dalam satu form.</p>
        </div>
        <p class="pt-2 text-xs text-slate-500"><span class="text-red-500">*</span> Wajib diisi</p>
    </div>
    @if($errors->any())
        <div id="ob-errors" class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert" tabindex="-1">
            <p class="mb-1 font-semibold">Periksa kembali data yang Anda isi.</p>
            <ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ $editing ? route('ob-palka-pipa.update', $record) : route('ob-palka-pipa.store') }}" class="grid items-start gap-6 lg:grid-cols-3">
        @csrf
        @if($editing) @method('PUT') @endif
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="pekerjaan-heading">
                <div class="mb-5 flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-purple-50 text-purple-600"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span>
                    <div><h2 id="pekerjaan-heading" class="font-semibold text-slate-900">Data pekerjaan</h2><p class="mt-0.5 text-xs text-slate-500">Pilih tanggal dan jenis pekerjaan OB.</p></div>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="tanggal" class="mb-2 block text-sm font-medium text-slate-700">Tanggal pekerjaan <span class="text-red-500">*</span></label>
                        <input id="tanggal" name="tanggal" type="date" required value="{{ old('tanggal', $record->tanggal?->format('Y-m-d')) }}" class="{{ $inputClass }} {{ $errors->has('tanggal') ? 'border-red-400' : 'border-slate-300' }}" @if($errors->has('tanggal')) aria-invalid="true" aria-describedby="tanggal-error" @endif>
                        @error('tanggal')<p id="tanggal-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-medium text-slate-700">Jenis pekerjaan <span class="text-red-500">*</span></legend>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach(\App\Models\ObPalkaPipa::JENIS as $key => $label)
                                <label class="relative cursor-pointer">
                                    <input type="radio" name="jenis" value="{{ $key }}" required @checked(old('jenis', $record->jenis) === $key) class="peer sr-only" @if($errors->has('jenis')) aria-invalid="true" aria-describedby="jenis-error" @endif>
                                    <span class="flex min-h-[46px] items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-3 text-sm font-medium text-slate-600 transition-colors hover:border-purple-300 peer-checked:border-purple-600 peer-checked:bg-purple-50 peer-checked:text-purple-800 peer-focus-visible:ring-2 peer-focus-visible:ring-purple-500 peer-focus-visible:ring-offset-2">
                                        <i class="fas {{ $key === 'palka' ? 'fa-box' : 'fa-grip-lines' }} text-xs" aria-hidden="true"></i> {{ $label }}
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('jenis')<p id="jenis-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <div class="sm:col-span-2">
                        <label for="no_kartu_ob" class="mb-2 block text-sm font-medium text-slate-700">Nomor kartu OB <span class="ml-1 text-xs font-normal text-slate-500">Opsional</span></label>
                        <input id="no_kartu_ob" name="no_kartu_ob" type="text" maxlength="100" value="{{ old('no_kartu_ob', $record->no_kartu_ob) }}" placeholder="Masukkan nomor kartu OB" class="{{ $inputClass }} {{ $errors->has('no_kartu_ob') ? 'border-red-400' : 'border-slate-300' }}" @if($errors->has('no_kartu_ob')) aria-invalid="true" aria-describedby="no-kartu-ob-error" @endif>
                        @error('no_kartu_ob')<p id="no-kartu-ob-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>
            @foreach($groups as $group)
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="group-{{ $loop->index }}">
                    <div class="mb-5 flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><i class="fas {{ $group['icon'] }}" aria-hidden="true"></i></span>
                        <div><h2 id="group-{{ $loop->index }}" class="font-semibold text-slate-900">{{ $group['title'] }}</h2><p class="mt-0.5 text-xs leading-5 text-slate-500">{{ $group['description'] }}</p></div>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="supir_id" class="mb-2 block text-sm font-medium text-slate-700">Nama supir <span class="text-red-500">*</span></label>
                            <select id="supir_id" name="supir_id" required class="{{ $inputClass }} {{ $errors->has('supir_id') ? 'border-red-400' : 'border-slate-300' }}" aria-describedby="supir-help{{ $errors->has('supir_id') ? ' supir-error' : '' }}" @if($errors->has('supir_id')) aria-invalid="true" @endif>
                                <option value="">Pilih supir</option>
                                @foreach($supirs as $supir)
                                    <option value="{{ $supir->id }}" data-plat="{{ $supir->nomor_polisi }}" @selected((string) old('supir_id', $record->supir_id) === (string) $supir->id)>{{ $supir->nama_lengkap }}{{ $supir->nik ? ' ('.$supir->nik.')' : '' }}</option>
                                @endforeach
                            </select>
                            <p id="supir-help" class="mt-2 text-xs text-slate-500">Daftar supir aktif dari master karyawan.</p>
                            @if($editing && ! $supirs->contains('id', $record->supir_id))
                                <p class="mt-2 text-xs text-amber-700">Supir sebelumnya: {{ $record->nama_supir }}. Pilih supir aktif untuk melanjutkan.</p>
                            @endif
                            @error('supir_id')<p id="supir-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="nomor_polisi" class="mb-2 block text-sm font-medium text-slate-700">Nomor polisi</label>
                            <input id="nomor_polisi" name="nomor_polisi" readonly value="{{ $record->nomor_polisi }}" placeholder="Pilih supir terlebih dahulu" class="{{ $inputClass }} border-slate-200 bg-slate-50" aria-describedby="plat-help">
                            <p id="plat-help" class="mt-2 text-xs text-slate-500" aria-live="polite">Terisi otomatis sesuai supir yang dipilih.</p>
                        </div>
                        <div>
                            <label for="asal" class="mb-2 block text-sm font-medium text-slate-700">Lokasi asal (kapal) <span class="text-red-500">*</span></label>
                            <select id="asal" name="asal" required class="{{ $inputClass }} {{ $errors->has('asal') ? 'border-red-400' : 'border-slate-300' }}" aria-describedby="asal-help{{ $errors->has('asal') ? ' asal-error' : '' }}" @if($errors->has('asal')) aria-invalid="true" @endif>
                                <option value="">Pilih kapal asal</option>
                                @foreach($kapals as $kapal)
                                    <option value="{{ $kapal }}" @selected(old('asal', $record->asal) === $kapal)>{{ $kapal }}</option>
                                @endforeach
                            </select>
                            <p id="asal-help" class="mt-2 text-xs text-slate-500">Pilihan lokasi asal diambil dari master kapal.</p>
                            @if($editing && $record->asal && ! $kapals->contains($record->asal))
                                <p class="mt-2 text-xs text-amber-700">Asal sebelumnya: {{ $record->asal }}. Pilih kapal dari master untuk melanjutkan.</p>
                            @endif
                            @error('asal')<p id="asal-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        @foreach($group['fields'] as $field => $options)
                            <div>
                                <label for="{{ $field }}" class="mb-2 block text-sm font-medium text-slate-700">{{ $options['label'] }} <span class="text-red-500">*</span></label>
                                <input id="{{ $field }}" name="{{ $field }}" required maxlength="{{ $options['max'] }}" value="{{ old($field, $record->$field) }}" placeholder="{{ $options['placeholder'] }}" class="{{ $inputClass }} {{ $errors->has($field) ? 'border-red-400' : 'border-slate-300' }}" @if($errors->has($field)) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif>
                                @error($field)<p id="{{ $field }}-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="mb-3 flex items-center gap-2"><label for="keterangan" class="text-sm font-semibold text-slate-800">Keterangan</label><span class="rounded bg-slate-100 px-2 py-0.5 text-xs text-slate-500">Opsional</span></div>
                <textarea id="keterangan" name="keterangan" maxlength="5000" rows="3" placeholder="Tambahkan detail pekerjaan atau catatan pengantaran bila diperlukan..." class="{{ $inputClass }} resize-y {{ $errors->has('keterangan') ? 'border-red-400' : 'border-slate-300' }}" @if($errors->has('keterangan')) aria-invalid="true" aria-describedby="keterangan-error" @endif>{{ old('keterangan', $record->keterangan) }}</textarea>
                @error('keterangan')<p id="keterangan-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
            </section>
        </div>
        <aside class="lg:sticky lg:top-6" aria-labelledby="biaya-heading">
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 p-5 sm:p-6">
                    <h2 id="biaya-heading" class="font-semibold text-slate-900">Rincian biaya</h2>
                    <p class="mt-1 text-xs leading-5 text-slate-500">Total dihitung otomatis dari jumlah × tarif per unit.</p>
                </div>
                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <label for="jumlah" class="mb-2 block text-sm font-medium text-slate-700">Jumlah <span class="text-red-500">*</span></label>
                        <input id="jumlah" name="jumlah" type="number" inputmode="decimal" required min="0.01" max="9999999999.99" step="0.01" value="{{ old('jumlah', $record->jumlah) }}" class="{{ $inputClass }} tabular-nums {{ $errors->has('jumlah') ? 'border-red-400' : 'border-slate-300' }}" aria-describedby="jumlah-help{{ $errors->has('jumlah') ? ' jumlah-error' : '' }}" @if($errors->has('jumlah')) aria-invalid="true" @endif>
                        <p id="jumlah-help" class="mt-2 text-xs text-slate-500">Bisa menggunakan angka desimal.</p>
                        @error('jumlah')<p id="jumlah-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tarif" class="mb-2 block text-sm font-medium text-slate-700">Tarif per unit <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-slate-400">Rp</span>
                            <input id="tarif" name="tarif" type="number" inputmode="decimal" required min="0" max="9999999999999.99" step="0.01" value="{{ old('tarif', $record->tarif) }}" placeholder="0" style="padding-left: 2.75rem;" class="{{ $inputClass }} tabular-nums {{ $errors->has('tarif') ? 'border-red-400' : 'border-slate-300' }}" @if($errors->has('tarif')) aria-invalid="true" aria-describedby="tarif-error" @endif>
                        </div>
                        @error('tarif')<p id="tarif-error" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="rounded-xl border border-purple-100 bg-purple-50 p-4">
                        <p class="text-xs font-medium text-purple-700">Total biaya</p>
                        <output id="ob-total" for="jumlah tarif" aria-live="polite" aria-atomic="true" class="mt-2 block break-words text-2xl font-bold tracking-tight text-purple-950 tabular-nums">Rp {{ number_format((float) old('jumlah', $record->jumlah) * (float) old('tarif', $record->tarif), 2, ',', '.') }}</output>
                        <p id="ob-calculation" class="mt-2 text-xs text-purple-600">Jumlah × tarif per unit</p>
                    </div>
                    <button type="submit" class="flex min-h-[46px] w-full items-center justify-center gap-2 rounded-lg bg-purple-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-purple-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2"><i class="fas fa-check" aria-hidden="true"></i> {{ $editing ? 'Simpan perubahan' : 'Simpan OB Palka/Pipa' }}</button>
                    <a href="{{ route('ob-palka-pipa.index') }}" class="flex min-h-[44px] items-center justify-center rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">Batal</a>
                </div>
            </section>
        </aside>
    </form>
</div>
<script>
(() => {
    const jumlah = document.getElementById('jumlah');
    const tarif = document.getElementById('tarif');
    const supir = document.getElementById('supir_id');
    const plate = document.getElementById('nomor_polisi');
    const updatePlate = () => {
        plate.value = supir.selectedOptions[0]?.dataset.plat || '';
        plate.placeholder = supir.value ? 'Nomor polisi belum terdaftar' : 'Pilih supir terlebih dahulu';
        document.getElementById('plat-help').textContent = supir.value && !plate.value
            ? 'Lengkapi nomor polisi supir di master kendaraan atau master karyawan sebelum menyimpan.'
            : 'Terisi otomatis sesuai supir yang dipilih.';
    };
    supir.addEventListener('change', updatePlate);
    updatePlate();
    const currency = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'});
    const number = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
    const update = () => {
        const quantity = Number(jumlah.value) || 0;
        const price = Number(tarif.value) || 0;
        const total = Math.round(quantity * price * 100) / 100;
        document.getElementById('ob-total').textContent = currency.format(total);
        document.getElementById('ob-calculation').textContent = `${number.format(quantity)} × ${currency.format(price)}`;
    };
    jumlah.addEventListener('input', update);
    tarif.addEventListener('input', update);
    update();
    document.getElementById('ob-errors')?.focus();
})();
</script>
@endsection
