@extends('layouts.app')

@section('title', 'Stock Ban')
@section('page_title', 'Stock Ban')

@push('styles')
<style>
.stock-ban-responsive-table th,
.stock-ban-responsive-table td {
    padding-left: .45rem !important;
    padding-right: .45rem !important;
    white-space: normal !important;
    overflow-wrap: anywhere;
    font-size: .7rem;
}
.stock-ban-responsive-table th {
    line-height: 1.25;
}
.stock-ban-responsive-table th:last-child,
.stock-ban-responsive-table td:last-child {
    width: 150px;
}
.stock-ban-responsive-table td:last-child > div {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-start;
    align-items: center;
    gap: .5rem;
}
.stock-ban-responsive-table td:last-child form {
    display: inline-flex;
    margin: 0;
}
    .tab-btn {
        padding: 0.75rem 1rem;
        font-weight: 500;
        font-size: 0.875rem;
        cursor: pointer;
        border-bottom: 2px solid transparent;
        color: #6b7280;
    }
    .tab-btn:hover {
        color: #1f2937;
        border-color: #d1d5db;
    }
    .tab-btn.active {
        color: #2563eb;
        border-color: #2563eb;
    }
    .tab-content {
        display: none;
    }
    .tab-content.active {
        display: block;
    }

    /* Refined Custom Dropdown & Form Styles */
    .dropdown-menu-custom {
        display: none;
        position: fixed;
        background-color: white;
        border: 1px solid #e5e7eb;
        border-radius: 0.75rem;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        z-index: 999999;
        max-height: 300px;
        overflow-y: auto;
        min-width: 250px;
        border: 1px solid #3b82f633;
    }
    .dropdown-search-container {
        position: sticky;
        top: 0;
        background-color: #f9fafb;
        padding: 0.75rem;
        border-bottom: 1px solid #e5e7eb;
        z-index: 10;
    }
    .dropdown-item {
        padding: 0.75rem 1rem;
        cursor: pointer;
        color: #4b5563;
        font-size: 0.875rem;
        transition: all 0.2s;
        border-bottom: 1px solid #f3f4f6;
    }
    .dropdown-item:last-child {
        border-bottom: none;
    }
    .dropdown-item:hover {
        background-color: #eff6ff;
        color: #2563eb;
        padding-left: 1.25rem;
    }
    .dropdown-item.selected {
        background-color: #dbeafe;
        color: #1d4ed8;
        font-weight: 600;
    }

    /* Premium Input Styling */
    .form-input-premium {
        width: 100%;
        background-color: #f9fafb;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        padding: 0.625rem 1rem;
        color: #111827;
        font-size: 0.875rem;
        transition: all 0.2s;
    }
    .form-input-premium:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        outline: none;
    }
    .form-label-premium {
        display: block;
        margin-bottom: 0.375rem;
        font-size: 0.875rem;
        font-weight: 600;
        color: #374151;
    }
    .btn-dropdown-premium {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
        background-color: #f9fafb;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        padding: 0.625rem 1rem;
        color: #111827;
        font-size: 0.875rem;
        transition: all 0.2s;
        cursor: pointer;
    }
    .btn-dropdown-premium:hover {
        border-color: #9ca3af;
    }
    .btn-dropdown-premium:focus {
        background-color: #ffffff;
        border-color: #3b82f6;
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        outline: none;
    }


</style>
@endpush

