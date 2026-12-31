@extends('layouts.app')

@section('title', 'Pilih Jenis Biaya - Invoice ATB')

@section('content')
<div class="mx-auto max-w-6xl p-6">
    <div class="mb-8 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="mb-2 text-sm font-medium text-pink-600">Tambah Invoice ATB</p>
            <h1 class="text-2xl font-bold text-gray-900">Pilih Jenis Biaya</h1>
            <p class="mt-2 text-sm text-gray-500">Pilih jenis biaya untuk melanjutkan pengisian invoice.</p>
        </div>
        <a href="{{ route('invoice-atb.index') }}" class="rounded border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Kembali</a>
    </div>

    @php
        $icons = [
            'pelindo' => 'fa-anchor', 'buruh' => 'fa-people-carry-box',
            'tally' => 'fa-clipboard-check', 'trucking' => 'fa-truck',
            'delivery_terminal' => 'fa-truck-ramp-box', 'stripping' => 'fa-boxes-stacked',
            'forklift' => 'fa-dolly',
            'service_forklift' => 'fa-screwdriver-wrench', 'klaim_barang' => 'fa-box-open',
            'karantina' => 'fa-shield-halved', 'komisi' => 'fa-handshake',
            'gaji_karyawan' => 'fa-users', 'pengiriman_dokumen' => 'fa-file-lines',
        ];
    @endphp
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
        @foreach($jenisBiayaOptions as $key => $label)
            <a href="{{ route('invoice-atb.create', ['jenis_biaya' => $key]) }}"
               class="group flex h-full flex-col rounded-xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-pink-400 hover:shadow-md focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2">
                <span class="mb-5 flex h-12 w-12 items-center justify-center rounded-lg bg-pink-50 text-xl text-pink-600">
                    <i class="fas {{ $icons[$key] }}" aria-hidden="true"></i>
                </span>
                <h2 class="mb-4 text-base font-semibold text-gray-900">{{ $label }}</h2>
                <span class="mt-auto text-sm font-medium text-pink-700">Buat invoice <i class="fas fa-arrow-right ml-1" aria-hidden="true"></i></span>
            </a>
        @endforeach
    </div>
</div>
@endsection
