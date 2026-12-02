@extends('layouts.app')
@section('title', 'Report Asset Kapal')
@section('page_title', 'Report Asset Kapal')
@section('content')
<div class="px-4 py-6 space-y-5">
    <div class="bg-white rounded-lg border border-gray-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-gray-800">Report Asset Kapal</h1>
            <p class="text-sm text-gray-500 mt-1">Periode: {{ $filters['tanggal_dari'] }} sampai {{ $filters['tanggal_sampai'] }}</p>
            <p class="text-sm text-gray-500">{{ $shipSections->count() }} kapal milik PT. ALEXINDO YAKIN PRIMA</p>
        </div>
        <a href="{{ route('report.asset-kapal.index') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-md">Pilih Periode Baru</a>
    </div>
    @forelse($shipSections as $section)
        <section class="rounded-xl border border-indigo-200 overflow-hidden">
            <div class="bg-indigo-50 px-5 py-4">
                <h2 class="text-lg font-semibold text-indigo-900">{{ $section['kapal']->nama_kapal }}</h2>
                <p class="text-sm text-indigo-700">PT. ALEXINDO YAKIN PRIMA</p>
            </div>
            <div class="p-4 space-y-4">
                @include('report.asset-kapal._assets', ['assets' => $section['assets']])
                @include('report.asset-kapal._sources', $section)
            </div>
        </section>
    @empty
        <div class="rounded-lg border bg-white p-8 text-center text-gray-500">Tidak ada kapal milik PT. ALEXINDO YAKIN PRIMA.</div>
    @endforelse
</div>
@endsection