@section('content')
<div class="container mx-auto px-4 py-6">
    <!-- Flash Messages -->
    @if(session('success'))
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline">{{ session('success') }}</span>
    </div>
    @endif
    
    @if(session('error'))
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 px-4 py-3 rounded shadow-sm mb-4" role="alert">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <span class="font-bold">Terjadi Kesalahan: </span>
            <span class="ml-1">{{ session('error') }}</span>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="bg-orange-100 border-l-4 border-orange-500 text-orange-700 px-4 py-3 rounded shadow-sm mb-4" role="alert">
        <div class="flex items-center mb-1">
            <i class="fas fa-exclamation-triangle mr-2"></i>
            <span class="font-bold">Mohon periksa kembali inputan Anda:</span>
        </div>
        <ul class="list-disc list-inside text-sm ml-4">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
           <div class="flex space-x-1 border-b border-gray-200" id="tabs-container">
               <button class="tab-btn active" data-target="tab-ban-luar">Ban Luar</button>
               <button class="tab-btn" data-target="tab-ban-luar-batam">Ban Luar Batam</button>
               <button class="tab-btn" data-target="tab-barang-lainnya">Barang Lainnya</button>
           </div>
        </div>
        
        <div class="flex gap-2 items-center w-full md:w-auto">
            <a href="{{ route('rekap-pemakaian-ban.index', ['start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->toDateString()]) }}"
               class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition flex items-center gap-2 whitespace-nowrap">
                <i class="fas fa-history"></i> Riwayat Pemakaian Ban
            </a>
            <button type="button" onclick="document.getElementById('lihat-pemakaian-ban-dialog').showModal()"
                    class="px-4 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700 transition flex items-center gap-2 whitespace-nowrap">
                <i class="fas fa-list" aria-hidden="true"></i> Lihat Pemakaian Ban
            </button>
            <dialog id="lihat-pemakaian-ban-dialog" class="rounded-xl p-6 w-full max-w-lg shadow-xl backdrop:bg-black/50">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-lg font-semibold">Lihat Pemakaian Ban</h2>
                    <button type="button" onclick="this.closest('dialog').close()" aria-label="Tutup" class="px-3 py-2 text-gray-600">&times;</button>
                </div>
                <form method="GET" action="{{ route('rekap-pemakaian-ban.index') }}" class="space-y-4">
                    <div>
                        <label for="pemakaian-unit" class="form-label-premium">Aktiva / Kendaraan</label>
                        <select name="unit" id="pemakaian-unit" required class="form-input-premium">
                            <option value="">-- Pilih Aktiva --</option>
                            @foreach($mobils as $mobil)
                                <option value="{{ $mobil->id }}">{{ $mobil->nomor_polisi ?: $mobil->no_kir }}{{ $mobil->nama ? ' - ' . $mobil->nama : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pemakaian-start" class="form-label-premium">Dari Tanggal</label>
                        <input type="date" id="pemakaian-start" name="start_date" required value="{{ now()->startOfMonth()->toDateString() }}" class="form-input-premium"
                               onchange="document.getElementById('pemakaian-end').min = this.value">
                    </div>
                    <div>
                        <label for="pemakaian-end" class="form-label-premium">Sampai Tanggal</label>
                        <input type="date" id="pemakaian-end" name="end_date" required value="{{ now()->toDateString() }}" min="{{ now()->startOfMonth()->toDateString() }}" class="form-input-premium">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" onclick="this.closest('dialog').close()" class="px-4 py-2 border rounded-lg">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700">Tampilkan Pemakaian</button>
                    </div>
                </form>
            </dialog>
            <!-- Search Box -->
            <div class="relative flex-1 md:flex-initial md:w-80">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" 
                       id="search-input" 
                       class="block w-full pl-10 pr-10 py-2 border border-gray-300 rounded-lg leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm transition"
                       placeholder="Cari nomor seri, merk, ukuran, lokasi...">
                <button type="button" 
                        id="clear-search" 
                        class="absolute inset-y-0 right-0 pr-3 flex items-center hidden">
                    <i class="fas fa-times text-gray-400 hover:text-gray-600 cursor-pointer"></i>
                </button>
            </div>
            
            <!-- Button Print -->
            <button type="button" 
                    onclick="printTable()"
                    class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2 whitespace-nowrap">
                <i class="fas fa-print"></i> Print
            </button>

            <!-- Button Export Opname -->
            <button type="button" 
                    onclick="openExportOpnameModal()"
                    class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition flex items-center gap-2 whitespace-nowrap">
                <i class="fas fa-file-excel"></i> Export Opname
            </button>

            <!-- Button Input Harian -->
            <a href="{{ route('stock-ban.input-harian') }}" 
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition flex items-center gap-2 whitespace-nowrap">
                <i class="fas fa-calendar-day"></i> Input Harian
            </a>

            <!-- Dropdown Tambah Stock -->
            <div class="relative inline-block text-left" id="add-stock-container">
                <button type="button" 
                        id="add-stock-dropdown-btn"
                        class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2 whitespace-nowrap">
                    <i class="fas fa-plus"></i> Tambah Stock
                    <i class="fas fa-chevron-down text-xs ml-1"></i>
                </button>
                
                <div id="add-stock-dropdown-menu" 
                     class="hidden absolute right-0 mt-2 w-56 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 focus:outline-none z-[100]">
                    <div class="py-1" role="none">
                        <a href="{{ route('stock-ban.create') }}" class="text-gray-700 block px-4 py-2 text-sm hover:bg-blue-50 hover:text-blue-700 flex items-center gap-2">
                             <i class="fas fa-circle text-[8px] text-blue-500"></i> Ban Luar Jakarta
                        </a>
                        <a href="{{ route('stock-ban-luar-batam.create') }}" class="text-gray-700 block px-4 py-2 text-sm hover:bg-blue-50 hover:text-blue-700 flex items-center gap-2 border-t border-gray-100">
                             <i class="fas fa-circle text-[8px] text-orange-500"></i> Ban Luar Batam
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
        <!-- Tab: Ban Luar -->
        <div id="tab-ban-luar" class="tab-content active p-4">
            <!-- Rekap Statistik Ban Luar -->
            <div class="mb-6">
                <div class="flex flex-col md:flex-row justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-chart-bar text-blue-600"></i>
                        Rekap Ban Luar
                    </h3>
                    <div class="flex bg-gray-100 p-1 rounded-lg mt-2 md:mt-0">
                        <button type="button" onclick="toggleCardView('status')" id="btn-view-status" class="px-4 py-1.5 text-sm font-medium rounded-md bg-white text-gray-800 shadow-sm transition-all focus:outline-none">Status Ban</button>
                        <button type="button" onclick="toggleCardView('unit')" id="btn-view-unit" class="px-4 py-1.5 text-sm font-medium rounded-md text-gray-500 hover:text-gray-700 transition-all focus:outline-none">Per Unit (Kendaraan)</button>
                    </div>
                </div>

                @php
                    $banPerMobil = [];
                    $banPerBuntut = [];
                    $banPerAlatBerat = [];
                    
                    foreach($stockBanMobils->where('status', 'Terpakai') as $ban) {
                        if ($ban->alat_berat_id && $ban->alatBerat) {
                            $name = $ban->alatBerat->nama;
                            if(!isset($banPerAlatBerat[$name])) $banPerAlatBerat[$name] = 0;
                            $banPerAlatBerat[$name]++;
                        } elseif ($ban->mobil_id && $ban->mobil) {
                            $jenis = strtoupper($ban->mobil->jenis ?? '');
                            $name = $ban->mobil->nomor_polisi ?? '';
                            if (empty($name)) $name = $ban->mobil->no_kir ?? '';
                            if (empty($name)) $name = $ban->mobil->kode_no ?? 'Unknown';
                            if (strpos($jenis, 'BUNTUT') !== false) {
                                if(!isset($banPerBuntut[$name])) $banPerBuntut[$name] = 0;
                                $banPerBuntut[$name]++;
                            } else {
                                if(!isset($banPerMobil[$name])) $banPerMobil[$name] = 0;
                                $banPerMobil[$name]++;
                            }
                        }
                    }
                    ksort($banPerMobil);
                    ksort($banPerBuntut);
                    ksort($banPerAlatBerat);
                @endphp

                <!-- View: By Unit (Kendaraan) -->
                <div id="cards-unit" class="hidden">
                    <!-- Section Mobil -->
                    @if(count($banPerMobil) > 0)
                    <h4 class="font-semibold text-gray-700 mt-2 mb-3"><i class="fas fa-truck text-indigo-500 mr-2"></i>Mobil / Truk</h4>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
                        @foreach($banPerMobil as $name => $count)
                        <div class="bg-indigo-50 border border-indigo-100 rounded-lg p-3 shadow-sm hover:shadow-md transition text-center cursor-pointer" onclick="filterByUnit('{{ $name }}')">
                            <div class="font-bold text-indigo-900 text-sm mb-1">{{ $name }}</div>
                            <div class="text-xs font-medium text-indigo-600 bg-indigo-100 rounded-full px-2 py-0.5 inline-block">{{ $count }} Ban</div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- Section Buntut -->
                    @if(count($banPerBuntut) > 0)
                    <h4 class="font-semibold text-gray-700 mb-3"><i class="fas fa-trailer text-orange-500 mr-2"></i>Buntut / Trailer</h4>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
                        @foreach($banPerBuntut as $name => $count)
                        <div class="bg-orange-50 border border-orange-100 rounded-lg p-3 shadow-sm hover:shadow-md transition text-center cursor-pointer" onclick="filterByUnit('{{ $name }}')">
                            <div class="font-bold text-orange-900 text-sm mb-1">{{ $name }}</div>
                            <div class="text-xs font-medium text-orange-600 bg-orange-100 rounded-full px-2 py-0.5 inline-block">{{ $count }} Ban</div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    <!-- Section Alat Berat -->
                    @if(count($banPerAlatBerat) > 0)
                    <h4 class="font-semibold text-gray-700 mb-3"><i class="fas fa-tractor text-amber-500 mr-2"></i>Alat Berat</h4>
                    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
                        @foreach($banPerAlatBerat as $name => $count)
                        <div class="bg-amber-50 border border-amber-100 rounded-lg p-3 shadow-sm hover:shadow-md transition text-center cursor-pointer" onclick="filterByUnit('{{ $name }}')">
                            <div class="font-bold text-amber-900 text-sm mb-1">{{ $name }}</div>
                            <div class="text-xs font-medium text-amber-600 bg-amber-100 rounded-full px-2 py-0.5 inline-block">{{ $count }} Ban</div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>

                <!-- View: By Status -->
                <div id="cards-status" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <!-- Total Ban -->
                    <div id="card-total" onclick="setCardFilter('total', false)" class="cursor-pointer bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter active-filter ring-2 ring-blue-400">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-blue-600 uppercase">Total Ban</span>
                            <i class="fas fa-circle-notch text-blue-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-blue-900">{{ $stockBanMobils->count() }}</div>
                        <p class="text-xs text-blue-600 mt-1">Unit</p>
                    </div>
                    
                    <!-- Ban Luar Valmet -->
                    <div id="card-valmet" onclick="setCardFilter('valmet', false)" class="cursor-pointer bg-gradient-to-br from-slate-50 to-slate-100 border border-slate-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-slate-600 uppercase">Ban Luar Valmet</span>
                            <i class="fas fa-tractor text-slate-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-slate-900">{{ $stockBanValmets->count() }}</div>
                        <p class="text-xs text-slate-600 mt-1">Unit Valmet</p>
                    </div>

                    <!-- Ban Stok -->
                    @php
                        $banStok = $stockBanMobils->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-stok" onclick="setCardFilter('stok', false)" class="cursor-pointer bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-green-600 uppercase">Stok</span>
                            <i class="fas fa-box text-green-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-green-900">{{ $banStok }}</div>
                        <p class="text-xs text-green-600 mt-1">Tersedia</p>
                    </div>
                    
                    <!-- Ban Terpakai -->
                    @php
                        $banTerpakai = $stockBanMobils->where('status', 'Terpakai')->count();
                    @endphp
                    <div id="card-terpakai" onclick="setCardFilter('terpakai', false)" class="cursor-pointer bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-purple-600 uppercase">Terpakai</span>
                            <i class="fas fa-check-circle text-purple-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-purple-900">{{ $banTerpakai }}</div>
                        <p class="text-xs text-purple-600 mt-1">Terpasang</p>
                    </div>
                    
                    <!-- Ban Sedang Dimasak -->
                    @php
                        $banSedangDimasak = $stockBanMobils->where('status', 'Sedang Dimasak')->count();
                    @endphp
                    <div id="card-sedang-dimasak" onclick="setCardFilter('sedang-dimasak', false)" class="cursor-pointer bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-orange-600 uppercase">Sedang Dimasak</span>
                            <i class="fas fa-fire text-orange-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-orange-900">{{ $banSedangDimasak }}</div>
                        <p class="text-xs text-orange-600 mt-1">Proses</p>
                    </div>

                    <!-- Ban Dikirim Ke Batam -->
                    @php
                        $banDikirim = $stockBanMobils->where('status', 'Dikirim Ke Batam')->count();
                    @endphp
                    <div id="card-dikirim" onclick="setCardFilter('dikirim', false)" class="cursor-pointer bg-gradient-to-br from-cyan-50 to-cyan-100 border border-cyan-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-cyan-600 uppercase">Dikirim Batam</span>
                            <i class="fas fa-ship text-cyan-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-cyan-900">{{ $banDikirim }}</div>
                        <p class="text-xs text-cyan-600 mt-1">Transit</p>
                    </div>

                    <!-- Ban Dikirim Ke Tanjung Pinang -->
                    @php
                        $banDikirimTP = $stockBanMobils->where('status', 'Dikirim Ke Tanjung Pinang')->count();
                    @endphp
                    <div id="card-dikirim-tp" onclick="setCardFilter('dikirim-tp', false)" class="cursor-pointer bg-gradient-to-br from-teal-50 to-teal-100 border border-teal-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-teal-600 uppercase">Dikirim TP</span>
                            <i class="fas fa-paper-plane text-teal-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-teal-900">{{ $banDikirimTP }}</div>
                        <p class="text-xs text-teal-600 mt-1">Transit</p>
                    </div>
                    
                    <!-- Ban Asli -->
                    @php
                        $banAsli = $stockBanMobils->where('kondisi', 'asli')->count();
                    @endphp
                    <div id="card-asli" onclick="setCardFilter('asli', false)" class="cursor-pointer bg-gradient-to-br from-emerald-50 to-emerald-100 border border-emerald-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-emerald-600 uppercase">Asli</span>
                            <i class="fas fa-star text-emerald-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-emerald-900">{{ $banAsli }}</div>
                        <p class="text-xs text-emerald-600 mt-1">Original</p>
                    </div>
                    
                    <!-- Ban Kanisir -->
                    @php
                        $banKanisir = $stockBanMobils->where('kondisi', 'kanisir')->where('status', 'Stok')
                            ->filter(fn ($ban) => stripos($ban->lokasi ?? '', 'Ruko 10') !== false)->count();
                    @endphp
                    <div id="card-kanisir" onclick="setCardFilter('kanisir', false)" class="cursor-pointer bg-gradient-to-br from-yellow-50 to-yellow-100 border border-yellow-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-yellow-600 uppercase">Kanisir</span>
                            <i class="fas fa-recycle text-yellow-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-yellow-900">{{ $banKanisir }}</div>
                        <p class="text-xs text-yellow-600 mt-1">Remelted</p>
                    </div>
                    
                    <!-- Ban Afkir -->
                    @php
                        $banAfkir = $stockBanMobils->where('kondisi', 'afkir')->whereIn('status', ['Stok', 'Rusak'])->count();
                    @endphp
                    <div id="card-afkir" onclick="setCardFilter('afkir', false)" class="cursor-pointer bg-gradient-to-br from-red-50 to-red-100 border border-red-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-red-600 uppercase">Afkir</span>
                            <i class="fas fa-times-circle text-red-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-red-900">{{ $banAfkir }}</div>
                        <p class="text-xs text-red-600 mt-1">Rusak</p>
                    </div>

                    <!-- Ban Dikembalikan -->
                    @php
                        $banDikembalikan = $stockBanMobils->where('status', 'Dikembalikan')->count();
                    @endphp
                    <div id="card-dikembalikan" onclick="setCardFilter('dikembalikan', false)" class="cursor-pointer bg-gradient-to-br from-rose-50 to-rose-100 border border-rose-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-rose-600 uppercase">Dikembalikan</span>
                            <i class="fas fa-undo-alt text-rose-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-rose-900">{{ $banDikembalikan }}</div>
                        <p class="text-xs text-rose-600 mt-1">Ke Toko</p>
                    </div>

                    <!-- Garasi Pluit -->
                    @php
                        $garasiPluit = $stockBanMobils->filter(function($ban) {
                            return stripos($ban->lokasi, 'Garasi Pluit') !== false && $ban->status === 'Stok';
                        })->count();
                    @endphp
                    <div id="card-garasi-pluit" onclick="setCardFilter('garasi-pluit', false)" class="cursor-pointer bg-gradient-to-br from-indigo-50 to-indigo-100 border border-indigo-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-indigo-600 uppercase">Garasi Pluit</span>
                            <i class="fas fa-warehouse text-indigo-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-indigo-900">{{ $garasiPluit }}</div>
                        <p class="text-xs text-indigo-600 mt-1">Lokasi</p>
                    </div>

                    <!-- Ruko 10 -->
                    @php
                        $ruko10 = $stockBanMobils->filter(function($ban) {
                            return stripos($ban->lokasi, 'Ruko 10') !== false && $ban->status === 'Stok';
                        })->count();
                    @endphp
                    <div id="card-ruko-10" onclick="setCardFilter('ruko-10', false)" class="cursor-pointer bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-orange-600 uppercase">Ruko 10</span>
                            <i class="fas fa-building text-orange-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-orange-900">{{ $ruko10 }}</div>
                        <p class="text-xs text-orange-600 mt-1">Lokasi</p>
                    </div>

                    <!-- Ban Asli Stok -->
                    @php
                        $banAsliStok = $stockBanMobils->where('kondisi', 'asli')->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-asli-stok" onclick="setCardFilter('asli-stok', false)" class="cursor-pointer bg-gradient-to-br from-teal-50 to-teal-100 border border-teal-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-teal-600 uppercase">Asli Stok</span>
                            <i class="fas fa-check-double text-teal-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-teal-900">{{ $banAsliStok }}</div>
                        <p class="text-xs text-teal-600 mt-1">Siap Pakai</p>
                    </div>

                    <!-- Ban Dijual -->
                    @php
                        $banDijual = $stockBanMobils->where('status', 'Dijual')->count();
                    @endphp
                    <div id="card-dijual" onclick="setCardFilter('dijual', false)" class="cursor-pointer bg-gradient-to-br from-amber-50 to-amber-100 border border-amber-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-amber-600 uppercase">Ban Terjual</span>
                            <i class="fas fa-shopping-cart text-amber-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-amber-900">{{ $banDijual }}</div>
                        <p class="text-xs text-amber-600 mt-1">Laku</p>
                    </div>

                    @php
                        $rusakStok = $stockBanMobils->where('kondisi', 'rusak')->whereIn('status', ['Stok', 'Rusak'])->count();
                    @endphp
                    <div id="card-rusak-stok" onclick="setCardFilter('rusak-stok', false)" class="cursor-pointer bg-gradient-to-br from-red-50 to-red-100 border border-red-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-red-600 uppercase">Rusak Belum Terjual</span>
                            <i class="fas fa-trash-alt text-red-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-red-900">{{ $rusakStok }}</div>
                        <p class="text-xs text-red-600 mt-1">Ready</p>
                    </div>


                    <!-- Ban Hilang -->
                    @php
                        $banHilang = $stockBanMobils->where('status', 'Hilang')->count();
                    @endphp
                    <div id="card-hilang" onclick="setCardFilter('hilang', false)" class="cursor-pointer bg-gradient-to-br from-gray-50 to-gray-200 border border-gray-300 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-gray-600 uppercase">Ban Hilang</span>
                            <i class="fas fa-question-circle text-gray-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">{{ $banHilang }}</div>
                        <p class="text-xs text-gray-600 mt-1">Hilang</p>
                    </div>
                </div>
            </div>



                <div class="mb-4 flex justify-end hidden" id="bulk-action-container">
                     <button type="button" class="px-4 py-2 bg-orange-600 text-white font-semibold rounded-lg hover:bg-orange-700 shadow-md transition flex items-center" onclick="openKanisirModal(event)">
                        <i class="fas fa-fire mr-2"></i> Masak Kanisir (Bulk)
                     </button>
                </div>
                
                <div class="hidden md:block overflow-x-hidden">
                    <table class="w-full table-fixed divide-y divide-gray-200 stock-ban-responsive-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <input type="checkbox" id="check-all-ban-luar" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Seri / Kode</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Faktur</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Merk & Ukuran</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kondisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit / Tujuan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-blue-600">Tgl Digunakan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-blue-600">Nomor Bukti Pakai</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Penerima</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi / Posisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Masuk</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Kembali ke Gudang</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Masak</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($stockBans as $ban)
                            <tr class="hover:bg-gray-50" data-valmet="{{ $stockBanValmets->contains('id', $ban->id) ? '1' : '0' }}">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($ban->status == 'Stok' && $ban->kondisi != 'afkir')
                                    <input type="checkbox" name="ids[]" value="{{ $ban->id }}" 
                                        data-type="{{ ucfirst($ban->kondisi) }}" 
                                        data-ukuran="{{ $ban->ukuran }}"
                                        data-status-luar="{{ $ban->status_ban_luar }}"
                                        data-harga="{{ number_format($ban->harga_beli, 0, ',', '.') }}"
                                        class="check-item rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 row-number">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $ban->nomor_seri ?? '-' }}
                                    @if($ban->namaStockBan)
                                    <div class="text-xs text-gray-500">{{ $ban->namaStockBan->nama }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $ban->nomor_faktur ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="font-medium text-gray-800">{{ $ban->merk ?? $ban->merkBan->nama ?? '-' }}</div>
                                    <div class="text-xs">{{ $ban->ukuran ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $ban->kondisi == 'asli' ? 'bg-green-100 text-green-800' : 
                                           ($ban->kondisi == 'kanisir' ? 'bg-yellow-100 text-yellow-800' : 
                                           ($ban->kondisi == 'afkir' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                                        {{ ucfirst($ban->kondisi) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $ban->status == 'Stok' ? 'bg-blue-100 text-blue-800' : 
                                           ($ban->status == 'Terpakai' ? 'bg-purple-100 text-purple-800' : 
                                           ($ban->status == 'Sedang Dimasak' ? 'bg-orange-100 text-orange-800' : 
                                           (($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') ? 'bg-cyan-100 text-cyan-800' : 
                                           ($ban->status == 'Dikembalikan' ? 'bg-red-100 text-red-800' : 
                                           ($ban->status == 'Dijual' ? 'bg-amber-100 text-amber-800' : ($ban->status == 'Hilang' ? 'bg-red-200 text-red-900 border border-red-300' : 'bg-gray-100 text-gray-800')))))) }}">
                                        {{ $ban->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($ban->mobil)
                                        @php
                                            $displayPlat = $ban->mobil->nomor_polisi;
                                            // Fallback to no_kir for Buntut if plate is empty
                                            if (empty($displayPlat) && $ban->mobil->jenis && stripos($ban->mobil->jenis, 'buntut') !== false) {
                                                $displayPlat = $ban->mobil->no_kir ?? '-';
                                            }
                                        @endphp
                                        <span class="text-blue-600 font-medium">
                                            <i class="fas fa-truck mr-1"></i> {{ $displayPlat }}
                                        </span>
                                        @if($ban->mobil->jenis && stripos($ban->mobil->jenis, 'buntut') !== false)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-map-marker-alt mr-1"></i> {{ $ban->mobil->lokasi ?? '-' }}
                                            </div>
                                        @endif
                                    @elseif($ban->alatBerat)
                                        <span class="text-orange-600 font-medium">
                                            <i class="fas fa-tractor mr-1"></i> {{ $ban->alatBerat->nama }}
                                        </span>
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $ban->alatBerat->jenis }} {{ $ban->alatBerat->warna ? '- '.$ban->alatBerat->warna : '' }}
                                        </div>
                                    @elseif(($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') && $ban->kapal)
                                        <span class="text-cyan-600 font-medium">
                                            <i class="fas fa-ship mr-1"></i> {{ $ban->kapal->nama_kapal }}
                                        </span>
                                        @if($ban->tanggal_kirim)
                                            <div class="text-[10px] text-gray-500 mt-1">
                                                Tgl: {{ $ban->tanggal_kirim->format('d-m-Y') }}
                                                @if($ban->nomor_kirim)
                                                    <br>NK: {{ $ban->nomor_kirim }}
                                                @endif
                                            </div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold text-blue-600">
                                    {{ $ban->tanggal_digunakan ? $ban->tanggal_digunakan->format('d-m-Y') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold text-blue-600">
                                    {{ $ban->nomor_bukti_pakai ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->status === 'Stok' ? '-' : ($ban->penerima->nama_lengkap ?? $ban->penerima_manual ?? '-') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->lokasi ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ date('d-m-Y', strtotime($ban->tanggal_masuk)) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->tanggal_kembali?->format('d-m-Y') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="flex flex-col">
                                        <span class="px-2 inline-flex text-[10px] leading-4 font-semibold rounded-full w-fit
                                            {{ $ban->status_masak == 'sudah' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ ucfirst($ban->status_masak) }}
                                        </span>
                                        @if($ban->jumlah_masak > 0)
                                            <span class="text-[10px] text-gray-400 mt-1">{{ $ban->jumlah_masak }}x masak</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        @if($ban->status == 'Stok' || $ban->status == 'Rusak')
                                            <button type="button" 
                                                class="btn-jual-modal text-amber-600 hover:text-amber-900" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                title="Jual Ban">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        @endif
                                        @if($ban->status == 'Stok')
                                            <button type="button" 
                                                class="btn-usage-modal text-green-600 hover:text-green-900" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                title="Gunakan / Pasang">
                                                <i class="fas fa-wrench"></i>
                                            </button>

                                            
                                             @if($ban->kondisi != 'kanisir' && $ban->kondisi != 'afkir')
                                             <form action="{{ route('stock-ban.masak', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin masak ban ini jadi kanisir?')">
                                                 @csrf
                                                 @method('PUT')
                                                 <button type="submit" class="text-orange-600 hover:text-orange-900" title="Masak Kanisir">
                                                     <i class="fas fa-fire"></i>
                                                 </button>
                                             </form>
                                             @endif

                                             @if($ban->kondisi != 'afkir')
                                             <button type="button" 
                                                 class="btn-kirim-modal text-blue-500 hover:text-blue-700" 
                                                 data-id="{{ $ban->id }}" 
                                                 data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                 data-destination="Batam"
                                                 title="Kirim Ke Batam">
                                                 <i class="fas fa-truck-loading"></i>
                                             </button>

                                             <button type="button" 
                                                 class="btn-kirim-tp-modal text-teal-500 hover:text-teal-700" 
                                                 data-id="{{ $ban->id }}" 
                                                 data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                 data-destination="Tanjung Pinang"
                                                 title="Kirim Ke Tanjung Pinang">
                                                 <i class="fas fa-paper-plane"></i>
                                             </button>

                                             <button type="button" 
                                                 class="btn-return-shop-modal text-red-500 hover:text-red-700" 
                                                 data-id="{{ $ban->id }}" 
                                                 data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                 title="Kembalikan ke Toko">
                                                 <i class="fas fa-undo-alt"></i>
                                             </button>
                                             @endif
                                         @elseif($ban->status == 'Terpakai')
                                            <button type="button" 
                                                class="btn-return-modal text-indigo-600 hover:text-indigo-900"
                                                data-id="{{ $ban->id }}"
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                data-mobil="{{ $ban->mobil ? $ban->mobil->nomor_polisi : '-' }}"
                                                title="Kembalikan ke Gudang">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        @elseif($ban->status == 'Sedang Dimasak')
                                            <div class="flex items-center gap-3 justify-end">
                                                <button type="button" 
                                                    class="btn-return-masak-modal text-teal-600 hover:text-teal-900"
                                                    data-id="{{ $ban->id }}"
                                                    data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                    title="Selesai Masak (Kembali ke Gudang)">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                                <form action="{{ route('stock-ban.batal-masak', $ban->id) }}" method="POST" class="inline-block m-0 p-0" onsubmit="return confirm('Yakin ingin membatalkan proses masak (Undo)?')">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="text-red-500 hover:text-red-700 mt-1" title="Batal Masak (Undo)">
                                                        <i class="fas fa-times-circle"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif($ban->status == 'Dikembalikan' || $ban->status == 'Rusak')
                                            <button type="button" 
                                                class="btn-restore-stock-modal text-green-600 hover:text-green-900"
                                                data-id="{{ $ban->id }}"
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                title="Jadikan Stok Kembali">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        @endif
                                        @if($ban->status !== 'Dijual' && $ban->status !== 'Dikembalikan' && $ban->status !== 'Hilang')
                                            <button type="button" 
                                                class="btn-lost-modal text-red-600 hover:text-red-900 mr-2" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                data-type="jakarta"
                                                title="Tandai Sebagai Hilang">
                                                <i class="fas fa-question-circle"></i>
                                            </button>
                                        @endif

                                        <a href="{{ route('stock-ban.show', $ban->id) }}" class="text-purple-600 hover:text-purple-900" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <a href="{{ route('stock-ban.edit', $ban->id) }}" class="text-blue-600 hover:text-blue-900" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <form action="{{ route('stock-ban.destroy', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                    <td colspan="13" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data stock ban luar</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Mobile View: Ban Luar -->
                <div class="md:hidden space-y-4">
                    @forelse($stockBans as $ban)
                    <div class="mobile-card bg-white rounded-xl border border-gray-100 shadow-sm p-4 overflow-hidden" 
                         data-valmet="{{ $stockBanValmets->contains('id', $ban->id) ? '1' : '0' }}"
                         data-status="{{ strtolower($ban->status) }}" 
                         data-kondisi="{{ strtolower($ban->kondisi) }}"
                         data-lokasi="{{ strtolower($ban->lokasi ?? '') }}">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center gap-2">
                                @if($ban->status == 'Stok' && $ban->kondisi != 'afkir')
                                <input type="checkbox" name="ids[]" value="{{ $ban->id }}" 
                                    data-type="{{ ucfirst($ban->kondisi) }}" 
                                    data-ukuran="{{ $ban->ukuran }}"
                                    data-status-luar="{{ $ban->status_ban_luar }}"
                                    data-harga="{{ number_format($ban->harga_beli, 0, ',', '.') }}"
                                    class="check-item rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                @endif
                                <div>
                                    <h4 class="font-bold text-gray-900 leading-tight">{{ $ban->nomor_seri ?? '-' }}</h4>
                                    <p class="text-[10px] text-gray-500">{{ $ban->nomor_faktur ?? '-' }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-1 text-[10px] font-bold rounded-full 
                                {{ $ban->status == 'Stok' ? 'bg-blue-100 text-blue-800' : 
                                   ($ban->status == 'Terpakai' ? 'bg-purple-100 text-purple-800' : 
                                   ($ban->status == 'Sedang Dimasak' ? 'bg-orange-100 text-orange-800' : 
                                   (($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') ? 'bg-cyan-100 text-cyan-800' : 
                                   ($ban->status == 'Dikembalikan' ? 'bg-red-100 text-red-800' : 
                                   ($ban->status == 'Dijual' ? 'bg-amber-100 text-amber-800' : ($ban->status == 'Hilang' ? 'bg-red-200 text-red-900 border border-red-300' : 'bg-gray-100 text-gray-800')))))) }}">
                                {{ $ban->status }}
                            </span>
                        </div>

                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Merk / Ukuran</span>
                                <span class="font-semibold text-gray-800 text-right">{{ $ban->merk ?? $ban->merkBan->nama ?? '-' }} <br> <span class="text-[10px] font-normal text-gray-400">{{ $ban->ukuran ?? '-' }}</span></span>
                            </div>
                            <div class="flex justify-between text-xs items-center">
                                <span class="text-gray-500">Kondisi</span>
                                <span class="px-2 py-0.5 font-bold rounded-full text-[10px]
                                    {{ $ban->kondisi == 'asli' ? 'bg-green-100 text-green-800' : 
                                       ($ban->kondisi == 'kanisir' ? 'bg-yellow-100 text-yellow-800' : 
                                       ($ban->kondisi == 'afkir' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                                    {{ ucfirst($ban->kondisi) }}
                                </span>
                            </div>
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Lokasi / Posisi</span>
                                <span class="text-gray-800 font-medium">{{ $ban->lokasi ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Unit / Tujuan</span>
                                <span class="text-gray-800 font-medium">
                                    @if($ban->mobil)
                                        <i class="fas fa-truck text-blue-500 mr-1"></i> {{ $ban->mobil->nomor_polisi }}
                                    @elseif($ban->alatBerat)
                                        <i class="fas fa-tractor text-orange-500 mr-1"></i> {{ $ban->alatBerat->nama }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-gray-50">
                            <div class="text-[10px] text-gray-400">
                                <i class="far fa-calendar-alt mr-1"></i> {{ date('d/m/y', strtotime($ban->tanggal_masuk)) }}
                            </div>
                            <div class="text-[10px] text-gray-500">Kembali ke gudang: {{ $ban->tanggal_kembali?->format('d/m/y') ?? '-' }}</div>
                            <div class="flex flex-wrap gap-1">
                                @if($ban->status == 'Stok' || $ban->status == 'Rusak')
                                    <button type="button" class="btn-jual-modal w-8 h-8 flex items-center justify-center rounded-lg bg-amber-50 text-amber-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Jual Ban"><i class="fas fa-shopping-cart text-xs"></i></button>
                                @endif
                                
                                @if($ban->status == 'Stok')
                                    <button type="button" class="btn-usage-modal w-8 h-8 flex items-center justify-center rounded-lg bg-green-50 text-green-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Pasang Ban"><i class="fas fa-wrench text-xs"></i></button>
                                    
                                    <button type="button" class="btn-kirim-batam-modal w-8 h-8 flex items-center justify-center rounded-lg bg-cyan-50 text-cyan-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Kirim ke Batam"><i class="fas fa-truck-loading text-xs"></i></button>
                                    
                                    <button type="button" class="btn-kirim-tp-modal w-8 h-8 flex items-center justify-center rounded-lg bg-teal-50 text-teal-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-destination="Tanjung Pinang" title="Kirim ke Tanjung Pinang"><i class="fas fa-paper-plane text-xs"></i></button>
                                    
                                    <button type="button" class="btn-return-shop-modal w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Kembalikan ke Toko"><i class="fas fa-undo-alt text-xs"></i></button>
                                @elseif($ban->status == 'Terpakai')
                                    <button type="button" class="btn-return-modal w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-mobil="{{ $ban->mobil ? $ban->mobil->nomor_polisi : '-' }}" title="Kembalikan ke Gudang"><i class="fas fa-undo text-xs"></i></button>
                                @elseif($ban->status == 'Sedang Dimasak')
                                    <button type="button" class="btn-return-masak-modal w-8 h-8 flex items-center justify-center rounded-lg bg-teal-50 text-teal-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Selesai Masak"><i class="fas fa-check-circle text-xs"></i></button>
                                    <form action="{{ route('stock-ban.batal-masak', $ban->id) }}" method="POST" class="inline-block m-0 p-0" onsubmit="return confirm('Yakin ingin membatalkan proses masak (Undo)?')">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" title="Batal Masak (Undo)">
                                            <i class="fas fa-times-circle text-xs"></i>
                                        </button>
                                    </form>
                                @elseif($ban->status == 'Dikembalikan' || $ban->status == 'Rusak')
                                    <button type="button" class="btn-restore-stock-modal w-8 h-8 flex items-center justify-center rounded-lg bg-green-50 text-green-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Jadikan Stok Kembali"><i class="fas fa-undo text-xs"></i></button>
                                @endif
                                @if($ban->status !== 'Dijual' && $ban->status !== 'Dikembalikan' && $ban->status !== 'Hilang')
                                    <button type="button" class="btn-lost-modal w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-type="jakarta" title="Tandai Hilang"><i class="fas fa-question-circle text-xs"></i></button>
                                @endif

                                <a href="{{ route('stock-ban.show', $ban->id) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-purple-50 text-purple-600" title="Detail"><i class="fas fa-eye text-xs"></i></a>
                                <a href="{{ route('stock-ban.edit', $ban->id) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600" title="Edit"><i class="fas fa-edit text-xs"></i></a>
                                
                                <form action="{{ route('stock-ban.destroy', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" title="Hapus"><i class="fas fa-trash text-xs"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8 bg-gray-50 rounded-xl border-2 border-dashed border-gray-200">
                        <i class="fas fa-folder-open text-gray-300 text-3xl mb-2"></i>
                        <p class="text-sm text-gray-500">Tidak ada data stock ban</p>
                    </div>
                    @endforelse
                </div>

        </div>


        <!-- Tab: Ban Luar Batam -->
        <div id="tab-ban-luar-batam" class="tab-content p-4">
            @php
                $banBatamList = $stockBanLuarBatams;
            @endphp

            <!-- Rekap Statistik Ban Luar Batam -->
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center gap-2">
                    <i class="fas fa-chart-line text-orange-600"></i>
                    Rekap Ban Luar Batam
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    <!-- Total Ban -->
                    <div id="card-batam-total" onclick="setCardFilter('total', true)" class="cursor-pointer bg-gradient-to-br from-blue-50 to-blue-100 border border-blue-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-blue-600 uppercase">Total Ban</span>
                            <i class="fas fa-circle-notch text-blue-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-blue-900">{{ $banBatamList->count() }}</div>
                        <p class="text-xs text-blue-600 mt-1">Unit</p>
                    </div>
                    
                    <!-- Ban Stok -->
                    @php
                        $banStokBtm = $banBatamList->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-batam-stok" onclick="setCardFilter('stok', true)" class="cursor-pointer bg-gradient-to-br from-green-50 to-green-100 border border-green-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-green-600 uppercase">Stok</span>
                            <i class="fas fa-box text-green-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-green-900">{{ $banStokBtm }}</div>
                        <p class="text-xs text-green-600 mt-1">Tersedia</p>
                    </div>
                    
                    <!-- Ban Terpakai -->
                    @php
                        $banTerpakaiBtm = $banBatamList->where('status', 'Terpakai')->count();
                    @endphp
                    <div id="card-batam-terpakai" onclick="setCardFilter('terpakai', true)" class="cursor-pointer bg-gradient-to-br from-purple-50 to-purple-100 border border-purple-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-purple-600 uppercase">Terpakai</span>
                            <i class="fas fa-check-circle text-purple-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-purple-900">{{ $banTerpakaiBtm }}</div>
                        <p class="text-xs text-purple-600 mt-1">Terpasang</p>
                    </div>
                    
                    <!-- Ban Sedang Dimasak -->
                    @php
                        $banSedangDimasakBtm = $banBatamList->where('status', 'Sedang Dimasak')->count();
                    @endphp
                    <div id="card-batam-sedang-dimasak" onclick="setCardFilter('sedang-dimasak', true)" class="cursor-pointer bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-orange-600 uppercase">Sedang Dimasak</span>
                            <i class="fas fa-fire text-orange-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-orange-900">{{ $banSedangDimasakBtm }}</div>
                        <p class="text-xs text-orange-600 mt-1">Proses</p>
                    </div>

                    <!-- Ban Asli -->
                    @php
                        $banAsliBtm = $banBatamList->where('kondisi', 'asli')->count();
                    @endphp
                    <div id="card-batam-asli" onclick="setCardFilter('asli', true)" class="cursor-pointer bg-gradient-to-br from-emerald-50 to-emerald-100 border border-emerald-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-emerald-600 uppercase">Asli</span>
                            <i class="fas fa-star text-emerald-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-emerald-900">{{ $banAsliBtm }}</div>
                        <p class="text-xs text-emerald-600 mt-1">Original</p>
                    </div>
                    
                    <!-- Ban Kanisir -->
                    @php
                        $banKanisirBtm = $banBatamList->where('kondisi', 'kanisir')->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-batam-kanisir" onclick="setCardFilter('kanisir', true)" class="cursor-pointer bg-gradient-to-br from-yellow-50 to-yellow-100 border border-yellow-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-yellow-600 uppercase">Kanisir</span>
                            <i class="fas fa-recycle text-yellow-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-yellow-900">{{ $banKanisirBtm }}</div>
                        <p class="text-xs text-yellow-600 mt-1">Remelted</p>
                    </div>
                    
                    <!-- Ban Afkir Batam -->
                    @php
                        $banAfkirBtm = $banBatamList->where('kondisi', 'afkir')->count();
                    @endphp
                    <div id="card-batam-afkir" onclick="setCardFilter('afkir', true)" class="cursor-pointer bg-gradient-to-br from-red-50 to-red-100 border border-red-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-red-600 uppercase">Afkir</span>
                            <i class="fas fa-times-circle text-red-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-red-900">{{ $banAfkirBtm }}</div>
                        <p class="text-xs text-red-600 mt-1">Rusak</p>
                    </div>

                    <!-- Ban Dikembalikan -->
                    @php
                        $banDikembalikanBtm = $banBatamList->where('status', 'Dikembalikan')->count();
                    @endphp
                    <div id="card-batam-dikembalikan" onclick="setCardFilter('dikembalikan', true)" class="cursor-pointer bg-gradient-to-br from-rose-50 to-rose-100 border border-rose-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-rose-600 uppercase">Dikembalikan</span>
                            <i class="fas fa-undo-alt text-rose-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-rose-900">{{ $banDikembalikanBtm }}</div>
                        <p class="text-xs text-rose-600 mt-1">Ke Toko</p>
                    </div>

                    <!-- Gudang Batam -->
                    @php
                        $gudangBatam = $banBatamList->filter(function($ban) {
                            return stripos($ban->lokasi, 'Gudang Batam') !== false && $ban->status === 'Stok';
                        })->count();
                    @endphp
                    <div id="card-batam-gudang" onclick="setCardFilter('gudang-batam', true)" class="cursor-pointer bg-gradient-to-br from-indigo-50 to-indigo-100 border border-indigo-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-indigo-600 uppercase">Gudang Batam</span>
                            <i class="fas fa-warehouse text-indigo-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-indigo-900">{{ $gudangBatam }}</div>
                        <p class="text-xs text-indigo-600 mt-1">Lokasi</p>
                    </div>

                    <!-- Garasi Batam -->
                    @php
                        $garasiBatam = $banBatamList->filter(function($ban) {
                            return stripos($ban->lokasi, 'Garasi Batam') !== false && $ban->status === 'Stok';
                        })->count();
                    @endphp
                    <div id="card-batam-garasi-batam" onclick="setCardFilter('garasi-batam', true)" class="cursor-pointer bg-gradient-to-br from-orange-50 to-orange-100 border border-orange-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-orange-600 uppercase">Garasi Batam</span>
                            <i class="fas fa-warehouse text-orange-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-orange-900">{{ $garasiBatam }}</div>
                        <p class="text-xs text-orange-600 mt-1">Lokasi</p>
                    </div>

                    <!-- Ban Asli Stok -->
                    @php
                        $banAsliStokBtm = $banBatamList->where('kondisi', 'asli')->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-batam-asli-stok" onclick="setCardFilter('asli-stok', true)" class="cursor-pointer bg-gradient-to-br from-teal-50 to-teal-100 border border-teal-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-teal-600 uppercase">Asli Stok</span>
                            <i class="fas fa-check-double text-teal-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-teal-900">{{ $banAsliStokBtm }}</div>
                        <p class="text-xs text-teal-600 mt-1">Siap Pakai</p>
                    </div>

                    <!-- Ban Dijual -->
                    @php
                        $banDijualBtm = $banBatamList->where('status', 'Dijual')->count();
                    @endphp
                    <div id="card-batam-dijual" onclick="setCardFilter('dijual', true)" class="cursor-pointer bg-gradient-to-br from-amber-50 to-amber-100 border border-amber-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-amber-600 uppercase">Ban Terjual</span>
                            <i class="fas fa-shopping-cart text-amber-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-amber-900">{{ $banDijualBtm }}</div>
                        <p class="text-xs text-amber-600 mt-1">Laku</p>
                    </div>

                    <!-- Rusak Belum Terjual -->
                    @php
                        $rusakStokBtm = $banBatamList->where('kondisi', 'rusak')->where('status', 'Stok')->count();
                    @endphp
                    <div id="card-batam-rusak-stok" onclick="setCardFilter('rusak-stok', true)" class="cursor-pointer bg-gradient-to-br from-red-50 to-red-100 border border-red-200 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-red-600 uppercase">Rusak Belum Terjual</span>
                            <i class="fas fa-trash-alt text-red-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-red-900">{{ $rusakStokBtm }}</div>
                        <p class="text-xs text-red-600 mt-1">Ready</p>
                    </div>


                    <!-- Ban Hilang Batam -->
                    @php
                        $banHilangBtm = $banBatamList->where('status', 'Hilang')->count();
                    @endphp
                    <div id="card-batam-hilang" onclick="setCardFilter('hilang', true)" class="cursor-pointer bg-gradient-to-br from-gray-50 to-gray-200 border border-gray-300 rounded-lg p-4 shadow-sm hover:shadow-md transition card-filter">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-xs font-medium text-gray-600 uppercase">Ban Hilang</span>
                            <i class="fas fa-question-circle text-gray-400 text-lg"></i>
                        </div>
                        <div class="text-2xl font-bold text-gray-900">{{ $banHilangBtm }}</div>
                        <p class="text-xs text-gray-600 mt-1">Hilang</p>
                    </div>
                </div>
            </div>
                <div class="hidden md:block overflow-x-hidden">
                    <table class="w-full table-fixed divide-y divide-gray-200 stock-ban-responsive-table">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    <input type="checkbox" id="check-all-ban-luar-batam" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Seri / Kode</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Faktur</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Merk & Ukuran</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kondisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Unit / Tujuan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-blue-600">Tgl Digunakan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider text-blue-600">Nomor Bukti Pakai</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Penerima</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi / Posisi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Masuk</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal Kembali ke Gudang</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Masak</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($banBatamList as $ban)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($ban->status == 'Stok' && $ban->kondisi != 'afkir')
                                    <input type="checkbox" name="ids[]" value="{{ $ban->id }}" 
                                        data-type="{{ ucfirst($ban->kondisi) }}" 
                                        data-ukuran="{{ $ban->ukuran }}"
                                        data-status-luar="{{ $ban->status_ban_luar }}"
                                        data-harga="{{ number_format($ban->harga_beli, 0, ',', '.') }}"
                                        class="check-item rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 row-number">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $ban->nomor_seri ?? '-' }}
                                    @if($ban->namaStockBan)
                                    <div class="text-xs text-gray-500">{{ $ban->namaStockBan->nama }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    {{ $ban->nomor_faktur ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="font-medium text-gray-800">{{ $ban->merk ?? $ban->merkBan->nama ?? '-' }}</div>
                                    <div class="text-xs">{{ $ban->ukuran ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $ban->kondisi == 'asli' ? 'bg-green-100 text-green-800' : 
                                           ($ban->kondisi == 'kanisir' ? 'bg-yellow-100 text-yellow-800' : 
                                           ($ban->kondisi == 'afkir' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                                        {{ ucfirst($ban->kondisi) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        {{ $ban->status == 'Stok' ? 'bg-blue-100 text-blue-800' : 
                                           ($ban->status == 'Terpakai' ? 'bg-purple-100 text-purple-800' : 
                                           ($ban->status == 'Sedang Dimasak' ? 'bg-orange-100 text-orange-800' : 
                                           (($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') ? 'bg-cyan-100 text-cyan-800' : 
                                           ($ban->status == 'Dikembalikan' ? 'bg-red-100 text-red-800' : 
                                           ($ban->status == 'Dijual' ? 'bg-amber-100 text-amber-800' : ($ban->status == 'Hilang' ? 'bg-red-200 text-red-900 border border-red-300' : 'bg-gray-100 text-gray-800')))))) }}">
                                        {{ $ban->status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    @if($ban->mobil)
                                        @php
                                            $displayPlat = $ban->mobil->nomor_polisi;
                                            // Fallback to no_kir for Buntut if plate is empty
                                            if (empty($displayPlat) && $ban->mobil->jenis && stripos($ban->mobil->jenis, 'buntut') !== false) {
                                                $displayPlat = $ban->mobil->no_kir ?? '-';
                                            }
                                        @endphp
                                        <span class="text-blue-600 font-medium">
                                            <i class="fas fa-truck mr-1"></i> {{ $displayPlat }}
                                        </span>
                                        @if($ban->mobil->jenis && stripos($ban->mobil->jenis, 'buntut') !== false)
                                            <div class="text-xs text-gray-500 mt-1">
                                                <i class="fas fa-map-marker-alt mr-1"></i> {{ $ban->mobil->lokasi ?? '-' }}
                                            </div>
                                        @endif
                                    @elseif($ban->alatBerat)
                                        <span class="text-orange-600 font-medium">
                                            <i class="fas fa-tractor mr-1"></i> {{ $ban->alatBerat->nama }}
                                        </span>
                                        <div class="text-xs text-gray-500 mt-1">
                                            {{ $ban->alatBerat->jenis }} {{ $ban->alatBerat->warna ? '- '.$ban->alatBerat->warna : '' }}
                                        </div>
                                    @elseif(($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') && $ban->kapal)
                                        <span class="text-cyan-600 font-medium">
                                            <i class="fas fa-ship mr-1"></i> {{ $ban->kapal->nama_kapal }}
                                        </span>
                                        @if($ban->tanggal_kirim)
                                            <div class="text-[10px] text-gray-500 mt-1">
                                                Tgl: {{ $ban->tanggal_kirim->format('d-m-Y') }}
                                            </div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold text-blue-600">
                                    {{ $ban->tanggal_digunakan ? $ban->tanggal_digunakan->format('d-m-Y') : '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-bold text-blue-600">
                                    {{ $ban->nomor_bukti_pakai ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->status === 'Stok' ? '-' : ($ban->penerima->nama_lengkap ?? $ban->penerima_manual ?? '-') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->lokasi ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ date('d-m-Y', strtotime($ban->tanggal_masuk)) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $ban->tanggal_kembali?->format('d-m-Y') ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <div class="flex flex-col">
                                        <span class="px-2 inline-flex text-[10px] leading-4 font-semibold rounded-full w-fit
                                            {{ $ban->status_masak == 'sudah' ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-600' }}">
                                            {{ ucfirst($ban->status_masak) }}
                                        </span>
                                        @if($ban->jumlah_masak > 0)
                                            <span class="text-[10px] text-gray-400 mt-1">{{ $ban->jumlah_masak }}x masak</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        @if($ban->status == 'Stok' || $ban->status == 'Rusak')
                                            <button type="button" 
                                                class="btn-jual-modal text-amber-600 hover:text-amber-900" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                title="Jual Ban">
                                                <i class="fas fa-shopping-cart"></i>
                                            </button>
                                        @endif
                                        @if($ban->status == 'Stok')
                                            <button type="button" 
                                                class="btn-usage-modal text-green-600 hover:text-green-900" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}" data-type="batam"
                                                title="Gunakan / Pasang">
                                                <i class="fas fa-wrench"></i>
                                            </button>

                                            
                                             @if($ban->kondisi != 'kanisir' && $ban->kondisi != 'afkir')
                                             <form action="{{ route('stock-ban.masak', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Yakin masak ban ini jadi kanisir?')">
                                                 @csrf
                                                 @method('PUT')
                                                 <button type="submit" class="text-orange-600 hover:text-orange-900" title="Masak Kanisir">
                                                     <i class="fas fa-fire"></i>
                                                 </button>
                                             </form>
                                             @endif

                                             @if($ban->kondisi != 'afkir')
                                             
                                             <button type="button" 
                                                 class="btn-return-shop-modal text-red-500 hover:text-red-700" 
                                                 data-id="{{ $ban->id }}" 
                                                 data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                 title="Kembalikan ke Toko">
                                                 <i class="fas fa-undo-alt"></i>
                                             </button>
                                             @endif
                                         @elseif($ban->status == 'Terpakai')
                                            <button type="button" 
                                                class="btn-return-modal text-indigo-600 hover:text-indigo-900"
                                                data-id="{{ $ban->id }}"
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                data-mobil="{{ $ban->mobil ? $ban->mobil->nomor_polisi : '-' }}"
                                                data-type="batam"
                                                title="Kembalikan ke Gudang">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        @elseif($ban->status == 'Sedang Dimasak')
                                            <div class="flex items-center gap-3 justify-end">
                                                <button type="button" 
                                                    class="btn-return-masak-modal text-teal-600 hover:text-teal-900"
                                                    data-id="{{ $ban->id }}"
                                                    data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                    title="Selesai Masak (Kembali ke Gudang)">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                                <form action="{{ route('stock-ban.batal-masak', $ban->id) }}" method="POST" class="inline-block m-0 p-0" onsubmit="return confirm('Yakin ingin membatalkan proses masak (Undo)?')">
                                                    @csrf
                                                    @method('PUT')
                                                    <button type="submit" class="text-red-500 hover:text-red-700 mt-1" title="Batal Masak (Undo)">
                                                        <i class="fas fa-times-circle"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @elseif($ban->status == 'Dikembalikan' || $ban->status == 'Rusak')
                                            <button type="button" 
                                                class="btn-restore-stock-modal text-green-600 hover:text-green-900"
                                                data-id="{{ $ban->id }}"
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                title="Jadikan Stok Kembali">
                                                <i class="fas fa-undo"></i>
                                            </button>
                                        @endif
                                        @if($ban->status !== 'Dijual' && $ban->status !== 'Dikembalikan' && $ban->status !== 'Hilang')
                                            <button type="button" 
                                                class="btn-lost-modal text-red-600 hover:text-red-900 mr-2" 
                                                data-id="{{ $ban->id }}" 
                                                data-seri="{{ $ban->nomor_seri ?? '-' }}"
                                                data-type="batam"
                                                title="Tandai Sebagai Hilang">
                                                <i class="fas fa-question-circle"></i>
                                            </button>
                                        @endif

                                        <a href="{{ route('stock-ban-luar-batam.show', $ban->id) }}" class="text-purple-600 hover:text-purple-900" title="Lihat Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>

                                        <a href="{{ route('stock-ban-luar-batam.edit', $ban->id) }}" class="text-blue-600 hover:text-blue-900" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>

                                        <form action="{{ route('stock-ban-luar-batam.destroy', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                    <td colspan="13" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data stock ban luar batam</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Mobile View: Ban Luar Batam -->
                <div class="md:hidden space-y-4">
                    @forelse($banBatamList as $ban)
                    <div class="mobile-card bg-white rounded-xl border border-gray-100 shadow-sm p-4 overflow-hidden" 
                         data-status="{{ strtolower($ban->status) }}" 
                         data-kondisi="{{ strtolower($ban->kondisi) }}"
                         data-lokasi="{{ strtolower($ban->lokasi ?? '') }}">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center gap-2">
                                @if($ban->status == 'Stok' && $ban->kondisi != 'afkir')
                                <input type="checkbox" name="ids[]" value="{{ $ban->id }}" 
                                    data-type="{{ ucfirst($ban->kondisi) }}" 
                                    data-ukuran="{{ $ban->ukuran }}"
                                    data-status-luar="{{ $ban->status_ban_luar }}"
                                    data-harga="{{ number_format($ban->harga_beli, 0, ',', '.') }}"
                                    class="check-item rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                @endif
                                <div>
                                    <h4 class="font-bold text-gray-900 leading-tight">{{ $ban->nomor_seri ?? '-' }}</h4>
                                    <p class="text-[10px] text-gray-500">{{ $ban->nomor_faktur ?? '-' }}</p>
                                </div>
                            </div>
                            <span class="px-2 py-1 text-[10px] font-bold rounded-full 
                                {{ $ban->status == 'Stok' ? 'bg-blue-100 text-blue-800' : 
                                   ($ban->status == 'Terpakai' ? 'bg-purple-100 text-purple-800' : 
                                   ($ban->status == 'Sedang Dimasak' ? 'bg-orange-100 text-orange-800' : 
                                   (($ban->status == 'Dikirim Ke Batam' || $ban->status == 'Dikirim Ke Tanjung Pinang') ? 'bg-cyan-100 text-cyan-800' : 
                                   ($ban->status == 'Dikembalikan' ? 'bg-red-100 text-red-800' : 
                                   ($ban->status == 'Dijual' ? 'bg-amber-100 text-amber-800' : ($ban->status == 'Hilang' ? 'bg-red-200 text-red-900 border border-red-300' : 'bg-gray-100 text-gray-800')))))) }}">
                                {{ $ban->status }}
                            </span>
                        </div>

                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Merk / Ukuran</span>
                                <span class="font-semibold text-gray-800 text-right">{{ $ban->merk ?? $ban->merkBan->nama ?? '-' }} <br> <span class="text-[10px] font-normal text-gray-400">{{ $ban->ukuran ?? '-' }}</span></span>
                            </div>
                            <div class="flex justify-between text-xs items-center">
                                <span class="text-gray-500">Kondisi</span>
                                <span class="px-2 py-0.5 font-bold rounded-full text-[10px]
                                    {{ $ban->kondisi == 'asli' ? 'bg-green-100 text-green-800' : 
                                       ($ban->kondisi == 'kanisir' ? 'bg-yellow-100 text-yellow-800' : 
                                       ($ban->kondisi == 'afkir' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')) }}">
                                    {{ ucfirst($ban->kondisi) }}
                                </span>
                            </div>
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Lokasi / Posisi</span>
                                <span class="text-gray-800 font-medium">{{ $ban->lokasi ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between text-xs">
                                <span class="text-gray-500">Unit / Tujuan</span>
                                <span class="text-gray-800 font-medium">
                                    @if($ban->mobil)
                                        <i class="fas fa-truck text-blue-500 mr-1"></i> {{ $ban->mobil->nomor_polisi }}
                                    @elseif($ban->alatBerat)
                                        <i class="fas fa-tractor text-orange-500 mr-1"></i> {{ $ban->alatBerat->nama }}
                                    @else
                                        -
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-gray-50">
                            <div class="text-[10px] text-gray-400">
                                <i class="far fa-calendar-alt mr-1"></i> {{ date('d/m/y', strtotime($ban->tanggal_masuk)) }}
                            </div>
                            <div class="text-[10px] text-gray-500">Kembali ke gudang: {{ $ban->tanggal_kembali?->format('d/m/y') ?? '-' }}</div>
                            <div class="flex flex-wrap gap-1">
                                @if($ban->status == 'Stok' || $ban->status == 'Rusak')
                                    <button type="button" class="btn-jual-modal w-8 h-8 flex items-center justify-center rounded-lg bg-amber-50 text-amber-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Jual Ban"><i class="fas fa-shopping-cart text-xs"></i></button>
                                @endif
                                
                                @if($ban->status == 'Stok')
                                    <button type="button" class="btn-usage-modal w-8 h-8 flex items-center justify-center rounded-lg bg-green-50 text-green-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-type="batam" title="Pasang Ban"><i class="fas fa-wrench text-xs"></i></button>
                                    
                                    <button type="button" class="btn-return-shop-modal w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Kembalikan ke Toko"><i class="fas fa-undo-alt text-xs"></i></button>
                                @elseif($ban->status == 'Terpakai')
                                    <button type="button" class="btn-return-modal w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-mobil="{{ $ban->mobil ? $ban->mobil->nomor_polisi : '-' }}" data-type="batam" title="Kembalikan ke Gudang"><i class="fas fa-undo text-xs"></i></button>
                                @elseif($ban->status == 'Sedang Dimasak')
                                    <button type="button" class="btn-return-masak-modal w-8 h-8 flex items-center justify-center rounded-lg bg-teal-50 text-teal-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Selesai Masak"><i class="fas fa-check-circle text-xs"></i></button>
                                    <form action="{{ route('stock-ban.batal-masak', $ban->id) }}" method="POST" class="inline-block m-0 p-0" onsubmit="return confirm('Yakin ingin membatalkan proses masak (Undo)?')">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" title="Batal Masak (Undo)">
                                            <i class="fas fa-times-circle text-xs"></i>
                                        </button>
                                    </form>
                                @elseif($ban->status == 'Dikembalikan' || $ban->status == 'Rusak')
                                    <button type="button" class="btn-restore-stock-modal w-8 h-8 flex items-center justify-center rounded-lg bg-green-50 text-green-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" title="Jadikan Stok Kembali"><i class="fas fa-undo text-xs"></i></button>
                                @endif
                                @if($ban->status !== 'Dijual' && $ban->status !== 'Dikembalikan' && $ban->status !== 'Hilang')
                                    <button type="button" class="btn-lost-modal w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" data-id="{{ $ban->id }}" data-seri="{{ $ban->nomor_seri ?? '-' }}" data-type="batam" title="Tandai Hilang"><i class="fas fa-question-circle text-xs"></i></button>
                                @endif

                                <a href="{{ route('stock-ban-luar-batam.show', $ban->id) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-purple-50 text-purple-600" title="Detail"><i class="fas fa-eye text-xs"></i></a>
                                <a href="{{ route('stock-ban-luar-batam.edit', $ban->id) }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600" title="Edit"><i class="fas fa-edit text-xs"></i></a>
                                
                                <form action="{{ route('stock-ban-luar-batam.destroy', $ban->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" title="Hapus"><i class="fas fa-trash text-xs"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8 bg-gray-50 rounded-xl border-2 border-dashed border-gray-200">
                        <i class="fas fa-folder-open text-gray-300 text-3xl mb-2"></i>
                        <p class="text-sm text-gray-500">Tidak ada data stock ban</p>
                    </div>
                    @endforelse
                </div>
        </div>

        <!-- Tab: Barang Lainnya (Gabungan semua dalam satu tabel) -->
        <div id="tab-barang-lainnya" class="tab-content p-4">
            @php
                $paintStats = $stockLainLains->filter(function($item) {
                    return $item->namaStockBan && stripos($item->namaStockBan->nama, 'cat') !== false;
                })->groupBy(function($item) {
                    return strtoupper($item->namaStockBan->nama);
                })->map(function($group) {
                    $units = $group->groupBy(function($item) {
                        return strtoupper(trim($item->type ?? '')) ?: 'PAIL';
                    })->map(function($items) {
                        return $items->sum('qty');
                    });
                    if ($units->count() > 1) {
                        $parts = [];
                        foreach ($units as $unitName => $qty) {
                            $parts[] = $qty . ' ' . $unitName;
                        }
                        return [
                            'qty' => implode(' + ', $parts),
                            'unit' => '',
                            'is_mixed' => true
                        ];
                    } else {
                        return [
                            'qty' => $units->isEmpty() ? 0 : $units->first(),
                            'unit' => $units->isEmpty() ? (strtoupper(trim($group->first()->type ?? '')) ?: 'PAIL') : $units->keys()->first(),
                            'is_mixed' => false
                        ];
                    }
                });

                $majunQty = $stockLainLains->filter(function($item) {
                    return $item->namaStockBan && stripos($item->namaStockBan->nama, 'majun') !== false;
                })->sum('qty');

                $thinnerQty = $stockLainLains->filter(function($item) {
                    return $item->namaStockBan && stripos($item->namaStockBan->nama, 'thinner') !== false;
                })->sum('qty');

                $accuGsN200Qty = $stockLainLains->filter(function($item) {
                    return strtoupper(trim($item->namaStockBan->nama ?? '')) === 'ACCU GS N200';
                })->sum('qty');

                $accuN150Qty = $stockLainLains->filter(function($item) {
                    return strtoupper(preg_replace('/\s+/u', ' ', trim($item->namaStockBan->nama ?? ''))) === 'ACCU N150';
                })->sum('qty');

                $banDalamQty = $stockBanDalams->sum('qty');
                $banPerutQty = $stockBanPeruts->sum('qty');
                $lockKontainerQty = $stockLockKontainers->sum('qty');
                
                $ringVelgStats = $stockRingVelgs->groupBy('ukuran')->map(function($items) {
                    return $items->sum('qty');
                });
                
                $velgStats = $stockVelgs->groupBy('ukuran')->map(function($items) {
                    return $items->sum('qty');
                });
            @endphp
 
            @if($stockLainLains->isNotEmpty() || $stockBanDalams->isNotEmpty() || $stockBanPeruts->isNotEmpty() || $stockLockKontainers->isNotEmpty() || $stockRingVelgs->isNotEmpty() || $stockVelgs->isNotEmpty())
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-sm font-bold text-gray-500 uppercase tracking-wider">Quick Summary</h3>
                <div class="flex items-center gap-2">
                    <a href="{{ route('stock-ban.all-usage-history') }}" class="text-xs font-bold text-gray-600 hover:text-blue-600 bg-white px-3 py-1 rounded-lg border border-gray-200 transition-all shadow-sm">
                        <i class="fas fa-history mr-1 text-blue-500"></i> History Pemakaian
                    </a>
                    <button type="button" id="btn-reset-filter-barang" class="hidden text-xs font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-3 py-1 rounded-lg border border-blue-100 transition-all" onclick="filterBarangLainnya(null)">
                        <i class="fas fa-sync-alt mr-1"></i> Reset Filter
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-3 mb-6">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-blue-500 hover:bg-blue-50/30"
                     data-filter-name="ACCU GS N200" onclick="filterBarangLainnya(this.dataset.filterName, this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <i class="fas fa-gears text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">ACCU GS N200</p>
                            <div class="flex items-baseline gap-1 mt-1">
                                <span class="text-xl font-black text-gray-800">{{ $accuGsN200Qty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">UNIT</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-blue-500 hover:bg-blue-50/30"
                     data-filter-name="ACCU N150" onclick="filterBarangLainnya(this.dataset.filterName, this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <i class="fas fa-gears text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">ACCU N150</p>
                            <div class="flex items-baseline gap-1 mt-1">
                                <span class="text-xl font-black text-gray-800">{{ $accuN150Qty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">UNIT</span>
                            </div>
                        </div>
                    </div>
                </div>
                @include('stock-ban.partials.other-stock-summary', ['stocks' => $stockLainLains])
                @foreach($paintStats as $name => $data)
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 {{ stripos($name, 'hijau') !== false ? 'border-b-green-500 hover:bg-green-50/30' : (stripos($name, 'abu') !== false ? 'border-b-gray-400 hover:bg-gray-50/30' : (stripos($name, 'merah') !== false ? 'border-b-red-500 hover:bg-red-50/30' : (stripos($name, 'biru') !== false ? 'border-b-blue-500 hover:bg-blue-50/30' : (stripos($name, 'kuning') !== false ? 'border-b-yellow-400 hover:bg-yellow-50/30' : (stripos($name, 'hitam') !== false ? 'border-b-black hover:bg-gray-100/30' : 'border-b-purple-500 hover:bg-purple-50/30'))))) }}"
                     onclick="filterBarangLainnya('{{ $name }}', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg {{ stripos($name, 'hijau') !== false ? 'bg-green-50 text-green-600' : (stripos($name, 'abu') !== false ? 'bg-gray-50 text-gray-600' : (stripos($name, 'merah') !== false ? 'bg-red-50 text-red-600' : (stripos($name, 'biru') !== false ? 'bg-blue-50 text-blue-600' : (stripos($name, 'kuning') !== false ? 'bg-yellow-50 text-yellow-600' : 'bg-purple-50 text-purple-600')))) }}">
                            <i class="fas fa-fill-drip text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate" title="{{ $name }}">{{ $name }}</p>
                            <div class="flex items-baseline gap-1 mt-1">
                                 @if(isset($data['is_mixed']) && $data['is_mixed'])
                                     <span class="text-[10px] font-black text-gray-800 leading-none">{{ $data['qty'] }}</span>
                                 @else
                                     <span class="text-xl font-black text-gray-800 leading-none">{{ $data['qty'] }}</span>
                                     <span class="text-[10px] font-medium text-gray-400 uppercase">{{ $data['unit'] }}</span>
                                 @endif
                             </div>
                        </div>
                    </div>
                </div>
                @endforeach
 
                @if($stockBanDalams->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-blue-500 hover:bg-blue-50/30"
                     onclick="filterBarangLainnya('BAN DALAM', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600">
                            <i class="fas fa-dot-circle text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">BAN DALAM</p>
                            <div class="flex items-baseline gap-1">
                                <span class="text-xl font-black text-gray-800">{{ $banDalamQty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">PCS</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
 
                @if($stockBanPeruts->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-purple-500 hover:bg-purple-50/30"
                     onclick="filterBarangLainnya('BAN PERUT', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-purple-50 text-purple-600">
                            <i class="fas fa-circle-notch text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">BAN PERUT</p>
                            <div class="flex items-baseline gap-1">
                                <span class="text-xl font-black text-gray-800">{{ $banPerutQty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">PCS</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if($stockLockKontainers->isNotEmpty())
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-green-500 hover:bg-green-50/30"
                     onclick="filterBarangLainnya('LOCK KONTAINER', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-green-50 text-green-600">
                            <i class="fas fa-lock text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">LOCK KONTAINER</p>
                            <div class="flex items-baseline gap-1">
                                <span class="text-xl font-black text-gray-800">{{ $lockKontainerQty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">PCS</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @foreach($ringVelgStats as $ukuran => $qty)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-yellow-500 hover:bg-yellow-50/30"
                         onclick="filterBarangLainnya('RING VELG{{ $ukuran ? ' ' . $ukuran : '' }}', this)">
                        <div class="flex items-center gap-3">
                            <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-yellow-50 text-yellow-600">
                                <i class="fas fa-ring text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">RING VELG {{ $ukuran ? 'LOBANG '.$ukuran : '' }}</p>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-xl font-black text-gray-800">{{ $qty }}</span>
                                    <span class="text-[10px] font-medium text-gray-400 uppercase">PCS</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @foreach($velgStats as $ukuran => $qty)
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-indigo-500 hover:bg-indigo-50/30"
                         onclick="filterBarangLainnya('VELG{{ $ukuran ? ' ' . $ukuran : '' }}', this)">
                        <div class="flex items-center gap-3">
                            <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <i class="fas fa-dharmachakra text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">VELG {{ $ukuran ? 'LOBANG '.$ukuran : '' }}</p>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-xl font-black text-gray-800">{{ $qty }}</span>
                                    <span class="text-[10px] font-medium text-gray-400 uppercase">PCS</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach

                @if($stockLainLains->contains(fn ($item) => stripos($item->namaStockBan->nama ?? '', 'majun') !== false))
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-orange-400 hover:bg-orange-50/30"
                     onclick="filterBarangLainnya('MAJUN', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-orange-50 text-orange-600">
                            <i class="fas fa-broom text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">MAJUN</p>
                            <div class="flex items-baseline gap-1">
                                <span class="text-xl font-black text-gray-800">{{ $majunQty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">KG</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @if($stockLainLains->contains(fn ($item) => stripos($item->namaStockBan->nama ?? '', 'thinner') !== false))
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 transition-all hover:shadow-md cursor-pointer border-b-4 border-b-cyan-400 hover:bg-cyan-50/30"
                     onclick="filterBarangLainnya('THINNER', this)">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0 w-10 h-10 flex items-center justify-center rounded-lg bg-cyan-50 text-cyan-600">
                            <i class="fas fa-flask text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-tight truncate">THINNER</p>
                            <div class="flex items-baseline gap-1">
                                <span class="text-xl font-black text-gray-800">{{ $thinnerQty }}</span>
                                <span class="text-[10px] font-medium text-gray-400 uppercase">Litter</span>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            @endif

            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Barang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Barang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ukuran</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type / Satuan</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty Available</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tgl Masuk (Latest)</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @php
                            $allItems = collect();
                            
                            // Add Ban Dalam
                            foreach($stockBanDalams as $item) {
                                $allItems->push((object)[
                                    'jenis' => 'Ban Dalam',
                                    'id' => $item->id,
                                    'nama' => $item->namaStockBan->nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => url('stock-ban/ban-dalam/'.$item->id),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => 'ban-dalam', 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => 'ban-dalam', 'id' => $item->id]),
                                ]);
                            }
                            
                            // Add Ban Perut
                            foreach($stockBanPeruts as $item) {
                                $allItems->push((object)[
                                    'jenis' => 'Ban Perut',
                                    'id' => $item->id,
                                    'nama' => $item->namaStockBan->nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => url('stock-ban/ban-dalam/'.$item->id),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => 'ban-perut', 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => 'ban-perut', 'id' => $item->id]),
                                ]);
                            }
                            
                            // Add Lock Kontainer
                            foreach($stockLockKontainers as $item) {
                                $allItems->push((object)[
                                    'jenis' => 'Lock Kontainer',
                                    'id' => $item->id,
                                    'nama' => $item->namaStockBan->nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => url('stock-ban/ban-dalam/'.$item->id),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => 'lock-kontainer', 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => 'lock-kontainer', 'id' => $item->id]),
                                ]);
                            }
                            
                            // Add Ring Velg
                            foreach($stockRingVelgs as $item) {
                                $allItems->push((object)[
                                    'jenis' => 'Ring Velg',
                                    'id' => $item->id,
                                    'nama' => $item->namaStockBan->nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => route('stock-ban.velg-history', ['type' => 'ring-velg', 'id' => $item->id]),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => 'ring-velg', 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => 'ring-velg', 'id' => $item->id]),
                                ]);
                            }
                            
                            // Add Velg
                            foreach($stockVelgs as $item) {
                                $allItems->push((object)[
                                    'jenis' => 'Velg',
                                    'id' => $item->id,
                                    'nama' => $item->namaStockBan->nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => route('stock-ban.velg-history', ['type' => 'velg', 'id' => $item->id]),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => 'velg', 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => 'velg', 'id' => $item->id]),
                                ]);
                            }

                            // Add Lain-lain (Cat, Majun, etc)
                            foreach($stockLainLains as $item) {
                                $jenisDisplay = 'Lainnya';
                                $modelType = 'lainnya';
                                $nama = $item->namaStockBan->nama ?? '';
                                if (stripos($nama, 'cat') !== false) {
                                    $jenisDisplay = 'Cat';
                                    $modelType = 'cat';
                                } elseif (stripos($nama, 'majun') !== false) {
                                    $jenisDisplay = 'Majun';
                                    $modelType = 'majun';
                                } elseif (stripos($nama, 'thinner') !== false) {
                                    $jenisDisplay = 'Thinner';
                                    $modelType = 'thinner';
                                }

                                $allItems->push((object)[
                                    'jenis' => $jenisDisplay,
                                    'id' => $item->id,
                                    'nama' => $nama ?? 'Unknown',
                                    'ukuran' => $item->ukuran ?? '-',
                                    'type' => $item->type ?? 'pcs',
                                    'qty' => $item->qty,
                                    'lokasi' => $item->lokasi ?? '-',
                                    'tanggal_masuk' => $item->tanggal_masuk,
                                    'url_use' => url('stock-ban/ban-dalam/'.$item->id.'/use'),
                                    'url_detail' => url('stock-ban/ban-dalam/'.$item->id),
                                    'url_edit' => route('stock-ban.edit-lain', ['type' => $modelType, 'id' => $item->id]),
                                    'url_destroy' => route('stock-ban.destroy-lain', ['type' => $modelType, 'id' => $item->id]),
                                ]);
                            }
                        @endphp
                        
                        @forelse($allItems as $item)
                        <tr class="hover:bg-gray-50 row-barang-lainnya" data-nama="{{ strtoupper($item->nama) }}" data-jenis="{{ strtoupper($item->jenis) }}" data-ukuran="{{ strtoupper($item->ukuran) }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <span class="px-2 py-1 rounded-full text-xs font-semibold
                                    {{ $item->jenis == 'Ban Dalam' ? 'bg-blue-100 text-blue-800' : '' }}
                                    {{ $item->jenis == 'Ban Perut' ? 'bg-purple-100 text-purple-800' : '' }}
                                    {{ $item->jenis == 'Lock Kontainer' ? 'bg-green-100 text-green-800' : '' }}
                                    {{ $item->jenis == 'Ring Velg' ? 'bg-yellow-100 text-yellow-800' : '' }}
                                    {{ $item->jenis == 'Velg' ? 'bg-indigo-100 text-indigo-800' : '' }}
                                    {{ $item->jenis == 'Cat' ? 'bg-pink-100 text-pink-800' : '' }}
                                    {{ $item->jenis == 'Majun' ? 'bg-gray-100 text-gray-800' : '' }}
                                    {{ $item->jenis == 'Thinner' ? 'bg-cyan-100 text-cyan-800' : '' }}
                                    {{ $item->jenis == 'Lainnya' ? 'bg-cyan-100 text-cyan-800' : '' }}">
                                    {{ $item->jenis }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 max-w-xs break-words">
                                {{ $item->nama }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $item->ukuran }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $item->type }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 font-bold">
                                {{ $item->qty }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 max-w-[150px] break-words">
                                {{ $item->lokasi }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ date('d-m-Y', strtotime($item->tanggal_masuk)) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <div class="flex justify-end gap-2">
                                    @if($item->qty > 0)
                                        <button type="button" 
                                            class="text-green-600 hover:text-green-900" 
                                            onclick="openStockUsageModal('{{ $item->id }}', '{{ addslashes($item->jenis) }}', '{{ addslashes($item->nama) }}', '{{ $item->qty }}')"
                                            title="Gunakan Stock">
                                            <i class="fas fa-sign-out-alt"></i>
                                        </button>
                                    @endif
                                    
                                    <a href="{{ $item->url_detail }}" class="text-blue-600 hover:text-blue-900" title="Informasi Lengkap">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ $item->url_detail }}" class="text-gray-500 hover:text-blue-600" title="Riwayat Keluar/Masuk">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <a href="{{ $item->url_edit }}" class="text-blue-500 hover:text-blue-700" title="Edit Data">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ $item->url_destroy }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700" title="Hapus Data">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">Tidak ada data barang lainnya</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Mobile View: Barang Lainnya -->
            <div class="md:hidden space-y-3">
                @forelse($allItems as $item)
                <div class="mobile-card row-barang-lainnya bg-white rounded-xl border border-gray-100 shadow-sm p-4" data-nama="{{ strtoupper($item->nama) }}" data-jenis="{{ strtoupper($item->jenis) }}" data-ukuran="{{ strtoupper($item->ukuran) }}">
                    <div class="flex justify-between items-start mb-2">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                            {{ $item->jenis == 'Ban Dalam' ? 'bg-blue-100 text-blue-800' : '' }}
                            {{ $item->jenis == 'Ban Perut' ? 'bg-purple-100 text-purple-800' : '' }}
                            {{ $item->jenis == 'Lock Kontainer' ? 'bg-green-100 text-green-800' : '' }}
                            {{ $item->jenis == 'Ring Velg' ? 'bg-yellow-100 text-yellow-800' : '' }}
                            {{ $item->jenis == 'Velg' ? 'bg-indigo-100 text-indigo-800' : '' }}
                            {{ $item->jenis == 'Cat' ? 'bg-pink-100 text-pink-800' : '' }}
                            {{ $item->jenis == 'Majun' ? 'bg-gray-100 text-gray-800' : '' }}
                            {{ $item->jenis == 'Thinner' ? 'bg-cyan-100 text-cyan-800' : '' }}
                            {{ $item->jenis == 'Lainnya' ? 'bg-cyan-100 text-cyan-800' : '' }}">
                            {{ $item->jenis }}
                        </span>
                        <div class="text-right">
                            <span class="text-lg font-black text-gray-800">{{ $item->qty }}</span>
                            <span class="text-[10px] text-gray-400 uppercase">{{ $item->type }}</span>
                        </div>
                    </div>
                    <h4 class="font-bold text-gray-900 mb-1">{{ $item->nama }}</h4>
                    <p class="text-xs text-gray-500 mb-3"><i class="fas fa-expand-arrows-alt mr-1"></i> {{ $item->ukuran }} | <i class="fas fa-map-marker-alt mr-1"></i> {{ $item->lokasi }}</p>
                    
                    <div class="flex flex-wrap justify-end gap-2 pt-2 border-t border-gray-50">
                        @if($item->qty > 0)
                            <button type="button" class="w-8 h-8 flex items-center justify-center rounded-lg bg-green-50 text-green-600" onclick="openStockUsageModal('{{ $item->id }}', '{{ addslashes($item->jenis) }}', '{{ addslashes($item->nama) }}', '{{ $item->qty }}')" title="Gunakan Stock"><i class="fas fa-sign-out-alt text-xs"></i></button>
                        @endif
                        <a href="{{ $item->url_detail }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-blue-50 text-blue-600" title="Informasi Lengkap"><i class="fas fa-eye text-xs"></i></a>
                        <a href="{{ $item->url_detail }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-purple-50 text-purple-600" title="Riwayat Keluar/Masuk"><i class="fas fa-history text-xs"></i></a>
                        <a href="{{ $item->url_edit }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-gray-50 text-gray-600" title="Edit Data"><i class="fas fa-edit text-xs"></i></a>
                        
                        <form action="{{ $item->url_destroy }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah anda yakin ingin menghapus data ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-600" title="Hapus Data"><i class="fas fa-trash text-xs"></i></button>
                        </form>
                    </div>
                </div>
                @empty
                <div class="text-center py-8 bg-gray-50 rounded-xl border-2 border-dashed border-gray-200">
                    <p class="text-sm text-gray-500">Tidak ada data barang lainnya</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Hidden Form for Bulk Action -->
<form action="{{ route('stock-ban.bulk-masak') }}" method="POST" id="bulk-masak-form" class="hidden">
    @csrf
</form>

<!-- Modal Masak Kanisir (Bulk) -->
<div id="kanisirModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeKanisirModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-orange-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-fire text-orange-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                            Proses Masak Kanisir
                        </h3>
                        <div class="mt-4 space-y-4">
                            <div>
                                <label for="kanisir_invoice" class="form-label-premium">Nomor Invoice</label>
                                <input type="text" id="kanisir_invoice" class="form-input-premium bg-gray-100" value="{{ $nextInvoice }}" readonly>


                            <div>
                                <label for="kanisir_faktur_vendor" class="form-label-premium">Nomor Faktur Vendor</label>
                                <input type="text" id="kanisir_faktur_vendor" class="form-input-premium" placeholder="Nomor faktur dari vendor...">
                            </div>
                            
                            <div>
                                <label for="kanisir_tanggal" class="form-label-premium">Tanggal Masuk Kanisir <span class="text-red-500">*</span></label>
                                <input type="date" id="kanisir_tanggal" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                            </div>

                            <div>
                                <label class="form-label-premium">Vendor <span class="text-red-500">*</span></label>
                                <input type="hidden" id="kanisir_vendor" required>
                                <button type="button" id="btn-kanisir_vendor" class="form-input-premium flex justify-between items-center bg-white" onclick="DropdownManager.toggle('kanisir_vendor', this)">
                                    <span class="block truncate" id="text-kanisir_vendor">-- Pilih Vendor --</span>
                                    <i class="fas fa-chevron-down text-gray-400"></i>
                                </button>
                                
                                <!-- Dropdown Content -->
                                <div id="dropdown-content-kanisir_vendor" class="hidden">
                                    <div class="dropdown-search-container">
                                        <input type="text" class="w-full border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 p-2" placeholder="Cari vendor..." onkeyup="DropdownManager.filter(this)">
                                    </div>
                                    <div class="dropdown-list">
                                        <div class="dropdown-item" onclick="DropdownManager.select('kanisir_vendor', '', '-- Pilih Vendor --')">-- Pilih Vendor --</div>
                                        @foreach($pricelistKanisirBans as $pricelist)
                                            <div class="dropdown-item" 
                                                 onclick="DropdownManager.select('kanisir_vendor', '{{ $pricelist->vendor }}', '{{ $pricelist->vendor }}')"
                                                 data-search="{{ strtolower($pricelist->vendor) }}">
                                                {{ $pricelist->vendor }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label for="kanisir_harga" class="form-label-premium">Harga Satuan <span class="text-red-500">*</span></label>
                                <div class="mt-1 relative rounded-lg shadow-sm">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <span class="text-gray-500 sm:text-sm">Rp</span>
                                    </div>
                                    <input type="number" id="kanisir_harga" class="form-input-premium" style="padding-left: 3rem !important;" placeholder="0" required>
                                </div>
                                <p class="mt-2 text-xs text-gray-400 italic">Harga yang dimasukkan akan diupdate ke data ban.</p>
                            </div>

                            {{-- Selected Ban Table --}}
                            <div class="mt-6 border-t border-gray-100 pt-4">
                                <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Ban yang Dipilih:</h4>
                                <div class="overflow-hidden border border-gray-200 rounded-xl shadow-sm bg-gray-50">
                                    <div class="overflow-y-auto max-h-48">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-100 sticky top-0">
                                                <tr>
                                                    <th scope="col" class="px-4 py-2 text-left text-[10px] font-bold text-gray-600 uppercase">No Seri</th>
                                                    <th scope="col" class="px-4 py-2 text-left text-[10px] font-bold text-gray-600 uppercase">Merk / Ukuran</th>
                                                    <th scope="col" class="px-4 py-2 text-left text-[10px] font-bold text-gray-600 uppercase">Type</th>
                                                    <th scope="col" class="px-4 py-2 text-left text-[10px] font-bold text-gray-600 uppercase text-right">Harga</th>
                                                </tr>
                                            </thead>
                                            <tbody id="kanisir_selected_ban_container" class="bg-white divide-y divide-gray-100">
                                                <!-- Dynamic Content -->
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="bg-white px-4 py-2 border-t border-gray-100 flex justify-between items-center text-xs font-medium text-gray-500">
                                        <span>Total Terpilih:</span>
                                        <span id="kanisir_total_terpilih" class="text-orange-600 font-bold">0</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse gap-3">
                <button type="button" onclick="submitKanisirForm(event)" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-md px-6 py-2 bg-orange-600 text-base font-semibold text-white hover:bg-orange-700 focus:outline-none transition-all transform hover:scale-105 sm:ml-0 sm:w-auto sm:text-sm" style="background-color: #ea580c !important; color: white !important;">
                    Simpan
                </button>
                <button type="button" onclick="closeKanisirModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none transition-all sm:mt-0 sm:ml-0 sm:w-auto sm:text-sm">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kembalikan Ban ke Gudang -->
<div id="returnBanModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeReturnModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-indigo-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-undo text-indigo-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                            Kembalikan Ban ke Gudang
                        </h3>
                        <div class="mt-4 space-y-4">
                            <!-- Info Ban -->
                            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                                <div class="grid grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <span class="text-gray-500">Nomor Seri:</span>
                                        <p id="return_nomor_seri" class="font-semibold text-gray-900">-</p>
                                    </div>
                                    <div>
                                        <span class="text-gray-500">Dari Mobil:</span>
                                        <p id="return_mobil" class="font-semibold text-gray-900">-</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Return -->
                            <form id="returnBanForm" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" id="return_ban_id" name="ban_id">
                                
                                <div class="space-y-4">
                                    <div>
                                        <label for="return_lokasi" class="block text-sm font-medium text-gray-700 mb-2">
                                            Lokasi Penyimpanan <span class="text-red-500">*</span>
                                        </label>
                                        <select name="lokasi" id="return_lokasi" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent" required>
                                            <option value="">-- Pilih Lokasi --</option>
                                            <option value="Ruko 10">Ruko 10</option>
                                            <option value="Garasi Pluit">Garasi Pluit</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label for="return_tanggal_kembali" class="block text-sm font-medium text-gray-700 mb-2">Tanggal Kembali ke Gudang <span class="text-red-500">*</span></label>
                                        <input type="date" name="tanggal_kembali" id="return_tanggal_kembali" value="{{ date('Y-m-d') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent" required>
                                    </div>

                                    <div>
                                        <label for="return_nomor_bukti" class="block text-sm font-medium text-gray-700 mb-2">
                                            Nomor Bukti Kembali
                                        </label>
                                        <input type="text" name="nomor_bukti_kembali" id="return_nomor_bukti" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent" placeholder="Contoh: M260100001" autocomplete="off">
                                    </div>

                                    <div>
                                        <label for="return_keterangan" class="block text-sm font-medium text-gray-700 mb-2">
                                            Keterangan (Opsional)
                                        </label>
                                        <textarea name="keterangan" 
                                                  id="return_keterangan" 
                                                  rows="3"
                                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                                  placeholder="Catatan kondisi ban atau alasan pengembalian..."></textarea>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse gap-3">
                <button type="button" 
                        onclick="submitReturnForm()" 
                        class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-md px-6 py-2 bg-indigo-600 text-base font-semibold text-white hover:bg-indigo-700 focus:outline-none transition-all transform hover:scale-105 sm:ml-0 sm:w-auto sm:text-sm"
                        style="background-color: #4f46e5 !important; color: white !important;">
                    <i class="fas fa-check mr-2"></i> Kembalikan ke Gudang
                </button>
                <button type="button" 
                        onclick="closeReturnModal()" 
                        class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none transition-all sm:mt-0 sm:ml-0 sm:w-auto sm:text-sm">
                    Batal
                </button>
            </div>
        </div>

<!-- Modal Selesai Masak -->
<div id="returnMasakModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeReturnMasakModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-teal-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-check-circle text-teal-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                            Selesai Masak (Kembali ke Gudang)
                        </h3>
                        <div class="mt-4 space-y-4">
                            <p class="text-sm text-gray-500">
                                Ban dengan nomor seri <span id="return_masak_nomor_seri" class="font-bold text-gray-900"></span> akan dikembalikan ke stok.
                            </p>
                            
                            <form id="returnMasakForm" method="POST">
                                @csrf
                                @method('PUT')
                                <input type="hidden" id="return_masak_ban_id" name="ban_id">
                                
                                <div>
                                    <label for="return_masak_lokasi" class="block text-sm font-medium text-gray-700 mb-2">
                                        Lokasi Penyimpanan <span class="text-red-500">*</span>
                                    </label>
                                    <select name="lokasi" id="return_masak_lokasi" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent" required>
                                        <option value="">-- Pilih Lokasi --</option>
                                        <option value="Ruko 10">Ruko 10</option>
                                        <option value="Garasi Pluit">Garasi Pluit</option>
                                    </select>
                                </div>

                                <div class="mt-4">
                                    <label for="return_masak_tanggal" class="block text-sm font-medium text-gray-700 mb-2">
                                        Tanggal Kembali <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_kembali" id="return_masak_tanggal" value="{{ date('Y-m-d') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-transparent" required>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse gap-3">
                <button type="button" 
                        onclick="submitReturnMasakForm()" 
                        class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-md px-6 py-2 bg-teal-600 text-base font-semibold text-white hover:bg-teal-700 focus:outline-none transition-all transform hover:scale-105 sm:ml-0 sm:w-auto sm:text-sm"
                        style="background-color: #0d9488 !important; color: white !important;">
                    Simpan
                </button>
                <button type="button" 
                        onclick="closeReturnMasakModal()" 
                        class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none transition-all sm:mt-0 sm:ml-0 sm:w-auto sm:text-sm">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Gunakan Ban Luar -->
<div id="usageModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeUsageModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="usageForm" method="POST" action="">
                @csrf
                @method('POST')
                <input type="hidden" name="ban_id" id="usage_ban_id" value="{{ old('ban_id') }}">
                <input type="hidden" name="ban_seri" id="usage_ban_seri" value="{{ old('ban_seri') }}">

                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                        Gunakan Ban: <span id="modal-ban-seri">{{ old('ban_seri') }}</span>
                    </h3>
                    
                    @if($errors->any())
                        <div class="mb-4 p-3 bg-red-50 border-l-4 border-red-500 text-red-700 text-xs rounded shadow-sm">
                            <p class="font-bold flex items-center mb-1">
                                <i class="fas fa-exclamation-circle mr-1 text-sm"></i>
                                Gagal menyimpan pemakaian:
                            </p>
                            <ul class="list-disc list-inside ml-2">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    
                    <div class="mb-4">
                        <label class="form-label-premium">Mobil</label>
                        <input type="hidden" name="mobil_id" id="mobil" required>
                        <button type="button" id="btn-mobil" class="btn-dropdown-premium" onclick="DropdownManager.toggle('mobil', this)">
                            <span class="block truncate" id="text-mobil">-- Pilih Mobil --</span>
                            <i class="fas fa-chevron-down text-gray-400"></i>
                        </button>
                        
                        <!-- Dropdown Content (Hidden Loop) -->
                        <div id="dropdown-content-mobil" class="hidden">
                            <div class="dropdown-search-container">
                                <input type="text" class="w-full border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 p-2" placeholder="Cari mobil..." onkeyup="DropdownManager.filter(this)">
                            </div>
                            <div class="dropdown-list">
                                <div class="dropdown-item" onclick="DropdownManager.select('mobil', '', '-- Pilih Mobil --')">-- Pilih Mobil --</div>
                                @foreach($mobils as $mobil)
                                    @php
                                        $displayPlat = $mobil->nomor_polisi;
                                        if (empty($displayPlat) && stripos($mobil->jenis, 'buntut') !== false) {
                                            $displayPlat = $mobil->no_kir ?? '-';
                                        }
                                        $displayText = ($displayPlat ?? '-') . ' (' . $mobil->merek . ' - ' . $mobil->jenis . ')';
                                        if (stripos($mobil->jenis, 'buntut') !== false) {
                                            $displayText .= ' - ' . ($mobil->lokasi ?? '-');
                                        }
                                    @endphp
                                    <div class="dropdown-item" 
                                         onclick="DropdownManager.select('mobil', '{{ $mobil->id }}', '{{ $displayText }}')"
                                         data-search="{{ strtolower($displayText) }}">
                                        {{ $displayText }}
                                    </div>
                                @endforeach
                                @foreach($alatBerats as $alatBerat)
                                    @php
                                        $displayText = $alatBerat->nama . ' (' . ($alatBerat->jenis ?? 'Alat Berat') . ' - ' . ($alatBerat->merk ?? '-') . ')';
                                        if ($alatBerat->warna) {
                                            $displayText .= ' - ' . $alatBerat->warna;
                                        }
                                        if ($alatBerat->lokasi) {
                                            $displayText .= ' - ' . $alatBerat->lokasi;
                                        }
                                    @endphp
                                    <div class="dropdown-item" 
                                         onclick="DropdownManager.select('mobil', 'alat_berat_{{ $alatBerat->id }}', '{{ $displayText }}')"
                                         data-search="{{ strtolower($displayText) }}">
                                        {{ $displayText }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label-premium">Penerima (Supir/Kenek)</label>
                        <input type="hidden" name="penerima_id" id="penerima">
                        <div class="relative" id="btn-penerima">
                            <input type="text" name="penerima_manual" id="text-penerima" class="form-input-premium w-full pr-10" placeholder="Ketik nama atau pilih..." autocomplete="off" onfocus="DropdownManager.open('penerima', this.parentElement)" oninput="document.getElementById('penerima').value=''">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </div>
                        </div>
                        
                        <!-- Dropdown Content (Hidden Loop) -->
                        <div id="dropdown-content-penerima" class="hidden">
                            <div class="dropdown-search-container">
                                <input type="text" class="w-full border-gray-300 rounded-lg text-sm focus:ring-blue-500 focus:border-blue-500 p-2" placeholder="Cari penerima..." onkeyup="DropdownManager.filter(this)">
                            </div>
                            <div class="dropdown-list">
                                <div class="dropdown-item" onclick="DropdownManager.select('penerima', '', '-- Pilih Penerima --')">-- Pilih Penerima --</div>
                                @foreach($karyawans as $karyawan)
                                    <div class="dropdown-item" 
                                         onclick="DropdownManager.select('penerima', '{{ $karyawan->id }}', '{{ $karyawan->nama_lengkap }}')"
                                         data-search="{{ strtolower($karyawan->nama_lengkap) }}">
                                        {{ $karyawan->nama_lengkap }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label-premium">Tanggal Pasang / Keluar</label>
                            <input type="date" name="tanggal_keluar" required value="{{ date('Y-m-d') }}" class="form-input-premium">
                        </div>
                        <div>
                            <label class="form-label-premium">Tanggal Digunakan</label>
                            <input type="date" name="tanggal_digunakan" value="{{ date('Y-m-d') }}" class="form-input-premium">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label-premium">Nomor Bukti Pakai</label>
                        <input type="text" name="nomor_bukti_pakai" class="form-input-premium w-full" placeholder="Contoh: P-26-08-2026" autocomplete="off">
                    </div>

                    <div class="mb-4">
                        <label class="form-label-premium">Keterangan</label>
                        <textarea name="keterangan" rows="3" class="form-input-premium" placeholder="Tambahkan catatan pemakaian..."></textarea>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-4 sm:px-6 sm:flex sm:flex-row-reverse gap-3">
                    <button type="submit" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-md px-6 py-2 bg-blue-600 text-base font-semibold text-white hover:bg-blue-700 focus:outline-none transition-all transform hover:scale-105 sm:ml-0 sm:w-auto sm:text-sm" style="background-color: #2563eb !important; color: white !important;">
                        Simpan
                    </button>
                    <button type="button" onclick="closeUsageModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-6 py-2 bg-white text-base font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none transition-all sm:mt-0 sm:ml-0 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    console.log('=== Stock Ban Script Loaded ===');
    
    // Global data for price lookup
    const pricelistData = @json($pricelistKanisirBans);
    console.log('pricelistData loaded:', pricelistData ? 'OK' : 'EMPTY');

    // DropdownManager - Must be defined BEFORE functions that use it
    const DropdownManager = {
        activeDropdownId: null,
        activeMenu: null,

        toggle: function(id, button) {
            if (this.activeDropdownId === id) {
                this.close();
                return;
            }
            this.open(id, button);
        },

        open: function(id, button) {
            this.close(); // Close existing

            // Create/Get Menu
            let menu = document.getElementById('dropdown-menu-overlay-' + id);
            if (!menu) {
                // Clone the content template
                const template = document.getElementById('dropdown-content-' + id);
                if (!template) return;

                menu = document.createElement('div');
                menu.id = 'dropdown-menu-overlay-' + id;
                menu.className = 'dropdown-menu-custom';
                menu.innerHTML = template.innerHTML;
                document.body.appendChild(menu);

                // Prevent click bubbling from menu
                menu.addEventListener('click', (e) => e.stopPropagation());
            }

            // Position it
            const rect = button.getBoundingClientRect();
            menu.style.width = rect.width + 'px';
            menu.style.left = rect.left + 'px';
            menu.style.top = (rect.bottom + window.scrollY) + 'px';
            menu.style.display = 'block';

            // Reset search
            const searchInput = menu.querySelector('input');
            if(searchInput) {
                searchInput.value = '';
                searchInput.focus();
                this.filter(searchInput); // Reset filter
            }

            this.activeDropdownId = id;
            this.activeMenu = menu;

            // Add scroll listener to update position
            window.addEventListener('scroll', this.reposition, true);
            window.addEventListener('resize', this.reposition);
        },

        close: function() {
            if (this.activeMenu) {
                this.activeMenu.style.display = 'none';
                this.activeDropdownId = null;
                this.activeMenu = null;
                window.removeEventListener('scroll', this.reposition, true);
                window.removeEventListener('resize', this.reposition);
            }
        },

        reposition: function() {
            if (!DropdownManager.activeDropdownId || !DropdownManager.activeMenu) return;
            // Find the button (re-query in case context changed?) - we assume button ID convention
            const button = document.getElementById('btn-' + DropdownManager.activeDropdownId);
            if(button) {
                const rect = button.getBoundingClientRect();
                DropdownManager.activeMenu.style.left = rect.left + 'px';
                DropdownManager.activeMenu.style.top = (rect.bottom + window.scrollY) + 'px';
                DropdownManager.activeMenu.style.width = rect.width + 'px';
            }
        },

        select: function(id, value, text) {
            const hiddenInput = document.getElementById(id);
            if (hiddenInput) {
                hiddenInput.value = value;
            }
            
            const textEl = document.getElementById('text-' + id);
            if (textEl) {
                if (textEl.tagName === 'INPUT') {
                    textEl.value = text;
                } else {
                    textEl.textContent = text;
                }
                textEl.classList.remove('text-gray-400');
            }
            
            this.close();

            // Custom trigger for kanisir vendor
            if (id === 'kanisir_vendor') {
                updateKanisirPrices(value);
            }
        },

        filter: function(input) {
            const term = input.value.toLowerCase();
            const items = input.closest('.dropdown-menu-custom').querySelectorAll('.dropdown-item');
            items.forEach(item => {
                const search = item.getAttribute('data-search') || '';
                if (!term || search.includes(term) || item.textContent.toLowerCase().includes(term)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
    };

    // Close dropdown on click outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('button[onclick^="DropdownManager.toggle"]') && 
            !e.target.closest('input[onfocus^="DropdownManager.open"]') &&
            !e.target.closest('.dropdown-menu-custom')) {
            DropdownManager.close();
        }
    });

    // Global Modal Functions - Must be outside DOMContentLoaded for onclick attributes
    function openUsageModal(id, seri, type) {
        console.log('openUsageModal called with:', id, seri, type);
        
        const modalBanSeri = document.getElementById('modal-ban-seri');
        const usageForm = document.getElementById('usageForm');
        const mobilInput = document.getElementById('mobil');
        const textMobil = document.getElementById('text-mobil');
        const penerimaInput = document.getElementById('penerima');
        const textPenerima = document.getElementById('text-penerima');
        const usageModal = document.getElementById('usageModal');
        
        console.log('Elements found:', {
            'modal-ban-seri': !!modalBanSeri,
            'usageForm': !!usageForm,
            'mobil': !!mobilInput,
            'text-mobil': !!textMobil,
            'penerima': !!penerimaInput,
            'text-penerima': !!textPenerima,
            'usageModal': !!usageModal
        });
        
        if (!usageModal) {
            console.error('usageModal element NOT FOUND!');
            return;
        }
        
        if (modalBanSeri) modalBanSeri.textContent = seri;
        if (usageForm) {
            if (type === 'batam') {
                usageForm.action = "{{ url('stock-ban-luar-batam') }}/" + id + "/use";
            } else {
                usageForm.action = "{{ url('stock-ban') }}/" + id + "/use";
            }
        }
        
        // Update hidden fields for persistence
        const banIdInput = document.getElementById('usage_ban_id');
        const banSeriInput = document.getElementById('usage_ban_seri');
        if (banIdInput) banIdInput.value = id;
        if (banSeriInput) banSeriInput.value = seri;
        
        // Reset or Restore selections
        if (mobilInput) mobilInput.value = '';
        if (textMobil) textMobil.textContent = '-- Pilih Mobil --';
        if (penerimaInput) penerimaInput.value = '';
        if (textPenerima) {
            if (textPenerima.tagName === 'INPUT') {
                textPenerima.value = '';
            } else {
                textPenerima.textContent = '-- Pilih Penerima --';
            }
        }
        
        const nomorBuktiPakaiInput = usageForm.querySelector('input[name="nomor_bukti_pakai"]');
        if (nomorBuktiPakaiInput) {
            nomorBuktiPakaiInput.value = '{{ $nextNomorBuktiPakai ?? "" }}';
        }
        
        console.log('About to show modal, current classes:', usageModal.className);
        usageModal.classList.remove('hidden');
        
        // Move modal to body to avoid parent container issues
        if (usageModal.parentElement !== document.body) {
            document.body.appendChild(usageModal);
        }
        
        // Force show with highest priority
        usageModal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
        
        console.log('Modal shown, new classes:', usageModal.className);
        console.log('Modal parent:', usageModal.parentElement.tagName);
        console.log('Modal computed style display:', window.getComputedStyle(usageModal).display);
        console.log('Modal bounding rect:', usageModal.getBoundingClientRect());
    }

    function closeUsageModal() {
        console.log('closeUsageModal called');
        const modal = document.getElementById('usageModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style'); // Remove inline styles
        }
        DropdownManager.close();
    }

    function openReturnModal(banId, nomorSeri, mobilPolisi, type) {
        console.log('openReturnModal called with:', banId, nomorSeri, mobilPolisi, type);
        
        const modal = document.getElementById('returnBanModal');
        if (!modal) {
            console.error('returnBanModal element NOT FOUND!');
            return;
        }

        document.getElementById('return_ban_id').value = banId;
        document.getElementById('return_nomor_seri').textContent = nomorSeri || '-';
        document.getElementById('return_mobil').textContent = mobilPolisi || '-';
        
        // Save the type in a data attribute on the form
        const form = document.getElementById('returnBanForm');
        if (form) {
            form.setAttribute('data-type', type || 'jakarta');
        }
        
        // Reset form
        document.getElementById('return_lokasi').value = '';
        
        const returnNomorBukti = document.getElementById('return_nomor_bukti');
        if (returnNomorBukti) {
            returnNomorBukti.value = "{{ $nextNomorBuktiKembali ?? '' }}";
        }
        
        document.getElementById('return_keterangan').value = '';
        
        // Show modal
        modal.classList.remove('hidden');

        // Move modal to body to avoid parent container issues
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        // Force show with highest priority
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeReturnModal() {
        console.log('closeReturnModal called');
        const modal = document.getElementById('returnBanModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style'); // Remove inline styles
        }
    }

    function submitReturnForm() {
        const banId = document.getElementById('return_ban_id').value;
        const lokasi = document.getElementById('return_lokasi').value;
        
        if (!lokasi) {
            alert('Mohon pilih lokasi penyimpanan!');
            return;
        }

        const form = document.getElementById('returnBanForm');
        const type = form.getAttribute('data-type') || 'jakarta';
        if (type === 'batam') {
            form.action = `{{ url('stock-ban-luar-batam') }}/${banId}/return`;
        } else {
            form.action = `{{ url('stock-ban') }}/${banId}/return`;
        }
        form.submit();
    }

    function openKanisirModal(e) {
        e.preventDefault();
        console.log('openKanisirModal called');
        
        const modal = document.getElementById('kanisirModal');
        if (!modal) {
            console.error('kanisirModal element NOT FOUND!');
            return;
        }

        // Reset vendor selection
        document.getElementById('kanisir_vendor').value = '';
        document.getElementById('text-kanisir_vendor').textContent = '-- Pilih Vendor --';
        
        const selectedCheckboxes = document.querySelectorAll('#tab-ban-luar .check-item:checked');
        const container = document.getElementById('kanisir_selected_ban_container');
        const totalSpan = document.getElementById('kanisir_total_terpilih');
        
        container.innerHTML = '';
        totalSpan.textContent = selectedCheckboxes.length;

        selectedCheckboxes.forEach(cb => {
            const row = cb.closest('tr');
            // Clone data from row and checkbox attributes
            const noSeriContent = row.cells[2].innerHTML; // Corrected index for Nomor Seri
            const merkUkuranContent = row.cells[4].innerHTML; // Corrected index for Merk & Ukuran
            const typeValue = cb.getAttribute('data-type') || '-';
            const banId = cb.value;

            const tr = document.createElement('tr');
            tr.className = "hover:bg-orange-50/30 transition-colors";
            tr.setAttribute('data-ban-id', banId);
            tr.setAttribute('data-ukuran', cb.getAttribute('data-ukuran') || '');
            tr.setAttribute('data-status-luar', cb.getAttribute('data-status-luar') || '');
            
            const td1 = document.createElement('td');
            td1.className = "px-4 py-3 whitespace-nowrap text-xs font-semibold text-gray-900";
            td1.innerHTML = noSeriContent;

            const td2 = document.createElement('td');
            td2.className = "px-4 py-3 whitespace-nowrap text-xs text-gray-600";
            td2.innerHTML = merkUkuranContent;

            const td3 = document.createElement('td');
            td3.className = "px-4 py-3 whitespace-nowrap text-xs text-gray-600";
            const typeSpan = document.createElement('span');
            typeSpan.className = "px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-medium";
            typeSpan.textContent = typeValue;
            td3.appendChild(typeSpan);

            const td4 = document.createElement('td');
            td4.className = "px-4 py-3 whitespace-nowrap text-xs text-gray-900 font-bold text-right kanisir-price-col";
            td4.innerHTML = `<span class="text-[10px] text-gray-400 font-normal mr-1">Rp</span>-`;

            tr.appendChild(td1);
            tr.appendChild(td2);
            tr.appendChild(td3);
            tr.appendChild(td4);
            container.appendChild(tr);
        });

        // If vendor already selected (unlikely on open, but for safety)
        const currentVendor = document.getElementById('kanisir_vendor').value;
        if (currentVendor) updateKanisirPrices(currentVendor);

        modal.classList.remove('hidden');

        // Move modal to body
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        // Force show
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeKanisirModal() {
        console.log('closeKanisirModal called');
        const modal = document.getElementById('kanisirModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
    }

    function submitKanisirForm(e) {
        e.preventDefault();
        
        const form = document.getElementById('bulk-masak-form');
        
        // Get values
        const invoice = document.getElementById('kanisir_invoice').value;
        const fakturVendor = document.getElementById('kanisir_faktur_vendor').value;
        const tanggal = document.getElementById('kanisir_tanggal').value;
        const vendor = document.getElementById('kanisir_vendor').value;
        const harga = document.getElementById('kanisir_harga').value;
        
        if (!tanggal || !vendor || !harga) {
            alert('Mohon lengkapi data Tanggal, Vendor, dan Harga.');
            return;
        }

        // Helper to append hidden input
        const appendHidden = (name, value) => {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        };

        // Append selected IDs
        const selectedCheckboxes = document.querySelectorAll('#tab-ban-luar .check-item:checked');
        if (selectedCheckboxes.length === 0) {
            alert('Pilih ban terlebih dahulu.');
            return;
        }

        selectedCheckboxes.forEach(cb => {
            appendHidden('ids[]', cb.value);
        });

        appendHidden('nomor_invoice', invoice);
        appendHidden('nomor_faktur_vendor', fakturVendor);
        appendHidden('tanggal_masuk_kanisir', tanggal);
        appendHidden('vendor', vendor);
        appendHidden('harga', harga);

        form.submit();
    }

    // KIRIM BAN FUNCTIONS
    function openKirimModal(id, seri, destination = 'Batam') {
        const modal = document.getElementById('kirimBanModal');
        const modalBanId = document.getElementById('kirim_ban_id');
        const modalNomorSeri = document.getElementById('kirim_nomor_seri');
        
        if (!modal) return;
        
        modalBanId.value = id;
        modalNomorSeri.textContent = seri || '-';
        document.getElementById('modal-title-kirim').textContent = 'Kirim Ke ' + destination + ': ';
        document.getElementById('kirim_destination').value = destination;
        
        // Reset dropdowns
        document.getElementById('kirim_penerima').value = '';
        const textKirimPenerima = document.getElementById('text-kirim_penerima');
        if (textKirimPenerima.tagName === 'INPUT') {
            textKirimPenerima.value = '';
        } else {
            textKirimPenerima.textContent = '-- Pilih Penerima --';
        }
        document.getElementById('kirim_kapal').value = '';
        document.getElementById('text-kirim_kapal').textContent = '-- Pilih Kapal --';
        document.getElementById('kirim_tanggal').value = new Date().toISOString().split('T')[0];
        
        const modalNomorKirim = document.getElementById('kirim_nomor');
        if (modalNomorKirim) {
            modalNomorKirim.value = "{{ $nextNomorBuktiKirim ?? '' }}";
        }
        
        document.getElementById('kirim_keterangan').value = '';

        modal.classList.remove('hidden');
        
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeKirimBanModal() {
        const modal = document.getElementById('kirimBanModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
        DropdownManager.close();
    }

    function submitKirimBanForm() {
        const banId = document.getElementById('kirim_ban_id').value;
        const penerimaId = document.getElementById('kirim_penerima').value;
        const penerimaManual = document.getElementById('text-kirim_penerima').value;
        const kapalId = document.getElementById('kirim_kapal').value;
        const tanggal = document.getElementById('kirim_tanggal').value;
        
        if (!penerimaId && !penerimaManual) { alert('Mohon pilih atau ketik penerima!'); return; }
        if (!kapalId) { alert('Mohon pilih kapal!'); return; }
        if (!tanggal) { alert('Mohon isi tanggal kirim!'); return; }

        const form = document.getElementById('kirimBanForm');
        const dest = document.getElementById('kirim_destination').value;
        if (dest === 'Tanjung Pinang') {
            form.action = `{{ url('stock-ban') }}/${banId}/kirim-tp`;
        } else {
            form.action = `{{ url('stock-ban') }}/${banId}/kirim`;
        }
        form.submit();
    }

    window.openKirimModal = openKirimModal;
    window.closeKirimBanModal = closeKirimBanModal;
    window.submitKirimBanForm = submitKirimBanForm;
    window.openReturnModal = openReturnModal;
    window.closeReturnModal = closeReturnModal;
    window.submitReturnForm = submitReturnForm;
    window.openUsageModal = openUsageModal;
    window.closeUsageModal = closeUsageModal;

    function updateKanisirPrices(vendorName) {
        if (!vendorName) return;
        
        const pricelist = pricelistData.find(p => p.vendor === vendorName);
        if (!pricelist) return;

        const rows = document.querySelectorAll('#kanisir_selected_ban_container tr');
        let totalHarga = 0;

        rows.forEach(row => {
            const ukuran = row.getAttribute('data-ukuran');
            const status = row.getAttribute('data-status-luar');
            
            // Map status to column suffix
            const suffix = status === 'kawat' ? 'kawat' : (status === 'benang' ? 'benang' : null);
            let harga = 0;
            
            if (suffix && ukuran) {
                const colName = `harga_${ukuran}_${suffix}`;
                harga = parseFloat(pricelist[colName]) || 0;
            }

            const priceCol = row.querySelector('.kanisir-price-col');
            if (priceCol) {
                priceCol.innerHTML = `<span class="text-[10px] text-gray-400 font-normal mr-1">Rp</span>${new Intl.NumberFormat('id-ID').format(harga)}`;
            }
            totalHarga += harga;
        });

        // Update the main harga input in the modal based on total selected prices
        // Fix: Controller expects unit price, so we provide unit price (average)
        const rowCount = rows.length;
        const unitPrice = rowCount > 0 ? (totalHarga / rowCount) : 0;

        document.getElementById('kanisir_harga').value = unitPrice;
    }

    function setCardFilter(filterType, isBatam = false) {
        currentCardFilter = filterType;
        
        // Visual updates
        document.querySelectorAll('.card-filter').forEach(card => {
            card.classList.remove('active-filter', 'ring-2');
            
            // Remove specific color rings
            card.classList.remove('ring-blue-400', 'ring-slate-400', 'ring-green-400', 'ring-purple-400', 'ring-emerald-400', 'ring-yellow-400', 'ring-red-400', 'ring-indigo-400', 'ring-orange-400', 'ring-teal-400', 'ring-cyan-400', 'ring-rose-400', 'ring-amber-400');
        });

        const cardId = isBatam ? 'card-batam-' + filterType : 'card-' + filterType;
        const activeCard = document.getElementById(cardId);
        if(activeCard) {
            activeCard.classList.add('active-filter', 'ring-2');
            
            // Add specific color ring based on type
            const colorMap = {
                'total': 'ring-blue-400',
                'valmet': 'ring-slate-400',
                'stok': 'ring-green-400',
                'terpakai': 'ring-purple-400',
                'sedang-dimasak': 'ring-orange-400',
                'asli': 'ring-emerald-400',
                'kanisir': 'ring-yellow-400',
                'afkir': 'ring-red-400',
                'garasi-pluit': 'ring-indigo-400',
                'ruko-10': 'ring-orange-400',
                'asli-stok': 'ring-teal-400',
                'dikirim': 'ring-cyan-400',
                'dikembalikan': 'ring-rose-400',
                'dijual': 'ring-amber-400',
                'gudang-batam': 'ring-indigo-400',
                'garasi-batam': 'ring-orange-400',
                'dikirim-tp': 'ring-teal-400',
                'rusak-stok': 'ring-red-400',
                'hilang': 'ring-gray-400'
            };
            activeCard.classList.add(colorMap[filterType]);
        }
        
        // Trigger search to apply filter
        const searchInput = document.getElementById('search-input');
        if(searchInput) {
            searchInput.dispatchEvent(new Event('input'));
        }
    }

    // Initialize after DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        console.log('=== DOMContentLoaded fired ===');
        
        // Tab Logic
        const tabs = document.querySelectorAll('.tab-btn');
        const contents = document.querySelectorAll('.tab-content');

        // Check for active tab from session or URL parameter
        const activeTabSession = "{{ session('active_tab') }}";
        const urlParams = new URLSearchParams(window.location.search);
        const activeTabUrl = urlParams.get('tab');
        
        let targetTabId = activeTabSession;
        if (!targetTabId && activeTabUrl) {
            targetTabId = (activeTabUrl === 'barang-lainnya') ? 'tab-barang-lainnya' : 
                         (activeTabUrl === 'ban-luar-batam' ? 'tab-ban-luar-batam' : 'tab-ban-luar');
        }

        if (targetTabId) {
             const targetTabBtn = document.querySelector(`.tab-btn[data-target="${targetTabId}"]`);
             if (targetTabBtn) {
                 setTimeout(() => targetTabBtn.click(), 100);
             }
        }


        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => t.classList.remove('active'));
                contents.forEach(c => c.classList.remove('active'));
                
                // Clear any active card filters when switching tabs
                currentCardFilter = 'total';
                document.querySelectorAll('.card-filter').forEach(card => {
                    card.classList.remove('active-filter', 'ring-2');
                    card.classList.remove('ring-blue-400', 'ring-green-400', 'ring-purple-400', 'ring-emerald-400', 'ring-yellow-400', 'ring-red-400', 'ring-indigo-400', 'ring-orange-400', 'ring-teal-400', 'ring-cyan-400', 'ring-rose-400', 'ring-amber-400');
                });
                
                // Active highlighting for default "total" card in the target tab
                const targetTabId = tab.dataset.target;
                const isBtm = targetTabId === 'tab-ban-luar-batam';
                const totalCardId = isBtm ? 'card-batam-total' : 'card-total';
                const totalCard = document.getElementById(totalCardId);
                if (totalCard) {
                    totalCard.classList.add('active-filter', 'ring-2', 'ring-blue-400');
                }

                tab.classList.add('active');
                document.getElementById(tab.dataset.target).classList.add('active');

                // Trigger search reset
                const searchInput = document.getElementById('search-input');
                if(searchInput) {
                    searchInput.value = '';
                    searchInput.dispatchEvent(new Event('input'));
                }
            });
        });

        // Toggle Tambah Stock Dropdown
        const dropdownBtn = document.getElementById('add-stock-dropdown-btn');
        const dropdownMenu = document.getElementById('add-stock-dropdown-menu');
        
        if (dropdownBtn && dropdownMenu) {
            dropdownBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                dropdownMenu.classList.toggle('hidden');
            });
            
            document.addEventListener('click', function(e) {
                if (!dropdownBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
                    dropdownMenu.classList.add('hidden');
                }
            });
        }

        // Bulk Action & Check All Logic (specific for Ban Luar)
        const bulkActionContainer = document.getElementById('bulk-action-container');
        
        function updateBulkButton() {
            if (!bulkActionContainer) return;
            const checkedCount = document.querySelectorAll('#tab-ban-luar .check-item:checked').length;
            
            if (checkedCount > 0) {
                bulkActionContainer.classList.remove('hidden');
            } else {
                bulkActionContainer.classList.add('hidden');
            }
        }

        // Listen for changes on the unique check-all box
        const checkAllBanLuar = document.getElementById('check-all-ban-luar');
        if (checkAllBanLuar) {
            checkAllBanLuar.addEventListener('change', function(e) {
                const isChecked = e.target.checked;
                // Only target check-items within the ban-luar tab to avoid cross-tab pollution
                const container = document.getElementById('tab-ban-luar');
                if(container) {
                    container.querySelectorAll('.check-item').forEach(item => {
                        item.checked = isChecked;
                    });
                }
                updateBulkButton();
            });
        }

        // Delegated listener for individual checkboxes
        document.getElementById('tab-ban-luar').addEventListener('change', function(e) {
            if (e.target.classList.contains('check-item')) {
                updateBulkButton();
            }
        });

        // Initialize state
        updateBulkButton();

        // Check if we need to re-open the usage modal (validation error)
        @if($errors->any() && old('ban_id'))
            const oldId = "{{ old('ban_id') }}";
            const oldSeri = "{{ old('ban_seri') }}";
            if (oldId && oldSeri) {
                console.log('Detected validation errors, re-opening usage modal for ban:', oldId);
                setTimeout(() => {
                    openUsageModal(oldId, oldSeri);
                    
                    // Try to restore Mobil and Penerima if selected
                    @if(old('mobil_id'))
                        const oldMobilId = "{{ old('mobil_id') }}";
                        // This bit is tricky because the labels are in the dropdown lists
                        // and we use a custom DropdownManager. We can manually set the label.
                        // For simplicity, we just set the ID and let the user re-select or we search the lists.
                        document.getElementById('mobil').value = oldMobilId;
                        // Ideally we'd find the text label too... 
                        // Let's at least show that SOMETHING was selected if we can't find the name
                        document.getElementById('text-mobil').textContent = 'Pilihan Sebelumnya (Mohon Pilih Lagi)';
                    @endif
                    
                    @if(old('penerima_id'))
                         const oldPenerimaId = "{{ old('penerima_id') }}";
                         document.getElementById('penerima').value = oldPenerimaId;
                         if (textPenerima.tagName === 'INPUT') {
                            textPenerima.value = 'Pilihan Sebelumnya (Mohon Pilih Lagi)';
                         } else {
                            textPenerima.textContent = 'Pilihan Sebelumnya (Mohon Pilih Lagi)';
                         }
                    @endif
                }, 500);
            }
        @endif

        // Event delegation for usage modal buttons
        document.addEventListener('click', function(e) {
            // Check if clicked element or its parent is btn-usage-modal
            const usageBtn = e.target.closest('.btn-usage-modal');
            if (usageBtn) {
                e.preventDefault();
                e.stopPropagation();
                const id = usageBtn.getAttribute('data-id');
                const seri = usageBtn.getAttribute('data-seri');
                const type = usageBtn.getAttribute('data-type') || 'jakarta';
                console.log('Opening usage modal:', id, seri, type); // Debug log
                openUsageModal(id, seri, type);
                return;
            }

            // Check if clicked element or its parent is btn-jual-modal
                        const lostBtn = e.target.closest('.btn-lost-modal');
            if (lostBtn) {
                e.preventDefault();
                e.stopPropagation();
                const id = lostBtn.getAttribute('data-id');
                const seri = lostBtn.getAttribute('data-seri');
                const type = lostBtn.getAttribute('data-type') || 'jakarta';
                console.log('Opening lost modal:', id, seri, type);
                openLostBanModal(id, seri, type);
                return;
            }

            const jualBtn = e.target.closest('.btn-jual-modal');
            if (jualBtn) {
                e.preventDefault();
                e.stopPropagation();
                const id = jualBtn.getAttribute('data-id');
                const seri = jualBtn.getAttribute('data-seri');
                console.log('Opening jual modal:', id, seri); // Debug log
                openJualBanModal(id, seri);
                return;
            }

            // Check if clicked element or its parent is btn-return-modal
            const returnBtn = e.target.closest('.btn-return-modal');
            if (returnBtn) {
                e.preventDefault();
                e.stopPropagation();
                const id = returnBtn.getAttribute('data-id');
                const seri = returnBtn.getAttribute('data-seri');
                const mobil = returnBtn.getAttribute('data-mobil');
                const type = returnBtn.getAttribute('data-type') || 'jakarta';
                console.log('Opening return modal:', id, seri, mobil, type); // Debug log
                openReturnModal(id, seri, mobil, type);
                return;
            }

            // Check if clicked element or its parent is btn-return-masak-modal
            const returnMasakBtn = e.target.closest('.btn-return-masak-modal');
            if (returnMasakBtn) {
                e.preventDefault();
                e.stopPropagation();
                const id = returnMasakBtn.getAttribute('data-id');
                const seri = returnMasakBtn.getAttribute('data-seri');
                console.log('Opening return masak modal:', id, seri); // Debug log
                openReturnMasakModal(id, seri);
                return;
            }

            // Check if clicking on modal backdrop or close button
            const usageModal = document.getElementById('usageModal');
            if (usageModal && !usageModal.classList.contains('hidden')) {
                // Check if clicked on backdrop (the semi-transparent overlay)
                if (e.target.classList.contains('bg-gray-500') && e.target.classList.contains('bg-opacity-75')) {
                    console.log('Clicked on backdrop');
                    closeUsageModal();
                    return;
                }
                
                // Check if clicked on Batal button
                if (e.target.textContent.trim() === 'Batal' && e.target.tagName === 'BUTTON') {
                    console.log('Clicked Batal button');
                    closeUsageModal();
                    return;
                }
            }

            // Check if clicking on modal backdrop or close button for Jual Ban
                        const lostBanModal = document.getElementById('lostBanModal');
            if (lostBanModal && !lostBanModal.classList.contains('hidden')) {
                if (e.target.classList.contains('bg-gray-500') && e.target.classList.contains('bg-opacity-75')) {
                    closeLostBanModal();
                    return;
                }
            }

            const jualBanModal = document.getElementById('jualBanModal');
            if (jualBanModal && !jualBanModal.classList.contains('hidden')) {
                if (e.target.classList.contains('bg-gray-500') && e.target.classList.contains('bg-opacity-75')) {
                    closeJualBanModal();
                    return;
                }
            }
        });
    });

    // Search functionality
    let currentCardFilter = 'total';

    (function() {
        const searchInput = document.getElementById('search-input');
        const clearButton = document.getElementById('clear-search');
        
        if (!searchInput || !clearButton) return;

        let searchTimeout;

        function performSearch() {
            const searchTerm = searchInput.value.toLowerCase().trim();
            const activeTab = document.querySelector('.tab-content.active');
            
            if (!activeTab) return;

            const tableRows = activeTab.querySelectorAll('tbody tr');
            const mobileCards = activeTab.querySelectorAll('.mobile-card');
            let visibleCount = 0;
            let rowNumber = 1;

            const isBarangLainnya = activeTab.id === 'tab-barang-lainnya';

            // Process Table Rows
            tableRows.forEach(row => {
                if (row.querySelector('td[colspan]')) {
                    row.style.display = 'none';
                    return;
                }

                let nomorSeri, merk, status, kondisi, mobil, tanggalDigunakan, penerima, lokasi;

                if (isBarangLainnya) {
                    nomorSeri = row.querySelector('td:nth-child(2)')?.textContent.toLowerCase() || '';
                    merk = row.querySelector('td:nth-child(3)')?.textContent.toLowerCase() || '';
                    status = '';
                    kondisi = '';
                    mobil = '';
                    tanggalDigunakan = '';
                    penerima = '';
                    lokasi = row.querySelector('td:nth-child(6)')?.textContent.toLowerCase() || '';
                } else {
                    nomorSeri = row.querySelector('td:nth-child(3)')?.textContent.toLowerCase() || '';
                    merk = row.querySelector('td:nth-child(5)')?.textContent.toLowerCase() || '';
                    const statusSpan = row.querySelector('td:nth-child(7) span');
                    status = statusSpan ? statusSpan.textContent.trim().toLowerCase() : '';
                    const kondisiSpan = row.querySelector('td:nth-child(6) span');
                    kondisi = kondisiSpan ? kondisiSpan.textContent.trim().toLowerCase() : '';
                    mobil = row.querySelector('td:nth-child(8)')?.textContent.toLowerCase() || '';
                    tanggalDigunakan = row.querySelector('td:nth-child(9)')?.textContent.toLowerCase() || '';
                    penerima = row.querySelector('td:nth-child(11)')?.textContent.toLowerCase() || '';
                    lokasi = row.querySelector('td:nth-child(12)')?.textContent.toLowerCase() || '';
                }

                const textMatch = nomorSeri.includes(searchTerm) || merk.includes(searchTerm) || lokasi.includes(searchTerm) || mobil.includes(searchTerm) || tanggalDigunakan.includes(searchTerm) || penerima.includes(searchTerm);
                let filterMatch = true;
                if (currentCardFilter !== 'total') {
                    if (currentCardFilter === 'stok') filterMatch = status === 'stok';
                    else if (currentCardFilter === 'terpakai') filterMatch = status === 'terpakai';
                    else if (currentCardFilter === 'sedang-dimasak') filterMatch = status === 'sedang dimasak';
                    else if (currentCardFilter === 'asli') filterMatch = kondisi === 'asli';
                    else if (currentCardFilter === 'kanisir') filterMatch = kondisi === 'kanisir' && status === 'stok' && (activeTab.id !== 'tab-ban-luar' || lokasi.includes('ruko 10'));
                    else if (currentCardFilter === 'afkir') filterMatch = kondisi === 'afkir' && (status === 'stok' || status === 'rusak');
                    else if (currentCardFilter === 'garasi-pluit') filterMatch = lokasi.includes('garasi pluit') && status === 'stok';
                    else if (currentCardFilter === 'ruko-10') filterMatch = lokasi.includes('ruko 10') && status === 'stok';
                    else if (currentCardFilter === 'gudang-batam') filterMatch = lokasi.includes('gudang batam') && status === 'stok';
                    else if (currentCardFilter === 'garasi-batam') filterMatch = lokasi.includes('garasi batam') && status === 'stok';
                    else if (currentCardFilter === 'asli-stok') filterMatch = kondisi === 'asli' && status === 'stok';
                    else if (currentCardFilter === 'dikirim') filterMatch = status === 'dikirim ke batam';
                    else if (currentCardFilter === 'dikirim-tp') filterMatch = status === 'dikirim ke tanjung pinang';
                    else if (currentCardFilter === 'dikembalikan') filterMatch = status === 'dikembalikan';
                    else if (currentCardFilter === 'dijual') filterMatch = status === 'dijual';
                    else if (currentCardFilter === 'rusak-stok') filterMatch = kondisi === 'rusak' && (status === 'stok' || status === 'rusak');
                    else if (currentCardFilter === 'hilang') filterMatch = status === 'hilang';
                }

                if (activeTab.id === 'tab-ban-luar') {
                    const isValmet = row.getAttribute('data-valmet') === '1';
                    filterMatch = filterMatch && (currentCardFilter === 'valmet' ? isValmet : !isValmet);
                }

                if ((textMatch || searchTerm === '') && filterMatch) {
                    row.style.display = '';
                    const numberCell = row.querySelector('.row-number');
                    if(numberCell) numberCell.textContent = rowNumber++;
                    if (window.innerWidth >= 768) visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Process Mobile Cards
            mobileCards.forEach(card => {
                let nomorSeri, merk, status, kondisi, lokasi;
                if (isBarangLainnya) {
                    nomorSeri = card.querySelector('h4')?.textContent.toLowerCase() || '';
                    merk = card.querySelector('p')?.textContent.toLowerCase() || '';
                    lokasi = merk;
                    status = '';
                    kondisi = '';
                } else {
                    nomorSeri = card.querySelector('h4')?.textContent.toLowerCase() || '';
                    merk = card.innerText.toLowerCase();
                    status = card.getAttribute('data-status') || '';
                    kondisi = card.getAttribute('data-kondisi') || '';
                    lokasi = card.getAttribute('data-lokasi') || '';
                }

                const textMatch = nomorSeri.includes(searchTerm) || merk.includes(searchTerm) || lokasi.includes(searchTerm);
                let filterMatch = true;
                if (currentCardFilter !== 'total') {
                    if (currentCardFilter === 'stok') filterMatch = status === 'stok';
                    else if (currentCardFilter === 'terpakai') filterMatch = status === 'terpakai';
                    else if (currentCardFilter === 'sedang-dimasak') filterMatch = status === 'sedang dimasak';
                    else if (currentCardFilter === 'asli') filterMatch = kondisi === 'asli';
                    else if (currentCardFilter === 'kanisir') filterMatch = kondisi === 'kanisir' && status === 'stok' && (activeTab.id !== 'tab-ban-luar' || lokasi.includes('ruko 10'));
                    else if (currentCardFilter === 'afkir') filterMatch = kondisi === 'afkir' && (status === 'stok' || status === 'rusak');
                    else if (currentCardFilter === 'garasi-pluit') filterMatch = lokasi.includes('garasi pluit') && status === 'stok';
                    else if (currentCardFilter === 'ruko-10') filterMatch = lokasi.includes('ruko 10') && status === 'stok';
                    else if (currentCardFilter === 'gudang-batam') filterMatch = lokasi.includes('gudang batam') && status === 'stok';
                    else if (currentCardFilter === 'garasi-batam') filterMatch = lokasi.includes('garasi batam') && status === 'stok';
                    else if (currentCardFilter === 'asli-stok') filterMatch = kondisi === 'asli' && status === 'stok';
                    else if (currentCardFilter === 'dikirim') filterMatch = status === 'dikirim ke batam';
                    else if (currentCardFilter === 'dikirim-tp') filterMatch = status === 'dikirim ke tanjung pinang';
                    else if (currentCardFilter === 'dikembalikan') filterMatch = status === 'dikembalikan';
                    else if (currentCardFilter === 'dijual') filterMatch = status === 'dijual';
                    else if (currentCardFilter === 'rusak-stok') filterMatch = kondisi === 'rusak' && (status === 'stok' || status === 'rusak');
                    else if (currentCardFilter === 'hilang') filterMatch = status === 'hilang';
                }

                if (activeTab.id === 'tab-ban-luar') {
                    const isValmet = card.getAttribute('data-valmet') === '1';
                    filterMatch = filterMatch && (currentCardFilter === 'valmet' ? isValmet : !isValmet);
                }

                if ((textMatch || searchTerm === '') && filterMatch) {
                    card.style.display = '';
                    if (window.innerWidth < 768) visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Show "no results" message if needed
            const tbody = activeTab.querySelector('tbody');
            let noResultsRow = tbody ? tbody.querySelector('.no-results-row') : null;
            const mobileNoResults = activeTab.querySelector('.mobile-no-results');
            
            if (visibleCount === 0) {
                if (window.innerWidth >= 768) {
                    if (tbody && !noResultsRow) {
                        noResultsRow = document.createElement('tr');
                        noResultsRow.className = 'no-results-row';
                        noResultsRow.innerHTML = `<td colspan="13" class="px-6 py-8 text-center"><p class="text-gray-500 font-medium">Tidak ada data ditemukan</p></td>`;
                        tbody.appendChild(noResultsRow);
                    }
                } else {
                    if (!mobileNoResults) {
                        const div = document.createElement('div');
                        div.className = 'mobile-no-results text-center py-8 text-gray-500';
                        div.innerHTML = '<i class="fas fa-search text-3xl mb-2"></i><p>Tidak ada data ditemukan</p>';
                        activeTab.appendChild(div);
                    }
                }
            } else {
                if (noResultsRow) noResultsRow.remove();
                if (mobileNoResults) mobileNoResults.remove();
            }

            clearButton.classList.toggle('hidden', searchTerm === '');
        }

        // Input event with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 300);
        });

        // Clear search
        clearButton.addEventListener('click', function() {
            searchInput.value = '';
            searchInput.focus();
            performSearch();
        });

        // Re-run search when tab changes
        const tabButtons = document.querySelectorAll('.tab-btn');
        tabButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                // Wait for tab content to be visible
                setTimeout(performSearch, 50);
            });
        });
        
        // Expose performSearch to external calls (if needed)
        window.performSearch = performSearch;
        performSearch();
    })();

    // Masak Return Functions
    function openReturnMasakModal(id, seri) {
        console.log('openReturnMasakModal called with:', id, seri);
        
        const returnMasakModal = document.getElementById('returnMasakModal');
        const modalBanId = document.getElementById('return_masak_ban_id');
        const modalNomorSeri = document.getElementById('return_masak_nomor_seri');
        const modalLokasi = document.getElementById('return_masak_lokasi');
        const modalTanggal = document.getElementById('return_masak_tanggal');
        
        console.log('Elements found:', {
            'returnMasakModal': !!returnMasakModal,
            'return_masak_ban_id': !!modalBanId,
            'return_masak_nomor_seri': !!modalNomorSeri,
            'return_masak_lokasi': !!modalLokasi,
            'return_masak_tanggal': !!modalTanggal
        });
        
        if (!returnMasakModal) {
            console.error('returnMasakModal element NOT FOUND!');
            return;
        }
        
        if (modalBanId) modalBanId.value = id;
        if (modalNomorSeri) modalNomorSeri.textContent = seri || '-';
        if (modalLokasi) modalLokasi.value = '';
        
        // Set tanggal to today
        if (modalTanggal) {
            const today = new Date().toISOString().split('T')[0];
            modalTanggal.value = today;
        }
        
        console.log('About to show modal, current classes:', returnMasakModal.className);
        returnMasakModal.classList.remove('hidden');
        
        // Move modal to body to avoid parent container issues
        if (returnMasakModal.parentElement !== document.body) {
            document.body.appendChild(returnMasakModal);
        }
        
        // Force show with highest priority
        returnMasakModal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
        
        console.log('Modal shown, new classes:', returnMasakModal.className);
        console.log('Modal parent:', returnMasakModal.parentElement.tagName);
        console.log('Modal computed style display:', window.getComputedStyle(returnMasakModal).display);
    }

    function closeReturnMasakModal() {
        console.log('closeReturnMasakModal called');
        const modal = document.getElementById('returnMasakModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style'); // Remove inline styles
        }
    }

    function submitReturnMasakForm() {
        const banId = document.getElementById('return_masak_ban_id').value;
        const lokasi = document.getElementById('return_masak_lokasi').value;
        const tanggal = document.getElementById('return_masak_tanggal').value;
        
        if (!lokasi) {
            alert('Mohon pilih lokasi penyimpanan!');
            return;
        }
        
        if (!tanggal) {
            alert('Mohon isi tanggal kembali!');
            return;
        }

        const form = document.getElementById('returnMasakForm');
        form.action = `{{ url('stock-ban') }}/${banId}/return-masak`;
        form.submit();
    }

    // Return To Shop Functions
    function openReturnToShopModal(id, seri) {
        const modal = document.getElementById('returnToShopModal');
        const modalBanId = document.getElementById('return_shop_ban_id');
        const modalNomorSeri = document.getElementById('return_shop_nomor_seri');
        const modalTanggal = document.getElementById('return_shop_tanggal');
        const modalNamaToko = document.getElementById('return_shop_nama_toko');
        const modalKeterangan = document.getElementById('return_shop_keterangan');

        if (!modal) return;

        modalBanId.value = id;
        modalNomorSeri.textContent = seri || '-';
        modalTanggal.value = new Date().toISOString().split('T')[0];
        modalNamaToko.value = '';
        modalKeterangan.value = '';

        modal.classList.remove('hidden');
        
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeReturnToShopModal() {
        const modal = document.getElementById('returnToShopModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
    }

    function submitReturnToShopForm() {
        const banId = document.getElementById('return_shop_ban_id').value;
        const tanggal = document.getElementById('return_shop_tanggal').value;
        
        if (!tanggal) {
            alert('Mohon isi tanggal kembali!');
            return;
        }

        const form = document.getElementById('returnToShopForm');
        form.action = `{{ url('stock-ban') }}/${banId}/return-to-shop`;
        form.submit();
    }

    // Expose functions to global window object
    window.openReturnMasakModal = openReturnMasakModal;
    window.closeReturnMasakModal = closeReturnMasakModal;
    window.submitReturnMasakForm = submitReturnMasakForm;
    window.openReturnToShopModal = openReturnToShopModal;
    window.closeReturnToShopModal = closeReturnToShopModal;
    window.submitReturnToShopForm = submitReturnToShopForm;

    // Additional event listener for the new Kirim button
    document.addEventListener('click', function(e) {
        const kirimBtn = e.target.closest('.btn-kirim-modal') || e.target.closest('.btn-kirim-tp-modal');
        if (kirimBtn) {
            e.preventDefault();
            const id = kirimBtn.getAttribute('data-id');
            const seri = kirimBtn.getAttribute('data-seri');
            const dest = kirimBtn.getAttribute('data-destination') || 'Batam';
            openKirimModal(id, seri, dest);
        }

        const returnShopBtn = e.target.closest('.btn-return-shop-modal');
        if (returnShopBtn) {
            e.preventDefault();
            const id = returnShopBtn.getAttribute('data-id');
            const seri = returnShopBtn.getAttribute('data-seri');
            openReturnToShopModal(id, seri);
        }

        const restoreStockBtn = e.target.closest('.btn-restore-stock-modal');
        if (restoreStockBtn) {
            e.preventDefault();
            const id = restoreStockBtn.getAttribute('data-id');
            const seri = restoreStockBtn.getAttribute('data-seri');
            openRestoreStockModal(id, seri);
        }
    });

    // Restore To Stock Functions
    function openRestoreStockModal(id, seri) {
        const modal = document.getElementById('restoreStockModal');
        const modalBanId = document.getElementById('restore_stock_ban_id');
        const modalNomorSeri = document.getElementById('restore_stock_nomor_seri');
        const modalLokasi = document.getElementById('restore_stock_lokasi');

        if (!modal) return;

        modalBanId.value = id;
        modalNomorSeri.textContent = seri || '-';
        modalLokasi.value = '';

        modal.classList.remove('hidden');
        
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeRestoreStockModal() {
        const modal = document.getElementById('restoreStockModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
    }

    function submitRestoreStockForm() {
        const banId = document.getElementById('restore_stock_ban_id').value;
        const lokasi = document.getElementById('restore_stock_lokasi').value;
        
        if (!lokasi) {
            alert('Mohon pilih lokasi penyimpanan!');
            return;
        }

        const form = document.getElementById('restoreStockForm');
        form.action = `{{ url('stock-ban') }}/${banId}/restore-to-stock`;
        form.submit();
    }

    // Jual Ban Functions
    function openJualBanModal(id, seri) {
        const modal = document.getElementById('jualBanModal');
        const modalBanId = document.getElementById('jual_ban_id');
        const modalNomorSeri = document.getElementById('jual_nomor_seri');
        const modalPembeli = document.getElementById('jual_pembeli');
        const modalHarga = document.getElementById('jual_harga');

        if (!modal) return;

        modalBanId.value = id;
        modalNomorSeri.textContent = seri || '-';
        modalPembeli.value = '';
        modalHarga.value = '';
        
        const modalNomorBuktiJual = document.getElementById('jual_nomor_bukti_jual');
        if (modalNomorBuktiJual) {
            modalNomorBuktiJual.value = "{{ $nextNomorBuktiJual ?? '' }}";
        }
        document.getElementById('jual_tanggal').value = new Date().toISOString().split('T')[0];
        document.getElementById('jual_keterangan').value = '';

        modal.classList.remove('hidden');
        
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

        // Lost Ban Functions
    function openLostBanModal(id, seri, type = 'jakarta') {
        const modal = document.getElementById('lostBanModal');
        const modalBanId = document.getElementById('lost_ban_id');
        const modalBanType = document.getElementById('lost_ban_type');
        const modalNomorSeri = document.getElementById('lost_nomor_seri');
        const modalTanggal = document.getElementById('lost_tanggal');
        const modalKeterangan = document.getElementById('lost_keterangan');

        if (!modal) return;

        modalBanId.value = id;
        modalBanType.value = type;
        modalNomorSeri.textContent = seri || '-';
        modalTanggal.value = new Date().toISOString().split('T')[0];
        modalKeterangan.value = '';

        modal.classList.remove('hidden');
        
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
    }

    function closeLostBanModal() {
        const modal = document.getElementById('lostBanModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
    }

    function submitLostBanForm() {
        const banId = document.getElementById('lost_ban_id').value;
        const type = document.getElementById('lost_ban_type').value;
        const form = document.getElementById('lostBanForm');
        
        if (type === 'batam') {
            form.action = `{{ url('stock-ban-luar-batam') }}/${banId}/hilang`;
        } else {
            form.action = `{{ url('stock-ban') }}/${banId}/hilang`;
        }
        form.submit();
    }

    window.openLostBanModal = openLostBanModal;
    window.closeLostBanModal = closeLostBanModal;
    window.submitLostBanForm = submitLostBanForm;

function closeJualBanModal() {
        const modal = document.getElementById('jualBanModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style');
        }
    }

    function submitJualBanForm() {
        const banId = document.getElementById('jual_ban_id').value;
        const pembeli = document.getElementById('jual_pembeli').value;
        const harga = document.getElementById('jual_harga').value;
        
        if (!pembeli) {
            alert('Mohon isi nama pembeli!');
            return;
        }
        
        if (!harga) {
            alert('Mohon isi harga jual!');
            return;
        }

        const form = document.getElementById('jualBanForm');
        form.action = `{{ url('stock-ban') }}/${banId}/jual`;
        form.submit();
    }

    window.openJualBanModal = openJualBanModal;
    window.closeJualBanModal = closeJualBanModal;
    window.submitJualBanForm = submitJualBanForm;

    window.openRestoreStockModal = openRestoreStockModal;
    window.closeRestoreStockModal = closeRestoreStockModal;
    window.submitRestoreStockForm = submitRestoreStockForm;

</script>

<!-- Modal Kirim Ke Batam -->
<div id="kirimBanModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeKirimBanModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="kirimBanForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="ban_id" id="kirim_ban_id">
                <input type="hidden" name="destination" id="kirim_destination">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-truck-loading text-blue-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                <span id="modal-title-kirim">Kirim Ke Batam: </span><span id="kirim_nomor_seri" class="text-blue-600 font-bold"></span>
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="form-label-premium">Penerima <span class="text-red-500">*</span></label>
                                    <input type="hidden" name="penerima_id" id="kirim_penerima">
                                    <div class="relative" id="btn-kirim_penerima">
                                        <input type="text" name="penerima_manual" id="text-kirim_penerima" class="form-input-premium w-full pr-10" placeholder="Ketik nama atau pilih..." autocomplete="off" onfocus="DropdownManager.open('kirim_penerima', this.parentElement)" oninput="document.getElementById('kirim_penerima').value=''">
                                        <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                            <i class="fas fa-chevron-down text-gray-400"></i>
                                        </div>
                                    </div>
                                    <div id="dropdown-content-kirim_penerima" class="hidden">
                                        <div class="dropdown-search-container">
                                            <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari penerima..." onkeyup="DropdownManager.filter(this)">
                                        </div>
                                        <div class="dropdown-list">
                                            @foreach($karyawans as $karyawan)
                                                <div class="dropdown-item" onclick="DropdownManager.select('kirim_penerima', '{{ $karyawan->id }}', '{{ $karyawan->nama_lengkap }}')">
                                                    {{ $karyawan->nama_lengkap }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label-premium">Kapal <span class="text-red-500">*</span></label>
                                    <input type="hidden" name="kapal_id" id="kirim_kapal" required>
                                    <button type="button" id="btn-kirim_kapal" class="form-input-premium flex justify-between items-center bg-white" onclick="DropdownManager.toggle('kirim_kapal', this)">
                                        <span class="block truncate" id="text-kirim_kapal">-- Pilih Kapal --</span>
                                        <i class="fas fa-chevron-down text-gray-400"></i>
                                    </button>
                                    <div id="dropdown-content-kirim_kapal" class="hidden">
                                        <div class="dropdown-search-container">
                                            <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari kapal..." onkeyup="DropdownManager.filter(this)">
                                        </div>
                                        <div class="dropdown-list">
                                            @foreach($kapals as $kapal)
                                                <div class="dropdown-item" onclick="DropdownManager.select('kirim_kapal', '{{ $kapal->id }}', '{{ $kapal->nama_kapal }}')">
                                                    {{ $kapal->nama_kapal }}
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label for="kirim_tanggal" class="form-label-premium">Tanggal Kirim <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal_kirim" id="kirim_tanggal" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div>
                                    <label for="kirim_nomor" class="form-label-premium">Nomor Bukti Kirim</label>
                                    <input type="text" name="nomor_kirim" id="kirim_nomor" class="form-input-premium" placeholder="Contoh: B260100001" autocomplete="off">
                                </div>

                                <div>
                                    <label for="kirim_keterangan" class="form-label-premium">Keterangan</label>
                                    <textarea name="keterangan" id="kirim_keterangan" class="form-input-premium" rows="2" placeholder="Catatan tambahan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitKirimBanForm()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" style="background-color: #2563eb !important; color: white !important;">
                        Kirim
                    </button>
                    <button type="button" onclick="closeKirimBanModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kembalikan Ke Toko -->
<div id="returnToShopModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeReturnToShopModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="returnToShopForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="ban_id" id="return_shop_ban_id">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-undo-alt text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Kembalikan Ke Toko: <span id="return_shop_nomor_seri" class="text-red-600 font-bold"></span>
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="return_shop_tanggal" class="form-label-premium">Tanggal Kembali <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal_kembali" id="return_shop_tanggal" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div>
                                    <label for="return_shop_nama_toko" class="form-label-premium">Nama Toko</label>
                                    <input type="text" name="nama_toko" id="return_shop_nama_toko" class="form-input-premium" placeholder="Nama toko pengembalian...">
                                </div>

                                <div>
                                    <label for="return_shop_keterangan" class="form-label-premium">Keterangan / Alasan</label>
                                    <textarea name="keterangan_kembali" id="return_shop_keterangan" class="form-input-premium" rows="2" placeholder="Catatan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitReturnToShopForm()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" style="background-color: #dc2626 !important; color: white !important;">
                        Kembalikan
                    </button>
                    <button type="button" onclick="closeReturnToShopModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Jadikan Stok Kembali -->
<div id="restoreStockModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeRestoreStockModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="restoreStockForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="ban_id" id="restore_stock_ban_id">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-undo text-green-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Kembalikan Jadi Stok: <span id="restore_stock_nomor_seri" class="text-green-600 font-bold"></span>
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="form-label-premium">Lokasi Penyimpanan <span class="text-red-500">*</span></label>
                                    <select name="lokasi" id="restore_stock_lokasi" class="form-input-premium" required>
                                        <option value="">-- Pilih Lokasi --</option>
                                        <option value="Garasi Pluit">Garasi Pluit</option>
                                        <option value="Ruko 10">Ruko 10</option>
                                        <option value="Ruko 9">Ruko 9</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="restore_stock_keterangan" class="form-label-premium">Keterangan (Opsional)</label>
                                    <textarea name="keterangan" id="restore_stock_keterangan" class="form-input-premium" rows="2" placeholder="Catatan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitRestoreStockForm()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" style="background-color: #16a34a !important; color: white !important;">
                        Jadikan Stok
                    </button>
                    <button type="button" onclick="closeRestoreStockModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Jual Ban -->
<div id="jualBanModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeJualBanModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="jualBanForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="ban_id" id="jual_ban_id">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-amber-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-shopping-cart text-amber-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Jual Ban: <span id="jual_nomor_seri" class="font-bold text-amber-600"></span>
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label class="form-label-premium">Nama Pembeli <span class="text-red-500">*</span></label>
                                    <input type="text" name="pembeli" id="jual_pembeli" class="form-input-premium" placeholder="Nama pembeli..." required>
                                </div>

                                <div>
                                    <label class="form-label-premium">Harga Jual <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <span class="text-gray-500 sm:text-sm">Rp</span>
                                        </div>
                                        <input type="number" name="harga_jual" id="jual_harga" class="form-input-premium" style="padding-left: 3rem !important;" placeholder="0" min="0" required>
                                    </div>
                                </div>

                                <div>
                                    <label class="form-label-premium">Nomor Bukti Jual</label>
                                    <input type="text" name="nomor_bukti_jual" id="jual_nomor_bukti_jual" class="form-input-premium" placeholder="Contoh: J260100001" autocomplete="off">
                                </div>

                                <div>
                                    <label for="jual_tanggal" class="form-label-premium">Tanggal Jual <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal_jual" id="jual_tanggal" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div>
                                    <label for="jual_keterangan" class="form-label-premium">Keterangan (Opsional)</label>
                                    <textarea name="keterangan_jual" id="jual_keterangan" class="form-input-premium" rows="2" placeholder="Catatan tambahan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitJualBanForm()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-amber-600 text-base font-medium text-white hover:bg-amber-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" style="background-color: #d97706 !important; color: white !important;">
                        Jual Sekarang
                    </button>
                    <button type="button" onclick="closeJualBanModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tandai Ban Hilang -->
<div id="lostBanModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeLostBanModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="lostBanForm" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="ban_id" id="lost_ban_id">
                <input type="hidden" name="ban_type" id="lost_ban_type">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-question-circle text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Tandai Ban Sebagai Hilang: <span id="lost_nomor_seri" class="font-bold text-red-600"></span>
                            </h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="lost_tanggal" class="form-label-premium">Tanggal Kehilangan <span class="text-red-500">*</span></label>
                                    <input type="date" name="tanggal_hilang" id="lost_tanggal" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                                </div>

                                <div>
                                    <label for="lost_keterangan" class="form-label-premium">Keterangan / Alasan (Opsional)</label>
                                    <textarea name="keterangan_hilang" id="lost_keterangan" class="form-input-premium" rows="3" placeholder="Catatan detail kehilangan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="button" onclick="submitLostBanForm()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm" style="background-color: #dc2626 !important; color: white !important;">
                        Tandai Hilang
                    </button>
                    <button type="button" onclick="closeLostBanModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Gunakan Stock (Generic untuk barang lainnya) -->
<div id="stockUsageModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeStockUsageModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="stockUsageForm" method="POST" action="{{ route('stock-ban.store-quantity-usage') }}">
                @csrf
                <input type="hidden" name="item_id" id="usage_item_id">
                <input type="hidden" name="item_jenis" id="usage_item_jenis">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                        Gunakan <span id="usage_display_jenis"></span>: <span id="usage_display_nama" class="font-bold text-blue-600"></span>
                    </h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label for="usage_qty" class="form-label-premium">Jumlah yang Dipakai <span class="text-red-500">*</span> (Max: <span id="usage_max_qty">0</span>)</label>
                            <input type="number" name="qty" id="usage_qty" class="form-input-premium" min="1" required>
                        </div>

                        <div>
                            <label class="form-label-premium">Penerima <span class="text-red-500">*</span></label>
                            <input type="hidden" name="penerima_id" id="usage_penerima">
                            <div class="relative" id="btn-usage_penerima">
                                <input type="text" name="penerima_manual" id="text-usage_penerima" class="form-input-premium w-full pr-10" placeholder="Ketik nama atau pilih..." autocomplete="off" onfocus="DropdownManager.open('usage_penerima', this.parentElement)" oninput="document.getElementById('usage_penerima').value=''">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                    <i class="fas fa-chevron-down text-gray-400"></i>
                                </div>
                            </div>
                            <div id="dropdown-content-usage_penerima" class="hidden">
                                <div class="dropdown-search-container">
                                    <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari penerima..." onkeyup="DropdownManager.filter(this)">
                                </div>
                                <div class="dropdown-list">
                                    @foreach($karyawans as $karyawan)
                                        <div class="dropdown-item" onclick="DropdownManager.select('usage_penerima', '{{ $karyawan->id }}', '{{ $karyawan->nama_lengkap }}')" data-search="{{ strtolower($karyawan->nama_lengkap) }}">
                                            {{ $karyawan->nama_lengkap }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label-premium">Gudang</label>
                            <input type="hidden" name="gudang_id" id="usage_gudang">
                            <button type="button" id="btn-usage_gudang" class="form-input-premium flex justify-between items-center bg-white" onclick="DropdownManager.toggle('usage_gudang', this)">
                                <span class="block truncate" id="text-usage_gudang">-- Pilih Gudang --</span>
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </button>
                            <div id="dropdown-content-usage_gudang" class="hidden">
                                <div class="dropdown-search-container">
                                    <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari gudang..." onkeyup="DropdownManager.filter(this)">
                                </div>
                                <div class="dropdown-list">
                                    <div class="dropdown-item" onclick="DropdownManager.select('usage_gudang', '', '-- Pilih Gudang --')">-- Pilih Gudang --</div>
                                    @foreach($masterGudangBans as $gudang)
                                        <div class="dropdown-item" onclick="DropdownManager.select('usage_gudang', '{{ $gudang->id }}', '{{ $gudang->nama_gudang }}')" data-search="{{ strtolower($gudang->nama_gudang) }}">
                                            {{ $gudang->nama_gudang }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label-premium">Kapal</label>
                            <input type="hidden" name="kapal_id" id="usage_kapal">
                            <button type="button" id="btn-usage_kapal" class="form-input-premium flex justify-between items-center bg-white" onclick="DropdownManager.toggle('usage_kapal', this)">
                                <span class="block truncate" id="text-usage_kapal">-- Pilih Kapal --</span>
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </button>
                            <div id="dropdown-content-usage_kapal" class="hidden">
                                <div class="dropdown-search-container">
                                    <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari kapal..." onkeyup="DropdownManager.filter(this)">
                                </div>
                                <div class="dropdown-list">
                                    <div class="dropdown-item" onclick="DropdownManager.select('usage_kapal', '', '-- Pilih Kapal --')">-- Pilih Kapal --</div>
                                    @foreach($kapals as $kapal)
                                        <div class="dropdown-item" onclick="DropdownManager.select('usage_kapal', '{{ $kapal->id }}', '{{ $kapal->nama_kapal }}')" data-search="{{ strtolower($kapal->nama_kapal) }}">
                                            {{ $kapal->nama_kapal }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label-premium">Mobil</label>
                            <input type="hidden" name="mobil_id" id="usage_mobil">
                            <button type="button" id="btn-usage_mobil" class="form-input-premium flex justify-between items-center bg-white" onclick="DropdownManager.toggle('usage_mobil', this)">
                                <span class="block truncate" id="text-usage_mobil">-- Pilih Mobil --</span>
                                <i class="fas fa-chevron-down text-gray-400"></i>
                            </button>
                            <div id="dropdown-content-usage_mobil" class="hidden">
                                <div class="dropdown-search-container">
                                    <input type="text" class="w-full border-gray-300 rounded-lg text-sm p-2" placeholder="Cari mobil..." onkeyup="DropdownManager.filter(this)">
                                </div>
                                <div class="dropdown-list">
                                    <div class="dropdown-item" onclick="DropdownManager.select('usage_mobil', '', '-- Pilih Mobil --')">-- Pilih Mobil --</div>
                                    @foreach($mobils as $mobil)
                                        @php
                                            $displayPlat = $mobil->nomor_polisi;
                                            if (empty($displayPlat) && $mobil->jenis && stripos($mobil->jenis, 'buntut') !== false) {
                                                $displayPlat = $mobil->no_kir ?? '-';
                                            }
                                        @endphp
                                        <div class="dropdown-item" onclick="DropdownManager.select('usage_mobil', '{{ $mobil->id }}', '{{ $displayPlat }} - {{ $mobil->jenis }}')" data-search="{{ strtolower($displayPlat . ' ' . $mobil->jenis) }}">
                                            {{ $displayPlat }} - {{ $mobil->jenis }}
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="form-label-premium">Tanggal Digunakan <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal_digunakan" id="usage_tanggal_digunakan" class="form-input-premium" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div>
                            <label for="usage_keterangan" class="form-label-premium">Keterangan</label>
                            <textarea name="keterangan" id="usage_keterangan" class="form-input-premium" rows="2" placeholder="Catatan pemakaian..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan Pemakaian
                    </button>
                    <button type="button" onclick="closeStockUsageModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Export Opname -->
<div id="exportOpnameModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeExportOpnameModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form action="{{ route('stock-ban.export-opname') }}" method="GET">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4" id="modal-title">
                        Export Excel Opname Ban Luar
                    </h3>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="form-label-premium">Bulan</label>
                                <select name="bulan" class="form-input-premium w-full" required>
                                    @for($m=1; $m<=12; $m++)
                                        <option value="{{ str_pad($m, 2, '0', STR_PAD_LEFT) }}" {{ date('m') == str_pad($m, 2, '0', STR_PAD_LEFT) ? 'selected' : '' }}>
                                            {{ date('F', mktime(0, 0, 0, $m, 1)) }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label class="form-label-premium">Tahun</label>
                                <select name="tahun" class="form-input-premium w-full" required>
                                    @for($y=date('Y')-2; $y<=date('Y')+1; $y++)
                                        <option value="{{ $y }}" {{ date('Y') == $y ? 'selected' : '' }}>
                                            {{ $y }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <p class="text-sm text-gray-500 mt-2">
                            Laporan ini akan mengunduh daftar seluruh Ban Luar (termasuk Batam) yang saat ini berstatus <b>Stok</b> dan <b>Rusak</b> (belum terpakai) untuk keperluan cek fisik opname.
                        </p>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse gap-2">
                    <button type="submit" onclick="closeExportOpnameModal()" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-emerald-600 text-base font-medium text-white hover:bg-emerald-700 focus:outline-none sm:ml-3 sm:w-auto sm:text-sm">
                        <i class="fas fa-download mr-2 mt-1"></i> Download Excel
                    </button>
                    <button type="button" onclick="closeExportOpnameModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openExportOpnameModal() {
        const modal = document.getElementById('exportOpnameModal');
        if (modal) {
            modal.classList.remove('hidden');
            if (modal.parentElement !== document.body) {
                document.body.appendChild(modal);
            }
        }
    }

    function closeExportOpnameModal() {
        const modal = document.getElementById('exportOpnameModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function openStockUsageModal(id, jenis, nama, qty) {
        console.log('openStockUsageModal called with:', {id, jenis, nama, qty});
        
        const modal = document.getElementById('stockUsageModal');
        if (!modal) {
            console.error('stockUsageModal element NOT FOUND!');
            return;
        }

        document.getElementById('usage_item_id').value = id;
        document.getElementById('usage_item_jenis').value = jenis;
        document.getElementById('usage_display_jenis').textContent = jenis;
        document.getElementById('usage_display_nama').textContent = nama;
        document.getElementById('usage_max_qty').textContent = qty;
        document.getElementById('usage_qty').max = qty;
        document.getElementById('usage_qty').value = 1;
        
        // Reset selections
        document.getElementById('usage_penerima').value = '';
        const textUsagePenerima = document.getElementById('text-usage_penerima');
        if (textUsagePenerima) {
            if (textUsagePenerima.tagName === 'INPUT') {
                textUsagePenerima.value = '';
            } else {
                textUsagePenerima.textContent = '-- Pilih Penerima --';
            }
        }

        document.getElementById('usage_gudang').value = '';
        const textUsageGudang = document.getElementById('text-usage_gudang');
        if (textUsageGudang) textUsageGudang.textContent = '-- Pilih Gudang --';

        document.getElementById('usage_kapal').value = '';
        const textUsageKapal = document.getElementById('text-usage_kapal');
        if (textUsageKapal) textUsageKapal.textContent = '-- Pilih Kapal --';

        document.getElementById('usage_mobil').value = '';
        const textUsageMobil = document.getElementById('text-usage_mobil');
        if (textUsageMobil) textUsageMobil.textContent = '-- Pilih Mobil --';

        document.getElementById('usage_keterangan').value = '';
        document.getElementById('usage_tanggal_digunakan').value = new Date().toISOString().split('T')[0];

        // Show modal with premium handling
        modal.classList.remove('hidden');
        
        // Move modal to body to avoid parent container issues
        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }
        
        // Force show with highest priority
        modal.setAttribute('style', 'display: block !important; visibility: visible !important; opacity: 1 !important; z-index: 999999 !important;');
        
        console.log('stockUsageModal shown');
    }

    function closeStockUsageModal() {
        console.log('closeStockUsageModal called');
        const modal = document.getElementById('stockUsageModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.removeAttribute('style'); // Remove inline styles
        }
    }

    function filterBarangLainnya(name, element) {
        const rows = document.querySelectorAll('.row-barang-lainnya');
        const resetBtn = document.getElementById('btn-reset-filter-barang');
        
        // Remove active state from all cards
        document.querySelectorAll('.grid > div.cursor-pointer').forEach(card => {
            card.classList.remove('ring-4', 'ring-blue-400', 'ring-inset', 'scale-105', 'z-10');
            card.classList.add('shadow-sm');
        });

        if (name === null) {
            // SHOW ALL
            rows.forEach(row => row.classList.remove('hidden'));
            resetBtn.classList.add('hidden');
            return;
        }

        // Apply visual active state to the clicked card
        if (element) {
            element.classList.add('ring-4', 'ring-blue-400', 'ring-inset', 'scale-105', 'z-10');
            element.classList.remove('shadow-sm');
        }

        // FILTER ROWS
        const upperName = name.trim().toUpperCase();
        let found = 0;
        rows.forEach(row => {
            const rowName = (row.getAttribute('data-nama') || '').trim().toUpperCase();
            const rowJenis = (row.getAttribute('data-jenis') || '').trim().toUpperCase();
            const rowUkuran = (row.getAttribute('data-ukuran') || '').trim().toUpperCase();
            const combinedName = (rowName + ' ' + rowUkuran).trim();
            const combinedJenis = (rowJenis + ' ' + rowUkuran).trim();

            if (rowName === upperName || rowJenis === upperName ||
                combinedName === upperName || combinedJenis === upperName) {
                row.classList.remove('hidden');
                found++;
            } else {
                row.classList.add('hidden');
            }
        });

        resetBtn.classList.remove('hidden');
        
        // If not found (maybe name is different), show alert
        if (found === 0) {
            console.warn('No items found for filter:', upperName);
        }
    }

    function toggleCardView(view) {
        const btnStatus = document.getElementById('btn-view-status');
        const btnUnit = document.getElementById('btn-view-unit');
        const cardsStatus = document.getElementById('cards-status');
        const cardsUnit = document.getElementById('cards-unit');

        if (view === 'status') {
            cardsStatus.classList.remove('hidden');
            cardsUnit.classList.add('hidden');
            
            btnStatus.classList.replace('text-gray-500', 'text-gray-800');
            btnStatus.classList.replace('hover:text-gray-700', 'shadow-sm');
            btnStatus.classList.add('bg-white');
            
            btnUnit.classList.replace('text-gray-800', 'text-gray-500');
            btnUnit.classList.replace('shadow-sm', 'hover:text-gray-700');
            btnUnit.classList.remove('bg-white');
        } else {
            cardsUnit.classList.remove('hidden');
            cardsStatus.classList.add('hidden');
            
            btnUnit.classList.replace('text-gray-500', 'text-gray-800');
            btnUnit.classList.replace('hover:text-gray-700', 'shadow-sm');
            btnUnit.classList.add('bg-white');
            
            btnStatus.classList.replace('text-gray-800', 'text-gray-500');
            btnStatus.classList.replace('shadow-sm', 'hover:text-gray-700');
            btnStatus.classList.remove('bg-white');
        }
    }

    function filterByUnit(name) {
        const searchInput = document.getElementById('search-input');
        if (searchInput) {
            searchInput.value = name;
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }
    function printTable() {
        const activeTab = document.querySelector('.tab-content:not(.hidden)');
        if (!activeTab) {
            alert('Tidak ada tab yang aktif untuk di-print.');
            return;
        }
        
        const table = activeTab.querySelector('table');
        if (!table) {
            alert('Tidak ada tabel yang ditemukan pada tab ini.');
            return;
        }

        // Dapatkan nama filter aktif
        let filterName = 'Semua';
        if (typeof currentCardFilter !== 'undefined' && currentCardFilter) {
            filterName = currentCardFilter.replace(/-/g, ' ').toUpperCase();
        }

        // Tentukan nama tab yang aktif
        let tabName = '';
        const activeTabBtn = document.querySelector('.tab-btn.border-blue-500');
        if (activeTabBtn) {
            tabName = activeTabBtn.innerText.trim();
        }
        
        let printContents = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Print Stock Ban - ${tabName}</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 20px; color: #333; }
                    h2 { text-align: center; margin-bottom: 5px; color: #111; }
                    h4 { text-align: center; margin-top: 0; margin-bottom: 20px; color: #555; }
                    table { width: 100%; border-collapse: collapse; font-size: 11px; }
                    th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
                    th { background-color: #f3f4f6; color: #374151; font-weight: bold; text-transform: uppercase; }
                    tr:nth-child(even) { background-color: #f9fafb; }
                    
                    /* Hide rows that are filtered out */
                    tr[style*="display: none"], tr.hidden { display: none !important; }
                    
                    /* Utility classes from Tailwind used in table */
                    .text-center { text-align: center; }
                    .text-right { text-align: right; }
                    .font-medium { font-weight: 500; }
                    .font-bold { font-weight: bold; }
                    .text-xs { font-size: 10px; }
                    .text-sm { font-size: 11px; }
                    .bg-green-100 { background-color: #d1fae5; }
                    .text-green-800 { color: #065f46; }
                    .bg-blue-100 { background-color: #dbeafe; }
                    .text-blue-800 { color: #1e40af; }
                    .bg-yellow-100 { background-color: #fef3c7; }
                    .text-yellow-800 { color: #92400e; }
                    .bg-red-100 { background-color: #fee2e2; }
                    .text-red-800 { color: #991b1b; }
                    .bg-gray-100 { background-color: #f3f4f6; }
                    .text-gray-800 { color: #1f2937; }
                    .rounded-full { border-radius: 9999px; padding: 2px 6px; }
                    
                    @media print {
                        @page { size: landscape; margin: 1cm; }
                    }
                </style>
            </head>
            <body>
                <h2>Laporan Stock Ban - ${tabName}</h2>
                <h4>Filter: ${filterName}</h4>
        `;
        
        // Clone table to modify it before printing
        const clonedTable = table.cloneNode(true);
        
        // Remove Action column (usually the last one)
        const thead = clonedTable.querySelector('thead');
        if (thead) {
            const ths = thead.querySelectorAll('th');
            if (ths.length > 0) {
                const lastTh = ths[ths.length - 1];
                if (lastTh.innerText.toLowerCase().includes('aksi') || lastTh.innerHTML.includes('Aksi')) {
                    lastTh.remove();
                    
                    // Remove last td from each row in tbody
                    const tbodies = clonedTable.querySelectorAll('tbody');
                    tbodies.forEach(tbody => {
                        const trs = tbody.querySelectorAll('tr');
                        trs.forEach(tr => {
                            const tds = tr.querySelectorAll('td');
                            if (tds.length > 0) {
                                tds[tds.length - 1].remove();
                            }
                        });
                    });
                }
            }
        }

        printContents += clonedTable.outerHTML;
        printContents += '</body></html>';

        const printWindow = window.open('', '_blank');
        printWindow.document.open();
        printWindow.document.write(printContents);
        printWindow.document.close();
        
        // Wait for styles to load then print
        setTimeout(() => {
            printWindow.focus();
            printWindow.print();
            // Optional: printWindow.close(); // You can uncomment this if you want it to auto-close after print dialog
        }, 500);
    }
</script>
@endpush
