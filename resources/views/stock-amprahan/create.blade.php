@extends('layouts.app')

@section('title', 'Tambah Stock Amprahan')
@section('page_title', 'Tambah Stock Amprahan')

@section('content')
@push('styles')
<style>
    .rounded-xl { border-radius: 0.75rem; }
    .focus-ring-premium {
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
    }
    input:focus, select:focus, textarea:focus {
        outline: none;
        box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1) !important;
    }
    .group:focus-within label i {
        transform: scale(1.1);
    }
    label i {
        transition: transform 0.2s ease;
    }
    .btn-submit-premium {
        background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
        border: none;
    }
    .btn-submit-premium:hover {
        background: linear-gradient(135deg, #4338ca 0%, #6d28d9 100%);
    }
</style>
@endpush

<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        {{-- Breadcrumb --}}
        <nav class="flex mb-6 text-sm text-gray-500">
            <a href="{{ route('stock-amprahan.index') }}" class="hover:text-indigo-600 transition-colors">Stock Amprahan</a>
            <span class="mx-2">/</span>
            <span class="text-gray-800 font-medium">Tambah Baru</span>
        </nav>

        {{-- Alert Section --}}
        @if(session('success'))
        <div class="mb-4 bg-green-50 border-l-4 border-green-500 p-4 rounded-r-lg shadow-sm">
            <div class="flex items-center">
                <i class="fas fa-check-circle text-green-500 text-xl mr-3"></i>
                <p class="text-green-700 font-medium">{{ session('success') }}</p>
            </div>
        </div>
        @endif

        @if(session('error'))
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg shadow-sm">
            <div class="flex items-start">
                <i class="fas fa-exclamation-circle text-red-500 text-xl mr-3 mt-0.5"></i>
                <p class="text-red-700 font-medium whitespace-pre-line">{{ session('error') }}</p>
            </div>
        </div>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-8">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6 gap-4">
                    <h2 class="text-xl font-bold text-gray-800">Informasi Stock Baru</h2>
                    <button type="button" onclick="document.getElementById('importExcelModal').classList.remove('hidden')" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                        <i class="fas fa-file-excel mr-2"></i>
                        Upload Excel
                    </button>
                </div>
                
                <form action="{{ route('stock-amprahan.store') }}" method="POST" class="space-y-8">
                    @csrf
                    
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            {{-- Nomor Bukti --}}
                            <div class="group">
                                <label for="nomor_bukti" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-file-invoice mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Nomor Bukti
                                </label>
                                <input type="text" name="nomor_bukti" id="nomor_bukti" value="{{ old('nomor_bukti') }}" placeholder="Contoh: BUKTI-001" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                @error('nomor_bukti')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Tanggal Beli --}}
                            <div class="group">
                                <label for="tanggal_beli" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-calendar-alt mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Tanggal Beli
                                </label>
                                <input type="date" name="tanggal_beli" id="tanggal_beli" value="{{ old('tanggal_beli', date('Y-m-d')) }}" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                @error('tanggal_beli')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <div class="group">
                                <label for="jenis_transaksi" class="block text-sm font-bold text-gray-700 mb-2">JENIS TRANSAKSI</label>
                                <select name="jenis_transaksi" id="jenis_transaksi" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500">
                                    <option value="">Pilih Jenis Transaksi</option>
                                    <option value="OPERASIONAL" @selected(old('jenis_transaksi') === 'OPERASIONAL')>OPERASIONAL</option>
                                    <option value="PEMBELIAN BARANG" @selected(old('jenis_transaksi') === 'PEMBELIAN BARANG')>PEMBELIAN BARANG</option>
                                    <option value="JASA PERBAIKAN" @selected(old('jenis_transaksi') === 'JASA PERBAIKAN')>JASA PERBAIKAN</option>
                                </select>
                                @error('jenis_transaksi')
                                    <p class="mt-2 text-xs font-medium text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="group">
                                <label for="kategori_utama" class="block text-sm font-bold text-gray-700 mb-2">KATEGORI UTAMA</label>
                                <select name="kategori_utama" id="kategori_utama" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500">
                                    <option value="">Pilih Kategori Utama</option>
                                    @foreach(\App\Models\StockAmprahan::KATEGORI_UTAMA as $kategori)
                                        <option value="{{ $kategori }}" @selected(old('kategori_utama') === $kategori)>{{ $kategori }}</option>
                                    @endforeach
                                </select>
                                @error('kategori_utama')
                                    <p class="mt-2 text-xs font-medium text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Type Amprahan --}}
                            <div class="group">
                                <label for="type_amprahan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-list mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Type Amprahan <span class="text-red-500">*</span>
                                </label>
                                <select name="type_amprahan" id="type_amprahan" required 
                                        class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">

                                    <option value="Pemakaian" {{ old('type_amprahan') == 'Pemakaian' ? 'selected' : '' }}>Pemakaian</option>
                                    <option value="Perbaikan" {{ old('type_amprahan') == 'Perbaikan' ? 'selected' : '' }}>Perbaikan</option>
                                    <option value="Perlengkapan" {{ old('type_amprahan') == 'Perlengkapan' ? 'selected' : '' }}>Perlengkapan</option>
                                    <option value="Peralatan" {{ old('type_amprahan') == 'Peralatan' ? 'selected' : '' }}>Peralatan</option>
                                    <option value="Transportasi" {{ old('type_amprahan') == 'Transportasi' ? 'selected' : '' }}>Transportasi</option>
                                    <option value="Inventory" {{ old('type_amprahan') == 'Inventory' ? 'selected' : '' }}>Inventory</option>
                                </select>
                                @error('type_amprahan')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Type Bon Amprahan --}}
                            <div class="group">
                                <div class="flex items-center justify-between mb-2">
                                <label for="type_bon_amprahan_id" class="block text-sm font-bold text-gray-700 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-file-invoice-dollar mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Type Bon <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="openTypeBonModal()" class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700" title="Tambah Type Bon"><i class="fas fa-plus mr-1"></i>Tambah</button>
                                </div>
                                <div class="relative">
                                    <div class="dropdown-container-type-bon relative">
                                        <input type="text" id="search_type_bon" placeholder="Cari type bon..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                        <select name="type_bon_amprahan_id" id="type_bon_amprahan_id" required class="hidden">
                                            <option value="">Pilih Type Bon</option>
                                            @foreach($typeBonAmprahans as $typeBon)
                                                <option value="{{ $typeBon->id }}" {{ old('type_bon_amprahan_id') == $typeBon->id ? 'selected' : '' }}>{{ $typeBon->kode }} - {{ $typeBon->nama }}</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_type_bon" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                </div>
                                @error('type_bon_amprahan_id')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Nama Barang --}}
                        <div class="group">
                            <label for="nama_barang" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                <i class="fas fa-box-open mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Nama Barang <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nama_barang" id="nama_barang" value="{{ old('nama_barang') }}" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm" required>
                            @error('nama_barang')
                                <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Nama Toko --}}
                        <div class="group">
                            <div class="flex items-center justify-between mb-2">
                                <label for="vendor_amprahan_id" class="text-sm font-bold text-gray-700 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-store mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Nama Toko <span class="text-red-500">*</span>
                                </label>
                                <button type="button" onclick="openNamaTokoModal()" id="add_vendor_link"
                                   class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700"
                                   title="Tambah">
                                    Tambah
                                </button>
                            </div>
                            <div class="relative">
                                <div class="dropdown-container-vendor">
                                    <input type="text" id="search_vendor" placeholder="Pilih atau cari toko..." autocomplete="off" required
                                           class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                    <select name="vendor_amprahan_id" id="vendor_amprahan_id" required                                            class="hidden w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                        <option value="">Pilih Toko</option>
                                        @foreach($vendorAmprahans as $vendor)
                                            <option value="{{ $vendor->id }}" {{ old('vendor_amprahan_id') == $vendor->id ? 'selected' : '' }}>
                                                {{ $vendor->nama_toko }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <div id="dropdown_options_vendor" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden">
                                        {{-- Options will be populated by JavaScript --}}
                                    </div>
                                </div>
                            </div>
                            @error('vendor_amprahan_id')
                                <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- Type Barang --}}
                            <div class="group">
                                <div class="flex items-center justify-between mb-2">
                                    <label for="master_nama_barang_amprahan_id" class="text-sm font-bold text-gray-700 group-focus-within:text-indigo-600 transition-colors">
                                        <i class="fas fa-tags mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Type Barang <span class="text-red-500">*</span>
                                    </label>
                                    @can('master-nama-barang-amprahan-create')
                                    <button type="button" onclick="openTypeBarangModal()" id="add_type_barang_link"
                                       class="px-2 py-1 bg-green-600 text-white text-xs rounded hover:bg-green-700"
                                       title="Tambah">
                                        Tambah
                                    </button>
                                    @endcan
                                </div>
                                <div class="relative">
                                    <div class="dropdown-container-type-barang">
                                        <input type="text" id="search_type_barang" placeholder="Search..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                        <select name="master_nama_barang_amprahan_id" id="master_nama_barang_amprahan_id" required
                                                class="hidden w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                            <option value="">Select an option</option>
                                            @foreach($masterItems as $master)
                                                <option value="{{ $master->id }}" {{ old('master_nama_barang_amprahan_id') == $master->id ? 'selected' : '' }}>
                                                    {{ $master->nama_barang }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_type_barang" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden">
                                            {{-- Options will be populated by JavaScript --}}
                                        </div>
                                    </div>
                                </div>
                                @error('master_nama_barang_amprahan_id')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Harga Satuan --}}
                            <div class="group">
                                <label for="harga_satuan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-money-bill-wave mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Harga Satuan
                                </label>
                                <input type="number" name="harga_satuan" id="harga_satuan" value="{{ old('harga_satuan', 0) }}" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                @error('harga_satuan')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            {{-- Jumlah --}}
                            <div class="group">
                                <label for="jumlah" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-calculator mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Jumlah <span class="text-red-500">*</span>
                                </label>
                                <input type="number" step="0.01" name="jumlah" id="jumlah" value="{{ old('jumlah', 0) }}" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm" required>
                                @error('jumlah')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Satuan --}}
                            <div class="group">
                                <label for="satuan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-tag mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Satuan
                                </label>
                                <input type="text" name="satuan" id="satuan" value="{{ old('satuan') }}" placeholder="rim, pack, pcs" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                @error('satuan')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            {{-- Adjustment --}}
                            <div class="group">
                                <label for="adjustment" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    <i class="fas fa-adjust mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Adjustment
                                </label>
                                <input type="number" name="adjustment" id="adjustment" value="{{ old('adjustment', 0) }}" placeholder="Contoh: 1000 atau -1000" class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm">
                                @error('adjustment')
                                    <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                        <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>
                        </div>



                        {{-- Harga Total --}}
                        <div class="group">
                            <label for="harga_total" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                <i class="fas fa-calculator mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Harga Total
                            </label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500 font-medium">Rp</span>
                                <input type="text" id="harga_total" class="block w-full pl-12 pr-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 shadow-sm font-semibold" value="0">
                            </div>
                            <p id="harga_total_info" class="mt-1 text-xs text-gray-500">
                                <i class="fas fa-info-circle mr-1"></i>Input Harga Satuan & Jumlah untuk hitung Total, ATAU input Harga Total untuk hitung Harga Satuan
                            </p>
                        </div>

                        {{-- Lokasi dan gudang --}}
                        <div class="group">
                            <label for="lokasi_penyimpanan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                <i class="fas fa-map-marker-alt mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Lokasi Penyimpanan
                            </label>
                            <select name="lokasi_penyimpanan" id="lokasi_penyimpanan" required class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                                <option value="">Pilih Lokasi Penyimpanan</option>
                                <option value="KANTOR AYP BATAM" @selected(old('lokasi_penyimpanan') === 'KANTOR AYP BATAM')>KANTOR AYP BATAM</option>
                                <option value="KANTOR AYP JAKARTA" @selected(old('lokasi_penyimpanan') === 'KANTOR AYP JAKARTA')>KANTOR AYP JAKARTA</option>
                            </select>
                            @error('lokasi_penyimpanan')<p class="mt-2 text-xs font-medium text-red-500">{{ $message }}</p>@enderror
                        </div>
                        <div class="group">
                            <label for="gudang" class="block text-sm font-bold text-gray-700 mb-2">Gudang <span class="text-red-500">*</span></label>
                            <select name="gudang" id="gudang" required class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                                <option value="">Pilih Gudang</option>
                                @foreach(['Gudang Kantor Srimas', 'Gudang Kontainer Bengkel Batam'] as $namaGudang)
                                    <option value="{{ $namaGudang }}" data-city="KANTOR AYP BATAM" @selected(old('gudang') === $namaGudang)>{{ $namaGudang }}</option>
                                @endforeach
                                @foreach(['Gudang Garasi Pluit', 'Gudang Ruko 10', 'Gudang Ruko 17', 'Gudang Ruko 18', 'Gudang Kantor AYP Jakarta', 'Gudang Pelabuhan', 'Gudang Garasi Semut', 'Dock'] as $namaGudang)
                                    <option value="{{ $namaGudang }}" data-city="KANTOR AYP JAKARTA" @selected(old('gudang') === $namaGudang)>{{ $namaGudang }}</option>
                                @endforeach
                            </select>
                            @error('gudang')
                                <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Keterangan --}}
                        <div class="group">
                            <label for="keterangan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                <i class="fas fa-sticky-note mr-2 text-gray-400 group-focus-within:text-indigo-500"></i>Keterangan
                            </label>
                            <textarea name="keterangan" id="keterangan" rows="3" placeholder="Catatan tambahan jika ada..." class="block w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-gray-700 focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all duration-200 shadow-sm resize-none">{{ old('keterangan') }}</textarea>
                            @error('keterangan')
                                <p class="mt-2 text-xs font-medium text-red-500 flex items-center">
                                    <i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Langsung Pakai Checklist --}}
                        <div class="pt-4">
                            <label class="flex items-center space-x-3 cursor-pointer group w-fit">
                                <div class="relative">
                                    <input type="checkbox" name="is_langsung_pakai" id="is_langsung_pakai" value="1" {{ old('is_langsung_pakai') ? 'checked' : '' }} class="peer hidden">
                                    <div class="w-6 h-6 border-2 border-gray-300 rounded-lg group-hover:border-indigo-500 peer-checked:bg-indigo-600 peer-checked:border-indigo-600 transition-all duration-200 flex items-center justify-center">
                                        <i class="fas fa-check text-white text-xs scale-0 peer-checked:scale-100 transition-transform duration-200"></i>
                                    </div>
                                </div>
                                <span class="text-sm font-bold text-gray-700 group-hover:text-indigo-600 transition-colors">Langsung Pakai (Gunakan Barang Ini)</span>
                            </label>
                        </div>

                        {{-- Usage Fields Container --}}
                        <div id="usage_fields_container" class="{{ old('is_langsung_pakai') ? '' : 'hidden' }} mt-6 p-6 bg-indigo-50/50 rounded-2xl border border-indigo-100 space-y-6">
                            <h3 class="text-sm font-bold text-indigo-800 flex items-center uppercase tracking-wider">
                                <i class="fas fa-wrench mr-2"></i>Informasi Pemakaian Langsung
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {{-- Jumlah Pakai --}}
                                <div class="group">
                                    <label for="jumlah_pakai" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                        Jumlah Pakai <span class="text-red-500">*</span>
                                    </label>
                                    <input type="number" step="0.01" name="jumlah_pakai" id="jumlah_pakai" value="{{ old('jumlah_pakai') }}" class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                    @error('jumlah_pakai')
                                        <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Tanggal Pakai --}}
                                <div class="group">
                                    <label for="tanggal_pengambilan" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                        Tanggal Pakai <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" name="tanggal_pengambilan" id="tanggal_pengambilan" value="{{ old('tanggal_pengambilan', date('Y-m-d')) }}" class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                    @error('tanggal_pengambilan')
                                        <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            {{-- Penerima --}}
                            <div class="group">
                                <label for="penerima_id" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                    Penerima <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <div class="dropdown-container-penerima">
                                        <input type="text" id="search_penerima" placeholder="Cari penerima..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="penerima_id" id="penerima_id" class="hidden">
                                            <option value="">-- Pilih Penerima --</option>
                                            @foreach($karyawans as $k)
                                                <option value="{{ $k->id }}" {{ old('penerima_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_lengkap }}</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_penerima" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                </div>
                                @error('penerima_id')
                                    <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                                {{-- Kendaraan --}}
                                <div class="group">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Kendaraan</label>
                                    <div class="dropdown-container-kendaraan relative">
                                        <input type="text" id="search_kendaraan" placeholder="Cari kendaraan..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="kendaraan_id" id="kendaraan_id" class="hidden">
                                            <option value="">-- Pilih Kendaraan --</option>
                                            @foreach($mobils as $m)
                                                <option value="{{ $m->id }}" {{ old('kendaraan_id') == $m->id ? 'selected' : '' }}>{{ $m->nomor_polisi }} ({{ $m->merek }})</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_kendaraan" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('kendaraan_id')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Truck --}}
                                <div class="group">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Truck</label>
                                    <div class="dropdown-container-truck relative">
                                        <input type="text" id="search_truck" placeholder="Cari truck..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="truck_id" id="truck_id" class="hidden">
                                            <option value="">-- Pilih Truck --</option>
                                            @foreach($kendaraans as $m)
                                                <option value="{{ $m->id }}" {{ old('truck_id') == $m->id ? 'selected' : '' }}>{{ $m->nomor_polisi }} ({{ $m->merek }})</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_truck" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('truck_id')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Buntut --}}
                                <div class="group">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Buntut</label>
                                    <div class="dropdown-container-buntut relative">
                                        <input type="text" id="search_buntut" placeholder="Cari buntut..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="buntut_id" id="buntut_id" class="hidden">
                                            <option value="">-- Pilih Buntut --</option>
                                            @foreach($kendaraans as $m)
                                                <option value="mobil_{{ $m->id }}" {{ old('buntut_id') == 'mobil_'.$m->id ? 'selected' : '' }}>
                                                    {{ $m->no_kir ?: ($m->nomor_polisi ?: 'No KIR: -') }} (Mobil)
                                                </option>
                                            @endforeach
                                            @foreach($chasis as $c)
                                                <option value="chasis_{{ $c->id }}" {{ old('buntut_id') == 'chasis_'.$c->id ? 'selected' : '' }}>
                                                    {{ $c->kode }} (Chasis)
                                                </option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_buntut" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('buntut_id')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Kapal --}}
                                <div class="group">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Kapal</label>
                                    <div class="dropdown-container-kapal relative">
                                        <input type="text" id="search_kapal" placeholder="Cari kapal..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="kapal_id" id="kapal_id" class="hidden">
                                            <option value="">-- Pilih Kapal --</option>
                                            @foreach($kapals as $k)
                                                <option value="{{ $k->id }}" {{ old('kapal_id') == $k->id ? 'selected' : '' }}>{{ $k->nama_kapal }}</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_kapal" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('kapal_id')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Voyage --}}
                                <div class="group" id="voyage_container" style="display: none;">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Nomor Voyage</label>
                                    <div class="dropdown-container-voyage relative">
                                        <input type="text" id="search_voyage" placeholder="Cari voyage..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="nomor_voyage" id="nomor_voyage" class="hidden">
                                            <option value="">-- Pilih Voyage --</option>
                                        </select>
                                        <div id="dropdown_options_voyage" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('nomor_voyage')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Alat Berat --}}
                                <div class="group">
                                    <label class="block text-sm font-bold text-gray-700 mb-2">Alat Berat</label>
                                    <div class="dropdown-container-alat-berat relative">
                                        <input type="text" id="search_alat_berat" placeholder="Cari alat berat..." autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <select name="alat_berat_id" id="alat_berat_id" class="hidden">
                                            <option value="">-- Pilih Alat Berat --</option>
                                            @foreach($alatBerats as $ab)
                                                <option value="{{ $ab->id }}" {{ old('alat_berat_id') == $ab->id ? 'selected' : '' }}>{{ $ab->kode_alat ? $ab->kode_alat . ' - ' : '' }}{{ $ab->nama }}{{ $ab->merk ? ' - ' . $ab->merk : '' }}{{ $ab->warna ? ' - ' . $ab->warna : '' }}</option>
                                            @endforeach
                                        </select>
                                        <div id="dropdown_options_alat_berat" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b max-h-60 overflow-y-auto hidden shadow-xl mt-1"></div>
                                    </div>
                                    @error('alat_berat_id')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                                {{-- Kantor --}}
                                <div class="group">
                                    <label for="kantor" class="block text-sm font-bold text-gray-700 mb-2">Kantor</label>
                                    <div class="relative dropdown-container-kantor">
                                        <input type="text" name="kantor" id="kantor" 
                                               value="{{ old('kantor') }}" 
                                               placeholder="Ketik atau pilih..."
                                               autocomplete="off"
                                               class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                        <div id="dropdown_options_kantor" class="absolute z-10 w-full bg-white border border-gray-300 rounded-b-xl max-h-60 overflow-y-auto hidden shadow-xl mt-1 border-t-0">
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="MONTIR GARASI PLUIT">MONTIR GARASI PLUIT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="MONTIR PELABUHAN">MONTIR PELABUHAN</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="TUKANG LAS GARASI">TUKANG LAS GARASI</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="TUKANG TAMBAL BAN GARASI">TUKANG TAMBAL BAN GARASI</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KENEK MONTIR GARASI">KENEK MONTIR GARASI</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR GARASI PLUIT">KANTOR GARASI PLUIT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR PLUIT">KANTOR PLUIT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR PELABUHAN">KANTOR PELABUHAN</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR GARASI SEMUT">KANTOR GARASI SEMUT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR JAKARTA">KANTOR JAKARTA</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="KANTOR BATAM">KANTOR BATAM</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="GARASI SEMUT">GARASI SEMUT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="GARASI PLUIT">GARASI PLUIT</div>
                                            <div class="px-4 py-3 hover:bg-indigo-50 cursor-pointer border-b border-gray-100 option-item text-sm" data-value="PELABUHAN SUNDA KELAPA">PELABUHAN SUNDA KELAPA</div>
                                        </div>
                                    </div>
                                    @error('kantor')
                                        <p class="mt-2 text-xs font-medium text-red-500"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {{-- Kilometer --}}
                                <div class="group">
                                    <label for="kilometer" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                        Kilometer (Opsional)
                                    </label>
                                    <input type="number" step="0.01" name="kilometer" id="kilometer" value="{{ old('kilometer') }}" class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                    @error('kilometer')
                                        <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- Odometer --}}
                                <div class="group hidden" id="odometer_group">
                                    <label for="odometer" class="block text-sm font-bold text-gray-700 mb-2 group-focus-within:text-indigo-600 transition-colors">
                                        Odometer (Opsional)
                                    </label>
                                    <input type="number" name="odometer" id="odometer" value="{{ old('odometer') }}" class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm">
                                    @error('odometer')
                                        <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            {{-- Keterangan Pakai --}}
                            <div class="group">
                                <label for="keterangan_pakai" class="block text-sm font-bold text-gray-700 mb-2">Keterangan Pakai <span class="text-red-500">*</span></label>
                                <textarea name="keterangan_pakai" id="keterangan_pakai" rows="2" placeholder="Tujuan pemakaian..." class="block w-full px-4 py-3 bg-white border border-gray-200 rounded-xl text-gray-700 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition-all shadow-sm resize-none">{{ old('keterangan_pakai') }}</textarea>
                                @error('keterangan_pakai')
                                    <p class="mt-2 text-xs font-medium text-red-500 items-center flex"><i class="fas fa-exclamation-circle mr-1"></i>{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex items-center justify-end space-x-4">
                        <a href="{{ route('stock-amprahan.index') }}" class="px-6 py-3 text-sm font-bold text-gray-500 hover:text-gray-800 transition-colors">Batal</a>
                        <button type="submit" class="btn-submit-premium px-10 py-3 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-200 transition-all duration-200 transform hover:-translate-y-0.5 active:scale-95">
                            <i class="fas fa-save mr-2"></i>Simpan Stock
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tambah Type Bon --}}
<div id="typeBonModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" style="z-index: 9999;" aria-modal="true" role="dialog">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-60" onclick="closeTypeBonModal()"></div>
        <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-file-invoice-dollar mr-2 text-indigo-600"></i>Tambah Type Bon</h3>
                <button type="button" onclick="closeTypeBonModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
            </div>
            <form id="typeBonForm">
                <div class="mb-4"><label class="block text-sm font-medium text-gray-700 mb-1">Nama Type Bon <span class="text-red-500">*</span></label><input type="text" name="nama" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"></div>
                <div class="mb-5"><label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label><textarea name="keterangan" rows="3" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"></textarea></div>
                <div id="typeBonError" class="hidden mb-4 text-sm text-red-600"></div>
                <div class="flex justify-end gap-2"><button type="button" onclick="closeTypeBonModal()" class="px-4 py-2 bg-gray-400 text-white rounded-lg">Batal</button><button type="submit" id="typeBonSubmit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg"><i class="fas fa-save mr-1"></i>Simpan</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Nama Toko --}}
