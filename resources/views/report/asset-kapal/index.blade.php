@extends('layouts.app')
@section('title', 'Report Asset Kapal')
@section('page_title', 'Report Asset Kapal')
@section('content')
<div class="px-4 py-6 space-y-5">
    <div class="bg-white rounded-lg border border-gray-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-gray-800">Report Asset Kapal</h1>
            <p class="text-sm text-gray-500 mt-1">Periode: {{ $filters['tanggal_dari'] }} sampai {{ $filters['tanggal_sampai'] }}</p>
            <p class="text-sm text-gray-500">{{ $assets->total() }} asset</p>
        </div>
        <a href="{{ route('report.asset-kapal.index') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm rounded-md">Pilih Periode Baru</a>
    </div>
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <h2 class="px-4 py-3 font-semibold text-gray-800">Master Asset Kapal ? Tanggal Perolehan</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600"><tr>
                    @foreach(['No.', 'Tanggal Perolehan', 'Kode Asset', 'Nama Asset', 'Kapal', 'Kategori', 'Kuantitas', 'Satuan', 'Kondisi'] as $heading)
                        <th class="px-4 py-3 text-left whitespace-nowrap">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($assets as $asset)
                    <tr>
                        <td class="px-4 py-3">{{ $assets->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3">{{ $asset->tanggal_perolehan?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $asset->kode_asset }}</td>
                        <td class="px-4 py-3">{{ $asset->nama_asset }}</td>
                        <td class="px-4 py-3">{{ $asset->kapal?->nama_kapal ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kategori ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kuantitas ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->satuan ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kondisi ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">Tidak ada asset kapal pada rentang tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $assets->links() }}</div>
    </div>
    @include('report.asset-kapal._sources')
</div>
@endsection
