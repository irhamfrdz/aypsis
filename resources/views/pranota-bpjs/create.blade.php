@extends('layouts.app')
@php
    $editPranota = $editPranota ?? null;
    $refreshPranota = $refreshPranota ?? null;
    $formPranota = $editPranota ?? $refreshPranota;
@endphp

@section('title', $editPranota ? 'Edit Pranota BPJS' : ($refreshPranota ? 'Update Data Pranota BPJS' : 'Buat Pranota BPJS'))
@section('page_title', $editPranota ? 'Edit Pranota BPJS' : ($refreshPranota ? 'Update Data Pranota BPJS' : 'Buat Pranota BPJS'))

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pranota-bpjs-allowances.css') }}?v={{ filemtime(public_path('css/pranota-bpjs-allowances.css')) }}">
@endpush

@section('content')
@include('pranota-bpjs.partials.ui-styles')
<div class="bpjs-workspace bpjs-form-workspace px-4 sm:px-6 lg:px-8 py-6 w-full max-w-[96rem] mx-auto space-y-6">

    {{-- ── Page Header ──────────────────────────────────────────────────────── --}}
    <div class="bpjs-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-sm">
                <i class="fas fa-file-invoice-dollar text-lg"></i>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-900 tracking-tight">{{ $editPranota ? 'Edit — '.$editPranota->nomor_pranota : ($refreshPranota ? 'Update Data — '.$refreshPranota->nomor_pranota : 'Buat Pranota BPJS') }}</h1>
                <p class="text-xs sm:text-sm text-gray-500">Form pembuatan rincian tagihan & iuran BPJS karyawan</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            @can('pranota-bpjs-view')
            <a href="{{ route('pranota-bpjs.history') }}" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i>Riwayat Pranota</a>
            @endcan
            <a href="{{ route('pranota-bpjs.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-lg shadow-2xs transition-all">
                <i class="fas fa-arrow-left text-xs text-gray-500"></i>
                Kembali ke Daftar
            </a>
        </div>
    </div>

    {{-- ── Validation / Session Alerts ─────────────────────────────────────── --}}
    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                    <i class="fas fa-exclamation-circle text-sm"></i>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-rose-900">Terdapat kesalahan input:</h3>
                    <ul class="list-disc list-inside text-xs text-rose-700 mt-1 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 shadow-xs">
            <div class="flex items-center gap-3">
                <div class="w-7 h-7 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-sm"></i>
                </div>
                <p class="text-sm font-semibold text-rose-900">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if($refreshPranota)
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">Hanya karyawan yang belum tercatat pada pranota ini ditampilkan. Klik Hitung Semua Karyawan, tinjau hasilnya, lalu Simpan Update Data. Rincian lama dan pembayaran tetap dipertahankan.</div>
    @endif
    @if($editPranota?->status === 'partial')
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Pranota sudah dibayar sebagian. Ubah komponen yang belum dibayar. Nominal, tipe, dan group komponen yang sudah dibayar harus tetap sama; karyawan yang sudah dibayar tidak dapat dihapus.</div>
    @endif
    <form id="pranota-form" action="{{ $editPranota ? route('pranota-bpjs.update', $editPranota->id) : ($refreshPranota ? route('pranota-bpjs.store-refresh', $refreshPranota->id) : route('pranota-bpjs.store')) }}" method="POST">
        @csrf
        @if($editPranota) @method('PUT') @endif

        {{-- ── Section 1: Informasi Periode Pranota ────────────────────────── --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden">
            <div class="flex items-center justify-between px-6 py-3.5 border-b border-gray-100 bg-gray-50/80">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-teal-100 text-teal-800">
                        <i class="fas fa-calendar-check text-xs"></i>
                    </span>
                    <h2 class="text-sm font-bold text-gray-800">1. Informasi Pranota</h2>
                </div>
                <span class="text-[11px] text-gray-400 font-medium">* Wajib diisi</span>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5" for="tanggal_pranota">
                            Tanggal Pranota <span class="text-rose-500">*</span>
                        </label>
                        <input id="tanggal_pranota" name="tanggal_pranota" type="date"
                            class="w-full text-xs sm:text-sm rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs transition"
                            value="{{ old('tanggal_pranota', $formPranota?->tanggal_pranota?->format('Y-m-d') ?? date('Y-m-d')) }}" @readonly($refreshPranota) required />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5" for="periode_bulan">
                            Bulan Periode <span class="text-rose-500">*</span>
                        </label>
                        <select id="periode_bulan" name="periode_bulan"
                            @disabled($refreshPranota)
                            class="w-full text-xs sm:text-sm rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs transition font-medium" required>
                            @for($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ old('periode_bulan', $formPranota->periode_bulan ?? date('n')) == $i ? 'selected' : '' }}>
                                    {{ str_pad($i, 2, '0', STR_PAD_LEFT) }} — {{ date('F', mktime(0, 0, 0, $i, 1)) }}
                                </option>
                            @endfor
                        </select>
                        @if($refreshPranota)<input type="hidden" name="periode_bulan" value="{{ $refreshPranota->periode_bulan }}">@endif
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1.5" for="periode_tahun">
                            Tahun Periode <span class="text-rose-500">*</span>
                        </label>
                        <input id="periode_tahun" name="periode_tahun" type="number"
                            class="w-full text-xs sm:text-sm rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs transition font-medium"
                            value="{{ old('periode_tahun', $formPranota->periode_tahun ?? date('Y')) }}" @readonly($refreshPranota) required />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1.5" for="keterangan">
                        Catatan / Keterangan <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <textarea id="keterangan" name="keterangan" rows="2"
                        @readonly($refreshPranota)
                        class="w-full text-xs sm:text-sm rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs transition placeholder:text-gray-400"
                        placeholder="Tambahkan catatan khusus pranota ini jika diperlukan...">{{ old('keterangan', $formPranota->keterangan ?? '') }}</textarea>
                </div>
            </div>
        </div>

        @include('pranota-bpjs.partials.employee-changes')

        {{-- ── Summary Cards ────────────────────────────────────────────────── --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mt-6">
            <div class="bg-white rounded-xl p-4 border border-gray-200/80 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-users text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Total Karyawan</p>
                    <p class="text-base sm:text-lg font-bold text-gray-900 font-mono mt-0.5" id="card_total_karyawan">0 Orang</p>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-indigo-100 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-heart-pulse text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-indigo-700 uppercase tracking-wide">Total JKN</p>
                    <p class="text-base sm:text-lg font-bold text-indigo-700 font-mono mt-0.5" id="card_total_jkn">Rp 0</p>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-emerald-100 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-shield-alt text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wide">Total PPU</p>
                    <p class="text-base sm:text-lg font-bold text-emerald-700 font-mono mt-0.5" id="card_total_ppu">Rp 0</p>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-sky-100 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-shield-alt text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-sky-700 uppercase tracking-wide">Total BPU</p>
                    <p class="text-base sm:text-lg font-bold text-sky-700 font-mono mt-0.5" id="card_total_bpu">Rp 0</p>
                </div>
            </div>
            <div class="bg-teal-50/70 rounded-xl p-4 border border-teal-200 shadow-2xs flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-teal-600 text-white flex items-center justify-center flex-shrink-0 shadow-2xs">
                    <i class="fas fa-money-bill-wave text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-teal-800 uppercase tracking-wide">Grand Total</p>
                    <p class="text-base sm:text-lg font-bold text-teal-900 font-mono mt-0.5" id="card_grand_total">Rp 0</p>
                </div>
            </div>
        </div>

        {{-- ── Section 2: Detail Karyawan & Tabel Kalkulasi ─────────────────── --}}
        <div id="bpjs-detail-panel" class="bg-white rounded-xl border border-gray-200 shadow-xs overflow-hidden mt-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-6 py-4 border-b border-gray-100 bg-gray-50/80">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800">
                        <i class="fas fa-table-list text-xs"></i>
                    </span>
                    <div>
                        <h2 class="text-sm font-bold text-gray-800">2. Rincian Iuran BPJS Karyawan</h2>
                        <p class="text-[11px] text-gray-500">Tabel perhitungan rinci iuran JKN, Jamsostek PPU & BPU</p>
                    </div>
                </div>
                <details class="bpjs-extra-actions">
                    <summary>Opsi lainnya</summary>
                    <div class="flex items-center gap-2">
                    <button type="button" id="btn-refresh-bpjs" title="Ambil data BPJS terbaru, hitung ulang tabel, dan tambahkan karyawan baru"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs font-semibold rounded-lg transition-all">
                        <i class="fas fa-sync-alt text-xs" aria-hidden="true"></i>
                        <span>Refresh Data</span>
                    </button>
                    <button type="button" id="btn-generate-all"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-2xs hover:shadow-xs transition-all">
                        <i class="fas fa-wand-magic-sparkles text-xs"></i>
                        Hitung Semua Karyawan
                    </button>
                    <button type="button" id="btn-add-karyawan"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-2xs hover:shadow-xs transition-all">
                        <i class="fas fa-plus text-xs"></i>
                        Tambah Baris
                    </button>
                    </div>
                </details>
            </div>

            <details class="bpjs-picker-panel" open>
            <summary>Tambah karyawan <span>Pilih jenis BPJS dan group, lalu centang karyawan</span></summary>
            <div id="bpjs-employee-picker" class="px-6 py-4 border-b border-gray-200 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="bpjs-picker-title text-sm font-semibold text-gray-800">Pilih dan tambahkan karyawan</p>
                    <button id="employee-picker-reset" type="button" title="Kosongkan semua rincian karyawan dan mulai pemilihan dari awal" class="px-3 py-2 border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100">Reset Alur &amp; Kosongkan Tabel</button>
                </div>
                <p class="text-xs text-gray-500">Pilih jenis BPJS, Group BPJS, lalu lokasi untuk menampilkan karyawan yang dapat ditambahkan.</p>
                <div class="bpjs-picker-fields">
                <div>
                <label for="employee-picker-jenis" class="text-xs font-semibold text-gray-700"><span class="bpjs-step-number">1</span> Pilih jenis BPJS</label>
                <select id="employee-picker-jenis" class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="">-- Pilih JKN / JAMSOSTEK --</option>
                    <option value="jkn">JKN</option>
                    <option value="jamsostek">JAMSOSTEK</option>
                </select>
                </div>
                <div>
                <label for="employee-picker-group" class="text-xs font-semibold text-gray-700"><span class="bpjs-step-number">2</span> Pilih Group BPJS</label>
                <select id="employee-picker-group" disabled class="block w-full sm:w-80 rounded-lg border-gray-300 text-sm">
                    <option value="">-- Pilih Group BPJS --</option>
                </select>
                </div>
                <div>
                <label for="filter-lokasi" class="text-xs font-semibold text-gray-700"><span class="bpjs-step-number">3</span> Pilih lokasi</label>
                <select id="filter-lokasi" disabled class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="">-- Pilih Lokasi --</option>
                </select>
                </div>
                <div>
                <label for="employee-picker-search" class="text-xs font-semibold text-gray-700"><span class="bpjs-step-number">4</span> Cari dan centang karyawan</label>
                <input id="employee-picker-search" type="search" placeholder="Cari nama / NIK dalam Group" aria-label="Cari karyawan dalam Group" class="block w-full sm:w-80 rounded-lg border-gray-300 text-sm">
                </div>
                </div>
                <p class="bpjs-picker-hint">Karyawan yang dicentang baru masuk ke tabel setelah Anda menekan <strong>Tambahkan Karyawan Terpilih</strong>.</p>
                <label class="flex items-center gap-2 text-xs"><input id="employee-picker-all" type="checkbox"> Pilih semua yang ditampilkan</label>
                <div id="employee-picker-list" class="max-h-64 overflow-auto space-y-2" aria-label="Daftar karyawan dalam Group"></div>
                <p id="employee-picker-status" role="status" aria-live="polite" class="text-xs text-gray-600"></p>
                <button id="employee-picker-add" type="button" disabled class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-lg disabled:opacity-50">Tambahkan Karyawan Terpilih</button>
            </div>
            </details>
            <p id="bpjs-refresh-status" hidden role="status" aria-live="polite" class="px-6 py-2 text-xs text-gray-600"></p>
            {{-- ── Filter & Search Bar ───────────────────────────────────────── --}}
            <div class="px-6 py-3 bg-slate-50/80 border-b border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    {{-- Filter Group BPJS Dropdown --}}
                    <div class="flex items-center gap-2 min-w-[240px]">
                        <label for="filter-group-bpjs" class="text-xs font-semibold text-gray-700 whitespace-nowrap flex items-center gap-1.5">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded bg-teal-100 text-teal-800">
                                <i class="fas fa-filter text-[10px]"></i>
                            </span>
                            <span>Filter Group BPJS:</span>
                        </label>
                        <select id="filter-group-bpjs" class="text-xs rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs py-1.5 px-3 bg-white font-medium cursor-pointer min-w-[200px]">
                            <option value="all">Semua Group BPJS</option>
                        </select>
                    </div>

                    {{-- Filter Cabang BPJS Dropdown --}}
                    <div class="flex items-center gap-2 min-w-[220px]">
                        <label for="filter-cabang-bpjs" class="text-xs font-semibold text-gray-700 whitespace-nowrap flex items-center gap-1.5">
                            <span class="inline-flex items-center justify-center w-5 h-5 rounded bg-purple-100 text-purple-800">
                                <i class="fas fa-building text-[10px]"></i>
                            </span>
                            <span>Tipe BPJS:</span>
                        </label>
                        <select id="filter-cabang-bpjs" class="text-xs rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs py-1.5 px-3 bg-white font-medium cursor-pointer min-w-[180px]">
                            <option value="all">Semua Tipe BPJS</option>
                        </select>
                    </div>

                    {{-- Search Karyawan Input --}}
                    <div class="bpjs-employee-search relative min-w-[220px]">
                        <label for="search-karyawan" class="sr-only">Cari nama karyawan atau NIK</label>
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs" aria-hidden="true"></i>
                        </div>
                        <input type="text" id="search-karyawan" placeholder="Cari nama karyawan / NIK..."
                            class="w-full pl-8 pr-7 text-xs rounded-lg border-gray-300 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 shadow-2xs py-1.5 bg-white transition">
                        <button type="button" id="btn-clear-search" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 hidden" title="Hapus pencarian" aria-label="Hapus pencarian">
                            <i class="fas fa-times text-xs"></i>
                        </button>
                    </div>

                    {{-- Reset Filter Button --}}
                    <button type="button" id="btn-reset-filter" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition-colors font-semibold hidden">
                        <i class="fas fa-rotate-left text-[11px]"></i>
                        Reset Filter
                    </button>
                </div>

                {{-- Counter / Status Badge & Action --}}
                <div class="flex items-center gap-2">
                    <span id="filter-status-badge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-gray-100 text-gray-600">
                        <i class="fas fa-users text-xs"></i>
                        <span id="filter-count-text">0 Karyawan</span>
                    </span>
                </div>
            </div>

            {{-- ── Table Detail ──────────────────────────────────────────────── --}}
            <div class="bpjs-table-scroll overflow-x-auto" role="region" aria-label="Rincian iuran BPJS, gulir untuk melihat seluruh data" tabindex="0">
                <table class="w-full text-xs text-left border-collapse" id="tabel-detail">
                    <thead>
                        {{-- ── Group Header Row ── --}}
                        <tr class="text-[11px] uppercase tracking-wider font-bold border-b border-gray-200 text-gray-700">
                            <th id="th-group-info" colspan="3" class="px-3 py-2 text-center border-r border-gray-200 bg-gray-100">
                                <i class="fas fa-id-card-clip text-gray-500 mr-1"></i> Informasi Karyawan
                            </th>
                            <th id="th-group-jkn" colspan="4" class="px-3 py-2 text-center border-r border-indigo-200 bg-indigo-50 text-indigo-900 col-group-jkn">
                                <i class="fas fa-heart-pulse text-indigo-600 mr-1"></i> BPJS Kesehatan (JKN)
                            </th>
                            <th id="th-group-ppu" colspan="7" class="px-3 py-2 text-center border-r border-emerald-200 bg-emerald-50 text-emerald-900 col-group-ppu">
                                <i class="fas fa-building text-emerald-600 mr-1"></i> BP Jamsostek (PPU)
                            </th>
                            <th id="th-group-bpu-crew" colspan="4" class="px-3 py-2 text-center border-r border-sky-200 bg-sky-50 text-sky-900 col-group-bpu-crew">
                                <i class="fas fa-ship text-sky-600 mr-1"></i> BP Jamsostek (BPU-CREW)
                            </th>
                            <th id="th-group-bpu-noncrew" colspan="5" class="px-3 py-2 text-center border-r border-purple-200 bg-purple-50 text-purple-900 col-group-bpu-noncrew">
                                <i class="fas fa-user-tag text-purple-600 mr-1"></i> BP Jamsostek (Non BPU-CREW)
                            </th>
                            <th id="th-group-summary" colspan="6" class="px-3 py-2 bg-orange-50 text-orange-800 text-center">Ringkasan Tunjangan dan Jurnal</th>
                            <th rowspan="2" class="px-4 py-3 text-right bg-teal-50 text-teal-900 border-l border-teal-200 font-bold whitespace-nowrap" style="min-width:130px">
                                Subtotal (Rp)
                            </th>
                            <th rowspan="2" class="px-2 py-3 w-10 text-center bg-gray-100 text-gray-500 font-bold">
                                Aksi
                            </th>
                        </tr>
                        {{-- ── Sub Header Row ── --}}
                        <tr class="text-[10px] font-semibold uppercase tracking-wider text-gray-500 border-b-2 border-gray-200 bg-gray-50">
                            {{-- Info --}}
                            <th class="px-3 py-2.5 w-10 text-center font-bold text-gray-400 col-info-no">#</th>
                            <th class="px-3 py-2.5 text-left font-bold text-gray-700 col-info-nama" style="min-width:200px">Nama Karyawan</th>
                            <th class="px-3 py-2.5 text-center font-bold text-gray-600 col-info-group" style="min-width:120px">Group BPJS</th>
                            <th class="px-3 py-2.5 text-center font-bold text-gray-600 col-info-tipe-jkn" style="min-width:130px">Tipe JKN</th>
                            <th class="px-3 py-3 text-right font-bold text-gray-600 col-info-dpp-jkn" style="min-width:150px">DPP JKN</th>
                            <th class="px-3 py-2.5 text-center font-bold text-gray-600 border-r border-gray-200 col-info-tipe-jam" style="min-width:140px">Tipe Jamsostek</th>
                            <th class="px-3 py-2.5 text-left col-info-akun" style="min-width:180px">Akun Jurnal</th>
                            <th class="px-3 py-3 text-right font-bold text-gray-600 col-info-dpp-jam" style="min-width:150px">DPP BP Jamsostek</th>
                            
                            {{-- JKN (4) --}}
                            <th class="px-3 py-2.5 text-right font-bold text-indigo-700 bg-indigo-50/30 col-group-jkn bpjs-jkn-contribution" style="min-width:105px" title="BPJS Kesehatan 4% Tunjangan">KIS 4% (TUNJ)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-indigo-700 bg-indigo-50/30 col-group-jkn bpjs-jkn-contribution" style="min-width:105px" title="BPJS Kesehatan 4% Biaya karyawan tidak tetap">KIS 4% (BIAY)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-indigo-700 bg-indigo-50/30 border-r border-indigo-100 col-group-jkn bpjs-jkn-debt" style="min-width:105px" title="BPJS Kesehatan 1% Hutang">KIS 1% (Hutang)</th>
                            <th class="px-3 py-3 text-right font-bold bpjs-group-total-jkn col-group-jkn" style="min-width:130px">TOTAL JKN</th>
                            
                            {{-- PPU (7) --}}
                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 col-group-ppu bpjs-ppu-cost" style="min-width:100px" title="JHT Biaya Perusahaan 3.7%">PPU JHT 3.7%</th>
                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 col-group-ppu bpjs-ppu-debt" style="min-width:90px" title="JHT Hutang Karyawan 2%">PPU JHT 2%</th>
                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 col-group-ppu" style="min-width:95px" title="JKK Tunjangan 0.24%">PPU JKK 0.24%</th>
                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 col-group-ppu" style="min-width:95px" title="JKM Tunjangan 0.3%">PPU JKM 0.3%</th>

                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 col-group-ppu bpjs-ppu-cost" style="min-width:90px" title="Jaminan Pensiun Biaya Perusahaan 2%">PPU JP 2%</th>
                            <th class="px-3 py-2.5 text-right font-bold text-emerald-700 bg-emerald-50/30 border-r border-emerald-100 col-group-ppu bpjs-ppu-debt" style="min-width:90px" title="Jaminan Pensiun Hutang Karyawan 1%">PPU JP 1%</th>
                            <th class="px-3 py-3 text-right font-bold bpjs-group-total-ppu col-group-ppu" style="min-width:130px">TOTAL PPU</th>
                            {{-- BPU-CREW (4) --}}
                            <th class="px-3 py-2.5 text-right font-bold text-rose-600 bg-rose-50/30 col-group-bpu-crew" style="min-width:115px" title="BPU JHT Karyawan (Hutang Potongan)">BPU JHT (Kary)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-sky-700 bg-sky-50/30 col-group-bpu-crew bpjs-bpu-allowance" style="min-width:110px" title="BPU JKK 1% (Tunjangan)">BPU JKK 1%</th>
                            <th class="px-3 py-2.5 text-right font-bold text-sky-700 bg-sky-50/30 border-r border-sky-100 col-group-bpu-crew bpjs-bpu-allowance" style="min-width:100px" title="BPU JKM Biaya">BPU JKM</th>
                            <th class="px-3 py-3 text-right font-bold bpjs-group-total-bpu_crew col-group-bpu-crew" style="min-width:150px">TOTAL BPU-CREW</th>
                            
                            {{-- Non BPU-CREW (5) --}}
                            <th class="px-3 py-2.5 text-right font-bold text-purple-700 bg-purple-50/30 col-group-bpu-noncrew bpjs-bpu-jht" style="min-width:100px" title="JHT 2% Biaya Perusahaan">JHT 2% (Biaya)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-purple-700 bg-purple-50/30 col-group-bpu-noncrew bpjs-bpu-jht" style="min-width:100px" title="JHT 2% Hutang Karyawan Tabel DPP">JHT 2% (Hutang)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-purple-700 bg-purple-50/30 col-group-bpu-noncrew bpjs-bpu-allowance" style="min-width:95px" title="JKK 1% Tunjangan">JKK 1% (Tunj)</th>
                            <th class="px-3 py-2.5 text-right font-bold text-purple-700 bg-purple-50/30 border-r border-purple-100 col-group-bpu-noncrew bpjs-bpu-allowance" style="min-width:95px" title="JKM Tunjangan Nominal (Rp)">JKM (Rp)</th>
                            <th class="px-3 py-3 text-right font-bold bpjs-group-total-bpu_noncrew col-group-bpu-noncrew" style="min-width:150px">TOTAL NON BPU-CREW</th>

<th class="col-group-ppu bpjs-allowance-green px-3 py-3 text-right bg-green-50 text-green-800" style="min-width:220px">Tunjangan JKK 0,24% + JKM 0,3%</th><th class="col-summary-bpu bpjs-allowance-green px-3 py-3 text-right bg-green-50 text-green-800" style="min-width:220px">Tunjangan BPU JKK 1% + JKM</th><th class="bpjs-summary-hidden col-group-jkn bpjs-allowance-green px-3 py-3 text-right bg-green-50 text-green-800" style="min-width:220px">Tunjangan JKN 4%</th><th class="col-summary-jamsostek bpjs-allowance-red px-3 py-3 text-right bg-red-50 text-red-800" style="min-width:220px">Beban KARY. JHT 2%, JP 1% & BPU JHT</th><th class="bpjs-summary-hidden col-group-jkn bpjs-allowance-yellow px-3 py-3 text-right bg-yellow-50 text-yellow-800" style="min-width:220px">Beban KARY. JKN 1%</th><th class="bpjs-summary-hidden bpjs-allowance-blue px-3 py-3 text-right bg-blue-50 text-blue-800" style="min-width:220px">Beban PT. PPU JHT 3.7%, PPU JP 2% & JHT 2% (BIAYA)</th><th class="bpjs-summary-hidden bpjs-allowance-yellow px-3 py-3 text-right bg-yellow-50 text-yellow-800" style="min-width:220px">Beban NON KARY. JKN & BPJS</th><th class="bpjs-voucher-column px-3 py-3 bg-orange-50 text-orange-800" style="min-width:220px">No Voucher</th>
                            <th class="px-3 py-3 text-right bg-green-50">Tunjangan Jurnal</th><th class="px-3 py-3 text-right bg-blue-50">Biaya Jurnal</th><th class="px-3 py-3 text-right bg-yellow-50">Hutang Jurnal</th>
                        </tr>
                    </thead>
                    <tbody id="detail-container" class="divide-y divide-gray-100 bg-white font-medium">
                        <!-- Dynamic Rows Generated via JS -->
                    </tbody>
                    <tfoot class="bg-gray-50/95 border-t-2 border-gray-300 shadow-xs text-xs">
                        <tr class="divide-x divide-gray-200/60 font-semibold">
                            <td colspan="3" class="px-4 py-3.5 text-right font-bold text-gray-700 uppercase tracking-wide bg-gray-100/90" id="footer-total-label">
                                Total Keseluruhan:
                            </td>
                            {{-- JKN --}}
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-indigo-700 bg-indigo-50/50 col-group-jkn bpjs-jkn-contribution" id="total_kes">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-indigo-700 bg-indigo-50/50 col-group-jkn bpjs-jkn-contribution" id="total_kes_biaya">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-indigo-700 bg-indigo-50/50 col-group-jkn bpjs-jkn-debt" id="total_ket">Rp 0</td>
                            <td class="px-3 py-3 text-right font-mono font-bold bpjs-group-total-jkn col-group-jkn" id="total_group_jkn">Rp 0,00</td>
                            
                            {{-- PPU --}}
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu bpjs-ppu-cost" id="total_jht_biaya">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu bpjs-ppu-debt" id="total_jht_hutang">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu" id="total_jkk">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu" id="total_jkm">Rp 0</td>
                            
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu bpjs-ppu-cost" id="total_jp_biaya">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-emerald-700 bg-emerald-50/50 col-group-ppu bpjs-ppu-debt" id="total_jp_hutang">Rp 0</td>
                            <td class="px-3 py-3 text-right font-mono font-bold bpjs-group-total-ppu col-group-ppu" id="total_group_ppu">Rp 0,00</td>
                            {{-- BPU-CREW --}}
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-rose-600 bg-rose-50/50 col-group-bpu-crew" id="total_jkk_hutang">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-sky-700 bg-sky-50/50 col-group-bpu-crew bpjs-bpu-allowance" id="total_bpu_jkk">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-sky-700 bg-sky-50/50 col-group-bpu-crew bpjs-bpu-allowance" id="total_bpu_jkm">Rp 0</td>
                            <td class="px-3 py-3 text-right font-mono font-bold bpjs-group-total-bpu_crew col-group-bpu-crew" id="total_group_bpu_crew">Rp 0,00</td>
                            
                            {{-- Non BPU-CREW --}}
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-purple-700 bg-purple-50/50 col-group-bpu-noncrew bpjs-bpu-jht" id="total_noncrew_jht_biaya">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-purple-700 bg-purple-50/50 col-group-bpu-noncrew bpjs-bpu-jht" id="total_noncrew_jht_hutang">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-purple-700 bg-purple-50/50 col-group-bpu-noncrew bpjs-bpu-allowance" id="total_noncrew_jkk">Rp 0</td>
                            <td class="px-3 py-3.5 text-right font-mono font-bold text-purple-700 bg-purple-50/50 col-group-bpu-noncrew bpjs-bpu-allowance" id="total_noncrew_jkm">Rp 0</td>
                            <td class="px-3 py-3 text-right font-mono font-bold bpjs-group-total-bpu_noncrew col-group-bpu-noncrew" id="total_group_bpu_noncrew">Rp 0,00</td>

                            
                            {{-- Grand Total --}}
                            <td class="col-group-ppu bpjs-allowance-green px-3 py-3 text-right font-mono bg-green-50" id="total-allowance-ppu">Rp 0,00</td>
<td class="col-summary-bpu bpjs-allowance-green px-3 py-3 text-right font-mono bg-green-50" id="total-allowance-bpu">Rp 0,00</td>
<td class="col-group-jkn bpjs-allowance-green px-3 py-3 text-right font-mono bg-green-50" id="total-allowance-jkn">Rp 0,00</td>
<td class="col-summary-jamsostek bpjs-allowance-red px-3 py-3 text-right font-mono bg-red-50" id="total-allowance-kary_jht">Rp 0,00</td>
<td class="col-group-jkn bpjs-allowance-yellow px-3 py-3 text-right font-mono bg-yellow-50" id="total-allowance-kary_jkn">Rp 0,00</td>
<td class="bpjs-allowance-blue px-3 py-3 text-right font-mono bg-blue-50" id="total-allowance-pt">Rp 0,00</td>
<td class="bpjs-allowance-yellow px-3 py-3 text-right font-mono bg-yellow-50" id="total-allowance-non_kary">Rp 0,00</td>
<td class="bpjs-voucher-column px-3 py-3 bg-orange-50"></td>
<td class="px-3 py-3 text-right" data-row-journal-total="tunjangan">Rp 0</td><td class="px-3 py-3 text-right" data-row-journal-total="biaya">Rp 0</td><td class="px-3 py-3 text-right" data-row-journal-total="hutang">Rp 0</td>
<td class="px-4 py-3.5 text-right font-mono font-bold text-teal-800 text-sm bg-teal-100/70" id="grand_total">Rp 0</td>
                            <td class="bg-gray-100/90"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Empty State (Shown when 0 rows in table) --}}
            <div id="table-empty-state" class="py-12 px-4 text-center border-t border-gray-100">
                <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-users-slash text-xl"></i>
                </div>
                <h3 class="text-sm font-semibold text-gray-700">Belum ada data karyawan</h3>
                <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">Klik tombol <strong>Hitung Semua Karyawan</strong> untuk memuat data otomatis atau <strong>Tambah Baris</strong> untuk mengisi manual.</p>
            </div>

            {{-- Filter Empty State (Shown when search/filter yields 0 matches) --}}
            <div id="table-filter-empty-state" class="py-12 px-4 text-center border-t border-gray-100 hidden">
                <div class="w-12 h-12 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-filter-circle-xmark text-xl"></i>
                </div>
                <h3 class="text-sm font-semibold text-gray-700">Tidak ada karyawan yang sesuai filter</h3>
                <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">Tidak ditemukan karyawan dengan kriteria Group, Cabang BPJS, atau kata kunci pencarian yang dipilih.</p>
                <button type="button" id="btn-reset-filter-empty" class="mt-3 inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors">
                    <i class="fas fa-rotate-left text-xs"></i>
                    Reset Filter
                </button>
            </div>
        </div>

        {{-- ── Bottom Actions & Confirmation ────────────────────────────────── --}}
        <div id="bpjs-journal-panel">
        @include('pranota-bpjs.partials.journal')
        </div>

        <div class="bpjs-save-bar flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-4 border-t border-gray-200">
            <div class="flex items-center gap-2 text-xs text-gray-500">
                <i class="fas fa-shield-halved text-teal-600 text-sm"></i>
                <span>Pastikan data rincian iuran sudah sesuai sebelum menyimpan pranota.</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('pranota-bpjs.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-gray-300 hover:bg-gray-50 text-gray-700 text-xs font-semibold rounded-lg shadow-2xs transition-colors">
                    <i class="fas fa-times text-xs text-gray-400"></i>
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-lg shadow-sm hover:shadow transition-all">
                    <i class="fas fa-save text-xs"></i>
                    {{ $editPranota ? 'Simpan Perubahan' : ($refreshPranota ? 'Simpan Update Data' : 'Simpan Pranota') }}
                </button>
            </div>
        </div>
    </form>
</div>

<script src="{{ asset('js/pranota-bpjs-jkn.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-jkn.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-performance.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-performance.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-journal.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-journal.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-allowances.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-allowances.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-batch.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-batch.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-submit.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-submit.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-refresh.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-refresh.js')) }}"></script>
<script src="{{ asset('js/bpjs-effective-values.js') }}?v={{ filemtime(public_path('js/bpjs-effective-values.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-new-employee.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-new-employee.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-filters.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-filters.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-jamsostek.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-jamsostek.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-premium.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-premium.js')) }}"></script>
<script src="{{ asset('js/pranota-bpjs-saved.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-saved.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', async function() {
    const container = document.getElementById('detail-container');
    const emptyState = document.getElementById('table-empty-state');
    const filterEmptyState = document.getElementById('table-filter-empty-state');
    const btnAdd = document.getElementById('btn-add-karyawan');
    const filterGroupSelect = document.getElementById('filter-group-bpjs');
    const filterCabangSelect = document.getElementById('filter-cabang-bpjs');
    const filterLokasiSelect = document.getElementById('filter-lokasi');
    const searchKaryawanInput = document.getElementById('search-karyawan');
    const btnClearSearch = document.getElementById('btn-clear-search');
    const btnResetFilter = document.getElementById('btn-reset-filter');
    const btnResetFilterEmpty = document.getElementById('btn-reset-filter-empty');
    const filterStatusBadge = document.getElementById('filter-status-badge');
    const filterCountText = document.getElementById('filter-count-text');
    
    function resolvePeriodValues(records) {
        const date = BpjsEffectiveValues.date(document.getElementById('periode_bulan').value, document.getElementById('periode_tahun').value);
        return records.map(record => BpjsEffectiveValues.resolve(record, date));
    }
    // Convert karyawans to JSON for select options
    let karyawans = resolvePeriodValues(@json($karyawans));
    let rumusBpjs = resolvePeriodValues(@json($rumusBpjs));
    const existingDetails = @json($editPranota?->details ?? []);
    let rowCount = 0;
    let isGenerating = false;
    let rowTarget = container;
    const amountFormatter = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let isRefreshing = false;
    const pendingUpdate = BpjsPerformance.scheduler(() => applyFilter());
    container.addEventListener('bpjs-components-changed', () => pendingUpdate.schedule());
    const pendingSearch = BpjsPerformance.scheduler(() => applyFilter(), 150);

    function formatNumber(num) {
        return amountFormatter.format(num || 0);
    }

    /**
     * Format angka dibulatkan ke rupiah utuh (tanpa desimal)
     */
    function formatRounded(num) {
        return Math.round(num || 0).toLocaleString('id-ID');
    }

    /**
     * Parse angka format Indonesia ke float
     */
    function parseIdNumber(val) {
        return BpjsJamsostek.parseAmount(val);
    }

    /**
     * Helper to toggle class hidden on selectors
     */
    function toggleElements(selector, show) {
        const table = document.getElementById('tabel-detail');
        table.classList.toggle('bpjs-hide-' + selector.slice(1), !show);
    }

    /**
     * Update column visibility based on selected BPJS group
     */
    function updateColumnVisibility(selectedGroup) {
        const categories = BpjsMasterFilters.categories(rumusBpjs, selectedGroup, filterCabangSelect?.value || 'all');
        const rows = Array.from(container.querySelectorAll('tr.detail-row'));
        const insuranceTypes = BpjsMasterFilters.insuranceTypes(rows.map(row => row.dataset.jenisPranota));
        if (!insuranceTypes.has('jkn')) categories.delete('jkn');
        if (!insuranceTypes.has('jamsostek')) {
            ['ppu', 'bpu_crew', 'bpu_non_crew'].forEach(category => categories.delete(category));
        }
        const showJkn = categories.has('jkn');
        const showPpu = categories.has('ppu');
        const showBpuCrew = categories.has('bpu_crew');
        const showBpuNonCrew = categories.has('bpu_non_crew');
        const showTipeJkn = showJkn;
        const showTipeJam = showPpu || showBpuCrew || showBpuNonCrew;

        toggleElements('.col-group-jkn', showJkn);
        toggleElements('.col-group-ppu', showPpu);
        toggleElements('.col-group-bpu-crew', showBpuCrew);
        toggleElements('.col-group-bpu-noncrew', showBpuNonCrew);
        toggleElements('.col-summary-bpu', showBpuCrew || showBpuNonCrew);
        toggleElements('.col-summary-jamsostek', showTipeJam);
        const allowanceKeys = BpjsMasterFilters.allowanceKeys(categories);
        const visibleSummaryKeys = [...allowanceKeys].filter(key => !['jkn', 'kary_jkn', 'non_kary', 'pt'].includes(key));
        document.getElementById('th-group-summary').setAttribute('colspan', visibleSummaryKeys.length + 3);
        document.querySelectorAll('[data-allowance-component]').forEach(row => {
            row.classList.toggle('hidden', !allowanceKeys.has(row.dataset.allowanceComponent));
        });

        toggleElements('.col-info-tipe-jkn', showTipeJkn);
        toggleElements('.col-info-dpp-jkn', showTipeJkn);
        toggleElements('.col-info-tipe-jam', showTipeJam);
        toggleElements('.col-info-dpp-jam', showTipeJam);

        // Group Header Row 1 colspans and visibility
        const thInfo = document.getElementById('th-group-info');
        const thJkn = document.getElementById('th-group-jkn');
        const thPpu = document.getElementById('th-group-ppu');
        const thBpuCrew = document.getElementById('th-group-bpu-crew');
        const thBpuNonCrew = document.getElementById('th-group-bpu-noncrew');
        const footerInfo = document.getElementById('footer-total-label');

        if (thJkn) thJkn.classList.toggle('hidden', !showJkn);
        if (thPpu) thPpu.classList.toggle('hidden', !showPpu);
        if (thBpuCrew) thBpuCrew.classList.toggle('hidden', !showBpuCrew);
        if (thBpuNonCrew) thBpuNonCrew.classList.toggle('hidden', !showBpuNonCrew);

        const infoColspan = 2 + (showJkn ? 1 : 0) + (showTipeJam ? 1 : 0); // #, Nama, visible DPP columns

        if (thInfo) thInfo.setAttribute('colspan', infoColspan);
        if (footerInfo) footerInfo.setAttribute('colspan', infoColspan);
    }

    /**
     * Populate options for the Group BPJS filter dropdown
     */
    function populateMasterFilter(select, column, placeholder) {
        if (!select) return;
        const selected = select.value;
        select.replaceChildren(new Option(placeholder, 'all'));
        BpjsMasterFilters.options(rumusBpjs, column).forEach(value => select.add(new Option(value, value)));
        select.value = Array.from(select.options).some(option => option.value === selected) ? selected : 'all';
    }

    function populateGroupFilterOptions() {
        populateMasterFilter(filterGroupSelect, 'group_name', 'Semua Group BPJS');
    }

    function populateCabangFilterOptions() {
        populateMasterFilter(filterCabangSelect, 'tipe', 'Semua Tipe BPJS');
    }

    /**
     * Apply filter and search on table rows and columns
     */
    function applyFilter() {
        updateNewEmployeeBadges();
        if (isRefreshing || isGenerating) return;
        const selectedGroup = filterGroupSelect ? filterGroupSelect.value : 'all';
        const selectedCabang = filterCabangSelect ? filterCabangSelect.value : 'all';
        const query = searchKaryawanInput ? (searchKaryawanInput.value || '').trim().toLowerCase() : '';
        const rows = container.querySelectorAll('tr.detail-row');
        
        let totalRows = rows.length;
        let visibleRows = 0;

        rows.forEach(tr => {
            const kName = tr.dataset.namaKaryawan || '';
            const kNik = tr.dataset.nik || '';
            const gJknUpper = (tr.dataset.groupJkn || '').toUpperCase().trim();
            const gJamUpper = (tr.dataset.groupJamsostek || '').toUpperCase().trim();
            const cab = (tr.dataset.cabang || '').trim();

            const matchGroup = BpjsMasterFilters.matches({
                group_jkn: tr.dataset.groupJkn,
                group_bp_jamsostek: tr.dataset.groupJamsostek,
                tipe_jkn: tr.dataset.tipeJkn,
                tipe_bp_jamsostek: tr.dataset.tipeJamsostek
            }, rumusBpjs, selectedGroup, selectedCabang);

            // Check search match
            let matchSearch = true;
            if (query) {
                matchSearch = kName.includes(query) ||
                              kNik.toLowerCase().includes(query) ||
                              gJknUpper.toLowerCase().includes(query) ||
                              gJamUpper.toLowerCase().includes(query) ||
                              cab.toLowerCase().includes(query);
            }

            if (matchGroup && matchSearch) {
                tr.classList.remove('hidden');
                visibleRows++;
                const rowNumEl = tr.querySelector('.row-number');
                if (rowNumEl) {
                    if (rowNumEl.textContent !== String(visibleRows)) rowNumEl.textContent = visibleRows;
                }
            } else {
                tr.classList.add('hidden');
            }
        });

        // Update column visibility for the selected group
        updateColumnVisibility(selectedGroup);

        // Filter status indicators
        const isFiltered = (selectedGroup !== 'all' && selectedGroup !== '') || 
                           (selectedCabang !== 'all' && selectedCabang !== '') || 
                           query.length > 0;
        
        if (btnResetFilter) {
            btnResetFilter.classList.toggle('hidden', !isFiltered);
        }
        if (btnClearSearch) {
            btnClearSearch.classList.toggle('hidden', query.length === 0);
        }

        if (filterStatusBadge && filterCountText) {
            if (isFiltered) {
                filterStatusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 shadow-2xs';
                filterCountText.textContent = `Menampilkan ${visibleRows} dari ${totalRows} Karyawan`;
            } else {
                filterStatusBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-gray-100 text-gray-600';
                filterCountText.textContent = `${totalRows} Karyawan`;
            }
        }

        // Empty states logic
        if (totalRows === 0) {
            emptyState.classList.remove('hidden');
            if (filterEmptyState) filterEmptyState.classList.add('hidden');
        } else if (visibleRows === 0) {
            emptyState.classList.add('hidden');
            if (filterEmptyState) filterEmptyState.classList.remove('hidden');
        } else {
            emptyState.classList.add('hidden');
            if (filterEmptyState) filterEmptyState.classList.add('hidden');
        }

        container.bpjsJournalFilter = { records: rumusBpjs, group: selectedGroup, tipe: selectedCabang };
        calculateTotals(isFiltered, visibleRows, totalRows, selectedGroup, selectedCabang);
    }

    function calculateTotals(isFiltered = false, visibleCount = 0, totalCount = 0, selectedGroup = 'all', selectedCabang = 'all') {
        // Global sums across all rows
        let globalKes = 0, globalKet = 0;
        let globalJhtB = 0, globalJhtH = 0, globalJkk = 0, globalJkm = 0;
        let globalBpuJht = 0, globalBpuJkk = 0, globalBpuJkm = 0;
        let globalNcJhtB = 0, globalNcJhtH = 0, globalNcJkk = 0, globalNcJkm = 0;
        let globalJpB = 0, globalJpH = 0;

        // Visible sums for table footer
        let sumKes = 0, sumKesBiaya = 0, sumKet = 0;
        let sumJhtB = 0, sumJhtH = 0, sumJkk = 0, sumJkm = 0;
        let sumBpuJht = 0, sumBpuJkk = 0, sumBpuJkm = 0;
        let sumNcJhtB = 0, sumNcJhtH = 0, sumNcJkk = 0, sumNcJkm = 0;
        let sumJpB = 0, sumJpH = 0;

        const allRows = container.querySelectorAll('tr.detail-row');
        
        allRows.forEach(tr => {
            const isVisible = !tr.classList.contains('hidden');
            BpjsPerformance.updateGroupTotals(tr, parseIdNumber, formatNumber);

            const valKes   = BpjsPerformance.readNumber(tr, '.input-kes', parseIdNumber);
            const valKet   = BpjsPerformance.readNumber(tr, '.input-ket', parseIdNumber);
            const valJhtB  = BpjsPerformance.readNumber(tr, '.input-jht-biaya', parseIdNumber);
            const valJhtH  = BpjsPerformance.readNumber(tr, '.input-jht-hutang', parseIdNumber);
            const valJkk   = BpjsPerformance.readNumber(tr, '.input-jkk', parseIdNumber);
            const valJkm   = BpjsPerformance.readNumber(tr, '.input-jkm', parseIdNumber);
            const valBpuJht = BpjsPerformance.readNumber(tr, '.input-jkk-hutang', parseIdNumber);
            const valBpuJkk = BpjsPerformance.readNumber(tr, '.input-bpu-jkk', parseIdNumber);
            const valBpuJkm = BpjsPerformance.readNumber(tr, '.input-bpu-jkm', parseIdNumber);
            const valNcJhtB = BpjsPerformance.readNumber(tr, '.input-noncrew-jht-biaya', parseIdNumber);
            const valNcJhtH = BpjsPerformance.readNumber(tr, '.input-noncrew-jht-hutang', parseIdNumber);
            const valNcJkk = BpjsPerformance.readNumber(tr, '.input-noncrew-jkk', parseIdNumber);
            const valNcJkm = BpjsPerformance.readNumber(tr, '.input-noncrew-jkm', parseIdNumber);
            const valJpB   = BpjsPerformance.readNumber(tr, '.input-jp-biaya', parseIdNumber);
            const valJpH   = BpjsPerformance.readNumber(tr, '.input-jp-hutang', parseIdNumber);

            // Update row subtotal based on active group
            const rowSubtotal = BpjsMasterFilters.total(rumusBpjs, selectedGroup, selectedCabang, {
                jkn: valKes + valKet,
                ppu: valJhtB + valJhtH + valJkk + valJkm + valJpB + valJpH,
                bpu_crew: valBpuJht + valBpuJkk + valBpuJkm,
                bpu_non_crew: valNcJhtB + valNcJhtH + valNcJkk + valNcJkm
            });
            const rowSubtotalEl = tr.querySelector('.subtotal-text');
            if (rowSubtotalEl) {
                const text = 'Rp ' + formatNumber(rowSubtotal);
                if (rowSubtotalEl.textContent !== text) rowSubtotalEl.textContent = text;
            }

            // Global accumulator
            globalKes += valKes;
            globalKet += valKet;
            globalJhtB += valJhtB;
            globalJhtH += valJhtH;
            globalJkk += valJkk;
            globalJkm += valJkm;
            globalBpuJht += valBpuJht;
            globalBpuJkk += valBpuJkk;
            globalBpuJkm += valBpuJkm;
            globalNcJhtB += valNcJhtB;
            globalNcJhtH += valNcJhtH;
            globalNcJkk += valNcJkk;
            globalNcJkm += valNcJkm;
            globalJpB += valJpB;
            globalJpH += valJpH;

            // Visible accumulator
            if (isVisible) {
                sumKes += valKes;
                sumKesBiaya += BpjsJknColumns.split(valKes, tr.querySelector('.tipe-karyawan-hidden-input')?.value, tr.dataset.isSpecialCase).biaya;
                sumKet += valKet;
                sumJhtB += valJhtB;
                sumJhtH += valJhtH;
                sumJkk += valJkk;
                sumJkm += valJkm;
                sumBpuJht += valBpuJht;
                sumBpuJkk += valBpuJkk;
                sumBpuJkm += valBpuJkm;
                sumNcJhtB += valNcJhtB;
                sumNcJhtH += valNcJhtH;
                sumNcJkk += valNcJkk;
                sumNcJkm += valNcJkm;
                sumJpB += valJpB;
                sumJpH += valJpH;
            }
        });

        // Update footer table cells
        const totalKesTunj = sumKes - sumKesBiaya;
        const totalKesBiay = sumKesBiaya;
        const totalKetHutang = Math.round(sumKet);

        document.getElementById('total_kes').textContent                 = 'Rp ' + formatNumber(totalKesTunj);
        document.getElementById('total_kes_biaya').textContent = 'Rp ' + formatNumber(totalKesBiay);
        document.getElementById('total_ket').textContent                 = 'Rp ' + totalKetHutang.toLocaleString('id-ID');
        document.getElementById('total_jht_biaya').textContent           = 'Rp ' + formatNumber(sumJhtB);
        document.getElementById('total_jht_hutang').textContent          = 'Rp ' + formatNumber(sumJhtH);
        document.getElementById('total_jkk').textContent                 = 'Rp ' + formatNumber(sumJkk);
        document.getElementById('total_jkm').textContent                 = 'Rp ' + formatNumber(sumJkm);
        document.getElementById('total_jkk_hutang').textContent          = 'Rp ' + formatNumber(sumBpuJht);
        document.getElementById('total_bpu_jkk').textContent             = 'Rp ' + formatNumber(sumBpuJkk);
        document.getElementById('total_bpu_jkm').textContent             = 'Rp ' + formatNumber(sumBpuJkm);
        document.getElementById('total_noncrew_jht_biaya').textContent   = 'Rp ' + formatNumber(sumNcJhtB);
        document.getElementById('total_noncrew_jht_hutang').textContent  = 'Rp ' + formatNumber(sumNcJhtH);
        document.getElementById('total_noncrew_jkk').textContent         = 'Rp ' + formatNumber(sumNcJkk);
        document.getElementById('total_noncrew_jkm').textContent         = 'Rp ' + formatNumber(sumNcJkm);
        document.getElementById('total_jp_biaya').textContent            = 'Rp ' + formatNumber(sumJpB);
        document.getElementById('total_jp_hutang').textContent           = 'Rp ' + formatNumber(sumJpH);
        
        const totalJkn = totalKesTunj + totalKesBiay + totalKetHutang;

        const visibleGrandTotal = BpjsMasterFilters.total(rumusBpjs, selectedGroup, selectedCabang, {
            jkn: totalJkn,
            ppu: sumJhtB + sumJhtH + sumJkk + sumJkm + sumJpB + sumJpH,
            bpu_crew: sumBpuJht + sumBpuJkk + sumBpuJkm,
            bpu_non_crew: sumNcJhtB + sumNcJhtH + sumNcJkk + sumNcJkm
        });
        
        document.getElementById('total_group_jkn').textContent = 'Rp ' + formatNumber(totalJkn);
        document.getElementById('total_group_bpu_crew').textContent = 'Rp ' + formatNumber(sumBpuJht + sumBpuJkk + sumBpuJkm);
        document.getElementById('total_group_bpu_noncrew').textContent = 'Rp ' + formatNumber(sumNcJhtB + sumNcJhtH + sumNcJkk + sumNcJkm);
        document.getElementById('total_group_ppu').textContent = 'Rp ' + formatNumber(sumJhtB + sumJhtH + sumJkk + sumJkm + sumJpB + sumJpH);
        document.getElementById('grand_total').textContent = 'Rp ' + formatNumber(visibleGrandTotal);

        // Update Footer Label
        const footerLabel = document.getElementById('footer-total-label');
        if (footerLabel) {
            if (isFiltered) {
                let filterLabels = [];
                if (selectedGroup !== 'all' && selectedGroup !== '') filterLabels.push(selectedGroup);
                if (selectedCabang !== 'all' && selectedCabang !== '') filterLabels.push(selectedCabang);
                const filterText = filterLabels.length > 0 ? filterLabels.join(' — ') : 'Filter';
                footerLabel.innerHTML = `<div class="flex items-center justify-end gap-1.5 text-amber-800 font-bold"><i class="fas fa-filter text-xs text-amber-600"></i> <span>Total ${filterText} (${visibleCount} Karyawan):</span></div>`;
            } else {
                footerLabel.textContent = 'Total Keseluruhan:';
            }
        }

        // Global Grand Totals for summary cards
        const globalTotalJkn = globalKes + globalKet;
        const globalTotalPpu = globalJhtB + globalJhtH + globalJkk + globalJkm + globalJpB + globalJpH;
        const globalTotalBpu = globalBpuJht + globalBpuJkk + globalBpuJkm + globalNcJhtB + globalNcJhtH + globalNcJkk + globalNcJkm;
        const globalGrandTotal = globalTotalJkn + globalTotalPpu + globalTotalBpu;

        document.getElementById('card_total_karyawan').textContent = allRows.length + ' Orang';
        document.getElementById('card_total_jkn').textContent = 'Rp ' + formatNumber(globalTotalJkn);
        document.getElementById('card_total_ppu').textContent = 'Rp ' + formatNumber(globalTotalPpu);
        document.getElementById('card_total_bpu').textContent = 'Rp ' + formatNumber(globalTotalBpu);
        document.getElementById('card_grand_total').textContent = 'Rp ' + formatNumber(globalGrandTotal);
        BpjsAllowances.update(container, parseIdNumber, formatNumber);
    }

    function addRow(karyawanId = null, autoCalculate = false, savedDetail = null, selectedJenis = null) {
        const jenisPranota = selectedJenis || savedDetail?.snapshot_bpjs?.karyawan?.jenis_pranota || null;
        rowCount++;
        
        let karyawanInputHTML = '';
        if (karyawanId) {
            const k = karyawans.find(k => k.unique_id == karyawanId || k.id == karyawanId);
            const statusBadge = k && k.tipe_label === 'Tidak Tetap'
                ? `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800 ml-1">Tidak Tetap</span>`
                : '';
            karyawanInputHTML = `
                <input type="hidden" name="details[${rowCount}][karyawan_id]" value="${k ? k.id : karyawanId}" class="karyawan-hidden-input">
                <input type="hidden" name="details[${rowCount}][tipe_karyawan]" value="${k ? k.tipe_karyawan : 'App\\Models\\Karyawan'}" class="tipe-karyawan-hidden-input">
                <div class="font-semibold text-gray-800 text-xs truncate flex items-center gap-1" style="max-width: 220px;" title="${k ? k.nama_lengkap : ''}">
                    <span class="employee-name">${k ? k.nama_lengkap : ''}</span>
                    ${statusBadge}
                </div>
                <div class="nik-display text-[10px] text-gray-400 font-mono tracking-tight">${k && k.nik ? `NIK: ${k.nik}` : ''}</div>
            `;
        } else {
            let options = '<option value="">-- Pilih Karyawan --</option>';
            karyawans.forEach(k => {
                const nikLabel = k.nik ? ` [${k.nik}]` : '';
                const statusLabel = k.tipe_label ? ` (${k.tipe_label})` : '';
                options += `<option value="${k.unique_id}">${k.nama_lengkap}${nikLabel}${statusLabel}</option>`;
            });
            karyawanInputHTML = `
                <input type="hidden" name="details[${rowCount}][karyawan_id]" value="" class="karyawan-hidden-input">
                <input type="hidden" name="details[${rowCount}][tipe_karyawan]" value="App\\Models\\Karyawan" class="tipe-karyawan-hidden-input">
                <select class="w-full text-xs rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 select2 select-karyawan" required>
                    ${options}
                </select>
                <div class="nik-display text-[10px] text-gray-400 font-mono tracking-tight mt-0.5 hidden"></div>
            `;
        }

        const tr = document.createElement('tr');
        tr.className = "border-b border-gray-100 detail-row hover:bg-gray-50/70 transition-colors";
        
        if (karyawanId) {
            const k = karyawans.find(k => k.unique_id == karyawanId || k.id == karyawanId);
            if (k) {
                tr.dataset.karyawanId = k.id;
                tr.dataset.tipeKaryawan = k.tipe_karyawan || 'App\\Models\\Karyawan';
                tr.dataset.isSpecialCase = k.is_special_case ? '1' : '0';
                tr.dataset.uniqueId = k.unique_id || '';
                tr.dataset.namaKaryawan = (k.nama_lengkap || '').toLowerCase();
                tr.dataset.nik = k.nik || '';
                tr.dataset.nikKtp = k.nik_ktp || '';
                tr.dataset.noBpjs = k.no_bpjs || '';
                tr.dataset.groupPosisi = k.group_posisi || 'Crew';
                tr.dataset.lokasi = k.lokasi || 'JKT';
                tr.dataset.groupJkn = k.group_jkn || '';
                tr.dataset.groupJamsostek = k.group_bp_jamsostek || '';
                tr.dataset.tipeJkn = k.tipe_jkn || '';
                tr.dataset.tipeJamsostek = k.tipe_bp_jamsostek || '';
                tr.dataset.cabang = k.cabang_bpjs || '';
                tr.dataset.dppJkn = k.dpp_jkn || 0;
                tr.dataset.dppJamsostek = k.dpp_bp_jamsostek || 0;
            }
        }

        tr.innerHTML = `
            <td class="px-3 py-2.5 text-center align-middle row-number text-gray-400 font-mono font-medium col-info-no">${rowCount}</td>
            <td class="px-3 py-2.5 align-middle col-info-nama">
                ${karyawanInputHTML}
                <span class="employee-termination-badge hidden mt-1 inline-flex rounded bg-red-100 px-2 py-0.5 text-[10px] font-semibold text-red-800"></span>
                <div class="info-jkn mt-1 hidden"></div>
            </td>
            <td class="px-3 py-2.5 align-middle text-center text-[11px] group-text bpjs-employee-group col-info-group">-</td>
            <td class="px-2 py-2.5 align-middle text-center col-info-tipe-jkn">
                <span class="employee-tipe-jkn bpjs-employee-type">-</span>
                <input type="hidden" class="select-tipe-jkn" name="details[${rowCount}][tipe_jkn]" value="tunjangan_hutang">
            </td>
            <td class="px-3 py-3 text-right align-middle font-mono text-xs col-info-dpp-jkn"><span class="employee-dpp-jkn">-</span></td>
            <td class="px-2 py-2.5 align-middle text-center border-r border-gray-200 col-info-tipe-jam">
                <span class="employee-tipe-jamsostek bpjs-employee-type">-</span>
                <input type="hidden" class="select-tipe-bp-jamsostek" name="details[${rowCount}][tipe_bp_jamsostek]" value="total">
            </td>
            <td class="px-3 py-2.5 text-xs employee-akun-jamsostek col-info-akun">-</td>
            <td class="px-3 py-3 text-right align-middle font-mono text-xs col-info-dpp-jam"><span class="employee-dpp-jamsostek">-</span></td>
            
            {{-- JKN (4) --}}
            <td class="px-1.5 py-2 align-middle bg-indigo-50/10 col-group-jkn bpjs-jkn-contribution" data-jkn-tunjangan>
                <input type="text" name="details[${rowCount}][bpjs_kesehatan]" class="w-full text-right font-mono text-xs input-kes font-semibold text-indigo-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-indigo-50/10 col-group-jkn bpjs-jkn-contribution" data-jkn-biaya></td>
            <td class="px-1.5 py-2 align-middle bg-indigo-50/10 border-r border-indigo-100 col-group-jkn bpjs-jkn-debt">
                <input type="text" name="details[${rowCount}][bpjs_ketenagakerjaan]" class="w-full text-right font-mono text-xs input-ket font-semibold text-indigo-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap bpjs-group-total-jkn col-group-jkn row-total-jkn">Rp 0,00</td>
            
            {{-- PPU (7) --}}
            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 col-group-ppu bpjs-ppu-cost">
                <input type="text" name="details[${rowCount}][jht_biaya]" class="w-full text-right font-mono text-xs input-jht-biaya font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 col-group-ppu bpjs-ppu-debt">
                <input type="text" name="details[${rowCount}][jht_hutang]" class="w-full text-right font-mono text-xs input-jht-hutang font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 col-group-ppu">
                <input type="text" name="details[${rowCount}][jkk_tunjangan]" class="w-full text-right font-mono text-xs input-jkk font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 col-group-ppu">
                <input type="text" name="details[${rowCount}][jkm_tunjangan]" class="w-full text-right font-mono text-xs input-jkm font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>

            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 col-group-ppu bpjs-ppu-cost">
                <input type="text" name="details[${rowCount}][jp_biaya]" class="w-full text-right font-mono text-xs input-jp-biaya font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-emerald-50/10 border-r border-emerald-100 col-group-ppu bpjs-ppu-debt">
                <input type="text" name="details[${rowCount}][jp_hutang]" class="w-full text-right font-mono text-xs input-jp-hutang font-semibold text-emerald-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-emerald-400 focus:ring-1 focus:ring-emerald-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap bpjs-group-total-ppu col-group-ppu row-total-ppu">Rp 0,00</td>
            {{-- BPU-CREW (4) --}}
            <td class="px-1.5 py-2 align-middle bg-rose-50/10 col-group-bpu-crew">
                <input type="text" name="details[${rowCount}][jkk_hutang]" class="w-full text-right font-mono text-xs input-jkk-hutang font-semibold text-rose-600 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-rose-400 focus:ring-1 focus:ring-rose-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-sky-50/10 col-group-bpu-crew bpjs-bpu-allowance">
                <input type="text" name="details[${rowCount}][bpu_jkk_tunjangan]" class="w-full text-right font-mono text-xs input-bpu-jkk font-semibold text-sky-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-sky-400 focus:ring-1 focus:ring-sky-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-sky-50/10 border-r border-sky-100 col-group-bpu-crew bpjs-bpu-allowance">
                <input type="text" name="details[${rowCount}][bpu_jkm]" class="w-full text-right font-mono text-xs input-bpu-jkm font-semibold text-sky-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-sky-400 focus:ring-1 focus:ring-sky-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap bpjs-group-total-bpu_crew col-group-bpu-crew row-total-bpu_crew">Rp 0,00</td>

            {{-- Non BPU-CREW (5) --}}
            <td class="px-1.5 py-2 align-middle bg-purple-50/10 col-group-bpu-noncrew bpjs-bpu-jht">
                <input type="text" name="details[${rowCount}][noncrew_jht_biaya]" class="w-full text-right font-mono text-xs input-noncrew-jht-biaya font-semibold text-purple-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-purple-400 focus:ring-1 focus:ring-purple-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-purple-50/10 col-group-bpu-noncrew bpjs-bpu-jht">
                <input type="text" name="details[${rowCount}][noncrew_jht_hutang]" class="w-full text-right font-mono text-xs input-noncrew-jht-hutang font-semibold text-purple-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-purple-400 focus:ring-1 focus:ring-purple-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-purple-50/10 col-group-bpu-noncrew bpjs-bpu-allowance">
                <input type="text" name="details[${rowCount}][noncrew_jkk_tunjangan]" class="w-full text-right font-mono text-xs input-noncrew-jkk font-semibold text-purple-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-purple-400 focus:ring-1 focus:ring-purple-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-1.5 py-2 align-middle bg-purple-50/10 border-r border-purple-100 col-group-bpu-noncrew bpjs-bpu-allowance">
                <input type="text" name="details[${rowCount}][noncrew_jkm_tunjangan]" class="w-full text-right font-mono text-xs input-noncrew-jkm font-semibold text-purple-700 bg-gray-50/60 hover:bg-white focus:bg-white border border-transparent hover:border-gray-200 focus:border-purple-400 focus:ring-1 focus:ring-purple-200 rounded px-2 py-1 transition" value="0" autocomplete="off">
            </td>
            <td class="px-3 py-2 text-right font-mono font-bold whitespace-nowrap bpjs-group-total-bpu_noncrew col-group-bpu-noncrew row-total-bpu_noncrew">Rp 0,00</td>
            
            
            {{-- Subtotal & Action --}}
            <td class="col-group-ppu bpjs-allowance-green px-3 py-2 text-right font-mono bg-green-50/40 whitespace-nowrap" data-allowance="ppu">Rp 0,00</td>
            <td class="col-summary-bpu bpjs-allowance-green px-3 py-2 text-right font-mono bg-green-50/40 whitespace-nowrap" data-allowance="bpu">Rp 0,00</td>
            <td class="col-group-jkn bpjs-allowance-green px-3 py-2 text-right font-mono bg-green-50/40 whitespace-nowrap" data-allowance="jkn">Rp 0,00</td>
            <td class="col-summary-jamsostek bpjs-allowance-red px-3 py-2 text-right font-mono bg-red-50/40 whitespace-nowrap" data-allowance="kary_jht">Rp 0,00</td>
            <td class="col-group-jkn bpjs-allowance-yellow px-3 py-2 text-right font-mono bg-yellow-50/40 whitespace-nowrap" data-allowance="kary_jkn">Rp 0,00</td>
            <td class="bpjs-allowance-blue px-3 py-2 text-right font-mono bg-blue-50/40 whitespace-nowrap" data-allowance="pt">Rp 0,00</td>
            <td class="bpjs-allowance-yellow px-3 py-2 text-right font-mono bg-yellow-50/40 whitespace-nowrap" data-allowance="non_kary">Rp 0,00</td>
            <td class="bpjs-voucher-column px-3 py-2 bg-orange-50/40"><input type="text" name="details[${rowCount}][no_voucher]" class="bpjs-voucher-input w-full rounded-lg border-gray-200 text-sm" maxlength="100" aria-label="No Voucher" placeholder="No Voucher" autocomplete="off"></td>
            <td class="px-3 py-2 text-right" data-row-journal="tunjangan">Rp 0</td><td class="px-3 py-2 text-right" data-row-journal="biaya">Rp 0</td><td class="px-3 py-2 text-right" data-row-journal="hutang">Rp 0</td>
            <td class="px-3 py-2 text-right font-mono font-bold align-middle subtotal-text text-teal-800 bg-teal-50/40 whitespace-nowrap">Rp 0</td>
            <td class="px-2 py-2 text-center align-middle">
                <button type="button" class="inline-flex items-center justify-center w-7 h-7 rounded-lg text-rose-400 hover:text-rose-600 hover:bg-rose-50 transition-all btn-remove" title="Hapus Baris">
                    <i class="fas fa-trash-alt text-xs"></i>
                </button>
            </td>
        `;

        BpjsJknColumns.syncEmploymentStatus(tr, karyawans.find(item => item.unique_id == karyawanId || item.id == karyawanId));
        rowTarget.appendChild(tr);
        BpjsJknColumns.syncRow(tr);

        const inputKes     = tr.querySelector('.input-kes');
        const inputKet     = tr.querySelector('.input-ket');
        const subtotalText = tr.querySelector('.subtotal-text');
        const infoJkn      = tr.querySelector('.info-jkn');
        const selectTipe   = tr.querySelector('.select-tipe-jkn');
        const selectTipeJamsostek = tr.querySelector('.select-tipe-bp-jamsostek');
        const inputJhtBiaya  = tr.querySelector('.input-jht-biaya');
        const inputJhtHutang = tr.querySelector('.input-jht-hutang');
        const inputJkk       = tr.querySelector('.input-jkk');
        const inputJkm       = tr.querySelector('.input-jkm');
        const inputBpuJht    = tr.querySelector('.input-jkk-hutang');
        const inputBpuJkk    = tr.querySelector('.input-bpu-jkk');
        const inputBpuJkm    = tr.querySelector('.input-bpu-jkm');
        const inputNcJhtBiaya = tr.querySelector('.input-noncrew-jht-biaya');
        const inputNcJhtHutang = tr.querySelector('.input-noncrew-jht-hutang');
        const inputNcJkk     = tr.querySelector('.input-noncrew-jkk');
        const inputNcJkm     = tr.querySelector('.input-noncrew-jkm');
        const inputJpBiaya   = tr.querySelector('.input-jp-biaya');
        const inputJpHutang  = tr.querySelector('.input-jp-hutang');
        
        const updateSubtotal = () => {
            tr.dataset.jenisPranota = jenisPranota || '';
            if (tr.bpjsEmployeeSnapshot) tr.bpjsEmployeeSnapshot.jenis_pranota = jenisPranota;
            const excludedFields = jenisPranota === 'jkn'
                ? ['jht_biaya', 'jht_hutang', 'jkk_tunjangan', 'jkk_hutang', 'jkm_tunjangan', 'bpu_jkk_tunjangan', 'bpu_jkm', 'noncrew_jht_biaya', 'noncrew_jht_hutang', 'noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan', 'jp_biaya', 'jp_hutang']
                : jenisPranota === 'jamsostek' ? ['bpjs_kesehatan', 'bpjs_ketenagakerjaan'] : [];
            excludedFields.forEach(field => {
                const input = tr.querySelector(`[name$="[${field}]"]`);
                if (input) { input.value = '0'; input.readOnly = true; }
            });
            BpjsJknColumns.zeroStoppedRow(tr);
            BpjsJknColumns.syncRow(tr);
            BpjsPerformance.updateGroupTotals(tr, parseIdNumber, formatNumber);
            const currentSelectedGroup = filterGroupSelect ? filterGroupSelect.value : 'all';
            const kes       = parseIdNumber(inputKes.value);
            const ket       = parseIdNumber(inputKet.value);
            const jhtB      = parseIdNumber(inputJhtBiaya.value);
            const jhtH      = parseIdNumber(inputJhtHutang.value);
            const jkk       = parseIdNumber(inputJkk.value);
            const jkm       = parseIdNumber(inputJkm.value);
            const bpuJht    = parseIdNumber(inputBpuJht.value);
            const bpuJkk    = parseIdNumber(inputBpuJkk.value);
            const bpuJkm    = parseIdNumber(inputBpuJkm.value);
            const ncJhtB    = parseIdNumber(inputNcJhtBiaya.value);
            const ncJhtH    = parseIdNumber(inputNcJhtHutang.value);
            const ncJkk     = parseIdNumber(inputNcJkk.value);
            const ncJkm     = parseIdNumber(inputNcJkm.value);
            const jpB       = parseIdNumber(inputJpBiaya.value);
            const jpH       = parseIdNumber(inputJpHutang.value);

            const rowTotal = BpjsMasterFilters.total(rumusBpjs, currentSelectedGroup, filterCabangSelect?.value || 'all', {
                jkn: kes + ket,
                ppu: jhtB + jhtH + jkk + jkm + jpB + jpH,
                bpu_crew: bpuJht + bpuJkk + bpuJkm,
                bpu_non_crew: ncJhtB + ncJhtH + ncJkk + ncJkm
            });

            subtotalText.textContent = 'Rp ' + formatNumber(rowTotal);
            if (!isGenerating && !isRefreshing) pendingUpdate.schedule();
        };

        // Format saat kehilangan fokus atau nilai berubah (oleh sistem / user)
        [inputKes, inputKet].forEach(function(input) {
            if (!input) return;
            input.addEventListener('change', function() {
                this.value = formatRounded(parseIdNumber(this.value));
                updateSubtotal();
            });
            input.addEventListener('input', updateSubtotal);
        });
        [inputJhtBiaya, inputJhtHutang, inputJkk, inputJkm, inputBpuJht, inputBpuJkk, inputBpuJkm, inputNcJhtBiaya, inputNcJhtHutang, inputNcJkk, inputNcJkm, inputJpBiaya, inputJpHutang].forEach(function(input) {
            if (!input) return;
            input.addEventListener('change', function() {
                this.value = formatNumber(parseIdNumber(this.value));
                updateSubtotal();
            });
            input.addEventListener('input', updateSubtotal);
        });

        tr.querySelector('.btn-remove').addEventListener('click', function() {
            tr.remove();
            applyFilter();
        });
        
        let $select = null;
        if (!karyawanId && typeof jQuery !== 'undefined' && typeof jQuery.fn.select2 !== 'undefined') {
            $select = jQuery(tr.querySelector('.select2')).select2({
                placeholder: "-- Pilih Karyawan --",
                width: '100%'
            });
        }

        function updateInfoBadgeJkn(kId) {
            const karyawan = karyawans.find(k => k.unique_id == kId || k.id == kId);
            BpjsPerformance.updateEmployeeInfo(tr, karyawan, parseIdNumber, formatNumber);
        }

        function calculateBpjsForKaryawan(kId, tipeJkn) {
            if (!kId) {
                inputKes.value = 0;
                inputKet.value = 0;
                updateSubtotal();
                return;
            }

            const karyawan = karyawans.find(k => k.unique_id == kId || k.id == kId);
            if (!karyawan) return;

            if (BpjsJknColumns.isStoppedWithoutException(karyawan)) {
                updateSubtotal();
                return;
            }

            let nominalKes = 0;
            let nominalKet = 0;

            if (karyawan.group_jkn && tipeJkn !== 'manual') {
                const rumus = BpjsJknColumns.findFormula(rumusBpjs, karyawan);

                if ((rumus || BpjsJknColumns.isReimbursement(karyawan)) && tipeJkn === 'tunjangan_hutang') {
                    const amounts = BpjsJknColumns.calculate(rumus, parseIdNumber(karyawan.dpp_jkn), karyawan);
                    nominalKes = amounts.contribution;
                    nominalKet = amounts.debt;
                }
            } else if (tipeJkn === 'manual') {
                nominalKes = parseIdNumber(inputKes.value);
            }

            if ((karyawan.group_bp_jamsostek || karyawan.cabang_bpjs) && tipeJkn !== 'manual') {
                const rumus = BpjsJamsostek.findFormula(rumusBpjs, karyawan);
                [inputJhtBiaya, inputJhtHutang, inputJkk, inputJkm,
                    inputBpuJht, inputBpuJkk, inputBpuJkm, inputNcJhtBiaya,
                    inputNcJhtHutang, inputNcJkk, inputNcJkm, inputJpBiaya, inputJpHutang]
                    .forEach(input => { input.value = 0; });

                if (rumus) {
                    const dppJamsostek = parseIdNumber(karyawan.dpp_bp_jamsostek);
                    let jhtBiaya = 0, jhtHutang = 0, jkkTunj = 0, jkmTunj = 0;
                    let bpuJhtVal = 0, bpuJkkTunjVal = 0, bpuJkmVal = 0;
                    let ncJhtBiayaVal = 0, ncJhtHutangVal = 0, ncJkkTunjVal = 0, ncJkmTunjVal = 0;
                    let jpBiaya = 0, jpHutang = 0;
                    
                    const formulaCategory = BpjsMasterFilters.category(rumus);

                    if (formulaCategory === 'ppu') {
                        const jhtBiayaMaster  = parseFloat(rumus.jht_biaya   || 0);
                        const jhtHutangMaster = parseFloat(rumus.jht_hutang  || 0);
                        
                        jhtHutang = (jhtHutangMaster / 100) * dppJamsostek;
                        jhtBiaya  = ((jhtBiayaMaster  / 100) * dppJamsostek) - jhtHutang;
                        
                        const jpBiayaMaster  = parseFloat(rumus.jp_biaya  || 0);
                        const jpHutangMaster = parseFloat(rumus.jp_hutang || 0);
                        const jpMaxDpp       = parseFloat(rumus.jp_max_dpp || 0);
                        const jpMaxAge       = parseFloat(rumus.jp_max_age || 0);
                        
                        // ── Hitung Usia Karyawan dari Tanggal Lahir ──
                        let usiaKaryawan = null;
                        if (karyawan.tanggal_lahir) {
                            const tglLahir = new Date(karyawan.tanggal_lahir);
                            if (!isNaN(tglLahir.getTime())) {
                                const tglPranotaInput = document.getElementById('tanggal_pranota')?.value;
                                const refDate = tglPranotaInput ? new Date(tglPranotaInput) : new Date();
                                
                                let age = refDate.getFullYear() - tglLahir.getFullYear();
                                const m = refDate.getMonth() - tglLahir.getMonth();
                                if (m < 0 || (m === 0 && refDate.getDate() < tglLahir.getDate())) {
                                    age--;
                                }
                                usiaKaryawan = age;
                            }
                        }

                        // ── Alur Logika Batas Usia & Maksimal DPP JP Group PPU ──
                        // Jika melewati batas umur yang ditentukan di rumus BPJS, PPU JP tidak dihitung (0)
                        if (jpMaxAge > 0 && usiaKaryawan !== null && usiaKaryawan >= jpMaxAge) {
                            jpBiaya  = 0;
                            jpHutang = 0;
                        } else {
                            // 1. Cek DPP BP Jamsostek apakah melebihi Maksimal DPP JP
                            let dppJp = dppJamsostek;
                            if (jpMaxDpp > 0 && dppJamsostek > jpMaxDpp) {
                                dppJp = jpMaxDpp;
                            }

                            // 2. PPU JP 1% (Hutang Karyawan)
                            jpHutang = (jpHutangMaster / 100) * dppJp;

                            // 3. PPU JP 2% (Biaya Perusahaan) = (JP Biaya % * dppJp) - PPU JP 1% (jpHutang)
                            jpBiaya = Math.max(0, ((jpBiayaMaster / 100) * dppJp) - jpHutang);
                        }

                        jkkTunj = (parseFloat(rumus.jkk_tunjangan || 0) / 100) * dppJamsostek;
                        jkmTunj = (parseFloat(rumus.jkm_tunjangan || 0) / 100) * dppJamsostek;

                    } else if (formulaCategory === 'bpu_crew') {
                        // ── BPU-CREW ────────────────────────────────────────────
                        const hutangPersen = parseFloat(rumus.hutang_persen || 0);
                        if (tipeJkn === 'tunjangan_hutang') {
                            nominalKet += (hutangPersen / 100) * dppJamsostek;
                        }

                        const crewAmounts = BpjsJamsostek.calculateCrew(rumus, karyawan.dpp_bp_jamsostek, karyawan);
                        bpuJhtVal = crewAmounts.jht;
                        bpuJkkTunjVal = crewAmounts.jkk;
                        bpuJkmVal = crewAmounts.jkm;

                    } else {
                        // ── Non BPU-CREW ─────────────────────────────────────────
                        // 1. JHT 2% Hutang / Potongan (Rp) dari Tabel DPP Tier atau Persen
                        const amounts = BpjsJamsostek.calculateNonCrew(rumus, karyawan.dpp_bp_jamsostek, karyawan);
                        ncJhtHutangVal = amounts.jhtHutang;
                        ncJhtBiayaVal = amounts.jhtBiaya;
                        ncJkkTunjVal = amounts.jkk;
                        ncJkmTunjVal = amounts.jkm;
                    }
                    
                    inputJhtBiaya.value     = formatNumber(jhtBiaya);
                    inputJhtHutang.value    = formatNumber(jhtHutang);
                    inputJkk.value          = formatNumber(jkkTunj);
                    inputJkm.value          = formatNumber(jkmTunj);
                    inputBpuJht.value       = formatNumber(bpuJhtVal);
                    inputBpuJkk.value       = formatNumber(bpuJkkTunjVal);
                    inputBpuJkm.value       = formatNumber(bpuJkmVal);
                    inputNcJhtBiaya.value   = formatNumber(ncJhtBiayaVal);
                    inputNcJhtHutang.value  = formatNumber(ncJhtHutangVal);
                    inputNcJkk.value        = formatNumber(ncJkkTunjVal);
                    inputNcJkm.value        = formatNumber(ncJkmTunjVal);
                    inputJpBiaya.value      = formatNumber(jpBiaya);
                    inputJpHutang.value     = formatNumber(jpHutang);
                }
            } else {
                inputJhtBiaya.value     = 0;
                inputJhtHutang.value    = 0;
                inputJkk.value          = 0;
                inputJkm.value          = 0;
                inputBpuJht.value       = 0;
                inputBpuJkk.value       = 0;
                inputBpuJkm.value       = 0;
                inputNcJhtBiaya.value   = 0;
                inputNcJhtHutang.value  = 0;
                inputNcJkk.value        = 0;
                inputNcJkm.value        = 0;
                inputJpBiaya.value      = 0;
                inputJpHutang.value     = 0;
            }

            if (tipeJkn !== 'manual') {
                inputKes.value = formatRounded(nominalKes);
            }
            
            inputKet.value = formatRounded(nominalKet);
            updateSubtotal();
        }

        const handleKaryawanChange = function(kId) {
            const k = karyawans.find(item => item.unique_id == kId || item.id == kId);
            BpjsJknColumns.syncEmploymentStatus(tr, k);
            const hiddenKaryawanId = tr.querySelector('.karyawan-hidden-input');
            const hiddenTipeKaryawan = tr.querySelector('.tipe-karyawan-hidden-input');

            if (k) {
                if (hiddenKaryawanId) hiddenKaryawanId.value = k.id;
                const nameDisplay = tr.querySelector('.employee-name');
                if (nameDisplay) {
                    nameDisplay.textContent = k.nama_lengkap;
                    nameDisplay.parentElement.title = k.nama_lengkap;
                }
                if (hiddenTipeKaryawan) hiddenTipeKaryawan.value = k.tipe_karyawan || 'App\\Models\\Karyawan';
                tr.dataset.karyawanId = k.id;
                tr.dataset.tipeKaryawan = k.tipe_karyawan || 'App\\Models\\Karyawan';
                tr.dataset.isSpecialCase = k.is_special_case ? '1' : '0';
                tr.dataset.uniqueId = k.unique_id || '';
                tr.dataset.namaKaryawan = (k.nama_lengkap || '').toLowerCase();
                tr.dataset.nik = k.nik || '';
                tr.dataset.nikKtp = k.nik_ktp || '';
                tr.dataset.noBpjs = k.no_bpjs || '';
                tr.dataset.groupPosisi = k.group_posisi || 'Crew';
                tr.dataset.lokasi = k.lokasi || 'JKT';
                tr.dataset.groupJkn = k.group_jkn || '';
                tr.dataset.groupJamsostek = k.group_bp_jamsostek || '';
                tr.dataset.tipeJkn = k.tipe_jkn || '';
                tr.dataset.tipeJamsostek = k.tipe_bp_jamsostek || '';
                tr.dataset.cabang = k.cabang_bpjs || '';
                tr.dataset.dppJkn = k.dpp_jkn || 0;
                tr.dataset.dppJamsostek = k.dpp_bp_jamsostek || 0;
            } else {
                if (hiddenKaryawanId) hiddenKaryawanId.value = '';
                if (hiddenTipeKaryawan) hiddenTipeKaryawan.value = 'App\\Models\\Karyawan';
                tr.dataset.karyawanId = '';
                tr.dataset.tipeKaryawan = '';
                tr.dataset.uniqueId = '';
                tr.dataset.namaKaryawan = '';
                tr.dataset.nik = '';
                tr.dataset.nikKtp = '';
                tr.dataset.noBpjs = '';
                tr.dataset.groupPosisi = '';
                tr.dataset.lokasi = '';
                tr.dataset.groupJkn = '';
                tr.dataset.groupJamsostek = '';
                tr.dataset.tipeJkn = '';
                tr.dataset.tipeJamsostek = '';
                tr.dataset.cabang = '';
                tr.dataset.dppJkn = 0;
                tr.dataset.dppJamsostek = 0;
            }
            const nikDisplay = tr.querySelector('.nik-display');
            if (nikDisplay) {
                if (k && k.nik) {
                    const statusBadge = k.tipe_label === 'Tidak Tetap' ? ' <span class="px-1 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Tidak Tetap</span>' : '';
                    nikDisplay.innerHTML = `NIK: ${k.nik} ${statusBadge}`;
                    nikDisplay.classList.remove('hidden');
                } else if (k && k.tipe_label === 'Tidak Tetap') {
                    nikDisplay.innerHTML = `<span class="px-1 py-0.5 rounded text-[9px] font-bold bg-amber-100 text-amber-800">Tidak Tetap</span>`;
                    nikDisplay.classList.remove('hidden');
                } else {
                    nikDisplay.classList.add('hidden');
                }
            }
            updateInfoBadgeJkn(kId);
            calculateBpjsForKaryawan(kId, selectTipe.value);
            applyFilter();
        };

        tr.refreshBpjs = function () {
            const uniqueId = tr.dataset.uniqueId;
            if (!uniqueId || !karyawans.some(k => k.unique_id === uniqueId)) return false;
            handleKaryawanChange(uniqueId);
            return true;
        };

        if ($select) { 
            $select.on('change', function() { handleKaryawanChange($select.val()); }); 
        } else if (!karyawanId) { 
            tr.querySelector('.select-karyawan')?.addEventListener('change', function(e) { handleKaryawanChange(e.target.value); }); 
        }

        selectTipe.addEventListener('change', function() {
            const kId = karyawanId ? karyawanId : ($select ? $select.val() : tr.querySelector('.select-karyawan')?.value);
            calculateBpjsForKaryawan(kId, this.value);
        });

        if (karyawanId) {
            selectTipe.value = 'tunjangan_hutang';
            updateInfoBadgeJkn(karyawanId);
            if (autoCalculate) {
                calculateBpjsForKaryawan(karyawanId, 'tunjangan_hutang');
            }
        }

        if (savedDetail) {
            tr.allowanceOverrides = { ...(savedDetail.tunjangan_manual || {}) };
            const amounts = BpjsSavedDetail.amounts(savedDetail);
            Object.entries(amounts).forEach(([field, value]) => {
                const input = tr.querySelector(`[name$="[${field}]"]`);
                if (input) input.value = formatNumber(value);
            });
            tr.querySelector('.bpjs-voucher-input').value = savedDetail.no_voucher || '';
            updateSubtotal();
            BpjsAllowances.updateRow(tr, container, parseIdNumber, formatNumber);
        }

        applyFilter();
    }

    // Filter event listeners
    if (filterGroupSelect) {
        filterGroupSelect.addEventListener('change', applyFilter);
    }
    if (filterCabangSelect) {
        filterCabangSelect.addEventListener('change', applyFilter);
    }
    if (searchKaryawanInput) {
        searchKaryawanInput.addEventListener('input', pendingSearch.schedule);
    }
    if (btnClearSearch) {
        btnClearSearch.addEventListener('click', () => {
            searchKaryawanInput.value = '';
            applyFilter();
            searchKaryawanInput.focus();
        });
    }

    function resetAllFilters() {
        if (filterGroupSelect) filterGroupSelect.value = 'all';
        if (filterCabangSelect) filterCabangSelect.value = 'all';
        if (searchKaryawanInput) searchKaryawanInput.value = '';
        applyFilter();
    }

    if (btnResetFilter) {
        btnResetFilter.addEventListener('click', resetAllFilters);
    }
    if (btnResetFilterEmpty) {
        btnResetFilterEmpty.addEventListener('click', resetAllFilters);
    }

    async function generateRows(items, createRow) {
        if (isGenerating || isRefreshing) return;
        const button = document.getElementById('btn-generate-all');
        const originalLabel = button?.innerHTML;
        const controls = Array.from(document.getElementById('pranota-form').querySelectorAll('button'));
        const previousDisabled = controls.map(control => control.disabled);
        const fragment = document.createDocumentFragment();
        const previousCount = rowCount;
        isGenerating = true;
        container.inert = true;
        controls.forEach(control => { control.disabled = true; });
        button?.setAttribute('aria-busy', 'true');
        rowTarget = fragment;
        rowCount = 0;
        try {
            if (typeof items === 'function') {
                if (button) button.textContent = 'Memeriksa data dan pengecualian diskon terbaru...';
                items = await items();
            }
            await processBpjsBatch(items, item => {
                createRow(item);
                const row = rowTarget.lastElementChild;
                if (row) BpjsAllowances.updateRow(row, container, parseIdNumber, formatNumber);
            }, (done, total) => {
                if (button) button.textContent = `Menghitung ${done}/${total} karyawan...`;
            });
            if (rowCount === 0) addRow(null);
            container.replaceChildren(fragment);
            return true;
        } catch (error) {
            rowCount = previousCount;
            console.error(error);
            alert('Perhitungan gagal. Data sebelumnya tetap tersedia. Silakan coba kembali.');
            return false;
        } finally {
            rowTarget = container;
            isGenerating = false;
            container.inert = false;
            controls.forEach((control, index) => { control.disabled = previousDisabled[index]; });
            if (button) { button.innerHTML = originalLabel; button.removeAttribute('aria-busy'); }
            applyFilter();
        }
    }

    btnAdd.addEventListener('click', () => addRow(null));

    const picker = document.getElementById('bpjs-employee-picker');
    const pickerJenis = document.getElementById('employee-picker-jenis');
    const pickerGroup = document.getElementById('employee-picker-group');
    const pickerSearch = document.getElementById('employee-picker-search');
    const pickerList = document.getElementById('employee-picker-list');
    const pickerAll = document.getElementById('employee-picker-all');
    const pickerAdd = document.getElementById('employee-picker-add');
    const pickerStatus = document.getElementById('employee-picker-status');
    const pickedEmployees = new Set();

    function pickerMasterRecords() {
        return rumusBpjs.filter(record => record.jenis === pickerJenis.value);
    }

    const normalizePickerLokasi = employee => String(employee.lokasi || 'JKT').trim().toUpperCase();

    function pickerGroupCandidates() {
        const existing = new Set(Array.from(container.querySelectorAll('tr.detail-row')).map(row => row.dataset.uniqueId));
        return pickerJenis.value && pickerGroup.value ? karyawans.filter(employee =>
            !existing.has(employee.unique_id)
            && BpjsMasterFilters.matches(employee, pickerMasterRecords(), pickerGroup.value)) : [];
    }

    function pickerCandidates() {
        if (!filterLokasiSelect.value) return [];
        return pickerGroupCandidates().filter(employee => filterLokasiSelect.value === 'all'
            || normalizePickerLokasi(employee) === filterLokasiSelect.value);
    }

    function renderEmployeePicker() {
        updateNewEmployeeBadges();
        const group = pickerGroup.value;
        pickerGroup.replaceChildren(new Option('-- Pilih Group BPJS --', ''));
        pickerGroup.disabled = !pickerJenis.value;
        BpjsMasterFilters.options(pickerMasterRecords(), 'group_name').forEach(value => pickerGroup.add(new Option(value, value)));
        pickerGroup.value = group;
        const location = filterLokasiSelect.value;
        filterLokasiSelect.replaceChildren(new Option('-- Pilih Lokasi --', ''));
        filterLokasiSelect.disabled = !pickerJenis.value || !pickerGroup.value;
        if (!filterLokasiSelect.disabled) {
            filterLokasiSelect.add(new Option('Semua Lokasi', 'all'));
            [...new Set(pickerGroupCandidates().map(normalizePickerLokasi))].filter(Boolean)
                .sort((a, b) => a.localeCompare(b, 'id'))
                .forEach(value => filterLokasiSelect.add(new Option(value, value)));
            filterLokasiSelect.value = location;
        }
        const candidates = pickerCandidates();
        const allowed = new Set(candidates.map(employee => employee.unique_id));
        pickedEmployees.forEach(id => { if (!allowed.has(id)) pickedEmployees.delete(id); });
        const search = pickerSearch.value.trim().toLocaleLowerCase('id');
        const visible = BpjsNewEmployee.prioritize(
            candidates.filter(employee => `${employee.nama_lengkap} ${employee.nik || ''}`.toLocaleLowerCase('id').includes(search)),
            employee => employee, document.getElementById('periode_bulan').value, document.getElementById('periode_tahun').value);
        pickerList.replaceChildren();
        visible.forEach(employee => {
            const label = document.createElement('label');
            label.className = 'flex items-center gap-2 text-sm text-gray-700';
            label.classList.toggle('bpjs-stopped-employee', BpjsJknColumns.isStoppedWithoutException(employee));
            label.classList.toggle('bpjs-special-employee', BpjsJknColumns.isSpecialCase(employee));
            label.classList.toggle('bpjs-new-employee', isNewEmployee(employee));
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.checked = pickedEmployees.has(employee.unique_id);
            checkbox.addEventListener('change', () => {
                if (checkbox.checked) pickedEmployees.add(employee.unique_id);
                else pickedEmployees.delete(employee.unique_id);
                renderEmployeePicker();
            });
            const premium = BpjsPremium.total(employee, rumusBpjs, document.getElementById('tanggal_pranota').value);
            label.append(checkbox, document.createTextNode(`${employee.nama_lengkap} — ${employee.nik || '-'} — Premi: Rp ${formatNumber(premium)}`));
            if (employee.tanggal_berhenti) label.append(document.createTextNode(' — Sudah Berhenti'));
            if (BpjsJknColumns.isSpecialCase(employee)) label.append(document.createTextNode(' — Special Case'));
            if (isNewEmployee(employee)) label.append(BpjsNewEmployee.badge());
            pickerList.append(label);
        });
        pickerAll.disabled = !visible.length;
        pickerAll.checked = visible.length > 0 && visible.every(employee => pickedEmployees.has(employee.unique_id));
        pickerAll.indeterminate = !pickerAll.checked && visible.some(employee => pickedEmployees.has(employee.unique_id));
        pickerAll.onchange = () => {
            visible.forEach(employee => {
                if (pickerAll.checked) pickedEmployees.add(employee.unique_id);
                else pickedEmployees.delete(employee.unique_id);
            });
            renderEmployeePicker();
        };
        pickerAdd.disabled = !pickedEmployees.size;
        pickerStatus.textContent = !pickerJenis.value ? 'Pilih JKN atau JAMSOSTEK terlebih dahulu.'
            : !pickerGroup.value ? 'Pilih Group BPJS terlebih dahulu.'
            : !filterLokasiSelect.value ? 'Pilih lokasi terlebih dahulu.'
            : `${visible.length} karyawan tersedia, ${pickedEmployees.size} dipilih. Karyawan yang sudah ada dalam rincian tidak ditampilkan.`;
    }

    pickerJenis.addEventListener('change', () => {
        filterLokasiSelect.value = '';
        pickerGroup.value = '';
        pickerSearch.value = '';
        pickedEmployees.clear();
        renderEmployeePicker();
        syncPickerTableFilter();
    });
    function syncPickerTableFilter() {
        filterGroupSelect.value = pickerGroup.value || 'all';
        filterCabangSelect.value = 'all';
        searchKaryawanInput.value = '';
        applyFilter();
    }
    pickerGroup.addEventListener('change', () => {
        filterLokasiSelect.value = '';
        pickedEmployees.clear();
        renderEmployeePicker();
        syncPickerTableFilter();
    });
    filterLokasiSelect.addEventListener('change', () => {
        pickedEmployees.clear();
        pickerSearch.value = '';
        renderEmployeePicker();
    });
    document.getElementById('employee-picker-reset').addEventListener('click', () => {
        if (isGenerating || isRefreshing) return;
        container.replaceChildren();
        rowCount = 0;
        pickerJenis.value = '';
        filterLokasiSelect.value = '';
        pickerGroup.value = '';
        pickerSearch.value = '';
        pickedEmployees.clear();
        renderEmployeePicker();
        resetAllFilters();
        pickerJenis.focus();
    });
    document.getElementById('tanggal_pranota').addEventListener('change', renderEmployeePicker);
    function isNewEmployee(employee) {
        return BpjsNewEmployee.matches(employee, document.getElementById('periode_bulan').value, document.getElementById('periode_tahun').value);
    }

    function updateNewEmployeeBadges() {
        const rows = Array.from(container.querySelectorAll('tr.detail-row'));
        const employees = new Map(karyawans.map(employee => [employee.unique_id, employee]));
        const ordered = BpjsNewEmployee.prioritize(rows, row => employees.get(row.dataset.uniqueId),
            document.getElementById('periode_bulan').value, document.getElementById('periode_tahun').value);
        if (ordered.some((row, index) => row !== rows[index])) {
            container.append(...ordered);
        }
        let visibleNumber = 0;
        ordered.forEach(row => {
            if (!row.classList.contains('hidden')) {
                const number = row.querySelector('.row-number');
                if (number) number.textContent = ++visibleNumber;
            }
            row.querySelectorAll('.bpjs-new-badge').forEach(badge => badge.remove());
            const employee = employees.get(row.dataset.uniqueId);
            const isNew = isNewEmployee(employee);
            row.classList.toggle('bpjs-new-employee', isNew);
            if (!isNew) return;
            const target = row.querySelector('.employee-name')?.parentElement || row.querySelector('.nik-display');
            target?.append(BpjsNewEmployee.badge());
        });
    }
    ['periode_bulan', 'periode_tahun'].forEach(id => document.getElementById(id).addEventListener('change', () => {
        karyawans = resolvePeriodValues(karyawans);
        rumusBpjs = resolvePeriodValues(rumusBpjs);
        container.querySelectorAll('tr.detail-row').forEach(row => row.refreshBpjs?.());
        renderEmployeePicker();
    }));
    container.addEventListener('change', () => queueMicrotask(updateNewEmployeeBadges));
    pickerSearch.addEventListener('input', renderEmployeePicker);
    pickerAdd.addEventListener('click', async () => {
        if (isGenerating || isRefreshing) return;
        const employees = pickerCandidates().filter(employee => pickedEmployees.has(employee.unique_id));
        if (!employees.length) return;
        isGenerating = true;
        picker.inert = true;
        container.inert = true;
        try {
            const selectedJenis = pickerJenis.value;
            await processBpjsBatch(employees, employee => addRow(employee.unique_id, true, null, selectedJenis));
            pickedEmployees.clear();
            syncPickerTableFilter();
        } finally {
            isGenerating = false;
            picker.inert = false;
            container.inert = false;
            applyFilter();
            renderEmployeePicker();
        }
    });
    new MutationObserver(renderEmployeePicker).observe(container, { childList: true });
    renderEmployeePicker();

    // Bersihkan format angka Indonesia sebelum submit
    document.getElementById('pranota-form').addEventListener('submit', function(event) {
        if (isGenerating || isRefreshing || this.bpjsSubmitting) { event.preventDefault(); return; }
        pendingSearch.flush();
        pendingUpdate.flush();
        BpjsAllowances.flush(container);
        prepareBpjsSubmission(this, parseIdNumber, rumusBpjs);
        this.bpjsSubmitting = true;
        this.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = true; });
    });
    
    document.getElementById('btn-generate-all').addEventListener('click', async () => {
        if (isGenerating || isRefreshing) return;
        const previousEmployees = karyawans;
        const previousFormulas = rumusBpjs;
        const status = document.getElementById('bpjs-refresh-status');
        status.hidden = false;
        status.textContent = 'Memeriksa daftar karyawan tanpa diskon terbaru...';
        const generated = await generateRows(async () => {
            const data = await loadBpjsData({
                url: @json($refreshPranota ? route('pranota-bpjs.refresh-data', $refreshPranota->id) : route('pranota-bpjs.create')),
            });
            karyawans = resolvePeriodValues(data.karyawans);
            rumusBpjs = resolvePeriodValues(data.rumusBpjs);
            return karyawans.filter(k => k.group_jkn || k.group_bp_jamsostek || k.cabang_bpjs);
        }, k => addRow(k.unique_id, true));
        if (generated) {
            populateGroupFilterOptions();
            populateCabangFilterOptions();
            status.textContent = 'Perhitungan selesai menggunakan daftar pengecualian diskon terbaru. Karyawan dalam daftar dihitung tanpa diskon JKK/JKM.';
        } else {
            karyawans = previousEmployees;
            rumusBpjs = previousFormulas;
            status.textContent = 'Perhitungan gagal. Data sebelumnya tetap tersedia. Coba kembali setelah koneksi pulih.';
        }
        applyFilter();
    });

    document.getElementById('btn-refresh-bpjs').addEventListener('click', async function () {
        if (isRefreshing || isGenerating) return;
        const button = this;
        const label = button.querySelector('span');
        const status = document.getElementById('bpjs-refresh-status');
        isRefreshing = true;
        container.inert = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        label.textContent = 'Memperbarui...';
        status.hidden = false;
        status.textContent = 'Mengambil data karyawan dan rumus terbaru...';
        try {
            const result = await refreshBpjsData({
                url: @json($refreshPranota ? route('pranota-bpjs.refresh-data', $refreshPranota->id) : route('pranota-bpjs.create')),
                rows: Array.from(container.querySelectorAll('tr.detail-row')),
                addEmployee(employee) { addRow(employee.unique_id, true); },
                applyData(data) {
                    karyawans = resolvePeriodValues(data.karyawans);
                    rumusBpjs = resolvePeriodValues(data.rumusBpjs);
                    container.querySelectorAll('.select-karyawan').forEach(select => {
                        const selected = select.value;
                        const previousOption = select.selectedOptions[0]?.cloneNode(true);
                        select.replaceChildren(new Option('-- Pilih Karyawan --', ''));
                        karyawans.forEach(k => select.add(new Option(k.nama_lengkap + (k.nik ? ' [' + k.nik + ']' : '') + ' (' + k.tipe_label + ')', k.unique_id)));
                        if (selected && !karyawans.some(k => k.unique_id === selected) && previousOption) select.add(previousOption);
                        select.value = selected;
                        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) jQuery(select).trigger('change.select2');
                    });
                    populateGroupFilterOptions();
                    populateCabangFilterOptions();
                }
            });
            status.textContent = result.updated + ' baris diperbarui menggunakan data terbaru.'
                + (result.removed ? ' ' + result.removed + ' baris karyawan yang tidak lagi memenuhi syarat BPJS dihapus.' : '')
                + (result.added ? ' ' + result.added + ' karyawan baru ditambahkan dan dihitung.' : '')
                + (result.skipped ? ' ' + result.skipped + ' baris dilewati (belum dipilih atau karyawan tidak tersedia).' : '');
        } catch (error) {
            status.textContent = error.message || 'Refresh gagal. Silakan coba lagi.';
        } finally {
            isRefreshing = false;
            container.inert = false;
            button.disabled = false;
            button.removeAttribute('aria-busy');
            label.textContent = 'Refresh Data';
            applyFilter();
        }
    });

    // Inisialisasi awal
    if (existingDetails.length) {
        await generateRows(existingDetails, detail => {
            const uniqueId = (detail.tipe_karyawan || 'App\\Models\\Karyawan').split('\\').pop() + '_' + detail.karyawan_id;
            addRow(uniqueId, false, detail);
        });
    }
    populateGroupFilterOptions();
    populateCabangFilterOptions();
    applyFilter();
    @if($refreshPranota)
    document.getElementById('btn-generate-all').click();
    @endif
});
</script>
@endsection