<div id="namaTokoModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" style="z-index: 9999;" aria-modal="true" role="dialog">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-60" onclick="closeNamaTokoModal()"></div>
        <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-store mr-2 text-indigo-600"></i>Tambah Nama Toko</h3>
                <button type="button" onclick="closeNamaTokoModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
            </div>
            <form id="namaTokoForm">
                <div class="mb-4"><label class="block text-sm font-medium text-gray-700 mb-1">Nama Toko <span class="text-red-500">*</span></label><input type="text" name="nama_toko" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"></div>
                <div class="mb-5"><label class="block text-sm font-medium text-gray-700 mb-1">Alamat Toko</label><textarea name="alamat_toko" rows="3" class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"></textarea></div>
                <div id="namaTokoError" class="hidden mb-4 text-sm text-red-600"></div>
                <div class="flex justify-end gap-2"><button type="button" onclick="closeNamaTokoModal()" class="px-4 py-2 bg-gray-400 text-white rounded-lg">Batal</button><button type="submit" id="namaTokoSubmit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg"><i class="fas fa-save mr-1"></i>Simpan</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Tambah Type Barang --}}
<div id="typeBarangModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" style="z-index: 9999;" aria-modal="true" role="dialog">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-gray-900 bg-opacity-60" onclick="closeTypeBarangModal()"></div>
        <div class="relative bg-white rounded-xl shadow-2xl w-full max-w-md p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-tags mr-2 text-indigo-600"></i>Tambah Type Barang</h3>
                <button type="button" onclick="closeTypeBarangModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
            </div>
            <form id="typeBarangForm">
                <div class="mb-5"><label class="block text-sm font-medium text-gray-700 mb-1">Nama Type Barang <span class="text-red-500">*</span></label><input type="text" name="nama_barang" required class="w-full px-3 py-2 border rounded-lg focus:ring-2 focus:ring-indigo-500"></div>
                <div id="typeBarangError" class="hidden mb-4 text-sm text-red-600"></div>
                <div class="flex justify-end gap-2"><button type="button" onclick="closeTypeBarangModal()" class="px-4 py-2 bg-gray-400 text-white rounded-lg">Batal</button><button type="submit" id="typeBarangSubmit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg"><i class="fas fa-save mr-1"></i>Simpan</button></div>
            </form>
        </div>
    </div>
