@extends('layouts.app')

@section('title', 'Stock Amprahan')
@section('page_title', 'Stock Amprahan')

@section('content')
<div class="container mx-auto max-w-[1600px] px-4 py-6 sm:px-6 lg:px-8">
    {{-- Header Section --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                        <i class="fas fa-boxes-stacked text-lg"></i>
                    </span>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight text-slate-800">Manajemen Stock Amprahan</h1>
                        <p class="mt-1 text-sm text-slate-500">Kelola ketersediaan barang operasional dan kantor.</p>
                    </div>
                </div>
                <a href="{{ route('stock-amprahan.dashboard-pemakaian') }}" class="mt-4 inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"><i class="fas fa-chart-bar mr-2"></i>Dashboard Pemakaian Barang</a>
                <button type="button" onclick="openRekapPemakaianModal()" class="mt-4 ml-2 inline-flex items-center rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700">
                    <i class="fas fa-clipboard-list mr-2"></i>Rekap Pemakaian
                </button>
            </div>
            <div class="flex flex-wrap gap-2 xl:max-w-[800px] xl:justify-end">
            <a href="{{ route('stock-amprahan.all-history', ['lokasi' => request('lokasi'), 'mobil_id' => request('mobil_id')]) }}" class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Riwayat Pemakaian
            </a>
            <button type="button" onclick="openValuasiModal()" class="inline-flex items-center px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200" style="background-color: #e11d48; color: white;">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Valuasi Persediaan
            </button>
            <button type="button" onclick="openValuasiPemakaianModal()" class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Valuasi Pemakaian
            </button>
            <button type="button" onclick="openValuasiPembelianModal()" class="inline-flex items-center px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Valuasi Pembelian
            </button>
            <a href="{{ route('stock-amprahan.export-excel', request()->all()) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Export Excel
            </a>
            @can('stock-amprahan-update')
            <button type="button" onclick="document.getElementById('jenisTransaksiExcelModal').showModal()" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <i class="fas fa-file-excel mr-2"></i>Update Jenis Transaksi
            </button>
            @endcan
            <button type="button" onclick="openBulkInputModal()" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                Input Masal
            </button>
            <button type="button" onclick="document.getElementById('importExcelModal').classList.remove('hidden')" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <i class="fas fa-file-excel mr-2"></i>
                Upload Excel
            </button>
            <button type="button" onclick="openGeneralUsageModal()" class="inline-flex items-center px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                </svg>
                Input Barang Keluar
            </button>
            <a href="{{ route('stock-amprahan.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Tambah Stock
            </a>
            </div>
        </div>
    </div>

    @can('stock-amprahan-update')
    <dialog id="jenisTransaksiExcelModal" class="w-full max-w-2xl rounded-2xl border-0 bg-white p-0 shadow-xl backdrop:bg-gray-900/50" aria-labelledby="jenisTransaksiExcelTitle">
        <div class="p-6">
            <div class="flex items-center justify-between gap-4">
                <h3 id="jenisTransaksiExcelTitle" class="text-lg font-bold text-gray-800">Update Jenis Transaksi & Kategori Utama via Excel</h3>
                <button type="button" onclick="document.getElementById('jenisTransaksiExcelModal').close()" class="text-gray-400 hover:text-gray-700" aria-label="Tutup"><i class="fas fa-times"></i></button>
            </div>
        <div class="mt-3 space-y-2 text-sm text-slate-600">
            <p>Isi template kosong atau gunakan Export Excel Stock Amprahan. Pilih Jenis Transaksi dan/atau Kategori Utama; kolom tujuan kosong tidak mengubah nilai lama.</p>
            <p>Pencocokan memakai Nama Barang, No Bukti, Tanggal Beli, dan Nama Toko. Huruf besar/kecil dan spasi berlebih diabaikan. No Bukti atau Nama Toko kosong / - hanya cocok dengan data tanpa nilai tersebut.</p>
            <p>Beberapa stok yang cocok akan diperbarui bersama menggunakan nilai terakhir dari baris Excel paling bawah jika nilainya berbeda. Gunakan kolom opsional Harga Satuan, Tipe, Lokasi, Satuan, atau ID Stok untuk membedakan transaksi. ID Stok tersedia pada export terbaru; kolom No adalah nomor urut.</p>
            <p>No Bukti panjang harus berupa Text. Jika Excel mengubahnya menjadi E+17, ubah format menjadi Text lalu ketik ulang nomor aslinya. Perbaikan/Jasa otomatis dibaca sebagai JASA PERBAIKAN.</p>
            <p>Tanggal menerima YYYY-MM-DD, DD/MM/YYYY, atau tanggal Excel. Perbedaan kategori/jenis transaksi diloloskan dengan memakai baris paling bawah. Kesalahan format atau data yang tidak ditemukan tetap membatalkan upload dan ditampilkan per baris.</p>
        </div>
        <a href="{{ route('stock-amprahan.jenis-transaksi.template') }}" class="mt-3 inline-flex rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Download Template Jenis Transaksi & Kategori</a>
        <form action="{{ route('stock-amprahan.jenis-transaksi.import') }}" method="POST" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
            @csrf
            <label for="file_jenis_transaksi" class="text-sm font-semibold text-slate-700">File Excel (.xlsx / .xls, maksimal 5 MB)</label>
            <input type="file" id="file_jenis_transaksi" name="file_jenis_transaksi" accept=".xlsx,.xls" required class="text-sm text-slate-700">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Upload & Update Data & Kategori</button>
        </form>
        @if($errors->has('file_jenis_transaksi'))
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                <p class="font-bold">Upload gagal. Tidak ada data yang diperbarui.</p>
                <p class="mt-1">Perbaiki kesalahan berikut, lalu upload ulang file Excel:</p>
                <ul class="mt-2 max-h-64 list-disc space-y-1 overflow-y-auto pl-5">
                    @foreach($errors->get('file_jenis_transaksi') as $uploadError)
                        <li>{{ $uploadError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
            <div class="mt-5 flex justify-end">
                <button type="button" onclick="document.getElementById('jenisTransaksiExcelModal').close()" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">Tutup</button>
            </div>
        </div>
    </dialog>
    <script>
        document.getElementById('jenisTransaksiExcelModal').addEventListener('click', function (event) {
            if (event.target === this) {
                const bounds = this.getBoundingClientRect();
                if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) this.close();
            }
        });
        @if($errors->has('file_jenis_transaksi'))
            document.getElementById('jenisTransaksiExcelModal').showModal();
        @endif
    </script>
    @endcan

    {{-- Alert Section --}}
    @if(session('success'))
    <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 rounded-r-lg shadow-sm flex items-center">
        <div class="flex-shrink-0">
            <svg class="h-5 w-5 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
        </div>
        <div class="ml-3">
            <p class="text-sm font-medium text-green-800">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm flex items-start">
        <div class="flex-shrink-0 mt-0.5">
            <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
        </div>
        <div class="ml-3 w-full">
            <h3 class="text-sm font-medium text-red-800">Proses Gagal</h3>
            <div class="mt-1 text-sm text-red-700 whitespace-pre-wrap">
                {!! session('error') !!}
            </div>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm flex items-start">
        <div class="flex-shrink-0 mt-0.5">
            <svg class="h-5 w-5 text-red-500" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
        </div>
        <div class="ml-3 w-full">
            <h3 class="text-sm font-medium text-red-800">Terdapat Kesalahan Input:</h3>
            <div class="mt-1 text-sm text-red-700">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif

    {{-- Bulk Actions --}}
    <div id="bulkActions" class="hidden mb-6 bg-indigo-50 border border-indigo-200 rounded-lg shadow-sm p-4 animate-in fade-in slide-in-from-top-4 duration-300">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="p-2 bg-indigo-100 rounded-full text-indigo-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <div>
                    <span class="text-sm font-bold text-indigo-900"><span id="selected-count">0</span> Item Terpilih</span>
                    <p class="text-xs text-indigo-600">Pilih item untuk dimasukkan ke dalam pranota</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" 
                        id="btnBulkPranota"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200 flex items-center">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Masukan ke Pranota
                </button>
                <button type="button" 
                        id="btnCancelSelection"
                        class="px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                    Batal
                </button>
            </div>
        </div>
    </div>

    {{-- Search Section --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="mb-4 flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-800"><i class="fas fa-filter mr-2 text-indigo-500"></i>Filter Data</h2>
                <p class="mt-0.5 text-xs text-slate-500">Gunakan filter untuk menampilkan stock yang lebih spesifik.</p>
            </div>
            <span class="hidden rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-500 sm:inline-flex">{{ $items->total() }} data</span>
        </div>
        <form method="GET" action="{{ route('stock-amprahan.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                {{-- Search Input --}}
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Cari Barang / Bukti</label>
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari berdasarkan nama barang atau no. bukti..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                </div>
                {{-- Tipe Amprahan --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Tipe Amprahan</label>
                    <select name="type_amprahan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm bg-white">
                        <option value="">Semua Tipe</option>
                        <option value="Stock" {{ request('type_amprahan') == 'Stock' ? 'selected' : '' }}>Stock</option>
                        <option value="Pemakaian" {{ request('type_amprahan') == 'Pemakaian' ? 'selected' : '' }}>Pemakaian</option>
                        <option value="Perbaikan" {{ request('type_amprahan') == 'Perbaikan' ? 'selected' : '' }}>Perbaikan</option>
                        <option value="Perlengkapan" {{ request('type_amprahan') == 'Perlengkapan' ? 'selected' : '' }}>Perlengkapan</option>
                        <option value="Peralatan" {{ request('type_amprahan') == 'Peralatan' ? 'selected' : '' }}>Peralatan</option>
                        <option value="Transportasi" {{ request('type_amprahan') == 'Transportasi' ? 'selected' : '' }}>Transportasi</option>
                    </select>
                </div>
                {{-- Plat Mobil --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Plat Mobil</label>
                    <select name="mobil_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm bg-white searchable-select">
                        <option value="">Semua Plat</option>
                        @foreach($kendaraans as $m)
                            @php
                                $displayText = trim(($m->nomor_polisi ?: '') . ' (' . ($m->merek ?: 'Tanpa Merek') . ')');
                                if (empty(trim($m->nomor_polisi)) && empty(trim($m->merek))) {
                                    $displayText = "Kendaraan ID: " . $m->id;
                                }
                            @endphp
                            <option value="{{ $m->id }}" {{ request('mobil_id') == $m->id ? 'selected' : '' }}>
                                {{ $displayText }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end pt-2 border-t border-gray-200/60">
                {{-- Lokasi --}}
                <div>
                    <label for="filter_lokasi" class="block text-xs font-semibold text-gray-600 uppercase mb-1">Lokasi</label>
                    <select id="filter_lokasi" name="lokasi" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm bg-white">
                        <option value="">Semua Lokasi</option>
                        <option value="KANTOR AYP JAKARTA" {{ request('lokasi') === 'KANTOR AYP JAKARTA' ? 'selected' : '' }}>Jakarta</option>
                        <option value="KANTOR AYP BATAM" {{ request('lokasi') === 'KANTOR AYP BATAM' ? 'selected' : '' }}>Batam</option>
                        <option value="LAINNYA" {{ request('lokasi') === 'LAINNYA' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
                {{-- Date From --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Dari Tanggal</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                </div>
                {{-- Date To --}}
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Sampai Tanggal</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm">
                </div>
                {{-- Action Buttons --}}
                <div class="flex items-center justify-end space-x-2">
                    <button type="submit" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200 flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        Cari
                    </button>
                    @if((isset($search) && $search) || request('lokasi') || request('mobil_id') || request('type_amprahan') || request('from_date') || request('to_date'))
                    <a href="{{ route('stock-amprahan.index') }}" class="px-5 py-2.5 bg-gray-600 hover:bg-gray-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-200">
                        Reset
                    </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Rekap Section Title --}}
    <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
        <i class="fas fa-chart-pie text-indigo-600"></i>
        Rekap Stock Amprahan
    </h3>

    {{-- Selected Vehicle Summary Card --}}
    @if(isset($selectedMobil))
    <div class="mb-8 p-6 bg-gradient-to-r from-blue-600 to-indigo-700 rounded-2xl shadow-xl text-white">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                <div class="p-4 bg-white/20 backdrop-blur-md rounded-2xl border border-white/30 shadow-inner">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"></path>
                    </svg>
                </div>
                <div>
                    <h2 class="text-3xl font-black tracking-tight">{{ $selectedMobil->nomor_polisi }}</h2>
                    <p class="text-blue-100 font-medium opacity-90">{{ $selectedMobil->merek }} - {{ $selectedMobil->tipe }}</p>
                </div>
            </div>
            <div class="flex gap-4">
                <div class="px-6 py-4 bg-white/10 backdrop-blur-sm rounded-xl border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-blue-200 mb-1">Total Pemakaian</p>
                    <p class="text-2xl font-black">{{ number_format($stats['usage_by_plate'], 0, ',', '.') }} <span class="text-sm font-medium">Item</span></p>
                </div>
                <div class="px-6 py-4 bg-white/10 backdrop-blur-sm rounded-xl border border-white/10">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-blue-200 mb-1">Jenis Barang</p>
                    <p class="text-2xl font-black">{{ $items->total() }} <span class="text-sm font-medium">Jenis</span></p>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-8">
        {{-- Total Jenis --}}
        <a href="{{ route('stock-amprahan.index') }}" class="group bg-gradient-to-br from-white to-blue-50/30 p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all duration-300 {{ !request('lokasi') ? 'ring-2 ring-blue-500 bg-blue-50/50' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-lg {{ !request('lokasi') ? 'bg-blue-600 text-white shadow-lg shadow-blue-200' : 'bg-blue-100 text-blue-600' }} group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-black {{ !request('lokasi') ? 'text-blue-600' : 'text-gray-400' }} uppercase tracking-widest">Semua</span>
            </div>
            <div>
                <p class="text-3xl font-black text-gray-800 tracking-tight">{{ $stats['total_jenis'] }}</p>
                <p class="text-[10px] font-bold text-gray-500 uppercase mt-1 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                    Jenis Barang
                </p>
            </div>
        </a>

        {{-- Total Qty --}}
        <div class="bg-gradient-to-br from-white to-indigo-50/30 p-5 rounded-xl shadow-sm border border-gray-100 transition-all duration-300">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-lg bg-indigo-100 text-indigo-600 group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
                <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Global</span>
            </div>
            <p class="text-3xl font-black tracking-tight text-slate-800">{{ number_format($stats['total_qty'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[10px] font-bold uppercase text-slate-500">Total Kuantitas</p>
        </div>

        {{-- Jakarta --}}
        <a href="{{ route('stock-amprahan.index', ['lokasi' => 'KANTOR AYP JAKARTA']) }}" class="group bg-gradient-to-br from-white to-emerald-50/30 p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all duration-300 {{ request('lokasi') == 'KANTOR AYP JAKARTA' ? 'ring-2 ring-emerald-500 bg-emerald-50/50' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-lg {{ request('lokasi') == 'KANTOR AYP JAKARTA' ? 'bg-emerald-600 text-white shadow-lg shadow-emerald-200' : 'bg-emerald-100 text-emerald-600' }} group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-black {{ request('lokasi') == 'KANTOR AYP JAKARTA' ? 'text-emerald-600' : 'text-gray-400' }} uppercase tracking-widest">Jakarta</span>
            </div>
            <p class="text-3xl font-black tracking-tight text-slate-800">{{ number_format($stats['jakarta'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[10px] font-bold uppercase text-slate-500">Item tersedia</p>
        </a>

        {{-- Batam --}}
        <a href="{{ route('stock-amprahan.index', ['lokasi' => 'KANTOR AYP BATAM']) }}" class="group bg-gradient-to-br from-white to-orange-50/30 p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all duration-300 {{ request('lokasi') == 'KANTOR AYP BATAM' ? 'ring-2 ring-orange-500 bg-orange-50/50' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-lg {{ request('lokasi') == 'KANTOR AYP BATAM' ? 'bg-orange-600 text-white shadow-lg shadow-orange-200' : 'bg-orange-100 text-orange-600' }} group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
                <span class="text-[10px] font-black {{ request('lokasi') == 'KANTOR AYP BATAM' ? 'text-orange-600' : 'text-gray-400' }} uppercase tracking-widest">Batam</span>
            </div>
            <p class="text-3xl font-black tracking-tight text-slate-800">{{ number_format($stats['batam'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[10px] font-bold uppercase text-slate-500">Item tersedia</p>
        </a>

        {{-- Lainnya --}}
        <a href="{{ route('stock-amprahan.index', ['lokasi' => 'LAINNYA']) }}" class="group bg-gradient-to-br from-white to-amber-50/30 p-5 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition-all duration-300 {{ request('lokasi') == 'LAINNYA' ? 'ring-2 ring-amber-500 bg-amber-50/50' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <div class="p-2.5 rounded-lg {{ request('lokasi') == 'LAINNYA' ? 'bg-amber-600 text-white shadow-lg shadow-amber-200' : 'bg-amber-100 text-amber-600' }} group-hover:scale-110 transition-transform duration-300">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <span class="text-[10px] font-black {{ request('lokasi') == 'LAINNYA' ? 'text-amber-600' : 'text-gray-400' }} uppercase tracking-widest">Lainnya</span>
            </div>
            <p class="text-3xl font-black tracking-tight text-slate-800">{{ number_format($stats['lainnya'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[10px] font-bold uppercase text-slate-500">Item tersedia</p>
        </a>
    </div>

    {{-- Table Section --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-2 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider w-8">
                            <input type="checkbox" id="selectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="px-2 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider w-10">No</th>
                        <th class="px-3 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Info Bukti</th>
                        <th class="px-3 py-3 text-left text-[11px] font-bold text-gray-500 uppercase tracking-wider">Info Barang</th>
                        <th class="px-3 py-3 text-center text-[11px] font-bold text-gray-500 uppercase tracking-wider">Qty</th>
                        <th class="px-3 py-3 text-right text-[11px] font-bold text-gray-500 uppercase tracking-wider">Keuangan</th>
                        <th class="px-3 py-3 text-right text-[11px] font-bold text-gray-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse($items as $item)
                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                        <td class="px-2 py-3 whitespace-nowrap">
                            @php
                                $refItems = [];
                                $firstUsage = $item->usages->first();
                                if ($firstUsage) {
                                    if ($firstUsage->kapal) $refItems[] = $firstUsage->kapal->nama_kapal;
                                    if ($firstUsage->alatBerat) $refItems[] = $firstUsage->alatBerat->nama;
                                    if ($firstUsage->kendaraan) $refItems[] = $firstUsage->kendaraan->nomor_polisi;
                                    if ($firstUsage->chasisBatam) $refItems[] = 'Buntut: ' . $firstUsage->chasisBatam->kode;
                                    if ($firstUsage->buntut) $refItems[] = 'Buntut: ' . ($firstUsage->buntut->no_kir ?: $firstUsage->buntut->nomor_polisi);
                                    if ($firstUsage->kantor) $refItems[] = $firstUsage->kantor;
                                }
                                $reference = count($refItems) > 0 ? implode(' / ', $refItems) : '-';
                            @endphp
                            <input type="checkbox" class="item-checkbox rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" 
                                value="{{ $item->id }}"
                                data-nama="{{ $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-') }}"
                                data-kode="{{ $item->nomor_bukti ?? '-' }}"
                                data-harga="{{ $item->harga_satuan ?? 0 }}"
                                data-adjustment="{{ $item->adjustment ?? 0 }}"
                                data-jumlah="{{ ($item->jumlah ?? 0) + ($item->usages_sum_jumlah ?? 0) }}"
                                data-satuan="{{ $item->satuan ?? '-' }}"
                                data-tanggal="{{ $item->tanggal_beli ? $item->tanggal_beli->format('Y-m-d') : ($item->created_at ? $item->created_at->format('Y-m-d') : '-') }}"
                                data-type="{{ $item->type_amprahan ?? '-' }}"
                                data-reference="{{ $reference }}"
                                data-keterangan="{{ $item->keterangan ?? '-' }}"
                            >
                        </td>
                        <td class="px-2 py-3 whitespace-nowrap text-xs text-gray-500">
                            {{ ($items->currentPage() - 1) * $items->perPage() + $loop->iteration }}
                        </td>
                        
                        <!-- Info Bukti (No. Bukti, Tanggal, Toko, Lokasi) -->
                        <td class="px-3 py-3 whitespace-nowrap">
                            <div class="text-xs font-bold text-gray-900">{{ $item->nomor_bukti ?? '-' }}</div>
                            <div class="text-[10px] text-gray-500">{{ $item->tanggal_beli ? $item->tanggal_beli->format('d M Y') : ($item->created_at ? $item->created_at->format('d M Y') : '-') }}</div>
                            <div class="text-[10px] text-blue-600 font-semibold mt-1">{{ $item->vendorAmprahan->nama_toko ?? '-' }}</div>
                            <div class="text-[10px] text-gray-400 mt-0.5"><i class="fas fa-map-marker-alt mr-1"></i>{{ $item->lokasi ?? '-' }}</div>
                        </td>

                        <!-- Info Barang -->
                        <td class
                        ="px-3 py-3">
                            <div class="text-xs font-bold text-gray-900">{{ $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-') }}</div>
                            <div class="text-[10px] text-gray-500">Master: {{ $item->masterNamaBarangAmprahan->nama_barang ?? '-' }}</div>
                            <div class="text-[10px] text-gray-400 mb-1.5">ID: #{{ str_pad($item->id, 5, '0', STR_PAD_LEFT) }}</div>
                            @if($item->type_amprahan == 'Stock')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-blue-100 text-blue-700 uppercase tracking-wider">Stock</span>
                            @elseif($item->type_amprahan == 'Pemakaian')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-emerald-100 text-emerald-700 uppercase tracking-wider">Pemakaian</span>
                            @elseif($item->type_amprahan == 'Perbaikan')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-orange-100 text-orange-700 uppercase tracking-wider">Perbaikan</span>
                            @elseif($item->type_amprahan == 'Perlengkapan')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-purple-100 text-purple-700 uppercase tracking-wider">Perlengkapan</span>
                            @elseif($item->type_amprahan == 'Transportasi')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-pink-100 text-pink-700 uppercase tracking-wider">Transportasi</span>
                            @elseif($item->type_amprahan == 'Peralatan')
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-cyan-100 text-cyan-700 uppercase tracking-wider">Peralatan</span>
                            @else
                                <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-gray-100 text-gray-700 uppercase tracking-wider">-</span>
                            @endif
                        </td>

                        <!-- Qty -->
                        <td class="px-3 py-3 whitespace-nowrap text-center">
                            <div class="flex flex-col items-center">
                                <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold {{ $item->jumlah > 0 ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200' }}">
                                    Stock: {{ number_format($item->jumlah, 0, ',', '.') }} {{ $item->satuan ?? '-' }}
                                </span>
                                @if(isset($selectedMobil))
                                <span class="mt-1 text-[10px] font-bold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-100">
                                    Pakai: {{ number_format($item->usages_sum_jumlah ?? 0, 0, ',', '.') }} {{ $item->satuan ?? '-' }}
                                </span>
                                @endif
                            </div>
                        </td>

                        <!-- Keuangan -->
                        <td class="px-3 py-3 whitespace-nowrap text-right">
                            <div class="text-[10px] text-gray-500">Harga: <span class="font-semibold text-gray-700">Rp {{ number_format($item->harga_satuan ?? 0, 0, ',', '.') }}</span></div>
                            <div class="text-[10px] mt-0.5 {{ ($item->adjustment ?? 0) < 0 ? 'text-red-500' : ($item->adjustment > 0 ? 'text-green-600' : 'text-gray-400') }}">
                                Adj: {{ ($item->adjustment ?? 0) != 0 ? (($item->adjustment > 0 ? '+' : '') . number_format($item->adjustment, 0, ',', '.')) : '0' }}
                            </div>
                            @php
                                $totalItems = ($item->jumlah ?? 0) + ($item->usages_sum_jumlah ?? 0);
                                $totalHarga = (($item->harga_satuan ?? 0) * $totalItems) + ($item->adjustment ?? 0);
                            @endphp
                            <div class="text-[11px] font-bold text-indigo-700 mt-1.5 border-t border-gray-100 pt-1">
                                Total: Rp {{ number_format($totalHarga, 0, ',', '.') }}
                            </div>
                        </td>

                        <!-- Aksi -->
                        <td class="px-3 py-3 whitespace-nowrap text-right text-xs font-medium">
                            <div class="flex items-center justify-end space-x-1">
                                <button type="button" onclick="openHistoryModal('{{ $item->id }}', '{{ str_replace("'", "\\'", $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-')) }}')" class="p-1.5 text-yellow-600 hover:bg-yellow-50 rounded transition-colors" title="Riwayat Pengambilan">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </button>
                                <button type="button" onclick="openUsageModal('{{ $item->id }}', '{{ str_replace("'", "\\'", $item->nama_barang ?? ($item->masterNamaBarangAmprahan->nama_barang ?? '-')) }}', '{{ $item->jumlah }}', '{{ str_replace("'", "\\'", $item->satuan ?? '-') }}')" class="p-1.5 text-blue-600 hover:bg-blue-50 rounded transition-colors" title="Ambil Barang">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/></svg>
                                </button>
                                <a href="{{ route('stock-amprahan.edit', $item->id) }}" class="p-1.5 text-indigo-600 hover:bg-indigo-50 rounded transition-colors" title="Edit Data">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                 </a>
                                <form action="{{ route('stock-amprahan.destroy', $item->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-red-600 hover:bg-red-50 rounded transition-colors" title="Hapus Data">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                </svg>
                                <p class="text-sm">Tidak ada data stock amprahan.</p>
                                <a href="{{ route('stock-amprahan.create') }}" class="mt-2 text-indigo-600 font-semibold hover:underline">Tambah data pertama Anda</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        {{-- Pagination --}}
        @if($items->hasPages())
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-100">
            {{ $items->withQueryString()->links() }}
        </div>
        @endif
    </div>

    {{-- Modal Input Masal --}}
    <div id="bulkInputModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="bulk-modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeBulkInputModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-4xl sm:w-full border border-gray-100">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 border-b border-gray-100">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-bold text-gray-900" id="bulk-modal-title">
                                Input Masal Data Stock
                            </h3>
                            <p class="text-sm text-gray-500 mt-1">Gunakan fitur ini untuk memasukkan data sekaligus banyak (copy-paste dari Excel).</p>
                        </div>
                    </div>
                </div>

                {{-- Tabs --}}
                <div class="border-b border-gray-200 bg-gray-50 px-6">
                    <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                        <button onclick="switchBulkTab('store')" id="tab-btn-store" type="button" class="border-blue-500 text-blue-600 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors focus:outline-none">
                            <i class="fas fa-box-open mr-2"></i> Tambah Stock Baru (Stock Masuk)
                        </button>
                        <button onclick="switchBulkTab('usage')" id="tab-btn-usage" type="button" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors focus:outline-none">
                            <i class="fas fa-share-square mr-2"></i> Catat Pemakaian (Stock Digunakan)
                        </button>
                    </nav>
                </div>

                <div class="p-6 bg-white">
                    {{-- Tab Content 1: Stock Masuk --}}
                    <div id="tab-content-store" class="block">
                        <form action="{{ route('stock-amprahan.bulk-store') }}" method="POST" id="bulkStoreForm">
                            @csrf
                            <div class="mt-4 border border-blue-100 bg-blue-50 p-3 rounded-md text-sm text-blue-800 mb-3 flex items-start gap-3">
                                <i class="fas fa-info-circle mt-0.5"></i>
                                <div>
                                    <strong>Format Paste (Bisa langsung paste dari Excel):</strong><br>
                                    <span class="font-mono text-[10px] sm:text-xs bg-white px-2 py-1 rounded inline-block mt-1 border border-blue-200">No. Bukti ; Tanggal ; Tipe ; Tipe Barang ; Vendor ; Lokasi ; Nama Barang ; Jml ; Satuan ; Harga Satuan ; Harga Total ; Keterangan</span>
                                </div>
                            </div>

                            <label class="block text-sm font-bold text-gray-700 mb-2">Paste Data Di Sini <span class="text-red-500">*</span></label>
                            <textarea name="bulk_data" id="bulk_data_store" rows="8" required
                                class="block w-full px-4 py-3 border border-gray-300 rounded-lg text-sm font-mono whitespace-pre focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                placeholder="INV-001 ; 2026-07-03 ; Pemakaian ; Sparepart ; Toko Abadi ; BATAM ; Filter Solar ; 5 ; Pcs ; 85000 ; 425000 ; Untuk cadangan&#10;INV-001 ; 2026-07-03 ; Pemakaian ; Sparepart ; Toko Abadi ; BATAM ; Oli Mesin ; 2 ; Galon ; 350000 ; 700000 ; "></textarea>

                            <div class="mt-5 sm:mt-6 sm:flex sm:flex-row-reverse">
                                <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    <i class="fas fa-save mr-2 mt-1"></i> Simpan Stock Baru
                                </button>
                                <button type="button" onclick="closeBulkInputModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>

                    {{-- Tab Content 2: Stock Digunakan --}}
                    <div id="tab-content-usage" class="hidden">
                        <form action="{{ route('stock-amprahan.bulk-usage') }}" method="POST" id="bulkUsageForm">
                            @csrf
                            <div class="mt-4 border border-orange-100 bg-orange-50 p-3 rounded-md text-sm text-orange-800 mb-3 flex items-start gap-3">
                                <i class="fas fa-exclamation-circle mt-0.5"></i>
                                <div>
                                    <strong>Format Paste (Bisa langsung paste dari Excel):</strong><br>
                                    <span class="font-mono text-[10px] sm:text-xs bg-white px-2 py-1 rounded inline-block mt-1 border border-orange-200 overflow-x-auto whitespace-nowrap max-w-full">ID/Nama Barang ; Jumlah Ambil ; Nama Penerima ; Tanggal (YYYY-MM-DD) ; Keterangan ; No.Pol Kendaraan ; No.Pol Truck ; No.KIR/Kode Buntut ; Nama Kapal ; Kode Alat Berat</span><br>
                                    <em class="text-xs opacity-75 mt-1 block">Kolom ke-1 sampai ke-5 wajib diisi. Kolom Kendaraan, Kapal, dll bersifat opsional.</em>
                                </div>
                            </div>

                            <label class="block text-sm font-bold text-gray-700 mb-2">Paste Data Di Sini <span class="text-red-500">*</span></label>
                            <textarea name="bulk_usage_data" id="bulk_data_usage" rows="8" required
                                class="block w-full px-4 py-3 border border-gray-300 rounded-lg text-sm font-mono whitespace-pre focus:ring-2 focus:ring-orange-500 focus:border-orange-500 overflow-x-auto"
                                placeholder="105 ; 2 ; Budi Santoso ; 2026-07-10 ; Ganti Oli ; BP 1234 XX ; ; ; ; &#10;Oli Mesin SAE 40 ; 1 ; Joko ; 2026-07-10 ; Service ; ; ; ; ; Alat-001"></textarea>

                            <div class="mt-5 sm:mt-6 sm:flex sm:flex-row-reverse">
                                <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-orange-600 text-base font-medium text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    <i class="fas fa-share-square mr-2 mt-1"></i> Catat Pemakaian
                                </button>
                                <button type="button" onclick="closeBulkInputModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-colors">
                                    Batal
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pengambilan Stock --}}
    <div id="usageModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeUsageModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form id="usageForm" method="POST" action="">
                    @csrf
                    <input type="hidden" name="usage_mode" id="usage_mode" value="specific">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"/>
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                    Pengambilan Barang
                                </h3>
                                <div class="mt-2">
                                    <div id="errorMessage" class="hidden mb-4 p-3 bg-red-50 border border-red-200 rounded-md text-sm text-red-700"></div>
                                    <p class="text-sm text-gray-500 mb-4" id="modalFixedItemContainer">
                                        Silakan isi detail pengambilan untuk barang <strong id="modalItemName"></strong>.
                                        Sisa stock saat ini: <strong id="modalCurrentStock"></strong> <span id="modalUnit"></span>
                                    </p>
                                    
                                    <div class="space-y-4">
                                        <div id="modalDynamicItemContainer" class="hidden mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Barang <span class="text-red-500">*</span></label>
                                            <select id="general_nama_barang_select" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm searchable-select" onchange="updateGeneralUsageData()">
                                                <option value="">-- Pilih Barang --</option>
                                                @foreach($availableStocks as $stock)
                                                    <option value="{{ $stock->id }}" data-stock="{{ $stock->total_stock }}" data-unit="{{ $stock->satuan }}">{{ $stock->nama_barang }} (Sisa: {{ number_format($stock->total_stock, 0, ',', '.') }} {{ $stock->satuan }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Penerima</label>
                                            <div class="relative" id="penerima_dropdown">
                                                <input type="hidden" name="penerima_id" id="penerima_id_hidden" required>
                                                
                                                <div class="relative">
                                                    <input type="text" id="penerima_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Penerima..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="togglePenerimaDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>

                                                <div id="penerima_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @foreach($karyawans as $karyawan)
                                                        <div class="penerima-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                             data-value="{{ $karyawan->id }}" 
                                                             data-name="{{ $karyawan->nama_lengkap }}"
                                                             onclick="selectPenerima('{{ $karyawan->id }}', '{{ str_replace("'", "\\'", $karyawan->nama_lengkap) }}')">
                                                            <span class="block truncate font-medium">{{ $karyawan->nama_lengkap }}</span>
                                                        </div>
                                                    @endforeach
                                                    <div id="no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada nama yang cocok</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Kendaraan (Opsional)</label>
                                            <div class="relative" id="kendaraan_dropdown">
                                                <input type="hidden" name="kendaraan_id" id="kendaraan_id_hidden">
                                                
                                                <div class="relative">
                                                    <input type="text" id="kendaraan_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Kendaraan..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleKendaraanDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="kendaraan_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>
                                                <div id="kendaraan_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @if($kendaraans->count() > 0)
                                                        @foreach($kendaraans as $mobil)
                                                            <div class="kendaraan-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                                 data-value="{{ $mobil->id }}" 
                                                                 data-name="{{ $mobil->nomor_polisi }} {{ $mobil->merek }}"
                                                                 onclick="selectKendaraan('{{ $mobil->id }}', '{{ $mobil->nomor_polisi }} - {{ str_replace("'", "\\'", $mobil->merek) }}')">
                                                                <span class="block truncate font-medium">{{ $mobil->nomor_polisi }} - {{ $mobil->merek }}</span>
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                    <div id="kendaraan_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada kendaraan yang cocok</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Truck (Opsional)</label>
                                            <div class="relative" id="truck_dropdown">
                                                <input type="hidden" name="truck_id" id="truck_id_hidden">
                                                
                                                <div class="relative">
                                                    <input type="text" id="truck_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Truck..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleTruckDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="truck_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>

                                                <div id="truck_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @if($kendaraans->count() > 0)
                                                        @foreach($kendaraans as $truck)
                                                            <div class="truck-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                                 data-value="{{ $truck->id }}" 
                                                                 data-name="{{ $truck->nomor_polisi }} {{ $truck->merek }}"
                                                                 onclick="selectTruck('{{ $truck->id }}', '{{ $truck->nomor_polisi }} - {{ str_replace("'", "\\'", $truck->merek) }}')">
                                                                <span class="block truncate font-medium">{{ $truck->nomor_polisi }} - {{ $truck->merek }}</span>
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                    <div id="truck_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada truck yang cocok</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Buntut (Opsional)</label>
                                            <div class="relative" id="buntut_dropdown">
                                                <input type="hidden" name="buntut_id" id="buntut_id_hidden">
                                                
                                                <div class="relative">
                                                    <input type="text" id="buntut_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Buntut..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleBuntutDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="buntut_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>

                                                <div id="buntut_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @if($kendaraans->count() > 0)
                                                        @foreach($kendaraans as $buntut)
                                                            <div class="buntut-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                                 data-value="mobil_{{ $buntut->id }}" 
                                                                 data-name="{{ $buntut->no_kir }} {{ $buntut->nomor_polisi }} (Mobil)"
                                                                 onclick="selectBuntut('mobil_{{ $buntut->id }}', '{{ str_replace("'", "\\'", $buntut->no_kir ?: ($buntut->nomor_polisi ?: '-')) }} (Mobil)')">
                                                                <span class="block truncate font-medium">{{ $buntut->no_kir ?: ($buntut->nomor_polisi ?: '-') }} (Mobil)</span>
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                    @if($chasis->count() > 0)
                                                        @foreach($chasis as $c)
                                                            <div class="buntut-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                                 data-value="chasis_{{ $c->id }}" 
                                                                 data-name="{{ $c->kode }} (Chasis)"
                                                                 onclick="selectBuntut('chasis_{{ $c->id }}', '{{ str_replace("'", "\\'", $c->kode) }} (Chasis)')">
                                                                <span class="block truncate font-medium">{{ $c->kode }} (Chasis)</span>
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                    <div id="buntut_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada buntut yang cocok</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Alat Berat (Opsional)</label>
                                            <div class="relative" id="alat_berat_dropdown">
                                                <input type="hidden" name="alat_berat_id" id="alat_berat_id_hidden">
                                                
                                                <div class="relative">
                                                    <input type="text" id="alat_berat_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Alat Berat..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleAlatBeratDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="alat_berat_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>

                                                <div id="alat_berat_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @if($alatBerats->count() > 0)
                                                        @foreach($alatBerats as $alat)
                                                            <div class="alat-berat-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                                 data-value="{{ $alat->id }}" 
                                                                 data-name="{{ $alat->kode_alat }} {{ $alat->nama }} {{ $alat->merk ?? '' }} {{ $alat->lokasi ?? '' }} {{ $alat->warna ?? '' }}"
                                                                 onclick="selectAlatBerat('{{ $alat->id }}', '{{ str_replace("'", "\\'", $alat->kode_alat . " - " . $alat->nama . ($alat->merk ? " - " . $alat->merk : "") . ($alat->lokasi ? " - " . $alat->lokasi : "") . ($alat->warna ? " - " . $alat->warna : "")) }}')">
                                                                <span class="block font-medium">{{ $alat->kode_alat }} - {{ $alat->nama }}{{ $alat->merk ? ' - ' . $alat->merk : '' }}{{ $alat->lokasi ? ' - ' . $alat->lokasi : '' }}{{ $alat->warna ? ' - ' . $alat->warna : '' }}</span>
                                                            </div>
                                                        @endforeach
                                                    @endif
                                                    <div id="alat_berat_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada alat berat yang cocok</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-1">Kapal (Opsional)</label>
                                            <div class="relative" id="kapal_dropdown">
                                                <input type="hidden" name="kapal_id" id="kapal_id_hidden">
                                                
                                                <div class="relative">
                                                    <input type="text" id="kapal_search_input" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" placeholder="Pilih Kapal..." autocomplete="off">
                                                    <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleKapalDropdown()">
                                                        <svg class="h-5 w-5 transition-transform duration-200" id="kapal_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                        </svg>
                                                    </div>
                                                </div>

                                                <div id="kapal_options_list" class="absolute z-50 w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden">
                                                    @foreach($kapals as $kapal)
                                                        <div class="kapal-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                                             data-value="{{ $kapal->id }}" 
                                                             data-name="{{ $kapal->nama_kapal }}"
                                                             onclick="selectKapal('{{ $kapal->id }}', '{{ str_replace("'", "\\'", $kapal->nama_kapal) }}')">
                                                            <span class="block truncate font-medium">{{ $kapal->nama_kapal }}</span>
                                                        </div>
                                                    @endforeach
                                                    <div id="kapal_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada kapal yang cocok</div>
                                                </div>
                                            </div>
                                         </div>
                                          <div class="relative" id="kantor_dropdown">
                                             <label for="kantor" class="block text-sm font-medium text-gray-700 mb-1">Kantor (Opsional)</label>
                                             <div class="relative">
                                                 <input type="text" name="kantor" id="kantor" 
                                                        class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out bg-white" 
                                                        placeholder="Ketik atau pilih..." autocomplete="off">
                                                 <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="toggleKantorDropdown()">
                                                     <svg class="h-5 w-5 transition-transform duration-200" id="kantor_dropdown_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                     </svg>
                                                 </div>
                                             </div>
                                             <div id="kantor_options_list" class="absolute z-[60] w-full mt-1 bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden border border-gray-100">
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="MONTIR GARASI PLUIT" onclick="selectKantor('MONTIR GARASI PLUIT')">MONTIR GARASI PLUIT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="MONTIR PELABUHAN" onclick="selectKantor('MONTIR PELABUHAN')">MONTIR PELABUHAN</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="TUKANG LAS GARASI" onclick="selectKantor('TUKANG LAS GARASI')">TUKANG LAS GARASI</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="TUKANG TAMBAL BAN GARASI" onclick="selectKantor('TUKANG TAMBAL BAN GARASI')">TUKANG TAMBAL BAN GARASI</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="KENEK MONTIR GARASI" onclick="selectKantor('KENEK MONTIR GARASI')">KENEK MONTIR GARASI</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="KANTOR GARASI PLUIT" onclick="selectKantor('KANTOR GARASI PLUIT')">KANTOR GARASI PLUIT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="KANTOR PLUIT" onclick="selectKantor('KANTOR PLUIT')">KANTOR PLUIT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="KANTOR PELABUHAN" onclick="selectKantor('KANTOR PELABUHAN')">KANTOR PELABUHAN</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="KANTOR GARASI SEMUT" onclick="selectKantor('KANTOR GARASI SEMUT')">KANTOR GARASI SEMUT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="GARASI SEMUT" onclick="selectKantor('GARASI SEMUT')">GARASI SEMUT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="GARASI PLUIT" onclick="selectKantor('GARASI PLUIT')">GARASI PLUIT</div>
                                                 <div class="kantor-option cursor-pointer select-none relative py-2.5 pl-4 pr-9 hover:bg-blue-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" data-value="PELABUHAN SUNDA KELAPA" onclick="selectKantor('PELABUHAN SUNDA KELAPA')">PELABUHAN SUNDA KELAPA</div>
                                                 <div id="kantor_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada saran yang cocok</div>
                                             </div>
                                          </div>
                                         <div>
                                             <label for="kilometer" class="block text-sm font-medium text-gray-700 mb-1">Kilometer (Opsional)</label>
                                             <input type="number" step="0.01" name="kilometer" id="kilometer" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Masukkan kilometer...">
                                         </div>
                                         <div class="hidden" id="odometer_group">
                                             <label for="odometer" class="block text-sm font-medium text-gray-700 mb-1">Odometer (Opsional)</label>
                                             <input type="number" name="odometer" id="odometer" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Masukkan odometer...">
                                         </div>
                                         <div>
                                             <label for="jumlah_ambil" class="block text-sm font-medium text-gray-700 mb-1">Jumlah Ambil</label>
                                            <input type="number" name="jumlah" id="jumlah_ambil" required min="1" step="any" class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out" placeholder="Masukkan jumlah barang..." oninput="calculateRupiahUsage()">
                                            <p class="text-xs text-red-500 mt-1 hidden" id="stockError">
                                                <span class="flex items-center">
                                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                    Jumlah melebihi stock yang tersedia!
                                                </span>
                                            </p>
                                        </div>
                                        
                                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-200 mt-2">
                                            <div class="flex justify-between items-center">
                                                <span class="text-sm font-medium text-gray-700">Estimasi Nilai Barang Keluar:</span>
                                                <span class="text-lg font-bold text-green-600" id="estimasi_rupiah_keluar">Rp 0</span>
                                            </div>
                                            <p class="text-xs text-gray-500 mt-1 italic" id="usage-price-note">Nilai dihitung dari harga barang pada baris yang dipilih.</p>
                                        </div>
                                        
                                        <div>
                                            <label for="tanggal_ambil" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Pengambilan</label>
                                            <input type="date" name="tanggal" id="tanggal_ambil" required class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out" value="{{ date('Y-m-d') }}">
                                        </div>

                                        <div>
                                            <label for="keterangan" class="block text-sm font-medium text-gray-700 mb-1">Keterangan / Keperluan</label>
                                            <textarea name="keterangan" id="keterangan" rows="3" required class="block w-full px-4 py-2.5 border border-gray-300 rounded-lg shadow-sm placeholder-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 sm:text-sm transition duration-150 ease-in-out resize-none" placeholder="Contoh: Untuk operasional kantor, kebutuhan project X..."></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-blue-600 text-base font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto sm:text-sm">
                            Simpan
                        </button>
                        <button type="button" onclick="closeUsageModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Riwayat Pengambilan --}}
    <div id="historyModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeHistoryModal()"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-yellow-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                            <h3 class="text-lg leading-6 font-medium text-gray-900 flex justify-between items-center" id="modal-title">
                                <span>Riwayat Pengambilan: <span id="historyItemName"></span></span>
                                <a id="fullHistoryLink" href="#" class="text-indigo-600 hover:text-indigo-800 text-sm font-semibold flex items-center shadow-sm px-2 py-1 bg-indigo-50 rounded border border-indigo-100 transition-colors">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    Halaman Penuh
                                </a>
                            </h3>
                            <div class="mt-4">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Qty</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Penerima</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kendaraan</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Truck</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Buntut</th>
                                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kapal</th>
                                                 <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alat Berat</th>
                                                 <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kantor</th>
                                                 <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">KM</th>
                                                 <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Keterangan</th>
                                                 <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oleh</th>
                                            </tr>
                                        </thead>
                                        <tbody id="historyTableBody" class="bg-white divide-y divide-gray-200">
                                            <tr>
                                                <td colspan="10" class="px-6 py-4 text-center text-sm text-gray-500">Memuat data...</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="button" onclick="closeHistoryModal()" class="w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Masuk Pranota -->
<div id="pranotaModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 transition-opacity duration-300">
    <div class="relative top-20 mx-auto p-8 border w-11/12 max-w-2xl shadow-2xl rounded-2xl bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-800">Konfirmasi Masuk Pranota</h3>
                <button type="button" onclick="closePranotaModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="mt-6">
                <p class="text-sm text-gray-600 leading-relaxed mb-6">Berikut adalah detail barang yang akan dimasukkan ke pranota. Semua barang yang telah Anda pilih akan diproses.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="nomor_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Nomor Pranota <span class="text-red-500">*</span>
                        </label>
                        <div class="flex gap-3">
                            <div class="relative flex-1">
                                <input type="text" id="nomor_pranota" name="nomor_pranota" required readonly
                                       class="w-full px-4 py-3 border border-gray-200 rounded-xl bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700 font-medium"
                                       placeholder="Loading nomor pranota...">
                            </div>
                            <button type="button" onclick="generateNomorPranota()" 
                                    class="px-5 py-3 bg-green-500 hover:bg-green-600 text-white rounded-xl transition-all shadow-sm hover:shadow-md active:scale-95"
                                    title="Generate nomor baru">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <p class="text-[11px] text-gray-500 mt-2 font-medium">Format: PTP-MM-YY-000001 (auto-generate)</p>
                    </div>
                    
                    <div>
                        <label for="lokasi_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Lokasi <span class="text-red-500">*</span>
                        </label>
                        <select id="lokasi_pranota" name="lokasi" required
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700 appearance-none bg-white" style="background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23131313%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E'); background-repeat: no-repeat, repeat; background-position: right .7em top 50%, 0 0; background-size: .65em auto, 100%;">
                            <option value="">-- Pilih Lokasi --</option>
                            <option value="Jakarta">Jakarta</option>
                            <option value="Batam">Batam</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="tanggal_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Tanggal <span class="text-red-500">*</span>
                        </label>
                        <input type="date" id="tanggal_pranota" name="tanggal_pranota" required
                               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700"
                               value="{{ date('Y-m-d') }}">
                    </div>
                    <div>
                        <label for="nomor_accurate" class="block text-sm font-semibold text-gray-700 mb-2">
                            Nomor Accurate
                        </label>
                        <input type="text" id="nomor_accurate" name="nomor_accurate"
                               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700"
                               placeholder="Masukkan nomor accurate...">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="vendor_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Vendor
                        </label>
                        <input type="text" id="vendor_pranota" name="vendor"
                               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700"
                               placeholder="Nama vendor...">
                    </div>
                    <div class="relative" id="pranota_penerima_dropdown_container">
                        <label for="penerima_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Penerima
                        </label>
                        <div class="relative">
                            <input type="text" id="penerima_pranota" name="penerima"
                                   class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700"
                                   placeholder="Nama penerima..." autocomplete="off">
                            <div class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 cursor-pointer" onclick="togglePranotaPenerimaDropdown()">
                                <svg class="h-5 w-5 transition-transform duration-200" id="pranota_penerima_arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                        <div id="pranota_penerima_list" class="absolute z-[60] w-full mt-1 bg-white shadow-2xl max-h-60 rounded-xl py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm hidden border border-gray-100">
                            @foreach($karyawans as $k)
                                <div class="pranota-penerima-option cursor-pointer select-none relative py-3 pl-4 pr-9 hover:bg-indigo-50 text-gray-900 transition-colors duration-150 border-b border-gray-50 last:border-0" 
                                     data-name="{{ $k->nama_lengkap }}"
                                     onclick="selectPranotaPenerima('{{ str_replace("'", "\\'", $k->nama_lengkap) }}')">
                                    <span class="block truncate font-medium">{{ $k->nama_lengkap }}</span>
                                </div>
                            @endforeach
                            <div id="pranota_penerima_no_results" class="hidden px-4 py-3 text-sm text-gray-500 text-center italic">Tidak ada nama yang cocok</div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="bank_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Nama Bank
                        </label>
                        <select id="bank_pranota" name="bank"
                                class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700 bg-white">
                            <option value="">-- Pilih Bank --</option>
                            @foreach($banks as $b)
                                <option value="{{ $b }}">{{ $b }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="rekening_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                            Rekening
                        </label>
                        <input type="text" id="rekening_pranota" name="rekening"
                               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all text-gray-700"
                               placeholder="Nomor rekening...">
                    </div>
                </div>
                
                <div class="overflow-x-auto rounded-xl border border-gray-200 mb-6 font-mono text-xs">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold text-gray-500 uppercase tracking-wider">No</th>
                                <th class="px-4 py-3 text-left font-bold text-gray-500 uppercase tracking-wider">Nama Barang</th>
                                <th class="px-4 py-3 text-left font-bold text-gray-500 uppercase tracking-wider text-center">Jumlah</th>
                                <th class="px-4 py-3 text-left font-bold text-gray-500 uppercase tracking-wider text-right">Biaya</th>
                            </tr>
                        </thead>
                        <tbody id="pranota-items" class="bg-white divide-y divide-gray-100">
                            <!-- Items will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
                
                <div class="flex flex-col gap-2 mb-6 border-t border-gray-100 pt-4">
                    <div class="flex justify-between text-sm font-medium text-gray-600">
                        <span>Total item yang dipilih:</span>
                        <span id="total-count-display" class="font-bold text-gray-900">0</span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-gray-900">
                        <span>Total Biaya:</span>
                        <span id="total-biaya-display" class="text-indigo-600">Rp 0</span>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="adjustment" class="block text-sm font-semibold text-gray-700 mb-2">
                        Adjustment (Opsional)
                    </label>
                    <input type="number" id="adjustment" name="adjustment"
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                           placeholder="Masukkan nilai adjustment (bisa negatif)...">
                    <p class="text-[11px] text-gray-500 mt-2 font-medium italic">Nilai ini akan ditambahkan ke total biaya. Gunakan nilai negatif for pengurangan.</p>
                </div>

                <div class="mb-2">
                    <label for="keterangan_pranota" class="block text-sm font-semibold text-gray-700 mb-2">
                        Keterangan
                    </label>
                    <textarea id="keterangan_pranota" name="keterangan_pranota" rows="3"
                               class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all"
                               placeholder="Masukkan keterangan for pranota..."></textarea>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex justify-end gap-3 pt-6 border-t border-gray-100 mt-8">
                <button type="button" onclick="closePranotaModal()"
                        class="px-6 py-3 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold rounded-xl transition-all active:scale-95">
                    Batal
                </button>
                <button type="button" id="btnConfirmPranota"
                        class="px-8 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition-all shadow-md hover:shadow-lg active:scale-95 flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Konfirmasi Masuk Pranota
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var stockDetailsData = @json($stockDetails ?? []);
    let selectedStockPrice = 0;

    function calculateRupiahUsage() {
        const estimasiEl = document.getElementById('estimasi_rupiah_keluar');
        let namaBarang = '';
        
        // Cek mode apa yang sedang aktif (General/Dynamic vs Fixed)
        if (!document.getElementById('modalDynamicItemContainer').classList.contains('hidden')) {
            const select = document.getElementById('general_nama_barang_select');
            const selectedOption = select.options[select.selectedIndex];
            if (!selectedOption || !selectedOption.value) {
                estimasiEl.textContent = 'Rp 0';
                return;
            }
            namaBarang = selectedOption.text.split(' (Sisa:')[0].trim();
        } else {
            namaBarang = document.getElementById('modalItemName').textContent.trim();
        }

        const inputVal = parseFloat(document.getElementById('jumlah_ambil').value) || 0;
        
        if (inputVal <= 0) {
            estimasiEl.textContent = 'Rp 0';
            return;
        }

        const formatter = new Intl.NumberFormat('id-ID', {
            style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0
        });

        if (document.getElementById('usage_mode').value === 'specific') {
            estimasiEl.textContent = formatter.format(inputVal * selectedStockPrice);
            return;
        }

        if (!stockDetailsData[namaBarang]) {
            estimasiEl.textContent = 'Rp 0';
            return;
        }

        let remainingToTake = inputVal;
        let totalRupiah = 0;
        const availableStockHistory = stockDetailsData[namaBarang];

        for (let i = 0; i < availableStockHistory.length; i++) {
            const stock = availableStockHistory[i];
            const stockAvailable = parseFloat(stock.jumlah);
            const price = parseFloat(stock.harga_satuan);

            if (remainingToTake <= stockAvailable) {
                totalRupiah += remainingToTake * price;
                remainingToTake = 0;
                break;
            } else {
                totalRupiah += stockAvailable * price;
                remainingToTake -= stockAvailable;
            }
        }

        // Format to Rupiah
        estimasiEl.textContent = formatter.format(totalRupiah);
    }

    function updateGeneralUsageData() {
        const select = document.getElementById('general_nama_barang_select');
        const selectedOption = select.options[select.selectedIndex];
        
        if (selectedOption && selectedOption.value) {
            const id = selectedOption.value;
            const stock = selectedOption.getAttribute('data-stock');
            const unit = selectedOption.getAttribute('data-unit');
            
            document.getElementById('modalCurrentStock').textContent = stock;
            document.getElementById('modalUnit').textContent = unit;
            
            document.getElementById('usageForm').action = "{{ url('stock-amprahan') }}/" + id + "/usage";
            
            const input = document.getElementById('jumlah_ambil');
            input.max = stock;
            calculateRupiahUsage();
        } else {
            document.getElementById('usageForm').action = '';
            document.getElementById('modalCurrentStock').textContent = '0';
            document.getElementById('modalUnit').textContent = '';
            
            const input = document.getElementById('jumlah_ambil');
            input.max = 0;
            calculateRupiahUsage();
        }
    }

    function openGeneralUsageModal() {
        document.getElementById('usage_mode').value = 'fifo';
        document.getElementById('usage-price-note').textContent = 'Nilai dihitung berdasarkan metode FIFO dari riwayat pembelian barang.';
        document.getElementById('usageModal').classList.remove('hidden');
        document.getElementById('modalFixedItemContainer').classList.add('hidden');
        document.getElementById('modalDynamicItemContainer').classList.remove('hidden');
        
        document.getElementById('usageForm').reset();
        document.getElementById('usageForm').action = '';
        document.getElementById('errorMessage').classList.add('hidden');
        document.getElementById('stockError').classList.add('hidden');
        
        document.getElementById('penerima_search_input').value = '';
        document.getElementById('penerima_id_hidden').value = '';
        document.getElementById('kendaraan_search_input').value = '';
        document.getElementById('kendaraan_id_hidden').value = '';
        document.getElementById('truck_search_input').value = '';
        document.getElementById('truck_id_hidden').value = '';
        document.getElementById('buntut_search_input').value = '';
        document.getElementById('buntut_id_hidden').value = '';
        document.getElementById('kapal_search_input').value = '';
        document.getElementById('kapal_id_hidden').value = '';
        document.getElementById('alat_berat_search_input').value = '';
        document.getElementById('alat_berat_id_hidden').value = '';
        document.getElementById('kantor').value = '';
        
        const generalSelect = document.getElementById('general_nama_barang_select');
        if (generalSelect) {
            generalSelect.selectedIndex = 0;
            const searchInput = generalSelect.parentElement.querySelector('input[type="text"]');
            if (searchInput) {
                searchInput.value = '';
            }
        }
        
        updateGeneralUsageData();
    }

    function openUsageModal(id, name, stock, unit) {
        document.getElementById('usage_mode').value = 'specific';
        document.getElementById('usage-price-note').textContent = 'Nilai dihitung dari harga barang pada baris yang dipilih.';
        selectedStockPrice = parseFloat(document.querySelector('.item-checkbox[value="' + id + '"]')?.dataset.harga) || 0;
        document.getElementById('usageModal').classList.remove('hidden');
        document.getElementById('modalFixedItemContainer').classList.remove('hidden');
        document.getElementById('modalDynamicItemContainer').classList.add('hidden');
        
        document.getElementById('modalItemName').textContent = name;
        document.getElementById('modalCurrentStock').textContent = stock;
        document.getElementById('modalUnit').textContent = unit;
        
        // Set form action
        document.getElementById('usageForm').action = `/stock-amprahan/${id}/usage`;
        
        // Max validation
        const input = document.getElementById('jumlah_ambil');
        input.max = stock;
        input.value = '';
        calculateRupiahUsage();
        
        input.addEventListener('input', function() {
            const val = parseFloat(this.value);
            const max = parseFloat(stock);
            if(val > max) {
                document.getElementById('stockError').classList.remove('hidden');
                this.classList.add('border-red-500');
            } else {
                document.getElementById('stockError').classList.add('hidden');
                this.classList.remove('border-red-500');
            }
        });
    }

    function closeUsageModal() {
        document.getElementById('usageModal').classList.add('hidden');
    }

    function openHistoryModal(id, name) {
        document.getElementById('historyModal').classList.remove('hidden');
        document.getElementById('historyItemName').textContent = name;
        document.getElementById('historyTableBody').innerHTML = '<tr><td colspan="11" class="px-6 py-4 text-center text-sm text-gray-500">Memuat data...</td></tr>';
        
        // Update full history link
        const fullHistoryLink = document.getElementById('fullHistoryLink');
        fullHistoryLink.href = `/stock-amprahan/${id}/history`;

        fetch(`/stock-amprahan/${id}/history`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
            .then(response => response.json())
            .then(data => {
                const tbody = document.getElementById('historyTableBody');
                tbody.innerHTML = '';
                
                if (data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="10" class="px-6 py-4 text-center text-sm text-gray-500">Belum ada riwayat aktivitas</td></tr>';
                    return;
                }

                data.forEach(item => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 border-l-4 ${item.type === 'Masuk' ? 'border-green-500' : 'border-orange-500'}">${item.tanggal}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold ${item.type === 'Masuk' ? 'bg-green-100 text-green-800' : 'bg-orange-100 text-orange-800'}">
                                ${item.type}
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold ${item.type === 'Masuk' ? 'text-green-600' : 'text-orange-600'}">${item.type === 'Masuk' ? '+' : '-'}${item.jumlah}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.penerima}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.kendaraan || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.truck || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.buntut || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.kapal || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.alat_berat || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.kantor || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.kilometer || '-'}</td>
                        <td class="px-6 py-4 text-sm text-gray-900">${item.keterangan || '-'}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${item.created_by}</td>
                    `;
                    tbody.appendChild(tr);
                });
            })
            .catch(error => {
                console.error('Error:', error);
                document.getElementById('historyTableBody').innerHTML = '<tr><td colspan="10" class="px-6 py-4 text-center text-sm text-red-500">Gagal memuat data</td></tr>';
            });
    }

    function closeHistoryModal() {
        document.getElementById('historyModal').classList.add('hidden');
    }

    // SEARCHABLE DROPDOWN LOGIC
    const penerimaInput = document.getElementById('penerima_search_input');
    const penerimaList = document.getElementById('penerima_options_list');
    const penerimaHidden = document.getElementById('penerima_id_hidden');
    const dropdownArrow = document.getElementById('dropdown_arrow');
    const options = document.querySelectorAll('.penerima-option');
    const noResults = document.getElementById('no_results');

    function togglePenerimaDropdown() {
        const isHidden = penerimaList.classList.contains('hidden');
        if (isHidden) {
            openDropdown();
        } else {
            closeDropdown();
        }
    }

    function openDropdown() {
        penerimaList.classList.remove('hidden');
        dropdownArrow.style.transform = 'rotate(180deg)';
        penerimaInput.focus();
    }

    function closeDropdown() {
        penerimaList.classList.add('hidden');
        dropdownArrow.style.transform = 'rotate(0deg)';
        // Reset filter if closed without selection (optional, but good UX)
        // filterOptions(''); 
    }

    function selectPenerima(id, name) {
        penerimaHidden.value = id;
        penerimaInput.value = name;
        closeDropdown();
    }

    penerimaInput.addEventListener('focus', function() {
        openDropdown();
    });

    penerimaInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterOptions(value);
        openDropdown(); // Ensure it's open when typing
    });

    function filterOptions(value) {
        let hasVisible = false;
        options.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            noResults.classList.remove('hidden');
        } else {
            noResults.classList.add('hidden');
        }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const dropdown = document.getElementById('penerima_dropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            closeDropdown();
            // If input is empty, clear hidden value too
            if (penerimaInput.value === '') {
                penerimaHidden.value = '';
            } 
            // Optional: reset input to match selected value if partial text entered?
            // For now, let's just leave it. If user types "Andi" but doesn't select, value remains "Andi" visually but hidden ID might be wrong/empty.
            // Better approach: check if current input matches the hidden ID's name.
        }
    });

    // Reset dropdown when modal opens
    const originalOpenUsageModal = openUsageModal;
    openUsageModal = function(id, name, stock, unit) {
        originalOpenUsageModal(id, name, stock, unit);
        // Reset dropdown state
        penerimaHidden.value = '';
        penerimaInput.value = '';
        filterOptions('');
        closeDropdown();

        // Reset kendaraan dropdown state
        kendaraanHidden.value = '';
        kendaraanInput.value = '';
        filterKendaraanOptions('');
        closeKendaraanDropdown();

        // Reset truck dropdown state
        document.getElementById('truck_id_hidden').value = '';
        document.getElementById('truck_search_input').value = '';
        filterTruckOptions('');
        closeTruckDropdown();

        // Reset buntut dropdown state
        buntutHidden.value = '';
        buntutInput.value = '';
        filterBuntutOptions('');
        closeBuntutDropdown();

        // Reset kapal dropdown state
        kapalHidden.value = '';
        kapalInput.value = '';
        filterKapalOptions('');
        closeKapalDropdown();

        // Reset alat berat dropdown state
        alatBeratHidden.value = '';
        alatBeratInput.value = '';
        filterAlatBeratOptions('');
        closeAlatBeratDropdown();

        // Reset lain-lain
        document.getElementById('lain_lain').value = '';
        filterLainLainOptions('');
        closeLainLainDropdown();

        // Odometer visibility reset
        document.getElementById('odometer').value = '';
        checkIndexOdometerVisibility();
    };

    // SEARCHABLE DROPDOWN KENDARAAN LOGIC
    const kendaraanInput = document.getElementById('kendaraan_search_input');
    const kendaraanList = document.getElementById('kendaraan_options_list');
    const kendaraanHidden = document.getElementById('kendaraan_id_hidden');
    const kendaraanDropdownArrow = document.getElementById('kendaraan_dropdown_arrow');
    const kendaraanOptions = document.querySelectorAll('.kendaraan-option');
    const kendaraanNoResults = document.getElementById('kendaraan_no_results');

    function toggleKendaraanDropdown() {
        const isHidden = kendaraanList.classList.contains('hidden');
        if (isHidden) {
            openKendaraanDropdown();
        } else {
            closeKendaraanDropdown();
        }
    }

    function openKendaraanDropdown() {
        kendaraanList.classList.remove('hidden');
        kendaraanDropdownArrow.style.transform = 'rotate(180deg)';
        kendaraanInput.focus();
    }

    function closeKendaraanDropdown() {
        kendaraanList.classList.add('hidden');
        kendaraanDropdownArrow.style.transform = 'rotate(0deg)';
    }

    // SEARCHABLE DROPDOWN KENDARAAN LOGIC

    function closeKendaraanDropdown() {
        kendaraanList.classList.add('hidden');
        kendaraanDropdownArrow.style.transform = 'rotate(0deg)';
    }

    function selectKendaraan(id, name) {
        kendaraanHidden.value = id;
        kendaraanInput.value = name;
        // Clear alat berat selection
        const alatBeratInput = document.getElementById('alat_berat_search_input');
        const alatBeratHidden = document.getElementById('alat_berat_id_hidden');
        alatBeratHidden.value = '';
        alatBeratInput.value = '';
        closeKendaraanDropdown();
        checkIndexOdometerVisibility();
    }

    kendaraanInput.addEventListener('focus', function() {
        openKendaraanDropdown();
    });

    kendaraanInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterKendaraanOptions(value);
        openKendaraanDropdown();
    });

    // Add click event for dropdown arrow
    document.getElementById('kendaraan_dropdown_arrow').addEventListener('click', function() {
        toggleKendaraanDropdown();
    });

    function filterKendaraanOptions(value) {
        let hasVisible = false;
        kendaraanOptions.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            kendaraanNoResults.classList.remove('hidden');
        } else {
            kendaraanNoResults.classList.add('hidden');
        }
    }

    // Update the existing click outside listener to handle both dropdowns
    document.addEventListener('click', function(e) {
        // Penerima Dropdown
        const dropdown = document.getElementById('penerima_dropdown');
        if (dropdown && !dropdown.contains(e.target)) {
            closeDropdown();
            if (penerimaInput.value === '') {
                penerimaHidden.value = '';
            }
        }

        // Kendaraan Dropdown
        const kendaraanDropdown = document.getElementById('kendaraan_dropdown');
        if (kendaraanDropdown && !kendaraanDropdown.contains(e.target)) {
            closeKendaraanDropdown();
            if (kendaraanInput.value === '') {
                kendaraanHidden.value = '';
            }
        }

        // Truck Dropdown
        const truckDropdown = document.getElementById('truck_dropdown');
        if (truckDropdown && !truckDropdown.contains(e.target)) {
            closeTruckDropdown();
            if (document.getElementById('truck_search_input').value === '') {
                document.getElementById('truck_id_hidden').value = '';
            }
        }

        // Buntut Dropdown
        const buntutDropdown = document.getElementById('buntut_dropdown');
        if (buntutDropdown && !buntutDropdown.contains(e.target)) {
            closeBuntutDropdown();
            if (buntutInput.value === '') {
                buntutHidden.value = '';
            }
        }

        // Kapal Dropdown
        const kapalDropdown = document.getElementById('kapal_dropdown');
        if (kapalDropdown && !kapalDropdown.contains(e.target)) {
            closeKapalDropdown();
            if (kapalInput.value === '') {
                kapalHidden.value = '';
            }
        }

        // Alat Berat Dropdown
        const alatBeratDropdown = document.getElementById('alat_berat_dropdown');
        if (alatBeratDropdown && !alatBeratDropdown.contains(e.target)) {
            closeAlatBeratDropdown();
            if (alatBeratInput.value === '') {
                alatBeratHidden.value = '';
            }
        }
    });

    // SEARCHABLE DROPDOWN TRUCK LOGIC
    const truckInput = document.getElementById('truck_search_input');
    const truckList = document.getElementById('truck_options_list');
    const truckHidden = document.getElementById('truck_id_hidden');
    const truckDropdownArrow = document.getElementById('truck_dropdown_arrow');
    const truckOptions = document.querySelectorAll('.truck-option');
    const truckNoResults = document.getElementById('truck_no_results');

    function toggleTruckDropdown() {
        const isHidden = truckList.classList.contains('hidden');
        if (isHidden) {
            openTruckDropdown();
        } else {
            closeTruckDropdown();
        }
    }

    function openTruckDropdown() {
        truckList.classList.remove('hidden');
        truckDropdownArrow.style.transform = 'rotate(180deg)';
        truckInput.focus();
    }

    function closeTruckDropdown() {
        truckList.classList.add('hidden');
        truckDropdownArrow.style.transform = 'rotate(0deg)';
    }

    function selectTruck(id, name) {
        truckHidden.value = id;
        truckInput.value = name;
        closeTruckDropdown();
        checkIndexOdometerVisibility();
    }

    truckInput.addEventListener('focus', function() {
        openTruckDropdown();
    });

    truckInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterTruckOptions(value);
        openTruckDropdown();
    });

    document.getElementById('truck_dropdown_arrow').addEventListener('click', function() {
        toggleTruckDropdown();
    });

    function filterTruckOptions(value) {
        let hasVisible = false;
        truckOptions.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            truckNoResults.classList.remove('hidden');
        } else {
            truckNoResults.classList.add('hidden');
        }
    }

    // SEARCHABLE DROPDOWN BUNTUT LOGIC
    const buntutInput = document.getElementById('buntut_search_input');
    const buntutList = document.getElementById('buntut_options_list');
    const buntutHidden = document.getElementById('buntut_id_hidden');
    const buntutDropdownArrow = document.getElementById('buntut_dropdown_arrow');
    const buntutOptions = document.querySelectorAll('.buntut-option');
    const buntutNoResults = document.getElementById('buntut_no_results');

    function toggleBuntutDropdown() {
        const isHidden = buntutList.classList.contains('hidden');
        if (isHidden) {
            openBuntutDropdown();
        } else {
            closeBuntutDropdown();
        }
    }

    function openBuntutDropdown() {
        buntutList.classList.remove('hidden');
        buntutDropdownArrow.style.transform = 'rotate(180deg)';
        buntutInput.focus();
    }

    function closeBuntutDropdown() {
        buntutList.classList.add('hidden');
        buntutDropdownArrow.style.transform = 'rotate(0deg)';
    }

    function selectBuntut(id, name) {
        buntutHidden.value = id;
        buntutInput.value = name;
        closeBuntutDropdown();
    }

    buntutInput.addEventListener('focus', function() {
        openBuntutDropdown();
    });

    buntutInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterBuntutOptions(value);
        openBuntutDropdown();
    });

    // Add click event for dropdown arrow
    document.getElementById('buntut_dropdown_arrow').addEventListener('click', function() {
        toggleBuntutDropdown();
    });

    function filterBuntutOptions(value) {
        let hasVisible = false;
        buntutOptions.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            buntutNoResults.classList.remove('hidden');
        } else {
            buntutNoResults.classList.add('hidden');
        }
    }

    // SEARCHABLE DROPDOWN KAPAL LOGIC
    const kapalInput = document.getElementById('kapal_search_input');
    const kapalList = document.getElementById('kapal_options_list');
    const kapalHidden = document.getElementById('kapal_id_hidden');
    const kapalDropdownArrow = document.getElementById('kapal_dropdown_arrow');
    const kapalOptions = document.querySelectorAll('.kapal-option');
    const kapalNoResults = document.getElementById('kapal_no_results');

    function toggleKapalDropdown() {
        const isHidden = kapalList.classList.contains('hidden');
        if (isHidden) {
            openKapalDropdown();
        } else {
            closeKapalDropdown();
        }
    }

    function openKapalDropdown() {
        kapalList.classList.remove('hidden');
        kapalDropdownArrow.style.transform = 'rotate(180deg)';
        kapalInput.focus();
    }

    function closeKapalDropdown() {
        kapalList.classList.add('hidden');
        kapalDropdownArrow.style.transform = 'rotate(0deg)';
    }

    function selectKapal(id, name) {
        kapalHidden.value = id;
        kapalInput.value = name;
        closeKapalDropdown();
    }

    kapalInput.addEventListener('focus', function() {
        openKapalDropdown();
    });

    kapalInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterKapalOptions(value);
        openKapalDropdown();
    });

    // Add click event for dropdown arrow
    document.getElementById('kapal_dropdown_arrow').addEventListener('click', function() {
        toggleKapalDropdown();
    });

    function filterKapalOptions(value) {
        let hasVisible = false;
        kapalOptions.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            kapalNoResults.classList.remove('hidden');
        } else {
            kapalNoResults.classList.add('hidden');
        }
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', function(event) {
        if (!kapalInput.contains(event.target) && !kapalList.contains(event.target)) {
            closeKapalDropdown();
        }
        if (!alatBeratInput.contains(event.target) && !alatBeratList.contains(event.target)) {
            closeAlatBeratDropdown();
        }
    });

    // SEARCHABLE DROPDOWN ALAT BERAT LOGIC
    const alatBeratInput = document.getElementById('alat_berat_search_input');
    const alatBeratList = document.getElementById('alat_berat_options_list');
    const alatBeratHidden = document.getElementById('alat_berat_id_hidden');
    const alatBeratDropdownArrow = document.getElementById('alat_berat_dropdown_arrow');
    const alatBeratOptions = document.querySelectorAll('.alat-berat-option');
    const alatBeratNoResults = document.getElementById('alat_berat_no_results');

    function toggleAlatBeratDropdown() {
        const isHidden = alatBeratList.classList.contains('hidden');
        if (isHidden) {
            openAlatBeratDropdown();
        } else {
            closeAlatBeratDropdown();
        }
    }

    function openAlatBeratDropdown() {
        alatBeratList.classList.remove('hidden');
        alatBeratDropdownArrow.style.transform = 'rotate(180deg)';
        alatBeratInput.focus();
    }

    function closeAlatBeratDropdown() {
        alatBeratList.classList.add('hidden');
        alatBeratDropdownArrow.style.transform = 'rotate(0deg)';
    }

    function selectAlatBerat(id, name) {
        alatBeratHidden.value = id;
        alatBeratInput.value = name;
        // Clear kendaraan selection
        kendaraanHidden.value = '';
        kendaraanInput.value = '';
        closeAlatBeratDropdown();
        checkIndexOdometerVisibility();
    }

    alatBeratInput.addEventListener('focus', function() {
        openAlatBeratDropdown();
    });

    alatBeratInput.addEventListener('input', function() {
        const value = this.value.toLowerCase();
        filterAlatBeratOptions(value);
        openAlatBeratDropdown();
    });

    // Add click event for dropdown arrow
    document.getElementById('alat_berat_dropdown_arrow').addEventListener('click', function() {
        toggleAlatBeratDropdown();
    });

    function filterAlatBeratOptions(value) {
        let hasVisible = false;
        alatBeratOptions.forEach(option => {
            const name = option.getAttribute('data-name').toLowerCase();
            if (name.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            alatBeratNoResults.classList.remove('hidden');
        } else {
            alatBeratNoResults.classList.add('hidden');
        }
    }

    // SEARCHABLE DROPDOWN KANTOR LOGIC
    const kantorInput = document.getElementById('kantor');
    const kantorList = document.getElementById('kantor_options_list');
    const kantorDropdownArrow = document.getElementById('kantor_dropdown_arrow');
    const kantorOptions = document.querySelectorAll('.kantor-option');
    const kantorNoResults = document.getElementById('kantor_no_results');

    function toggleKantorDropdown() {
        const isHidden = kantorList.classList.contains('hidden');
        if (isHidden) {
            openKantorDropdown();
        } else {
            closeKantorDropdown();
        }
    }

    function openKantorDropdown() {
        kantorList.classList.remove('hidden');
        kantorDropdownArrow.style.transform = 'rotate(180deg)';
        kantorInput.focus();
    }

    function closeKantorDropdown() {
        if (kantorList) {
            kantorList.classList.add('hidden');
        }
        if (kantorDropdownArrow) {
            kantorDropdownArrow.style.transform = 'rotate(0deg)';
        }
    }

    window.selectKantor = function(val) {
        kantorInput.value = val;
        closeKantorDropdown();
    };

    window.toggleKantorDropdown = toggleKantorDropdown;

    if (kantorInput) {
        kantorInput.addEventListener('focus', function() {
            openKantorDropdown();
        });

        kantorInput.addEventListener('input', function() {
            const value = this.value.toLowerCase();
            filterKantorOptions(value);
            openKantorDropdown();
        });
    }

    function filterKantorOptions(value) {
        let hasVisible = false;
        kantorOptions.forEach(option => {
            const text = option.textContent.toLowerCase();
            if (text.includes(value)) {
                option.classList.remove('hidden');
                hasVisible = true;
            } else {
                option.classList.add('hidden');
            }
        });

        if (!hasVisible) {
            kantorNoResults.classList.remove('hidden');
        } else {
            kantorNoResults.classList.add('hidden');
        }
    }

    // Handle form submission with AJAX
    document.getElementById('usageForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const errorDiv = document.getElementById('errorMessage');
        
        // Hide previous error
        errorDiv.classList.add('hidden');
        errorDiv.textContent = '';
        
        // Disable submit button
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';
        
        fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (response.redirected) {
                // Success redirect
                window.location.href = response.url;
                return;
            }
            return response.json();
        })
        .then(data => {
            if (data && data.errors) {
                // Validation errors
                let errorMessages = [];
                for (let field in data.errors) {
                    errorMessages.push(data.errors[field].join(', '));
                }
                errorDiv.textContent = 'Pengambilan barang gagal: ' + errorMessages.join('; ');
                errorDiv.classList.remove('hidden');
            } else if (data && data.message) {
                errorDiv.textContent = data.message;
                errorDiv.classList.remove('hidden');
            }
        })
        .catch(error => {
            errorDiv.textContent = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
            errorDiv.classList.remove('hidden');
        })
        .finally(() => {
            // Re-enable submit button
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
    });

    // Bulk Selection Logic with localStorage Persistence
    const selectAll = document.getElementById('selectAll');
    const itemCheckboxes = document.querySelectorAll('.item-checkbox');
    const bulkActions = document.getElementById('bulkActions');
    const selectedCountLabel = document.getElementById('selected-count');
    const btnBulkPranota = document.getElementById('btnBulkPranota');
    const btnCancelSelection = document.getElementById('btnCancelSelection');

    const STORAGE_KEY = 'selected_stock_items';

    function getSelectedItems() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
        } catch (e) {
            return {};
        }
    }

    function setSelectedItems(items) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    }

    function getItemData(cb) {
        return {
            id: cb.value,
            nama_barang: cb.dataset.nama,
            kode: cb.dataset.kode,
            harga: cb.dataset.harga,
            adjustment: cb.dataset.adjustment,
            jumlah: cb.dataset.jumlah,
            satuan: cb.dataset.satuan,
            tanggal: cb.dataset.tanggal,
            type: cb.dataset.type,
            reference: cb.dataset.reference,
            keterangan: cb.dataset.keterangan
        };
    }

    function updateBulkActionsUI() {
        const selectedItems = getSelectedItems();
        const count = Object.keys(selectedItems).length;

        if (selectedCountLabel) {
            selectedCountLabel.textContent = count;
        }

        if (bulkActions) {
            if (count > 0) {
                bulkActions.classList.remove('hidden');
            } else {
                bulkActions.classList.add('hidden');
            }
        }

        // Update current page checkboxes
        itemCheckboxes.forEach(cb => {
            cb.checked = !!selectedItems[cb.value];
        });

        if (selectAll) {
            const allOnPageChecked = Array.from(itemCheckboxes).every(cb => cb.checked);
            selectAll.checked = allOnPageChecked && itemCheckboxes.length > 0;
            selectAll.indeterminate = !allOnPageChecked && count > 0;
        }
    }

    // Initialize UI on page load
    updateBulkActionsUI();

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            const selectedItems = getSelectedItems();
            itemCheckboxes.forEach(cb => {
                if (selectAll.checked) {
                    selectedItems[cb.value] = getItemData(cb);
                } else {
                    delete selectedItems[cb.value];
                }
            });
            setSelectedItems(selectedItems);
            updateBulkActionsUI();
        });
    }

    itemCheckboxes.forEach(cb => {
        cb.addEventListener('change', function() {
            const selectedItems = getSelectedItems();
            if (this.checked) {
                selectedItems[this.value] = getItemData(this);
            } else {
                delete selectedItems[this.value];
            }
            setSelectedItems(selectedItems);
            updateBulkActionsUI();
        });
    });

    if (btnCancelSelection) {
        btnCancelSelection.addEventListener('click', function() {
            if (confirm('Apakah Anda yakin ingin membatalkan semua pilihan?')) {
                localStorage.removeItem(STORAGE_KEY);
                updateBulkActionsUI();
            }
        });
    }

    if (btnBulkPranota) {
        btnBulkPranota.addEventListener('click', function() {
            const selectedItems = getSelectedItems();
            if (Object.keys(selectedItems).length === 0) return;
            openPranotaModal();
        });
    }

    // Pranota Penerima Dropdown Logic
    const pranotaPenerimaContainer = document.getElementById('pranota_penerima_dropdown_container');
    const pranotaPenerimaInput = document.getElementById('penerima_pranota');
    const pranotaPenerimaList = document.getElementById('pranota_penerima_list');
    const pranotaPenerimaArrow = document.getElementById('pranota_penerima_arrow');
    const pranotaPenerimaOptions = document.querySelectorAll('.pranota-penerima-option');
    const pranotaPenerimaNoResults = document.getElementById('pranota_penerima_no_results');

    function togglePranotaPenerimaDropdown() {
        pranotaPenerimaList.classList.toggle('hidden');
        pranotaPenerimaArrow.classList.toggle('rotate-180');
    }

    if (pranotaPenerimaInput) {
        pranotaPenerimaInput.addEventListener('focus', function() {
            pranotaPenerimaList.classList.remove('hidden');
            pranotaPenerimaArrow.classList.add('rotate-180');
        });

        pranotaPenerimaInput.addEventListener('input', function() {
            const value = this.value.toLowerCase();
            let hasVisible = false;
            
            pranotaPenerimaOptions.forEach(option => {
                const name = option.getAttribute('data-name').toLowerCase();
                if (name.includes(value)) {
                    option.classList.remove('hidden');
                    hasVisible = true;
                } else {
                    option.classList.add('hidden');
                }
            });

            if (!hasVisible) {
                pranotaPenerimaNoResults.classList.remove('hidden');
            } else {
                pranotaPenerimaNoResults.classList.add('hidden');
            }
        });
    }

    window.selectPranotaPenerima = function(name) {
        pranotaPenerimaInput.value = name;
        pranotaPenerimaList.classList.add('hidden');
        pranotaPenerimaArrow.classList.remove('rotate-180');
    };

    window.togglePranotaPenerimaDropdown = togglePranotaPenerimaDropdown;

    // Modal Functions
    const getPranotaModal = () => document.getElementById('pranotaModal');

    function openPranotaModal() {
        const tbody = document.getElementById('pranota-items');
        tbody.innerHTML = '';
        
        const selectedItems = getSelectedItems();
        let totalBiaya = 0;
        let count = 0;

        Object.values(selectedItems).forEach(item => {
            count++;
            const nama = item.nama_barang || '-';
            const kode = item.kode || '-';
            const harga = parseFloat(item.harga || 0);
            const adjustment = parseFloat(item.adjustment || 0);
            const jumlah = parseFloat(item.jumlah || 0);
            const biaya = Math.round((harga * jumlah) + adjustment);
            totalBiaya += biaya;

            const row = document.createElement('tr');
            row.innerHTML = `
                <td class="px-4 py-3 whitespace-nowrap text-gray-500">${count}</td>
                <td class="px-4 py-3 whitespace-nowrap">
                    <div class="font-bold text-gray-900">${nama}</div>
                    <div class="text-[10px] text-gray-400">Bukti: ${kode}</div>
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-center font-bold text-gray-800">${jumlah.toLocaleString('id-ID')}</td>
                <td class="px-4 py-3 whitespace-nowrap text-right font-bold text-indigo-600">Rp ${biaya.toLocaleString('id-ID')}</td>
            `;
            tbody.appendChild(row);
        });

        document.getElementById('total-count-display').textContent = count;
        const totalDisplay = document.getElementById('total-biaya-display');
        totalDisplay.dataset.original = totalBiaya;
        updateTotalBiayaDisplay();

        const modal = getPranotaModal();
        if (modal) {
            modal.classList.remove('hidden');
        }
        generateNomorPranota();
    }

    function closePranotaModal() {
        const modal = getPranotaModal();
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function updateTotalBiayaDisplay() {
        const display = document.getElementById('total-biaya-display');
        const original = parseFloat(display.dataset.original || 0);
        const adj = parseFloat(document.getElementById('adjustment').value || 0);
        const total = original + adj;
        display.textContent = `Rp ${Math.round(total).toLocaleString('id-ID')}`;
    }

    const adjInput = document.getElementById('adjustment');
    if (adjInput) {
        adjInput.addEventListener('input', updateTotalBiayaDisplay);
    }

    function generateNomorPranota() {
        const input = document.getElementById('nomor_pranota');
        input.value = 'Generating...';
        
        fetch("{{ route('stock-amprahan.generate-nomor-pranota', [], false) }}", {
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    input.value = data.nomor_pranota;
                } else {
                    alert(data.message || 'Gagal generate nomor');
                    input.value = '';
                }
            })
            .catch(err => {
                console.error(err);
                input.value = 'Error';
            });
    }

    const btnConfirm = document.getElementById('btnConfirmPranota');
    if (btnConfirm) {
        btnConfirm.addEventListener('click', function() {
            const nomor = document.getElementById('nomor_pranota').value;
            const lokasi = document.getElementById('lokasi_pranota').value;
            const tanggal = document.getElementById('tanggal_pranota').value;
            const accurate = document.getElementById('nomor_accurate').value;
            const adj = document.getElementById('adjustment').value;
            const ket = document.getElementById('keterangan_pranota').value;
            
            if (!nomor || nomor === 'Generating...' || nomor === 'Error') {
                alert('Nomor pranota belum tersedia');
                return;
            }

            if (!lokasi) {
                alert('Silakan pilih lokasi terlebih dahulu!');
                return;
            }

            const items = Object.values(getSelectedItems());

            const btn = this;
            btn.disabled = true;
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Menyimpan...';

            const vendor = document.getElementById('vendor_pranota').value;
            const bank = document.getElementById('bank_pranota').value;
            const rekening = document.getElementById('rekening_pranota').value;
            const penerima = document.getElementById('penerima_pranota').value;

            fetch("{{ route('stock-amprahan.masuk-pranota', [], false) }}", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    nomor_pranota: nomor,
                    lokasi: lokasi,
                    tanggal_pranota: tanggal,
                    nomor_accurate: accurate,
                    vendor: vendor,
                    bank: bank,
                    rekening: rekening,
                    penerima: penerima,
                    adjustment: adj,
                    keterangan: ket,
                    items: items
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    localStorage.removeItem(STORAGE_KEY);
                    window.location.reload();
                } else {
                    alert(data.message || 'Terjadi kesalahan');
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
            })
            .catch(err => {
                console.error(err);
                alert('Terjadi kesalahan saat menghubungi server');
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    }

    window.onclick = function(event) {
        const modal = getPranotaModal();
        if (event.target == modal) {
            closePranotaModal();
        }

        // Close pranota penerima dropdown when clicking outside
        if (pranotaPenerimaContainer && !pranotaPenerimaContainer.contains(event.target)) {
            pranotaPenerimaList.classList.add('hidden');
            pranotaPenerimaArrow.classList.remove('rotate-180');
        }
    }
</script>

<!-- Modal Valuasi Persediaan -->
<div id="valuasiModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 transition-opacity duration-300">
    <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-lg shadow-2xl rounded-2xl bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-800">Cetak Valuasi Persediaan</h3>
                <button type="button" onclick="closeValuasiModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <form action="{{ route('stock-amprahan.valuasi-print') }}" method="GET" target="_blank" class="mt-4">
                <div class="mb-4">
                    <label for="valuasi_lokasi" class="mb-1 block text-sm font-semibold text-gray-700">Lokasi <span class="text-red-500">*</span></label>
                    <select id="valuasi_lokasi" name="lokasi" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                        <option value="">-- Pilih Lokasi --</option>
                        <option value="jakarta">Jakarta</option>
                        <option value="batam">Batam</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label for="valuasi_gunakan_nominal" class="mb-1 block text-sm font-semibold text-gray-700">Gunakan nominal</label>
                    <select id="valuasi_gunakan_nominal" name="gunakan_nominal" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                        <option value="1">Ya</option>
                        <option value="0">Tidak</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Type Barang <span class="text-red-500">*</span></label>
                    <input type="text" id="valuasi_barang_search" placeholder="Cari type barang..." class="w-full px-3 py-2 border border-gray-300 rounded-t-lg focus:outline-none focus:ring-2 focus:ring-rose-500 transition-all text-sm text-gray-700">
                    <div id="valuasi_barang_checkboxes" class="border border-t-0 border-gray-300 rounded-b-lg p-3 max-h-60 overflow-y-auto bg-white space-y-2">
                        @foreach($masterItems as $master)
                            <div class="flex items-center barang-checkbox-item">
                                <input type="checkbox" name="type_barang_id[]" value="{{ $master->id }}" id="val_barang_{{ $loop->iteration }}" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500 mr-2">
                                <label for="val_barang_{{ $loop->iteration }}" class="text-sm text-gray-700 select-none cursor-pointer">{{ $master->nama_barang }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div class="text-[10px] text-gray-500 mt-1 flex justify-between">
                        <span>Pilih satu atau lebih barang</span>
                        <div class="space-x-2">
                            <button type="button" onclick="selectAllValuasiBarang(true)" class="text-blue-600 hover:underline">Pilih Semua</button>
                            <span class="text-gray-300">|</span>
                            <button type="button" onclick="selectAllValuasiBarang(false)" class="text-red-600 hover:underline">Hapus Semua Pilihan</button>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Dari Tanggal Pranota <span class="text-red-500">*</span></label>
                        <input type="date" name="from_date" required value="{{ date('Y-m-01') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 transition-all text-sm text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sampai Tanggal Pranota <span class="text-red-500">*</span></label>
                        <input type="date" name="to_date" required value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-rose-500 transition-all text-sm text-gray-700">
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <button type="button" onclick="closeValuasiModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-semibold">Batal</button>
                    <button type="button" onclick="submitValuasiPersediaanExcel()" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors text-sm font-semibold flex items-center" style="background-color: #059669; color: white;">
                        <i class="fas fa-file-excel mr-2"></i>
                        Export Excel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 text-white rounded-lg hover:bg-rose-700 transition-colors text-sm font-semibold flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rekap Pemakaian -->
<div id="rekapPemakaianModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-gray-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="rekapPemakaianTitle" onclick="if(event.target === this) closeRekapPemakaianModal()">
    <div class="relative mx-auto mt-16 w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-gray-100 pb-4">
            <h3 id="rekapPemakaianTitle" class="text-lg font-bold text-gray-800">Rekap Pemakaian Aktiva</h3>
            <button type="button" onclick="closeRekapPemakaianModal()" class="text-gray-400 transition hover:text-gray-700" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form action="{{ route('stock-amprahan.dashboard-pemakaian.hasil') }}" method="GET" class="mt-5 space-y-4">
            <div>
                <label for="rekap_kategori_pemakai" class="mb-1 block text-sm font-semibold text-gray-700">Kategori Aktiva <span class="text-red-500">*</span></label>
                <select id="rekap_kategori_pemakai" name="kategori_pemakai" required class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-700 focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-200">
                    <option value="">-- Pilih Kategori Aktiva --</option>
                    <option value="kapal">Kapal</option>
                    <option value="kendaraan">Kendaraan</option>
                    <option value="alat_berat">Alat Berat</option>
                </select>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="rekap_from_date" class="mb-1 block text-sm font-semibold text-gray-700">Tanggal Dari <span class="text-red-500">*</span></label>
                    <input id="rekap_from_date" type="date" name="from_date" required value="{{ now()->startOfMonth()->format('Y-m-d') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-200">
                </div>
                <div>
                    <label for="rekap_to_date" class="mb-1 block text-sm font-semibold text-gray-700">Tanggal Sampai <span class="text-red-500">*</span></label>
                    <input id="rekap_to_date" type="date" name="to_date" required value="{{ now()->format('Y-m-d') }}" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-200">
                </div>
            </div>
            <div class="flex justify-end gap-3 border-t border-gray-100 pt-4">
                <button type="button" onclick="closeRekapPemakaianModal()" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">Batal</button>
                <button type="submit" class="rounded-lg bg-cyan-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700"><i class="fas fa-eye mr-2"></i>Tampilkan Rekap</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Valuasi Pemakaian -->
<div id="valuasiPemakaianModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 transition-opacity duration-300">
    <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-lg shadow-2xl rounded-2xl bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-800">Cetak Valuasi Pemakaian</h3>
                <button type="button" onclick="closeValuasiPemakaianModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <form action="{{ route('stock-amprahan.valuasi-pemakaian-print') }}" method="GET" target="_blank" class="mt-4">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Kategori Pemakai <span class="text-red-500">*</span></label>
                    <select id="valuasi_kategori_pemakai" name="kategori_pemakai" required onchange="toggleValuasiPemakaiFields()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 bg-white">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="penerima">Penerima / Karyawan</option>
                        <option value="kendaraan">Kendaraan / Truck</option>
                        <option value="alat_berat">Alat Berat</option>
                        <option value="kapal">Kapal</option>
                        <option value="kantor">Kantor</option>
                    </select>
                </div>

                <!-- Penerima field -->
                <div id="valuasi_penerima_div" class="mb-4 hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Penerima <span class="text-red-500">*</span></label>
                    <select id="valuasi_penerima_id" name="penerima_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 searchable-select">
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($karyawans as $karyawan)
                            <option value="{{ $karyawan->id }}">{{ $karyawan->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kendaraan field -->
                <div id="valuasi_kendaraan_div" class="mb-4 hidden">
                    <div class="mb-2">
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Filter Lokasi Kendaraan</label>
                        <select id="valuasi_kendaraan_lokasi" onchange="filterKendaraanByLokasi()" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 bg-white">
                            <option value="">Semua Lokasi</option>
                            <option value="Batam">Batam</option>
                            <option value="Jakarta">Jakarta</option>
                        </select>
                    </div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Kendaraan <span class="text-red-500">*</span></label>
                    <select id="valuasi_kendaraan_id" name="kendaraan_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 searchable-select">
                        <option value="">-- Pilih Kendaraan --</option>
                        @foreach($kendaraans as $mobil)
                            <option value="{{ $mobil->id }}" data-lokasi="{{ $mobil->lokasi ?? '' }}">{{ $mobil->nomor_polisi }} {{ $mobil->merek ? ' - ' . $mobil->merek : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Alat Berat field -->
                <div id="valuasi_alat_berat_div" class="mb-4 hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Alat Berat <span class="text-red-500">*</span></label>
                    <select id="valuasi_alat_berat_id" name="alat_berat_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 searchable-select">
                        <option value="">-- Pilih Alat Berat --</option>
                        @foreach($alatBerats as $alat)
                            <option value="{{ $alat->id }}">{{ $alat->kode_alat }} - {{ $alat->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kapal field -->
                <div id="valuasi_kapal_div" class="mb-4 hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Kapal <span class="text-red-500">*</span></label>
                    <select id="valuasi_kapal_id" name="kapal_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 searchable-select">
                        <option value="">-- Pilih Kapal --</option>
                        @foreach($kapals as $kapal)
                            <option value="{{ $kapal->id }}">{{ $kapal->nama_kapal }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kantor field -->
                <div id="valuasi_kantor_div" class="mb-4 hidden">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Kantor <span class="text-red-500">*</span></label>
                    <select id="valuasi_kantor" name="kantor" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700 bg-white">
                        <option value="">-- Pilih Kantor --</option>
                        <option value="MONTIR GARASI PLUIT">MONTIR GARASI PLUIT</option>
                        <option value="MONTIR PELABUHAN">MONTIR PELABUHAN</option>
                        <option value="TUKANG LAS GARASI">TUKANG LAS GARASI</option>
                        <option value="TUKANG TAMBAL BAN GARASI">TUKANG TAMBAL BAN GARASI</option>
                        <option value="KENEK MONTIR GARASI">KENEK MONTIR GARASI</option>
                        <option value="KANTOR GARASI PLUIT">KANTOR GARASI PLUIT</option>
                        <option value="KANTOR PLUIT">KANTOR PLUIT</option>
                        <option value="KANTOR PELABUHAN">KANTOR PELABUHAN</option>
                        <option value="KANTOR GARASI SEMUT">KANTOR GARASI SEMUT</option>
                        <option value="GARASI SEMUT">GARASI SEMUT</option>
                        <option value="GARASI PLUIT">GARASI PLUIT</option>
                        <option value="PELABUHAN SUNDA KELAPA">PELABUHAN SUNDA KELAPA</option>
                    </select>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Dari Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="from_date" required value="{{ date('Y-m-01') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sampai Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="to_date" required value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 transition-all text-sm text-gray-700">
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <button type="button" onclick="closeValuasiPemakaianModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-semibold">Batal</button>
                    <button type="button" onclick="submitValuasiPemakaianExcel()" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors text-sm font-semibold flex items-center" style="background-color: #059669; color: white;">
                        <i class="fas fa-file-excel mr-2"></i>
                        Export Excel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors text-sm font-semibold flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Valuasi Pembelian -->
<div id="valuasiPembelianModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50 transition-opacity duration-300">
    <div class="relative top-20 mx-auto p-5 border w-11/12 max-w-lg shadow-2xl rounded-2xl bg-white">
        <div class="mt-3">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b border-gray-100">
                <h3 class="text-lg font-bold text-gray-800">Cetak Valuasi Pembelian</h3>
                <button type="button" onclick="closeValuasiPembelianModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <form action="{{ route('stock-amprahan.valuasi-pembelian-print') }}" method="GET" target="_blank" class="mt-4">
                <div class="mb-4">
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Lokasi</label>
                    <select name="lokasi" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-all text-sm text-gray-700">
                        <option value="">-- Semua Lokasi --</option>
                        <option value="KANTOR AYP JAKARTA">KANTOR AYP JAKARTA</option>
                        <option value="KANTOR AYP BATAM">KANTOR AYP BATAM</option>
                        <option value="LAINNYA">LAINNYA</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="valuasi_pembelian_master_type" class="block text-sm font-semibold text-gray-700 mb-1">Master/Type Barang</label>
                    <select id="valuasi_pembelian_master_type" name="master_nama_barang_amprahan_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-all text-sm text-gray-700">
                        <option value="">-- Semua Master/Type --</option>
                        @foreach($masterItems as $master)
                            <option value="{{ $master->id }}">{{ $master->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Dari Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="from_date" required value="{{ date('Y-m-01') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-all text-sm text-gray-700">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Sampai Tanggal <span class="text-red-500">*</span></label>
                        <input type="date" name="to_date" required value="{{ date('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500 transition-all text-sm text-gray-700">
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t pt-4">
                    <button type="button" onclick="closeValuasiPembelianModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700 transition-colors text-sm font-semibold flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Cetak Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openBulkInputModal() {
        document.getElementById('bulkInputModal').classList.remove('hidden');
    }
    
    function closeBulkInputModal() {
        document.getElementById('bulkInputModal').classList.add('hidden');
    }
    
    function switchBulkTab(tabName) {
        // Hide all contents
        document.getElementById('tab-content-store').classList.add('hidden');
        document.getElementById('tab-content-store').classList.remove('block');
        document.getElementById('tab-content-usage').classList.add('hidden');
        document.getElementById('tab-content-usage').classList.remove('block');
        
        // Reset all tabs style
        const btnStore = document.getElementById('tab-btn-store');
        const btnUsage = document.getElementById('tab-btn-usage');
        
        btnStore.className = "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors focus:outline-none";
        btnUsage.className = "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm transition-colors focus:outline-none";
        
        // Active selected tab
        if (tabName === 'store') {
            document.getElementById('tab-content-store').classList.remove('hidden');
            document.getElementById('tab-content-store').classList.add('block');
            btnStore.className = "border-blue-500 text-blue-600 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors focus:outline-none";
        } else {
            document.getElementById('tab-content-usage').classList.remove('hidden');
            document.getElementById('tab-content-usage').classList.add('block');
            btnUsage.className = "border-blue-500 text-blue-600 whitespace-nowrap py-4 px-1 border-b-2 font-bold text-sm transition-colors focus:outline-none";
        }
    }

    function openRekapPemakaianModal() {
        document.getElementById('rekapPemakaianModal').classList.remove('hidden');
    }

    function closeRekapPemakaianModal() {
        document.getElementById('rekapPemakaianModal').classList.add('hidden');
    }

    function openValuasiModal() {
        document.getElementById('valuasiModal').classList.remove('hidden');
    }
    
    function closeValuasiModal() {
        document.getElementById('valuasiModal').classList.add('hidden');
    }

    // Add click outside to close for valuasi modal
    const oldOnclick = window.onclick;
    window.onclick = function(event) {
        if (typeof oldOnclick === 'function') oldOnclick(event);
        
        const valuasiModal = document.getElementById('valuasiModal');
        const valuasiPemakaianModal = document.getElementById('valuasiPemakaianModal');
        const valuasiPembelianModal = document.getElementById('valuasiPembelianModal');
        const bulkInputModal = document.getElementById('bulkInputModal');
        
        if (event.target == valuasiModal) {
            closeValuasiModal();
        }
        if (event.target == valuasiPemakaianModal) {
            closeValuasiPemakaianModal();
        }
        if (event.target == valuasiPembelianModal) {
            closeValuasiPembelianModal();
        }
        if (event.target == bulkInputModal) {
            closeBulkInputModal();
        }
    }

    function openValuasiPemakaianModal() {
        document.getElementById('valuasiPemakaianModal').classList.remove('hidden');
    }
    
    function closeValuasiPemakaianModal() {
        document.getElementById('valuasiPemakaianModal').classList.add('hidden');
    }

    function openValuasiPembelianModal() {
        document.getElementById('valuasiPembelianModal').classList.remove('hidden');
    }
    
    function closeValuasiPembelianModal() {
        document.getElementById('valuasiPembelianModal').classList.add('hidden');
    }

    function toggleValuasiPemakaiFields() {
        const kategori = document.getElementById('valuasi_kategori_pemakai').value;
        
        // Hide all fields
        document.getElementById('valuasi_penerima_div').classList.add('hidden');
        document.getElementById('valuasi_kendaraan_div').classList.add('hidden');
        document.getElementById('valuasi_alat_berat_div').classList.add('hidden');
        document.getElementById('valuasi_kapal_div').classList.add('hidden');
        document.getElementById('valuasi_kantor_div').classList.add('hidden');
        
        // Remove required attribute from all selects
        document.getElementById('valuasi_penerima_id').required = false;
        document.getElementById('valuasi_kendaraan_id').required = false;
        document.getElementById('valuasi_alat_berat_id').required = false;
        document.getElementById('valuasi_kapal_id').required = false;
        document.getElementById('valuasi_kantor').required = false;
        
        if (kategori === 'penerima') {
            document.getElementById('valuasi_penerima_div').classList.remove('hidden');
            document.getElementById('valuasi_penerima_id').required = true;
        } else if (kategori === 'kendaraan') {
            document.getElementById('valuasi_kendaraan_div').classList.remove('hidden');
            document.getElementById('valuasi_kendaraan_id').required = true;
        } else if (kategori === 'alat_berat') {
            document.getElementById('valuasi_alat_berat_div').classList.remove('hidden');
            document.getElementById('valuasi_alat_berat_id').required = true;
        } else if (kategori === 'kapal') {
            document.getElementById('valuasi_kapal_div').classList.remove('hidden');
            document.getElementById('valuasi_kapal_id').required = true;
        } else if (kategori === 'kantor') {
            document.getElementById('valuasi_kantor_div').classList.remove('hidden');
            document.getElementById('valuasi_kantor').required = true;
        }
    }

    // Add click outside to close for valuasi pemakaian modal
    const oldOnclickPemakaian = window.onclick;
    window.onclick = function(event) {
        if (typeof oldOnclickPemakaian === 'function') oldOnclickPemakaian(event);
        
        const valuasiPemakaianModal = document.getElementById('valuasiPemakaianModal');
        if (event.target == valuasiPemakaianModal) {
            closeValuasiPemakaianModal();
        }
    }

    function filterKendaraanByLokasi() {
        const select = document.getElementById('valuasi_kendaraan_id');
        if (select) {
            select.selectedIndex = 0;
            const container = select.parentElement;
            if (container) {
                const searchInput = container.querySelector('input[type="text"]');
                if (searchInput) {
                    searchInput.value = '';
                }
            }
        }
    }

    function submitValuasiPemakaianExcel() {
        const form = document.querySelector('#valuasiPemakaianModal form');
        const originalAction = form.action;
        const originalTarget = form.target;
        
        form.action = "{{ route('stock-amprahan.valuasi-pemakaian-excel') }}";
        form.target = '_self';
        
        if (form.reportValidity()) {
            form.submit();
        }
        
        form.action = originalAction;
        form.target = originalTarget;
    }

    function submitValuasiPersediaanExcel() {
        const form = document.querySelector('#valuasiModal form');
        const checkedCount = document.querySelectorAll('#valuasi_barang_checkboxes input[type="checkbox"]:checked').length;
        
        if (checkedCount === 0) {
            alert('Silakan pilih minimal satu barang.');
            return;
        }

        const originalAction = form.action;
        const originalTarget = form.target;
        
        form.action = "{{ route('stock-amprahan.valuasi-excel') }}";
        form.target = '_self';
        
        if (form.reportValidity()) {
            form.submit();
        }

        form.action = originalAction;
        form.target = originalTarget;
    }

    // Live search for checkboxes in valuasiModal
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('valuasi_barang_search');
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const query = e.target.value.toLowerCase();
                const items = document.querySelectorAll('.barang-checkbox-item');
                items.forEach(item => {
                    const label = item.querySelector('label').textContent.toLowerCase();
                    if (label.includes(query)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
        }

        const valuasiForm = document.querySelector('#valuasiModal form');
        if (valuasiForm) {
            valuasiForm.addEventListener('submit', function(e) {
                const checkedCount = document.querySelectorAll('#valuasi_barang_checkboxes input[type="checkbox"]:checked').length;
                if (checkedCount === 0) {
                    e.preventDefault();
                    alert('Silakan pilih minimal satu barang.');
                }
            });
        }
    });

    function selectAllValuasiBarang(checked) {
        const checkboxes = document.querySelectorAll('#valuasi_barang_checkboxes input[type="checkbox"]');
        checkboxes.forEach(cb => {
            if (cb.parentElement.style.display !== 'none') {
                cb.checked = checked;
            }
        });
    }
</script>

@endsection

{{-- Import Excel Modal --}}
<div id="importExcelModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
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
                                    <div class="flex items-center justify-between mt-2">
                                        <p class="text-xs text-gray-500">Format yang didukung: .xlsx, .xls, .csv</p>
                                        <a href="{{ route('stock-amprahan.download-template') }}" class="text-sm text-green-600 hover:text-green-800 font-medium transition-colors">
                                            <i class="fas fa-download mr-1"></i> Download Template
                                        </a>
                                    </div>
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
                                        <li>Harga Total (Opsional)</li>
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
    // Custom Vanilla JS Searchable Dropdown
    document.addEventListener('DOMContentLoaded', function() {
        const searchableSelects = document.querySelectorAll('.searchable-select');
        
        searchableSelects.forEach(select => {
            const container = select.parentElement;
            container.classList.add('relative');
            
            // Strictly hide original select
            select.style.position = 'absolute';
            select.style.opacity = '0';
            select.style.pointerEvents = 'none';
            select.style.width = '0';
            select.style.height = '0';
            
            // Create wrapper for the custom input
            const wrapper = document.createElement('div');
            wrapper.className = 'relative cursor-pointer';
            
            // Create search input
            const searchInput = document.createElement('input');
            searchInput.type = 'text';
            searchInput.placeholder = select.options[0].text || 'Cari...';
            searchInput.className = select.className + ' pr-10 cursor-pointer focus:cursor-text';
            searchInput.readOnly = true; // Start as readonly until clicked
            
            const updateInputValue = () => {
                const currentText = select.options[select.selectedIndex]?.text;
                if (currentText && !currentText.includes('Semua') && !currentText.includes('-- Pilih')) {
                    searchInput.value = currentText;
                } else {
                    searchInput.value = '';
                }
            };
            updateInputValue();
            
            // Create Chevron Arrow
            const arrow = document.createElement('div');
            arrow.className = 'absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400';
            arrow.innerHTML = `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>`;
            
            // Create options list
            const optionsList = document.createElement('div');
            optionsList.className = 'absolute z-[9999] left-0 mt-1 bg-white border border-gray-200 rounded-xl shadow-xl max-h-72 overflow-y-auto hidden py-1';
            optionsList.style.minWidth = '100%';
            optionsList.style.width = 'max-content';
            optionsList.style.maxWidth = '350px';
            
            // Toggle dropdown
            const openDropdown = () => {
                searchInput.readOnly = false;
                renderOptions('');
                optionsList.classList.remove('hidden');
                searchInput.focus();
                searchInput.select();
            };

            searchInput.addEventListener('mousedown', (e) => {
                if (optionsList.classList.contains('hidden')) {
                    e.preventDefault();
                    openDropdown();
                }
            });

            document.addEventListener('click', (e) => {
                if (!container.contains(e.target)) {
                    optionsList.classList.add('hidden');
                    searchInput.readOnly = true;
                    updateInputValue();
                }
            });

            function renderOptions(filter) {
                optionsList.innerHTML = '';
                const searchTerm = filter.toLowerCase();
                let hasMatch = false;
                Array.from(select.options).forEach((option, index) => {
                    if (select.id === 'valuasi_kendaraan_id') {
                        const selectedLokasi = document.getElementById('valuasi_kendaraan_lokasi').value;
                        let optionLokasi = option.getAttribute('data-lokasi') || '';
                        optionLokasi = optionLokasi.trim().toLowerCase();
                        
                        if (selectedLokasi) {
                            const isOptionEmpty = optionLokasi === '';
                            const matchJakarta = selectedLokasi.toLowerCase() === 'jakarta' && (isOptionEmpty || optionLokasi.includes('jkt') || optionLokasi.includes('jakarta'));
                            const matchBatam = selectedLokasi.toLowerCase() === 'batam' && (isOptionEmpty || optionLokasi.includes('btm') || optionLokasi.includes('batam'));
                            
                            if (!matchJakarta && !matchBatam) {
                                return;
                            }
                        }
                    }

                    if (option.text.toLowerCase().includes(searchTerm)) {
                        const item = document.createElement('div');
                        const isSelected = select.selectedIndex === index;
                        item.className = `px-4 py-2.5 text-sm cursor-pointer transition-colors ${
                            isSelected 
                            ? 'bg-blue-600 text-white font-semibold' 
                            : 'text-gray-700 hover:bg-blue-50'
                        }`;
                        item.textContent = option.text;
                        item.addEventListener('click', () => {
                            select.selectedIndex = index;
                            updateInputValue();
                            optionsList.classList.add('hidden');
                            searchInput.readOnly = true;
                            select.dispatchEvent(new Event('change'));
                        });
                        optionsList.appendChild(item);
                        hasMatch = true;
                    }
                });

                if (!hasMatch) {
                    const noResult = document.createElement('div');
                    noResult.className = 'px-4 py-3 text-gray-400 text-sm italic text-center';
                    noResult.textContent = 'Tidak ada hasil';
                    optionsList.appendChild(noResult);
                }
            }

            searchInput.addEventListener('input', (e) => {
                renderOptions(e.target.value);
            });

            wrapper.appendChild(searchInput);
            wrapper.appendChild(arrow);
            container.appendChild(wrapper);
            container.appendChild(optionsList);
        });
    });

    function checkIndexOdometerVisibility() {
        const kendaraanId = document.getElementById('kendaraan_id_hidden')?.value || '';
        const truckId = document.getElementById('truck_id_hidden')?.value || '';
        const alatBeratId = document.getElementById('alat_berat_id_hidden')?.value || '';
        const odometerGroup = document.getElementById('odometer_group');
        if (!odometerGroup) return;
        
        if (kendaraanId || truckId || alatBeratId) {
            odometerGroup.classList.remove('hidden');
        } else {
            odometerGroup.classList.add('hidden');
        }
    }
</script>
@endpush
