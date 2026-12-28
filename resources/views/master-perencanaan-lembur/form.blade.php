@extends('layouts.app')
@section('title', $plan->exists ? 'Edit Perencanaan Lembur' : 'Tambah Perencanaan Lembur')
@section('page_title', 'Master Perencanaan Lembur')

@section('content')
<div class="mx-auto max-w-3xl">
    <a href="{{ route('master.perencanaan-lembur.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm text-slate-600 hover:text-blue-700"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke daftar</a>
    <div class="rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-200 p-6">
            <h1 class="text-xl font-semibold text-slate-900">{{ $plan->exists ? 'Edit' : 'Tambah' }} Perencanaan Lembur</h1>
            <p class="mt-1 text-sm text-slate-500">Tentukan karyawan, tanggal, dan waktu pelaksanaan lembur.</p>
        </div>
        <form method="POST" action="{{ $plan->exists ? route('master.perencanaan-lembur.update', $plan) : route('master.perencanaan-lembur.store') }}" class="space-y-5 p-6">
            @csrf
            @if($plan->exists) @method('PUT') @endif
            @if($errors->any())
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <p class="font-semibold">Periksa kembali data berikut:</p>
                    <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div>
                <label for="karyawan_id" class="mb-1 block text-sm font-medium text-slate-700">Karyawan <span class="text-red-600">*</span></label>
                <select id="karyawan_id" name="karyawan_id" required class="w-full rounded-lg border border-slate-300 px-3 py-3 text-sm">
                    <option value="">Pilih karyawan</option>
                    @foreach($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) old('karyawan_id', $plan->karyawan_id) === (string) $employee->id)>{{ $employee->nik }} — {{ $employee->nama_lengkap }}{{ $employee->departemen ? ' / '.$employee->departemen : '' }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">NIK disimpan otomatis sesuai karyawan yang dipilih.</p>
            </div>
            <div>
                <label for="tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal mulai lembur <span class="text-red-600">*</span></label>
                <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $plan->tanggal?->format('Y-m-d') ?? now()->toDateString()) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="jam_mulai" class="mb-1 block text-sm font-medium text-slate-700">Jam mulai <span class="text-red-600">*</span></label>
                    <input type="time" id="jam_mulai" name="jam_mulai" value="{{ old('jam_mulai', $plan->jam_mulai ? substr($plan->jam_mulai, 0, 5) : '') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="jam_selesai" class="mb-1 block text-sm font-medium text-slate-700">Jam selesai</label>
                    <input type="time" id="jam_selesai" name="jam_selesai" value="{{ old('jam_selesai', $plan->jam_selesai ? substr($plan->jam_selesai, 0, 5) : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
            </div>
            <p class="text-xs leading-relaxed text-slate-500">Kosongkan jam selesai untuk s/d selesai. Jika jam selesai lebih awal dari jam mulai, lembur berakhir pada hari berikutnya.</p>
            <div>
                <label for="keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="4" maxlength="5000" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm" placeholder="Pekerjaan atau alasan rencana lembur">{{ old('keterangan', $plan->keterangan) }}</textarea>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('master.perencanaan-lembur.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
                <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection
