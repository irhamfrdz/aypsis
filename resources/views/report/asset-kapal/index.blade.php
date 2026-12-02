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
        <details class="[&[open]>summary>svg]:rotate-180 rounded-xl border border-indigo-200 overflow-hidden">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-indigo-50 px-5 py-4 hover:bg-indigo-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600 [&::-webkit-details-marker]:hidden">
                <div>
                    <h2 class="text-lg font-semibold text-indigo-900">{{ $section['kapal']->nama_kapal }}</h2>
                    <p class="text-sm text-indigo-700">PT. ALEXINDO YAKIN PRIMA</p>
                </div>
                <svg class="h-5 w-5 shrink-0 text-indigo-700 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                </svg>
            </summary>
            <div class="p-4 space-y-4">
                @foreach($section['groups'] as $group)
                    <details class="rounded-lg border border-gray-200 overflow-hidden [&[open]>summary>svg]:rotate-180">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-slate-100 px-4 py-3 hover:bg-slate-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600 [&::-webkit-details-marker]:hidden">
                            <div>
                            <h3 class="font-semibold text-slate-800">{{ $group['title'] }}</h3>
                            @if($group['title'] === 'Mesin & Kelistrikan')
                                <p class="mt-1 text-xs text-gray-600">Main Engine, Genset, Panel Listrik, Pompa Ballast, Pompa Bilga, Pompa Solar, Gearbox, Shaft Propeller, Kemudi, dan perlengkapan mesin serta kelistrikan lainnya.</p>
                            @elseif($group['title'] === 'Alat Keselamatan Pelayaran')
                                <p class="mt-1 text-xs text-gray-600">Tabung Oksigen, Tabung Nitrogen/CO2, APAR, Selang & Nozel Pemadam, Parasut Roket, Red Hand Flare, Smoke Signal, Inflatable Liferaft, Sekoci, Lifejacket, Lifebuoy, dan perlengkapan keselamatan lainnya.</p>
                            @elseif($group['title'] === 'Navigasi, Komunikasi, Buku & Peta Laut')
                                <p class="mt-1 text-xs text-gray-600">Radio Marine, HT Marine, GPS, Radar, AIS, Deck Log Book, Engine Log Book, Almanak, Daftar Pasang Surut, Peta Laut, dan perlengkapan navigasi serta komunikasi lainnya.</p>
                            @elseif($group['title'] === 'Suku Cadang & Perlengkapan Teknis')
                                <p class="mt-1 text-xs text-gray-600">Filter, Nozel Injektor, Impeller, Vanbelt, Paking/Gasket, Bearing, Seal, dan komponen serta perlengkapan teknis lainnya.</p>
                            @elseif($group['title'] === 'Alat Kerja, Rumah Tangga, Dapur & Akomodasi ABK')
                                <p class="mt-1 text-xs text-gray-600">Kasur, Bantal, Sprei, Lemari, AC, Kipas Angin, Peralatan Dapur, Tabung LPG, Kulkas, Freezer, Dispenser, Rice Cooker, Mesin Las, Gerinda, Bor, Dongkrak, Takel, dan Kunci Ring/Pas.</p>
                            @endif
                            </div>
                            <svg class="h-5 w-5 shrink-0 text-slate-700 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>
                        <div class="p-3 space-y-3">
                            @include('report.asset-kapal._items', $group)
                        </div>
                    </details>
                @endforeach
                @include('report.asset-kapal._documents', ['documents' => $section['documents']])
            </div>
        </details>
    @empty
        <div class="rounded-lg border bg-white p-8 text-center text-gray-500">Tidak ada kapal milik PT. ALEXINDO YAKIN PRIMA.</div>
    @endforelse
</div>
@endsection
