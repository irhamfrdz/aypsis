@extends('layouts.app')

@section('title', 'REKAP PREMI ABK')
@section('page_title', 'REKAP PREMI ABK')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-6">
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">REKAP PREMI ABK</h1>
            <p class="mt-1 text-sm text-slate-600">Rekap premi Anak Buah Kapal (ABK).</p>
        </div>
        <a href="{{ route('rekap.index') }}" class="inline-flex items-center justify-center rounded-lg bg-gray-600 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2">
            <i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>
            Kembali ke Rekap dan Laporan
        </a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <i class="fas fa-ship mb-4 text-3xl text-slate-400" aria-hidden="true"></i>
        <h2 class="text-lg font-semibold text-slate-900">Data premi ABK belum tersedia</h2>
        <p class="mt-2 text-sm text-slate-600">Sumber data dan perhitungan premi ABK belum dikonfigurasi.</p>
    </div>
</div>
@endsection