</div>

{{-- Import Excel Modal --}}
<div id="importExcelModal" class="fixed inset-0 z-[9999] hidden overflow-y-auto" style="z-index: 9999;" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm" aria-hidden="true" onclick="document.getElementById('importExcelModal').classList.add('hidden')"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 sm:mx-0 sm:h-10 sm:w-10">
                        <i class="fas fa-file-excel text-green-600"></i>
                    </div>
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                            Upload Excel Stock Amprahan
                        </h3>
                        <div class="mt-4">
                            <form action="{{ route('stock-amprahan.import-excel') }}" method="POST" enctype="multipart/form-data" id="importExcelForm">
                                @csrf
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Pilih File Excel</label>
                                    <input type="file" name="file_excel" accept=".xlsx,.xls,.csv" required
                                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 transition-colors">
                                    <p class="mt-2 text-xs text-gray-500">Format yang didukung: .xlsx, .xls, .csv</p>
                                </div>
                                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mt-4">
                                    <h4 class="text-sm font-bold text-blue-800 mb-2">Format Kolom yang Dibutuhkan:</h4>
                                    <ol class="list-decimal ml-4 text-xs text-blue-700 space-y-1">
                                        <li>No. Bukti</li>
                                        <li>Tanggal Beli (YYYY-MM-DD)</li>
                                        <li>Tipe Amprahan</li>
                                        <li>Type Barang (Kategori Master)</li>
                                        <li>Vendor/Toko</li>
                                        <li>Lokasi/Gudang</li>
                                        <li>Nama Barang (Spesifik)</li>
                                        <li>Jumlah</li>
                                        <li>Satuan</li>
                                        <li>Harga Satuan</li>
                                        <li>Keterangan</li>
                                    </ol>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse border-t border-gray-100">
                <button type="submit" form="importExcelForm" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-4 py-2 bg-green-600 text-base font-medium text-white hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 sm:ml-3 sm:w-auto sm:text-sm transition-all duration-200">
                    <i class="fas fa-upload mr-2 mt-1"></i> Upload & Proses
                </button>
                <button type="button" onclick="document.getElementById('importExcelModal').classList.add('hidden')" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-all duration-200">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Function to create searchable dropdown
    function createSearchableDropdown(config) {
        const selectElement = document.getElementById(config.selectId);
        const searchInput = document.getElementById(config.searchId);
        const dropdownOptions = document.getElementById(config.dropdownId);
        let originalOptions = Array.from(selectElement.options);

        selectElement.addEventListener('change', function() {
            originalOptions = Array.from(selectElement.options);
            populateDropdown(originalOptions);
        });

        // Initially populate dropdown options
        populateDropdown(originalOptions);

        // Show dropdown when search input is focused or clicked
        searchInput.addEventListener('focus', function() {
            dropdownOptions.classList.remove('hidden');
        });

        searchInput.addEventListener('click', function() {
            dropdownOptions.classList.remove('hidden');
        });

        // Filter options based on search
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const filteredOptions = originalOptions.filter(option => {
                if (option.value === '') return true;
                return option.text.toLowerCase().includes(searchTerm);
            });
            populateDropdown(filteredOptions);
            dropdownOptions.classList.remove('hidden');
        });

        // Populate dropdown with options
        function populateDropdown(options) {
            dropdownOptions.innerHTML = '';
            options.forEach(option => {
                const div = document.createElement('div');
                div.className = 'px-3 py-2 hover:bg-blue-50 cursor-pointer border-b border-gray-100';
                div.textContent = option.text;
                div.setAttribute('data-value', option.value);

                div.addEventListener('click', function() {
                    const value = this.getAttribute('data-value');
                    const text = this.textContent;

                    // Set the select value
                    selectElement.value = value;

                    // Update search input
                    if (value === '') {
                        searchInput.value = '';
                        searchInput.placeholder = 'Search...';
                    } else {
                        searchInput.value = text;
                    }

                    // Hide dropdown
                    dropdownOptions.classList.add('hidden');

                    // Trigger change event
                    selectElement.dispatchEvent(new Event('change'));
                });

                dropdownOptions.appendChild(div);
            });
        }

        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.' + config.containerClass)) {
                dropdownOptions.classList.add('hidden');
            }
        });

        // Handle keyboard navigation
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdownOptions.classList.add('hidden');
            }
        });
    }

    // Initialize Type Barang dropdown
    createSearchableDropdown({
        selectId: 'master_nama_barang_amprahan_id',
        searchId: 'search_type_barang',
        dropdownId: 'dropdown_options_type_barang',
        containerClass: 'dropdown-container-type-barang'
    });

    createSearchableDropdown({
        selectId: 'type_bon_amprahan_id',
        searchId: 'search_type_bon',
        dropdownId: 'dropdown_options_type_bon',
        containerClass: 'dropdown-container-type-bon'
    });

    const lokasiPenyimpanan = document.getElementById('lokasi_penyimpanan');
    const gudangSelect = document.getElementById('gudang');
    function filterGudang() {
        Array.from(gudangSelect.options).forEach(option => {
            if (!option.dataset.city) return;
            option.hidden = option.disabled = option.dataset.city !== lokasiPenyimpanan.value;
        });
        if (gudangSelect.selectedOptions[0]?.disabled) gudangSelect.value = '';
    }
    lokasiPenyimpanan.addEventListener('change', () => {
        gudangSelect.value = '';
        filterGudang();
    });
    filterGudang();

    // Initialize Usage Fields Dropdowns
    createSearchableDropdown({
        selectId: 'penerima_id',
        searchId: 'search_penerima',
        dropdownId: 'dropdown_options_penerima',
        containerClass: 'dropdown-container-penerima'
    });

    createSearchableDropdown({
        selectId: 'kendaraan_id',
        searchId: 'search_kendaraan',
        dropdownId: 'dropdown_options_kendaraan',
        containerClass: 'dropdown-container-kendaraan'
    });

    createSearchableDropdown({
        selectId: 'truck_id',
        searchId: 'search_truck',
        dropdownId: 'dropdown_options_truck',
        containerClass: 'dropdown-container-truck'
    });
 
    createSearchableDropdown({
        selectId: 'buntut_id',
        searchId: 'search_buntut',
        dropdownId: 'dropdown_options_buntut',
        containerClass: 'dropdown-container-buntut'
    });

    createSearchableDropdown({
        selectId: 'kapal_id',
        searchId: 'search_kapal',
        dropdownId: 'dropdown_options_kapal',
        containerClass: 'dropdown-container-kapal'
    });

    // Initialize Voyage dropdown
    createSearchableDropdown({
        selectId: 'nomor_voyage',
        searchId: 'search_voyage',
        dropdownId: 'dropdown_options_voyage',
        containerClass: 'dropdown-container-voyage'
    });

    const kapalSelect = document.getElementById('kapal_id');
    const voyageContainer = document.getElementById('voyage_container');
    const voyageSelect = document.getElementById('nomor_voyage');
    const searchVoyage = document.getElementById('search_voyage');
    const voyageOptionsContainer = document.getElementById('dropdown_options_voyage');

    kapalSelect.addEventListener('change', function() {
        const kapalId = this.value;
        if (kapalId) {
            voyageContainer.style.display = 'block';
            searchVoyage.value = 'Loading...';
            searchVoyage.disabled = true;

            // Fetch voyages
            fetch(`{{ url('master-kapal') }}/${kapalId}/voyages`, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(response => response.json())
                .then(data => {
                    voyageSelect.innerHTML = '<option value="">-- Pilih Voyage --</option>';
                    const oldVoyage = "{{ old('nomor_voyage') }}";
                    const voyageList = data.voyages || [];
                    voyageList.forEach(voyage => {
                        const option = document.createElement('option');
                        option.value = voyage.no_voyage;
                        option.textContent = voyage.no_voyage;
                        if (oldVoyage === voyage.no_voyage) {
                            option.selected = true;
                        }
                        voyageSelect.appendChild(option);
                    });

                    if (oldVoyage) {
                        searchVoyage.value = oldVoyage;
                    } else {
                        searchVoyage.value = '';
                        searchVoyage.placeholder = 'Cari voyage...';
                    }
                    searchVoyage.disabled = false;
                    
                    // Re-initialize dropdown options
                    const originalOptions = Array.from(voyageSelect.options);
                    voyageOptionsContainer.innerHTML = '';
                    originalOptions.forEach(option => {
                        const div = document.createElement('div');
                        div.className = 'px-3 py-2 hover:bg-blue-50 cursor-pointer border-b border-gray-100';
                        div.textContent = option.text;
                        div.setAttribute('data-value', option.value);

                        div.addEventListener('click', function() {
                            voyageSelect.value = this.getAttribute('data-value');
                            if (this.getAttribute('data-value') === '') {
                                searchVoyage.value = '';
                                searchVoyage.placeholder = 'Cari voyage...';
                            } else {
                                searchVoyage.value = this.textContent;
                            }
                            voyageOptionsContainer.classList.add('hidden');
                        });

                        voyageOptionsContainer.appendChild(div);
                    });
                })
                .catch(error => {
                    console.error('Error fetching voyages:', error);
                    searchVoyage.value = '';
                    searchVoyage.disabled = false;
                    searchVoyage.placeholder = 'Error loading voyages';
                });
        } else {
            voyageContainer.style.display = 'none';
            voyageSelect.innerHTML = '<option value="">-- Pilih Voyage --</option>';
            searchVoyage.value = '';
        }
    });

    // Check on load
    if (kapalSelect.value) {
        kapalSelect.dispatchEvent(new Event('change'));
    }

    createSearchableDropdown({
        selectId: 'alat_berat_id',
        searchId: 'search_alat_berat',
        dropdownId: 'dropdown_options_alat_berat',
        containerClass: 'dropdown-container-alat-berat'
    });

    // Initialize Vendor dropdown
    createSearchableDropdown({
        selectId: 'vendor_amprahan_id',
        searchId: 'search_vendor',
        dropdownId: 'dropdown_options_vendor',
        containerClass: 'dropdown-container-vendor'
    });

    // Langsung Pakai Toggle Logic
    const isLangsungPakaiCheckbox = document.getElementById('is_langsung_pakai');
    const usageFieldsContainer = document.getElementById('usage_fields_container');
    const jumlahPakaiInput = document.getElementById('jumlah_pakai');
    const jumlahStockInput = document.getElementById('jumlah');
    const keteranganPakaiTextarea = document.getElementById('keterangan_pakai');
    const keteranganStockTextarea = document.getElementById('keterangan');

    if (isLangsungPakaiCheckbox) {
        isLangsungPakaiCheckbox.addEventListener('change', function() {
            if (this.checked) {
                usageFieldsContainer.classList.remove('hidden');
                // Auto-fill jumlah pakai with jumlah stock if empty
                if (!jumlahPakaiInput.value && jumlahStockInput.value) {
                    jumlahPakaiInput.value = jumlahStockInput.value;
                }
                // Auto-fill keterangan pakai with keterangan stock if empty
                if (!keteranganPakaiTextarea.value && keteranganStockTextarea.value) {
                    keteranganPakaiTextarea.value = keteranganStockTextarea.value;
                }
            } else {
                usageFieldsContainer.classList.add('hidden');
            }
        });
    }

    // Update jumlah_pakai when jumlah stock changes (if checkbox is checked and values were synced)
    if (jumlahStockInput && jumlahPakaiInput) {
        jumlahStockInput.addEventListener('input', function() {
            if (isLangsungPakaiCheckbox && isLangsungPakaiCheckbox.checked) {
                // Only sync if they were already same or jumlah_pakai was empty
                if (!jumlahPakaiInput.value || jumlahPakaiInput.value == this.oldValue) {
                    jumlahPakaiInput.value = this.value;
                }
            }
            this.oldValue = this.value;
        });
    }

    // Function to calculate and update total price
    function updateHargaTotal(isManualTotal = false) {
        const hargaSatuanInput = document.getElementById('harga_satuan');
        const jumlahInput = document.getElementById('jumlah');
        const hargaTotalInput = document.getElementById('harga_total');
        const adjustmentInput = document.getElementById('adjustment');
        
        const adjustment = parseFloat(adjustmentInput.value) || 0;
        const jumlah = parseFloat(jumlahInput.value) || 0;

        if (isManualTotal && jumlah > 0) {
            // User inputs total, calculate satuan
            const rawTotal = parseFloat(hargaTotalInput.value.replace(/\./g, '').replace(',', '.')) || 0;
            const calculatedSatuan = (rawTotal - adjustment) / jumlah;
            hargaSatuanInput.value = Math.round(calculatedSatuan);
        } else if (!isManualTotal) {
            // Standard: calculate total from satuan
            const hargaSatuan = parseFloat(hargaSatuanInput.value) || 0;
            const hargaTotal = Math.round((hargaSatuan * jumlah) + adjustment);
            
            hargaTotalInput.value = hargaTotal.toLocaleString('id-ID', {
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            });
        }
    }

    // Add event listeners to input fields
    const hargaSatuanInput = document.getElementById('harga_satuan');
    const jumlahInput = document.getElementById('jumlah');
    const adjustmentInput = document.getElementById('adjustment');
    const hargaTotalInput = document.getElementById('harga_total');
    const selectTypeBarang = document.getElementById('master_nama_barang_amprahan_id');
    const searchTypeBarang = document.getElementById('search_type_barang');
    


    if (hargaSatuanInput && jumlahInput && adjustmentInput && hargaTotalInput) {
        hargaSatuanInput.addEventListener('input', () => updateHargaTotal(false));
        jumlahInput.addEventListener('input', () => updateHargaTotal(false));
        adjustmentInput.addEventListener('input', () => updateHargaTotal(false));
        
        hargaTotalInput.addEventListener('input', () => updateHargaTotal(true));
        
        hargaTotalInput.addEventListener('focus', function() {
            this.value = this.value.replace(/\./g, '');
        });
        
        hargaTotalInput.addEventListener('blur', function() {
            updateHargaTotal(false);
        });

        // Initial setup
        updateHargaTotal();
    }

    // Logic for Kantor Manual Input with Suggestions
    (function initKantorDropdown() {
        const input = document.getElementById('kantor');
        const optionsDiv = document.getElementById('dropdown_options_kantor');
        const container = optionsDiv.closest('.dropdown-container-kantor');
        const options = Array.from(optionsDiv.querySelectorAll('.option-item'));

        input.addEventListener('focus', () => {
            optionsDiv.classList.remove('hidden');
        });
        
        input.addEventListener('input', function() {
            const term = this.value.toLowerCase();
            let visibleCount = 0;
            options.forEach(opt => {
                const text = opt.textContent.toLowerCase();
                if (text.includes(term)) {
                    opt.style.display = 'block';
                    visibleCount++;
                } else {
                    opt.style.display = 'none';
                }
            });
            
            if (visibleCount > 0) {
                optionsDiv.classList.remove('hidden');
            } else {
                optionsDiv.classList.add('hidden');
            }
        });

        options.forEach(opt => {
            opt.addEventListener('click', function() {
                input.value = this.getAttribute('data-value');
                optionsDiv.classList.add('hidden');
            });
        });

        document.addEventListener('click', (e) => {
            if (!container.contains(e.target)) {
                optionsDiv.classList.add('hidden');
            }
        });
    })();

    // Odometer visibility control based on kendaraan / truck / alat berat
    const kendaraanSelect = document.getElementById('kendaraan_id');
    const truckSelect = document.getElementById('truck_id');
    const alatBeratSelect = document.getElementById('alat_berat_id');
    const odometerGroup = document.getElementById('odometer_group');

    function checkOdometerVisibility() {
        if (kendaraanSelect.value || truckSelect.value || alatBeratSelect.value) {
            odometerGroup.classList.remove('hidden');
        } else {
            odometerGroup.classList.add('hidden');
        }
    }

    if (kendaraanSelect && truckSelect && alatBeratSelect && odometerGroup) {
        kendaraanSelect.addEventListener('change', checkOdometerVisibility);
        truckSelect.addEventListener('change', checkOdometerVisibility);
        alatBeratSelect.addEventListener('change', checkOdometerVisibility);
        
        // Check initially
        checkOdometerVisibility();
    }

    document.getElementById('typeBonForm').addEventListener('submit', async function(event) {
        event.preventDefault();
        const form = event.target;
        const submitButton = document.getElementById('typeBonSubmit');
        const errorBox = document.getElementById('typeBonError');
        submitButton.disabled = true;
        errorBox.classList.add('hidden');

        try {
            const response = await fetch('{{ route('stock-amprahan.type-bon.store') }}', {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: new FormData(form)
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || Object.values(result.errors || {}).flat().join(' ') || 'Gagal menyimpan Type Bon.');

            const typeBon = result.type_bon;
            const select = document.getElementById('type_bon_amprahan_id');
            const search = document.getElementById('search_type_bon');
            const option = new Option(`${typeBon.kode} - ${typeBon.nama}`, typeBon.id, true, true);
            select.add(option);
            select.value = typeBon.id;
            search.value = option.text;
            closeTypeBonModal();
            form.reset();
            select.dispatchEvent(new Event('change'));
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.remove('hidden');
        } finally {
            submitButton.disabled = false;
        }
    });

    async function submitInlineMasterForm(event, config) {
        event.preventDefault();
        const form = event.target;
        const submitButton = document.getElementById(config.submitId);
        const errorBox = document.getElementById(config.errorId);
        submitButton.disabled = true;
        errorBox.classList.add('hidden');

        try {
            const response = await fetch(config.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.message || Object.values(result.errors || {}).flat().join(' ') || 'Gagal menyimpan data.');
            }

            const record = result[config.responseKey];
            const select = document.getElementById(config.selectId);
            const search = document.getElementById(config.searchId);
            const option = new Option(config.text(record), record.id, true, true);
            select.add(option);
            select.value = record.id;
            search.value = option.text;
            select.dispatchEvent(new Event('change'));
            config.close();
            form.reset();
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.classList.remove('hidden');
        } finally {
            submitButton.disabled = false;
        }
    }

    document.getElementById('namaTokoForm').addEventListener('submit', event => submitInlineMasterForm(event, {
        url: '{{ route('stock-amprahan.nama-toko.store') }}',
        responseKey: 'vendor',
        submitId: 'namaTokoSubmit',
        errorId: 'namaTokoError',
        selectId: 'vendor_amprahan_id',
        searchId: 'search_vendor',
        text: record => record.nama_toko,
        close: closeNamaTokoModal
    }));

    document.getElementById('typeBarangForm').addEventListener('submit', event => submitInlineMasterForm(event, {
        url: '{{ route('stock-amprahan.type-barang.store') }}',
        responseKey: 'type_barang',
        submitId: 'typeBarangSubmit',
        errorId: 'typeBarangError',
        selectId: 'master_nama_barang_amprahan_id',
        searchId: 'search_type_barang',
        text: record => record.nama_barang,
        close: closeTypeBarangModal
    }));

    // Form submit validation
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const kapalSelect = document.getElementById('kapal_id');
            const voyageSelect = document.getElementById('nomor_voyage');
            
            if (kapalSelect && kapalSelect.value && voyageSelect && !voyageSelect.value) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: 'Nomor Voyage harus dipilih jika Kapal sudah dipilih!'
                });
            }
        });
    }
});

