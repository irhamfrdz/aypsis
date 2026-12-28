@extends('layouts.app')

@section('title', 'OB Antar Gudang' . ($gudang ? ' - ' . $gudang->nama_gudang : ' - Semua Gudang'))
@section('page_title', 'OB Antar Gudang')

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Header --}}
    <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 mb-4 md:mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center">
                <i class="fas fa-warehouse mr-2 md:mr-3 text-teal-600 text-xl md:text-2xl"></i>
                <div>
                    <h1 class="text-lg md:text-2xl font-bold text-gray-800">OB Antar Gudang</h1>
                    @if($gudang)
                        <p class="text-xs md:text-sm text-gray-600">Gudang: <strong>{{ $gudang->nama_gudang }}</strong> {{ $gudang->lokasi ? '| Lokasi: ' . $gudang->lokasi : '' }}</p>
                    @else
                        <p class="text-xs md:text-sm text-gray-600">Semua Gudang</p>
                    @endif
                    <p class="text-[10px] md:text-xs text-gray-500 mt-1">Last updated: {{ now()->format('d/m/Y H:i:s') }}</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" onclick="window.location.reload()" style="background-color: #3b82f6;" class="bg-blue-500 hover:bg-blue-600 text-white px-3 py-2 rounded-md text-xs md:text-sm">
                    <i class="fas fa-sync-alt md:mr-2"></i><span class="hidden md:inline">Refresh Data</span>
                </button>
                @if($gudang)
                <a href="{{ route('ob-antar-gudang.index') }}" style="background-color: #6b7280;" class="bg-gray-500 hover:bg-gray-600 text-white px-3 py-2 rounded-md text-xs md:text-sm">
                    <i class="fas fa-times md:mr-2"></i><span class="hidden md:inline">Hapus Filter Gudang</span>
                </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Alert Messages --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i>
            {{ session('error') }}
        </div>
    @endif

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-4 md:mb-6">
        <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 border-l-4 border-blue-500">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-blue-100 rounded-full p-2 md:p-3">
                    <i class="fas fa-boxes text-lg md:text-2xl text-blue-600"></i>
                </div>
                <div class="ml-3 md:ml-4">
                    <p class="text-xs md:text-sm font-medium text-gray-500">Total Kontainer</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-900">{{ $totalAll }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 border-l-4 border-green-500">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-green-100 rounded-full p-2 md:p-3">
                    <i class="fas fa-cubes text-lg md:text-2xl text-green-600"></i>
                </div>
                <div class="ml-3 md:ml-4">
                    <p class="text-xs md:text-sm font-medium text-gray-500">Stock Kontainer</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-900">{{ $totalStockKontainers }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 border-l-4 border-yellow-500">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-yellow-100 rounded-full p-2 md:p-3">
                    <i class="fas fa-box text-lg md:text-2xl text-yellow-600"></i>
                </div>
                <div class="ml-3 md:ml-4">
                    <p class="text-xs md:text-sm font-medium text-gray-500">Kontainer Sewa</p>
                    <p class="text-xl md:text-2xl font-bold text-gray-900">{{ $totalKontainers }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 border-l-4 border-purple-500">
            <div class="flex items-center">
                <div class="flex-shrink-0 bg-purple-100 rounded-full p-2 md:p-3">
                    <i class="fas fa-ruler text-lg md:text-2xl text-purple-600"></i>
                </div>
                <div class="ml-3 md:ml-4">
                    <p class="text-xs md:text-sm font-medium text-gray-500">Ukuran</p>
                    <div class="text-[10px] md:text-xs text-gray-600">
                        @php
                            $allSizes = [];
                            foreach($stockSizes as $size => $count) {
                                $allSizes[$size] = ($allSizes[$size] ?? 0) + $count;
                            }
                            foreach($kontainerSizes as $size => $count) {
                                $allSizes[$size] = ($allSizes[$size] ?? 0) + $count;
                            }
                        @endphp
                        @forelse($allSizes as $size => $count)
                            <span class="inline-block bg-purple-100 text-purple-800 px-1.5 py-0.5 rounded text-[10px] font-medium mr-1 mb-0.5">{{ $size ?: 'N/A' }}: {{ $count }}</span>
                        @empty
                            <span>-</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Section --}}
    <div class="bg-white rounded-lg shadow-sm p-3 md:p-6 mb-4 md:mb-6">
        <form method="GET" action="{{ route('ob-antar-gudang.index') }}">
            
            <div class="space-y-3 md:space-y-0 md:grid md:grid-cols-2 lg:grid-cols-5 md:gap-4">
                {{-- Gudang Selector --}}
                <div>
                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-1 md:mb-2">Gudang</label>
                    <select name="gudang_id" class="w-full px-2 md:px-3 py-1.5 md:py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-teal-500" onchange="this.form.submit()">
                        <option value="">Semua Gudang</option>
                        @foreach($gudangs as $g)
                            <option value="{{ $g->id }}" {{ ($gudang && $gudang->id == $g->id) ? 'selected' : '' }}>
                                {{ $g->nama_gudang }} {{ $g->lokasi ? '- ' . $g->lokasi : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Search --}}
                <div>
                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-1 md:mb-2">Pencarian</label>
                    <input type="text"
                           name="search"
                           value="{{ $search }}"
                           placeholder="No kontainer, keterangan..."
                           class="w-full px-2 md:px-3 py-1.5 md:py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-teal-500">
                </div>

                {{-- Status Filter --}}
                <div>
                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-1 md:mb-2">Status</label>
                    <select name="status"
                            class="w-full px-2 md:px-3 py-1.5 md:py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">Semua Status</option>
                        <option value="available" {{ $filterStatus == 'available' ? 'selected' : '' }}>Available</option>
                        <option value="active" {{ $filterStatus == 'active' ? 'selected' : '' }}>Active</option>
                        <option value="rented" {{ $filterStatus == 'rented' ? 'selected' : '' }}>Rented</option>
                        <option value="maintenance" {{ $filterStatus == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        <option value="damaged" {{ $filterStatus == 'damaged' ? 'selected' : '' }}>Damaged</option>
                        <option value="inactive" {{ $filterStatus == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>

                {{-- Ukuran Filter --}}
                <div>
                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-1 md:mb-2">Ukuran</label>
                    <select name="ukuran"
                            class="w-full px-2 md:px-3 py-1.5 md:py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">Semua Ukuran</option>
                        <option value="20" {{ $filterUkuran == '20' ? 'selected' : '' }}>20 Feet</option>
                        <option value="40" {{ $filterUkuran == '40' ? 'selected' : '' }}>40 Feet</option>
                        <option value="45" {{ $filterUkuran == '45' ? 'selected' : '' }}>45 Feet</option>
                    </select>
                </div>

                {{-- Tipe Filter --}}
                <div>
                    <label class="block text-xs md:text-sm font-medium text-gray-700 mb-1 md:mb-2">Tipe Kontainer</label>
                    <select name="tipe_kontainer"
                            class="w-full px-2 md:px-3 py-1.5 md:py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">Semua Tipe</option>
                        <option value="Dry" {{ $filterTipe == 'Dry' ? 'selected' : '' }}>Dry</option>
                        <option value="Reefer" {{ $filterTipe == 'Reefer' ? 'selected' : '' }}>Reefer</option>
                        <option value="Open Top" {{ $filterTipe == 'Open Top' ? 'selected' : '' }}>Open Top</option>
                        <option value="Flat Rack" {{ $filterTipe == 'Flat Rack' ? 'selected' : '' }}>Flat Rack</option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-2 mt-3 md:mt-4">
                <button type="submit" style="background-color: #0d9488;" class="flex-1 md:flex-none bg-teal-600 hover:bg-teal-700 text-white px-3 md:px-4 py-2 rounded-md transition duration-200 inline-flex items-center justify-center text-sm">
                    <i class="fas fa-search mr-2"></i>
                    Filter
                </button>
                <a href="{{ route('ob-antar-gudang.index', $gudang ? ['gudang_id' => $gudang->id] : []) }}" style="background-color: #6b7280;" class="flex-1 md:flex-none bg-gray-500 hover:bg-gray-600 text-white px-3 md:px-4 py-2 rounded-md transition duration-200 inline-flex items-center justify-center text-sm">
                    <i class="fas fa-times mr-2"></i>
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Stock Kontainer Section --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-4 md:mb-6">
        <div class="bg-green-600 px-4 py-3 flex items-center justify-between">
            <h2 class="text-sm md:text-base font-semibold text-white">
                <i class="fas fa-cubes mr-2"></i>Stock Kontainer ({{ $stockKontainers->total() }})
            </h2>
        </div>

        {{-- Mobile Card View --}}
        <div class="md:hidden space-y-3 p-3">
            @forelse($stockKontainers as $key => $sk)
                <div class="bg-white rounded-lg border border-gray-200 p-3 shadow-sm">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <div class="font-mono text-sm font-bold text-gray-900">{{ $sk->nomor_kontainer ?: '-' }}</div>
                            <div class="text-xs text-gray-500">#{{ $stockKontainers->firstItem() + $key }}</div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $sk->status_badge }}">
                            {{ ucfirst($sk->status ?? 'N/A') }}
                        </span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Ukuran:</span>
                            <span class="font-medium text-gray-900">{{ $sk->ukuran ? $sk->ukuran . ' ft' : '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tipe:</span>
                            <span class="font-medium text-gray-900">{{ $sk->tipe_kontainer ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Gudang:</span>
                            <span class="font-medium text-gray-900">{{ $sk->gudang?->nama_gudang ?? '-' }}</span>
                        </div>
                    </div>
                    @can('ob-antar-gudang-create')
                    <div class="mt-3">
                        <button type="button" 
                                onclick="openTagihanModal('{{ $sk->nomor_kontainer }}', '{{ $sk->ukuran }}', 'stock', '{{ $sk->gudangs_id }}', '{{ $sk->gudang?->nama_gudang ?? '-' }}')"
                                style="background-color: #0d9488;"
                                class="w-full text-center bg-teal-600 hover:bg-teal-700 text-white px-3 py-2 rounded text-[10px] font-medium transition duration-200">
                            <i class="fas fa-file-invoice mr-1"></i>Buat Tagihan
                        </button>
                    </div>
                    @endcan
                </div>
            @empty
                <div class="text-center text-gray-500 py-6">
                    <i class="fas fa-inbox text-3xl mb-2"></i>
                    <p class="text-sm">Tidak ada data stock kontainer {{ $gudang ? 'di gudang ini' : '' }}</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop Table View --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full table-auto text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">No</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">No. Kontainer</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Ukuran</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Tipe</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Status</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Gudang</th>
                        <th class="px-2 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-tight">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($stockKontainers as $key => $sk)
                    <tr class="hover:bg-gray-50 transition duration-150">
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $stockKontainers->firstItem() + $key }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900 font-mono font-semibold">{{ $sk->nomor_kontainer ?: '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">
                            @if($sk->ukuran)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $sk->ukuran == '20' ? 'bg-blue-100 text-blue-800' : ($sk->ukuran == '40' ? 'bg-orange-100 text-orange-800' : 'bg-purple-100 text-purple-800') }}">
                                    {{ $sk->ukuran }} ft
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $sk->tipe_kontainer ?: '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $sk->status_badge }}">
                                {{ ucfirst($sk->status ?? 'N/A') }}
                            </span>
                        </td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $sk->gudang?->nama_gudang ?? '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-center">
                            @can('ob-antar-gudang-create')
                            <button type="button" 
                                    onclick="openTagihanModal('{{ $sk->nomor_kontainer }}', '{{ $sk->ukuran }}', 'stock', '{{ $sk->gudangs_id }}', '{{ $sk->gudang?->nama_gudang ?? '-' }}')"
                                    style="background-color: #0d9488;"
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-2 py-1 rounded text-[10px] font-medium transition duration-200">
                                <i class="fas fa-file-invoice mr-1"></i>Tagihan
                            </button>
                            @else
                            -
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-3xl mb-2"></i>
                            <p>Tidak ada data stock kontainer {{ $gudang ? 'di gudang ' . $gudang->nama_gudang : '' }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($stockKontainers->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $stockKontainers->links() }}
        </div>
        @endif
    </div>

    {{-- Kontainer Sewa Section --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-4 md:mb-6">
        <div class="bg-yellow-600 px-4 py-3 flex items-center justify-between">
            <h2 class="text-sm md:text-base font-semibold text-white">
                <i class="fas fa-box mr-2"></i>Kontainer Sewa ({{ $kontainers->total() }})
            </h2>
        </div>

        {{-- Mobile Card View --}}
        <div class="md:hidden space-y-3 p-3">
            @forelse($kontainers as $key => $k)
                <div class="bg-white rounded-lg border border-gray-200 p-3 shadow-sm">
                    <div class="flex items-start justify-between mb-2">
                        <div>
                            <div class="font-mono text-sm font-bold text-gray-900">{{ $k->nomor_kontainer ?: '-' }}</div>
                            <div class="text-xs text-gray-500">#{{ $kontainers->firstItem() + $key }}</div>
                        </div>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $k->status == 'active' ? 'bg-green-100 text-green-800' : ($k->status == 'inactive' ? 'bg-gray-100 text-gray-800' : 'bg-blue-100 text-blue-800') }}">
                            {{ ucfirst($k->status ?? 'N/A') }}
                        </span>
                    </div>
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Ukuran:</span>
                            <span class="font-medium text-gray-900">{{ $k->ukuran ? $k->ukuran . ' ft' : '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Tipe:</span>
                            <span class="font-medium text-gray-900">{{ $k->tipe_kontainer ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Vendor:</span>
                            <span class="font-medium text-gray-900">{{ $k->vendor ?: '-' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Gudang:</span>
                            <span class="font-medium text-gray-900">{{ $k->gudang?->nama_gudang ?? '-' }}</span>
                        </div>
                    </div>
                    @can('ob-antar-gudang-create')
                    <div class="mt-3">
                        <button type="button" 
                                onclick="openTagihanModal('{{ $k->nomor_kontainer }}', '{{ $k->ukuran }}', 'kontainer', '{{ $k->gudangs_id }}', '{{ $k->gudang?->nama_gudang ?? '-' }}')"
                                style="background-color: #0d9488;"
                                class="w-full text-center bg-teal-600 hover:bg-teal-700 text-white px-3 py-2 rounded text-[10px] font-medium transition duration-200">
                            <i class="fas fa-file-invoice mr-1"></i>Buat Tagihan
                        </button>
                    </div>
                    @endcan
                </div>
            @empty
                <div class="text-center text-gray-500 py-6">
                    <i class="fas fa-inbox text-3xl mb-2"></i>
                    <p class="text-sm">Tidak ada data kontainer sewa {{ $gudang ? 'di gudang ini' : '' }}</p>
                </div>
            @endforelse
        </div>

        {{-- Desktop Table View --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full table-auto text-xs">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">No</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">No. Kontainer</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Ukuran</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Tipe</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Vendor</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Status</th>
                        <th class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-tight">Gudang</th>
                        <th class="px-2 py-2 text-center text-xs font-medium text-gray-500 uppercase tracking-tight">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($kontainers as $key => $k)
                    <tr class="hover:bg-gray-50 transition duration-150">
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $kontainers->firstItem() + $key }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900 font-mono font-semibold">{{ $k->nomor_kontainer ?: '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">
                            @if($k->ukuran)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $k->ukuran == '20' ? 'bg-blue-100 text-blue-800' : ($k->ukuran == '40' ? 'bg-orange-100 text-orange-800' : 'bg-purple-100 text-purple-800') }}">
                                    {{ $k->ukuran }} ft
                                </span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $k->tipe_kontainer ?: '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $k->vendor ?: '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $k->status == 'active' ? 'bg-green-100 text-green-800' : ($k->status == 'inactive' ? 'bg-gray-100 text-gray-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ ucfirst($k->status ?? 'N/A') }}
                            </span>
                        </td>
                        <td class="px-2 py-2 whitespace-nowrap text-xs text-gray-900">{{ $k->gudang?->nama_gudang ?? '-' }}</td>
                        <td class="px-2 py-2 whitespace-nowrap text-center">
                            @can('ob-antar-gudang-create')
                            <button type="button" 
                                    onclick="openTagihanModal('{{ $k->nomor_kontainer }}', '{{ $k->ukuran }}', 'kontainer', '{{ $k->gudangs_id }}', '{{ $k->gudang?->nama_gudang ?? '-' }}')"
                                    style="background-color: #0d9488;"
                                    class="bg-teal-600 hover:bg-teal-700 text-white px-2 py-1 rounded text-[10px] font-medium transition duration-200">
                                <i class="fas fa-file-invoice mr-1"></i>Tagihan
                            </button>
                            @else
                            -
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-inbox text-3xl mb-2"></i>
                            <p>Tidak ada data kontainer sewa {{ $gudang ? 'di gudang ' . $gudang->nama_gudang : '' }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($kontainers->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $kontainers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

@can('ob-antar-gudang-create')
{{-- Modal Buat Tagihan --}}
<div id="tagihanModal" class="hidden fixed inset-0 z-[60] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        {{-- Overlay --}}
        <div class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75" aria-hidden="true" onclick="closeTagihanModal()"></div>

        {{-- Modal Content --}}
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form action="{{ route('ob-antar-gudang.store-tagihan') }}" method="POST">
                @csrf
                <input type="hidden" id="modal_nomor_kontainer" name="nomor_kontainer">
                <input type="hidden" id="modal_ukuran" name="ukuran">
                <input type="hidden" id="modal_source" name="source">

                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-teal-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-file-invoice text-teal-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Buat Tagihan OB Antar Gudang
                            </h3>
                            <div class="mt-2 p-3 bg-gray-50 rounded border border-gray-100">
                                <p class="text-xs text-gray-500">No Kontainer: <span id="display_nomor_kontainer" class="font-bold text-gray-800"></span></p>
                                <p class="text-xs text-gray-500">Ukuran: <span id="display_ukuran" class="font-bold text-gray-800"></span> ft</p>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="modal_gudang_id" class="block text-sm font-medium text-gray-700 mb-1">Gudang Asal <span class="text-red-500">*</span></label>
                                    <select name="gudang_id" id="modal_gudang_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="">--Pilih Gudang Asal--</option>
                                        @foreach($gudangs as $g)
                                            <option value="{{ $g->id }}" 
                                                    data-is-kgs="{{ str_contains(mb_strtolower($g->nama_gudang), 'kgs') ? '1' : '0' }}"
                                                    data-is-zona="{{ str_contains(mb_strtolower($g->nama_gudang), 'zona') ? '1' : '0' }}"
                                                    data-is-spm="{{ str_contains(mb_strtolower($g->nama_gudang), 'spm') ? '1' : '0' }}"
                                                    data-is-dpe="{{ str_contains(mb_strtolower($g->nama_gudang), 'dpe') ? '1' : '0' }}"
                                                    data-is-fortune="{{ str_contains(mb_strtolower($g->nama_gudang), 'fortune') ? '1' : '0' }}">{{ $g->nama_gudang }} {{ $g->lokasi ? '- ' . $g->lokasi : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="tanggal_ob" class="block text-sm font-medium text-gray-700 mb-1">Tanggal OB <span class="text-red-500">*</span></label>
                                    <input type="text" name="tanggal_ob" id="tanggal_ob" value="{{ date('Y-m-d') }}" placeholder="dd/mm/yyyy" autocomplete="off" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                </div>

                                <div>
                                    <label for="nama_supir" class="block text-sm font-medium text-gray-700 mb-1">Pilih Supir <span class="text-red-500">*</span></label>
                                    <select name="nama_supir" id="nama_supir" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="">--Pilih Supir--</option>
                                        @foreach($supirs as $supir)
                                            <option value="{{ $supir->nama_lengkap }}" data-plat="{{ $supir->plat }}" data-vehicles="{{ json_encode($obVehiclesByDriver->get($supir->id, collect())->values()) }}">{{ $supir->nama_lengkap }} {{ $supir->nama_panggilan ? '(' . $supir->nama_panggilan . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="ob_mobil_id" class="block text-sm font-medium text-gray-700 mb-1">Nomor Plat Kendaraan</label>
                                    <input type="hidden" name="mobil_id" id="ob_mobil_id">
                                    <input type="text" id="ob_nomor_polisi" readonly placeholder="Pilih supir terlebih dahulu" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm bg-gray-50 text-sm">
                                    <p id="ob_plate_note" class="mt-1 text-xs text-gray-500"></p>
                                </div>
                                <div>
                                    <label for="modal_status_service" class="block text-sm font-medium text-gray-700 mb-1">Status Service <span class="text-red-500">*</span></label>
                                    <select name="status_service" id="modal_status_service" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="non_service">Bukan Service</option>
                                        <option value="service">Service</option>
                                    </select>
                                </div>

                                <div id="modal_combo_wrapper" class="hidden rounded-md border border-orange-200 bg-orange-50 p-3">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-orange-900">
                                        <input type="checkbox" name="is_combo" id="modal_combo" value="1" class="h-4 w-4 rounded border-orange-300 text-orange-600 focus:ring-orange-500">
                                        <span>Combo 20 ft (Service atau tujuan Depo ZONA/KGS)</span>
                                    </label>
                                    <p class="mt-1 pl-6 text-[10px] text-orange-700">Tarif per kontainer: Rp 150.000 untuk tujuan Depo ZONA/KGS, Rp 37.500 untuk tujuan lainnya.</p>
                                </div>

                                <div id="combo_second_wrapper" class="hidden">
                                    <label for="combo_kontainer" class="block text-sm font-medium text-gray-700 mb-1">Kontainer kedua (20 ft) *</label>
                                    <input type="search" id="combo_kontainer_search" placeholder="Cari nomor kontainer..." autocomplete="off" disabled class="mb-2 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm">
                                    <select id="combo_kontainer" name="combo_kontainer" disabled class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm">
                                        <option value="">--Pilih kontainer kedua--</option>
                                        @foreach($comboKontainers as $container)
                                            <option value="{{ $container['key'] }}" data-number="{{ $container['number'] }}">{{ $container['number'] }}</option>
                                        @endforeach
                                    </select>
                                    <p id="combo_search_empty" class="hidden mt-1 text-xs text-gray-500" role="status">Nomor kontainer tidak ditemukan.</p>
                                    <p id="paired_ob_total" class="mt-2 text-sm font-semibold">Grand Total: Rp 75.000 (2 &times; Rp 37.500)</p>
                                </div>

                                <div id="modal_ckls_mobil_panjang_wrapper" class="hidden rounded-md border border-blue-200 bg-blue-50 p-3">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-blue-900">
                                        <input type="checkbox" name="is_ckls_mobil_panjang" id="modal_ckls_mobil_panjang" value="1" class="h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                        <span>CKLS menggunakan mobil panjang</span>
                                    </label>
                                    <p class="mt-1 pl-6 text-[10px] text-blue-700">Jika dicentang, nominal OB menjadi Rp 250.000.</p>
                                </div>

                                <div id="modal_zona_mobil_panjang_wrapper" class="hidden rounded-md border border-indigo-200 bg-indigo-50 p-3">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-indigo-900">
                                        <input type="checkbox" name="is_zona_mobil_panjang" id="modal_zona_mobil_panjang" value="1" class="h-4 w-4 rounded border-indigo-300 text-indigo-600 focus:ring-indigo-500">
                                        <span>Memakai mobil panjang</span>
                                    </label>
                                    <p id="long_vehicle_rate_hint" class="mt-1 pl-6 text-[10px] text-indigo-700">Tarif Rp 150.000 per kontainer. Pilih satu kontainer 20 ft tambahan; Grand Total Rp 300.000.</p>
                                </div>

                                <div id="modal_sekalian_antar_wrapper" class="hidden rounded-md border border-emerald-200 bg-emerald-50 p-3">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-emerald-900">
                                        <input type="checkbox" name="is_sekalian_antar" id="modal_sekalian_antar" value="1" class="h-4 w-4 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500">
                                        <span>Sekalian antar</span>
                                    </label>
                                    <p id="modal_sekalian_antar_desc" class="mt-1 pl-6 text-[10px] text-emerald-700">Jika dicentang, nominal OB menjadi Rp 50.000.</p>
                                </div>

                                <div id="modal_langsung_antar_wrapper" class="hidden rounded-md border border-purple-200 bg-purple-50 p-3">
                                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-purple-900">
                                        <input type="checkbox" name="is_langsung_antar" id="modal_langsung_antar" value="1" class="h-4 w-4 rounded border-purple-300 text-purple-600 focus:ring-purple-500">
                                        <span>Langsung antar</span>
                                    </label>
                                    <p id="modal_langsung_antar_desc" class="mt-1 pl-6 text-[10px] text-purple-700">Jika dicentang, nominal OB menjadi Rp 150.000.</p>
                                </div>

                                <div id="modal_status_kontainer_wrapper">
                                    <label for="modal_status_kontainer" class="block text-sm font-medium text-gray-700 mb-1">Status Kontainer <span class="text-red-500">*</span></label>
                                    <select name="status_kontainer" id="modal_status_kontainer" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="">--Pilih Status Kontainer--</option>
                                        <option value="full">Full</option>
                                        <option value="empty">Empty</option>
                                    </select>
                                    <p class="text-[10px] text-gray-500 mt-1">Tidak diperlukan jika status service dipilih.</p>
                                </div>

                                <div>
                                    <label for="pricelist_id" class="block text-sm font-medium text-gray-700 mb-1">Harga OB <span id="pricelist_required_star" class="text-red-500">*</span></label>
                                    <select name="pricelist_id" id="pricelist_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="">--Pilih Harga OB--</option>
                                        @foreach($pricelists as $pl)
                                            <!-- Menghilangkan 'ft' dari size untuk matching dengan ukuran kontainer yang hanya berupa angka -->
                                            <option value="{{ $pl->id }}" data-ukuran="{{ str_replace('ft', '', $pl->size_kontainer) }}" data-status-service="{{ $pl->status_service }}" data-status-kontainer="{{ $pl->status_kontainer }}" data-gudang-tujuan-id="{{ $pl->gudang_tujuan_id ?? '' }}" data-is-kgs="{{ str_contains(mb_strtolower($pl->gudangTujuan?->nama_gudang ?? ''), 'kgs') ? '1' : '0' }}" data-is-zona="{{ str_contains(mb_strtolower($pl->gudangTujuan?->nama_gudang ?? ''), 'zona') ? '1' : '0' }}" data-is-spm="{{ str_contains(mb_strtolower($pl->gudangTujuan?->nama_gudang ?? ''), 'spm') ? '1' : '0' }}" data-is-dpe="{{ str_contains(mb_strtolower($pl->gudangTujuan?->nama_gudang ?? ''), 'dpe') ? '1' : '0' }}" data-is-fortune="{{ str_contains(mb_strtolower($pl->gudangTujuan?->nama_gudang ?? ''), 'fortune') ? '1' : '0' }}" data-biaya="{{ $pl->biaya }}">
                                                {{ $pl->status_service === 'service' ? 'Service' : ucfirst($pl->status_kontainer) }} - {{ $pl->gudangTujuan?->nama_gudang ?? 'Semua Gudang' }} - Rp {{ number_format($pl->biaya, 0, ',', '.') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <p class="text-[10px] text-gray-500 mt-1">Harga mengikuti ukuran dan status kontainer. Jika gudang asal Depo ZONA, Depo KGS, Depo SPM, DEPO DPE, atau Depo Fortune, menggunakan tarif khusus depo tersebut. Tarif khusus tujuan diprioritaskan di atas tarif umum.</p>
                                </div>

                                <div>
                                    <label id="nominal_ob_label" for="nominal" class="block text-sm font-medium text-gray-700 mb-1">Nominal OB <span class="text-red-500">*</span></label>
                                    <input type="number" name="nominal" id="nominal" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm {{ strtolower((string) (auth()->user()?->username ?? '')) !== 'kiky' ? 'bg-gray-50' : '' }} focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required @readonly(strtolower((string) (auth()->user()?->username ?? '')) !== 'kiky') placeholder="Pilih status untuk mengisi harga...">
                                </div>

                                <div>
                                    <label for="gudang_tujuan_id" class="block text-sm font-medium text-gray-700 mb-1">Gudang Tujuan <span class="text-red-500">*</span></label>
                                    <select name="gudang_tujuan_id" id="gudang_tujuan_id" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" required>
                                        <option value="">--Pilih Gudang Tujuan--</option>
                                        @foreach($gudangs as $g)
                                            <option value="{{ $g->id }}" data-is-temas="{{ str_contains(mb_strtolower($g->nama_gudang), 'temas') && ! str_contains(mb_strtolower($g->nama_gudang), 'temas jkt') ? '1' : '0' }}" data-is-temas-jkt="{{ str_contains(mb_strtolower($g->nama_gudang), 'temas jkt') ? '1' : '0' }}">{{ $g->nama_gudang }} {{ $g->lokasi ? '- ' . $g->lokasi : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <div id="surat_jalan_wrapper" class="hidden mb-4">
                                        <label for="surat_jalan_search" class="block text-sm font-medium text-gray-700 mb-1">Surat Jalan (Opsional)</label>
                                        <input type="search" id="surat_jalan_search" maxlength="100" disabled class="w-full px-3 py-2 mb-2 border border-gray-300 rounded-md text-sm" placeholder="Cari nomor surat jalan...">
                                        <select name="surat_jalan_id" id="surat_jalan_id" disabled aria-label="Pilih surat jalan" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                            <option value="">--Pilih Surat Jalan--</option>
                                        </select>
                                        <p id="surat_jalan_status" role="status" class="text-xs text-gray-500 mt-1"></p>
                                        <a id="surat_jalan_link" target="_blank" rel="noopener noreferrer" class="hidden inline-block text-sm text-teal-600 hover:underline mt-2">Lihat Surat Jalan</a>
                                    </div>
                                    <label for="keterangan" class="block text-sm font-medium text-gray-700 mb-1">Keterangan (Opsional)</label>
                                    <textarea name="keterangan" id="keterangan" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-teal-500 focus:border-teal-500 text-sm" placeholder="Catatan tambahan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" style="background-color: #0d9488;" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-teal-600 text-base font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 sm:ml-3 sm:w-auto sm:text-sm transition-all">
                        Simpan Tagihan
                    </button>
                    <button type="button" onclick="closeTagihanModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
    flatpickr('#tanggal_ob', {
        altInput: true,
        altFormat: 'd/m/Y',
        dateFormat: 'Y-m-d',
    });

    function openTagihanModal(nomor, ukuran, source, gudangId, namaGudang) {
        document.getElementById('modal_nomor_kontainer').value = nomor;
        document.getElementById('modal_ukuran').value = ukuran;
        document.getElementById('modal_source').value = source;
        updateObVehicle();
        document.getElementById('modal_status_service').value = 'non_service';
        document.getElementById('modal_status_kontainer').value = '';
        document.getElementById('modal_combo').checked = false;
        document.getElementById('combo_kontainer').value = '';
        document.getElementById('combo_kontainer_search').value = '';
        document.getElementById('modal_ckls_mobil_panjang').checked = false;
        document.getElementById('modal_zona_mobil_panjang').checked = false;
        document.getElementById('modal_sekalian_antar').checked = false;
        document.getElementById('modal_langsung_antar').checked = false;
        document.getElementById('modal_gudang_id').value = gudangId;
        document.getElementById('modal_gudang_id').dataset.currentGudangId = gudangId;
        document.getElementById('modal_gudang_id').dataset.userModified = 'false';
        document.getElementById('display_nomor_kontainer').innerText = nomor;
        document.getElementById('display_ukuran').innerText = ukuran.replace('ft', '').trim();
        
        // Trigger change event to update the destination warehouse options
        document.getElementById('modal_gudang_id').dispatchEvent(new Event('change'));
        
        // Normalize ukuran for comparison (remove 'ft' and any whitespace)
        const normalizedUkuran = ukuran.toString().replace('ft', '').trim();
        
        // Filter dropdown Harga OB berdasarkan ukuran kontainer
        const pricelistSelect = document.getElementById('pricelist_id');
        pricelistSelect.value = ''; // Reset selection
        document.getElementById('nominal').value = ''; // Reset nominal
        
        Array.from(pricelistSelect.options).forEach(option => {
            if(option.value === '') return; // Skip placeholder option
            
            const optionUkuran = option.getAttribute('data-ukuran').toString().replace('ft', '').trim();
            
            if (optionUkuran === normalizedUkuran) {
                option.style.display = '';    // Tampilkan
                option.disabled = false;      // Enable option
            } else {
                option.style.display = 'none'; // Sembunyikan
                option.disabled = true;        // Disable option
            }
        });
        
        const gudangTujuanSelect = document.getElementById('gudang_tujuan_id');
        gudangTujuanSelect.value = '';
        updateSuratJalanVisibility();

        updateStatusKontainerVisibility();
        updateComboVisibility();
        
        const modal = document.getElementById('tagihanModal');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Prevent scrolling

        // Recalculate the origin from movement history for the selected OB date.
        updateGudangAsalFromHistory();
    }

    function updatePricelistOptions() {
        const pricelistSelect = document.getElementById('pricelist_id');
        const statusService = document.getElementById('modal_status_service').value;
        const statusKontainer = document.getElementById('modal_status_kontainer').value;
        const normalizedUkuran = document.getElementById('display_ukuran').innerText;
        const gudangTujuanId = document.getElementById('gudang_tujuan_id').value;
        const gudangTujuanOption = document.getElementById('gudang_tujuan_id').selectedOptions[0];
        const originOption = document.getElementById('modal_gudang_id').selectedOptions[0];
        const isDepoZona = originOption?.dataset.isZona === '1';
        const isDepoKgs = originOption?.dataset.isKgs === '1';
        const isDepoSpm = originOption?.dataset.isSpm === '1';
        const isDepoDpe = originOption?.dataset.isDpe === '1';
        const isDepoFortune = originOption?.dataset.isFortune === '1';
        const abaikanStatusKontainer = gudangTujuanOption?.dataset.isTemas === '1';

        const eligibleOptions = Array.from(pricelistSelect.options).filter(option => {
            if (!option.value) return false;
            return option.getAttribute('data-ukuran').replace(/ft/i, '').trim() === normalizedUkuran
                && option.getAttribute('data-status-service') === statusService
                && (statusService === 'service' || abaikanStatusKontainer || option.getAttribute('data-status-kontainer') === statusKontainer);
        });

        let hasSpecificRate = false;
        let isMatchingSpecificOption = () => false;

        if (isDepoKgs) {
            const hasKgsRate = eligibleOptions.some(option =>
                option.getAttribute('data-is-kgs') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value)
            );
            if (hasKgsRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-is-kgs') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value);
            }
        } else if (isDepoZona) {
            const hasZonaRate = eligibleOptions.some(option =>
                option.getAttribute('data-is-zona') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value)
            );
            if (hasZonaRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-is-zona') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value);
            }
        } else if (isDepoSpm) {
            const hasSpmRate = eligibleOptions.some(option =>
                option.getAttribute('data-is-spm') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value)
            );
            if (hasSpmRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-is-spm') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value);
            }
        } else if (isDepoDpe) {
            const hasDpeRate = eligibleOptions.some(option =>
                option.getAttribute('data-is-dpe') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value)
            );
            if (hasDpeRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-is-dpe') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value);
            }
        } else if (isDepoFortune) {
            const hasFortuneRate = eligibleOptions.some(option =>
                option.getAttribute('data-is-fortune') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value)
            );
            if (hasFortuneRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-is-fortune') === '1' || (originOption?.value && option.getAttribute('data-gudang-tujuan-id') === originOption.value);
            }
        }

        if (!hasSpecificRate && gudangTujuanId) {
            const hasDestinationRate = eligibleOptions.some(option =>
                option.getAttribute('data-gudang-tujuan-id') === gudangTujuanId
            );
            if (hasDestinationRate) {
                hasSpecificRate = true;
                isMatchingSpecificOption = (option) =>
                    option.getAttribute('data-gudang-tujuan-id') === gudangTujuanId;
            }
        }

        Array.from(pricelistSelect.options).forEach(option => {
            if (option.value === '') return;

            const destinationId = option.getAttribute('data-gudang-tujuan-id');
            const matchesDimensions = eligibleOptions.includes(option);
            const matchesDestination = hasSpecificRate
                ? isMatchingSpecificOption(option)
                : destinationId === '';
            const matches = matchesDimensions && matchesDestination;

            option.style.display = matches ? '' : 'none';
            option.disabled = !matches;
        });

        const selected = pricelistSelect.options[pricelistSelect.selectedIndex];
        if (!selected || selected.disabled || !selected.value) {
            const validOptions = Array.from(pricelistSelect.options).filter(o => o.value && !o.disabled && o.style.display !== 'none');
            if (validOptions.length === 1) {
                pricelistSelect.value = validOptions[0].value;
            } else {
                pricelistSelect.value = '';
            }
            updateNominalFromSelection();
        }
    }

    function updateStatusKontainerVisibility() {
        const isService = document.getElementById('modal_status_service').value === 'service';
        const statusKontainer = document.getElementById('modal_status_kontainer');
        document.getElementById('modal_status_kontainer_wrapper').classList.toggle('hidden', isService);
        statusKontainer.required = !isService;
        if (isService) statusKontainer.value = '';
        updatePricelistOptions();
        updateComboVisibility();
    }

    function updateComboVisibility() {
        const isTwentyFt = document.getElementById('display_ukuran').innerText === '20';
        const isService = document.getElementById('modal_status_service').value === 'service';
        const destinationOption = document.getElementById('gudang_tujuan_id').selectedOptions[0];
        const isTemasJkt = destinationOption?.dataset.isTemasJkt === '1';
        const originOption = document.getElementById('modal_gudang_id').selectedOptions[0];
        const isDepoZona = originOption?.dataset.isZona === '1';
        const isDepoKgs = originOption?.dataset.isKgs === '1';
        const isDepoDpe = originOption?.dataset.isDpe === '1';
        const isDepoFortune = originOption?.dataset.isFortune === '1';
        const isDepoSpm = originOption?.dataset.isSpm === '1';
        const isLongVehicleOrigin = isDepoZona || isDepoDpe || isDepoKgs;

        const isDestinationComboDepo = /zona|kgs/i.test(destinationOption?.textContent || '');
        const isServiceComboEligible = isTwentyFt
            && (isService || isDestinationComboDepo);
        const isCklsEligible = isTwentyFt && isTemasJkt;
        const isZonaEligible = isLongVehicleOrigin;

        const comboWrapper = document.getElementById('modal_combo_wrapper');
        const comboCheckbox = document.getElementById('modal_combo');
        const cklsWrapper = document.getElementById('modal_ckls_mobil_panjang_wrapper');
        const cklsCheckbox = document.getElementById('modal_ckls_mobil_panjang');
        const zonaWrapper = document.getElementById('modal_zona_mobil_panjang_wrapper');
        const zonaCheckbox = document.getElementById('modal_zona_mobil_panjang');
        const sekalianAntarWrapper = document.getElementById('modal_sekalian_antar_wrapper');
        const sekalianAntarCheckbox = document.getElementById('modal_sekalian_antar');
        const langsungAntarWrapper = document.getElementById('modal_langsung_antar_wrapper');
        const langsungAntarCheckbox = document.getElementById('modal_langsung_antar');

        comboWrapper.classList.toggle('hidden', !isServiceComboEligible);
        comboCheckbox.disabled = !isServiceComboEligible;
        if (!isServiceComboEligible) comboCheckbox.checked = false;

        cklsWrapper.classList.toggle('hidden', !isCklsEligible);
        cklsCheckbox.disabled = !isCklsEligible;
        if (!isCklsEligible) cklsCheckbox.checked = false;

        zonaWrapper.classList.toggle('hidden', !isZonaEligible);
        zonaCheckbox.disabled = !isZonaEligible;
        if (!isZonaEligible) zonaCheckbox.checked = false;

        sekalianAntarWrapper.classList.toggle('hidden', !isZonaEligible);
        sekalianAntarCheckbox.disabled = !isZonaEligible;
        if (!isZonaEligible) sekalianAntarCheckbox.checked = false;

        langsungAntarWrapper.classList.toggle('hidden', !(isDepoFortune || isDepoSpm));
        langsungAntarCheckbox.disabled = !(isDepoFortune || isDepoSpm);
        if (!(isDepoFortune || isDepoSpm)) langsungAntarCheckbox.checked = false;

        const sekDesc = document.getElementById('modal_sekalian_antar_desc');
        if (sekDesc) {
            sekDesc.textContent = isDepoDpe
                ? 'Jika dicentang, nominal OB menjadi Rp 75.000.'
                : 'Jika dicentang, nominal OB menjadi Rp 50.000.';
        }

        updateNominalFromSelection();
    }

    let suratJalanController;
    let suratJalanSearchTimer;

    function updateSuratJalanLink() {
        const option = document.getElementById('surat_jalan_id').selectedOptions[0];
        const link = document.getElementById('surat_jalan_link');
        link.classList.toggle('hidden', !option?.dataset.url);
        if (option?.dataset.url) {
            link.href = option.dataset.url;
        } else {
            link.removeAttribute('href');
        }
    }

    async function loadSuratJalans() {
        suratJalanController?.abort();
        const select = document.getElementById('surat_jalan_id');
        if (document.getElementById('surat_jalan_wrapper').classList.contains('hidden')) return;
        const controller = new AbortController();
        suratJalanController = controller;
        const status = document.getElementById('surat_jalan_status');
        status.textContent = 'Memuat surat jalan...';
        const selectedOption = select.value ? select.selectedOptions[0].cloneNode(true) : null;
        try {
            const response = await fetch('{{ route('ob-antar-gudang.surat-jalan') }}?' + new URLSearchParams({
                search: document.getElementById('surat_jalan_search').value.trim()
            }), { signal: controller.signal, headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('Gagal memuat surat jalan');
            const items = await response.json();
            if (controller.signal.aborted) return;
            select.replaceChildren(new Option('--Pilih Surat Jalan--', ''));
            items.forEach(item => {
                const option = new Option(item.label, item.id);
                option.dataset.url = item.url;
                select.add(option);
            });
            if (selectedOption) {
                if (!Array.from(select.options).some(option => option.value === selectedOption.value)) {
                    select.add(selectedOption);
                }
                select.value = selectedOption.value;
            }
            status.textContent = items.length ? 'Ketik nomor untuk mencari surat jalan lainnya.' : 'Surat jalan tidak ditemukan.';
            updateSuratJalanLink();
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Gagal memuat surat jalan. Ketik ulang nomor untuk mencoba lagi.';
        }
    }

    function updateSuratJalanVisibility() {
        const destination = document.getElementById('gudang_tujuan_id').selectedOptions[0];
        const isTemas = destination?.dataset.isTemas === '1' || destination?.dataset.isTemasJkt === '1';
        const wrapper = document.getElementById('surat_jalan_wrapper');
        const select = document.getElementById('surat_jalan_id');
        const search = document.getElementById('surat_jalan_search');
        wrapper.classList.toggle('hidden', !isTemas);
        select.disabled = !isTemas;
        search.disabled = !isTemas;
        clearTimeout(suratJalanSearchTimer);
        if (isTemas) {
            loadSuratJalans();
        } else {
            suratJalanController?.abort();
            select.replaceChildren(new Option('--Pilih Surat Jalan--', ''));
            search.value = '';
            document.getElementById('surat_jalan_status').textContent = '';
            updateSuratJalanLink();
        }
    }

    document.getElementById('surat_jalan_search').addEventListener('input', function() {
        suratJalanController?.abort();
        clearTimeout(suratJalanSearchTimer);
        suratJalanSearchTimer = setTimeout(loadSuratJalans, 300);
    });
    document.getElementById('surat_jalan_id').addEventListener('change', updateSuratJalanLink);
    document.getElementById('modal_status_service').addEventListener('change', updateStatusKontainerVisibility);
    document.getElementById('modal_status_kontainer').addEventListener('change', updatePricelistOptions);
    document.getElementById('gudang_tujuan_id').addEventListener('change', function() {
        updateSuratJalanVisibility();
        updatePricelistOptions();
        updateComboVisibility();
    });
    document.getElementById('modal_combo').addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('modal_ckls_mobil_panjang').checked = false;
            document.getElementById('modal_zona_mobil_panjang').checked = false;
            document.getElementById('modal_sekalian_antar').checked = false;
            document.getElementById('modal_langsung_antar').checked = false;
        }
        updateNominalFromSelection();
    });
    document.getElementById('modal_ckls_mobil_panjang').addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('modal_combo').checked = false;
            document.getElementById('modal_zona_mobil_panjang').checked = false;
            document.getElementById('modal_sekalian_antar').checked = false;
            document.getElementById('modal_langsung_antar').checked = false;
        }
        updateNominalFromSelection();
    });
    document.getElementById('modal_zona_mobil_panjang').addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('modal_combo').checked = false;
            document.getElementById('modal_ckls_mobil_panjang').checked = false;
            document.getElementById('modal_sekalian_antar').checked = false;
            document.getElementById('modal_langsung_antar').checked = false;
        }
        updateNominalFromSelection();
    });
    document.getElementById('modal_sekalian_antar').addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('modal_combo').checked = false;
            document.getElementById('modal_ckls_mobil_panjang').checked = false;
            document.getElementById('modal_zona_mobil_panjang').checked = false;
            document.getElementById('modal_langsung_antar').checked = false;
        }
        updateNominalFromSelection();
    });
    document.getElementById('modal_langsung_antar').addEventListener('change', function() {
        if (this.checked) {
            document.getElementById('modal_combo').checked = false;
            document.getElementById('modal_ckls_mobil_panjang').checked = false;
            document.getElementById('modal_zona_mobil_panjang').checked = false;
            document.getElementById('modal_sekalian_antar').checked = false;
        }
        updateNominalFromSelection();
    });

    function updateGudangAsalFromHistory() {
        const nomor = document.getElementById('modal_nomor_kontainer').value;
        const tanggal = document.getElementById('tanggal_ob').value;
        const gudangAsalSelect = document.getElementById('modal_gudang_id');

        if (!nomor || !tanggal) return;
        if (gudangAsalSelect.dataset.userModified === 'true') return;

        fetch('{{ route('ob-antar-gudang.gudang-asal') }}?' + new URLSearchParams({
            nomor_kontainer: nomor,
            tanggal_ob: tanggal
        }), { headers: { 'Accept': 'application/json' } })
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .then(data => {
                if (data.gudang_id && gudangAsalSelect.dataset.userModified !== 'true') {
                    gudangAsalSelect.value = String(data.gudang_id);
                    gudangAsalSelect.dispatchEvent(new Event('change'));
                }
            })
            .catch(() => {
                // Keep the current warehouse selection if history cannot be loaded.
            });
    }

    document.getElementById('tanggal_ob').addEventListener('change', updateGudangAsalFromHistory);

    // Semua gudang tetap bisa dipilih sebagai tujuan, termasuk gudang yang sama dengan asal.
    document.getElementById('modal_gudang_id').addEventListener('change', function(e) {
        if (e && e.isTrusted) {
            this.dataset.userModified = 'true';
        }
        const gudangTujuanSelect = document.getElementById('gudang_tujuan_id');

        Array.from(gudangTujuanSelect.options).forEach(option => {
            option.style.display = '';
            option.disabled = false;
        });

        updateComboVisibility();
        updatePricelistOptions();
    });

    // Update nominal input when selecting Harga OB
    document.getElementById('pricelist_id').addEventListener('change', function() {
        updateNominalFromSelection();
    });

    function updateNominalFromSelection() {
        const longVehicleActive = document.getElementById('modal_zona_mobil_panjang').checked;
        const comboActive = document.getElementById('modal_combo').checked || longVehicleActive;
        const destinationOption = document.getElementById('gudang_tujuan_id').selectedOptions[0];
        const isDestinationComboDepo = /zona|kgs/i.test(destinationOption?.textContent || '');
        const comboRate = isDestinationComboDepo ? 150000 : 37500;
        document.getElementById('paired_ob_total').textContent = (longVehicleActive || isDestinationComboDepo) ? 'Grand Total: Rp 300.000 (2 x Rp 150.000)' : 'Grand Total: Rp 75.000 (2 x Rp 37.500)';
        document.getElementById('nominal_ob_label').innerHTML = (comboActive ? 'Grand Total OB' : 'Nominal OB') + ' <span class="text-red-500">*</span>';
        const secondContainer = document.getElementById('combo_kontainer');
        document.getElementById('combo_second_wrapper').classList.toggle('hidden', !comboActive);
        secondContainer.disabled = !comboActive;
        secondContainer.required = comboActive;
        if (!comboActive) secondContainer.value = '';
        const comboSearch = document.getElementById('combo_kontainer_search');
        comboSearch.disabled = !comboActive;
        if (!comboActive) comboSearch.value = '';
        filterComboContainers();
        const isCustomRate = document.getElementById('modal_zona_mobil_panjang').checked
            || document.getElementById('modal_ckls_mobil_panjang').checked
            || document.getElementById('modal_sekalian_antar').checked
            || document.getElementById('modal_langsung_antar').checked;
        const pricelistSelect = document.getElementById('pricelist_id');
        const pricelistStar = document.getElementById('pricelist_required_star');
        const originOption = document.getElementById('modal_gudang_id').selectedOptions[0];
        const isKgsOrigin = originOption?.dataset.isKgs === '1';
        const statusService = document.getElementById('modal_status_service').value;
        const statusKontainer = document.getElementById('modal_status_kontainer').value;
        const kgsLongRates = Array.from(pricelistSelect.options).filter(option =>
            option.dataset.isKgs === '1' && option.dataset.ukuran === '40'
            && option.dataset.statusService === statusService
            && option.dataset.statusKontainer === (statusService === 'service' ? '' : statusKontainer)
        );
        const kgsLongRate = kgsLongRates.length === 1 ? kgsLongRates[0].dataset.biaya : null;
        document.getElementById('long_vehicle_rate_hint').textContent = isKgsOrigin
            ? 'Tarif total mengikuti pricelist 40 ft Depo KGS. Pilih satu kontainer 20 ft tambahan.'
            : 'Tarif Rp 150.000 per kontainer. Pilih satu kontainer 20 ft tambahan; Grand Total Rp 300.000.';
        if (longVehicleActive && isKgsOrigin) {
            document.getElementById('paired_ob_total').textContent = kgsLongRate !== null
                ? 'Grand Total: Rp ' + new Intl.NumberFormat('id-ID').format(Number(kgsLongRate)) + ' (pricelist 40 ft KGS)'
                : 'Pricelist 40 ft Depo KGS untuk status ini belum tersedia.';
        }

        pricelistSelect.required = !isCustomRate;
        if (pricelistStar) {
            pricelistStar.classList.toggle('hidden', isCustomRate);
        }

        if (document.getElementById('modal_langsung_antar').checked) {
            document.getElementById('nominal').value = '150000';
            return;
        }

        if (document.getElementById('modal_zona_mobil_panjang').checked) {
            document.getElementById('nominal').value = isKgsOrigin ? (kgsLongRate ?? '') : '300000';
            return;
        }

        if (document.getElementById('modal_sekalian_antar').checked) {
            const originOption = document.getElementById('modal_gudang_id').selectedOptions[0];
            const isDepoDpe = originOption?.dataset.isDpe === '1';
            document.getElementById('nominal').value = isDepoDpe ? '75000' : '50000';
            return;
        }

        if (document.getElementById('modal_ckls_mobil_panjang').checked) {
            document.getElementById('nominal').value = '250000';
            return;
        }

        if (document.getElementById('modal_combo').checked) {
            document.getElementById('nominal').value = String(comboRate * 2);
            return;
        }

        const selectedOption = pricelistSelect.options[pricelistSelect.selectedIndex];
        if (selectedOption && selectedOption.value) {
            const biaya = selectedOption.getAttribute('data-biaya');
            document.getElementById('nominal').value = biaya;
        } else {
            document.getElementById('nominal').value = '';
        }
    }

    function filterComboContainers() {
        const select = document.getElementById('combo_kontainer');
        const search = document.getElementById('combo_kontainer_search').value.trim().toUpperCase();
        const primary = document.getElementById('modal_nomor_kontainer').value.trim().toUpperCase();
        let matches = 0;
        Array.from(select.options).forEach(option => {
            if (!option.value) return;
            const number = (option.dataset.number || '').trim().toUpperCase();
            const available = number !== primary && number.includes(search);
            option.hidden = !available;
            option.disabled = !available;
            if (available) matches++;
            if (!available && option.selected) select.value = '';
        });
        document.getElementById('combo_search_empty').classList.toggle('hidden', matches > 0);
    }
    document.getElementById('combo_kontainer_search').addEventListener('input', filterComboContainers);

    function updateObVehicle() {
        const driver = document.getElementById('nama_supir');
        const vehicles = JSON.parse(driver.selectedOptions[0]?.dataset.vehicles || '[]');
        vehicles.sort((a, b) => Number(b.id) - Number(a.id));
        const vehicle = vehicles.find(item => item.nomor_polisi?.trim()) || vehicles[0];
        document.getElementById('ob_mobil_id').value = vehicle?.id || '';
        const plate = vehicle?.nomor_polisi || driver.selectedOptions[0]?.dataset.plat || '';
        document.getElementById('ob_nomor_polisi').value = plate;
        document.getElementById('ob_plate_note').textContent = driver.value && !plate ? 'Plat belum terdaftar untuk supir ini.' : '';

    }
    document.getElementById('nama_supir').addEventListener('change', updateObVehicle);

    function closeTagihanModal() {
        const modal = document.getElementById('tagihanModal');
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto'; // Re-enable scrolling
    }

    // Close modal on escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeTagihanModal();
        }
    });
</script>
@endcan