let typeBonSidebarActiveClasses = [];

function toggleTypeBonSidebarHighlight(hide) {
    const sidebar = document.getElementById('sidebar');
    if (!sidebar) return;

    if (hide) {
        if (typeBonSidebarActiveClasses.length > 0) return;

        ['bg-blue-50', 'text-blue-700', 'bg-green-50', 'text-green-700'].forEach(className => {
            sidebar.querySelectorAll(`.${className}`).forEach(element => {
                if (!typeBonSidebarActiveClasses.some(item => item.element === element)) {
                    typeBonSidebarActiveClasses.push({ element, classes: [] });
                }
                typeBonSidebarActiveClasses.find(item => item.element === element).classes.push(className);
                element.classList.remove(className);
            });
        });
    } else {
        typeBonSidebarActiveClasses.forEach(({ element, classes }) => {
            classes.forEach(className => element.classList.add(className));
        });
        typeBonSidebarActiveClasses = [];
    }
}

function openTypeBonModal() {
    toggleTypeBonSidebarHighlight(true);
    document.getElementById('typeBonModal').classList.remove('hidden');
    document.querySelector('#typeBonForm input[name="nama"]').focus();
}

function closeTypeBonModal() {
    document.getElementById('typeBonModal').classList.add('hidden');
    toggleTypeBonSidebarHighlight(false);
}

function openNamaTokoModal() {
    toggleTypeBonSidebarHighlight(true);
    document.getElementById('namaTokoModal').classList.remove('hidden');
    document.querySelector('#namaTokoForm input[name="nama_toko"]').focus();
}

function closeNamaTokoModal() {
    document.getElementById('namaTokoModal').classList.add('hidden');
    toggleTypeBonSidebarHighlight(false);
}

function openTypeBarangModal() {
    toggleTypeBonSidebarHighlight(true);
    document.getElementById('typeBarangModal').classList.remove('hidden');
    document.querySelector('#typeBarangForm input[name="nama_barang"]').focus();
}

function closeTypeBarangModal() {
    document.getElementById('typeBarangModal').classList.add('hidden');
    toggleTypeBonSidebarHighlight(false);
}
</script>
@endpush
@endsection
