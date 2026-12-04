@extends('layouts.app')

@section('title', 'Surat Jalan Bongkaran')


@push('styles')
<style>
    body:has(.bongkaran-page) { font-family: Arial, sans-serif; font-size: 12px; }
    body:has(.bongkaran-page) #page-content { background: #F5F7FA; }
    body:has(.bongkaran-page) > header h1 { font-family: Arial, sans-serif; font-size: 20px; }
    body:has(.bongkaran-page) #sidebar :is(a, input, .menu-text),
    body:has(.bongkaran-page) > header :is(button, a, span:not([class*="fa-"])) { font-family: Arial, sans-serif; font-size: 12px; }
    .bongkaran-page { --bongkaran-navy: #1E3A5F; --bongkaran-line: #e1e6ed; font: 12px/1.5 Arial, sans-serif; color: #344256; padding: 0; min-width: 0; }
    .bongkaran-page :is(p, span, a, button, input, select, textarea, label, table, th, td, div) { font-family: Arial, sans-serif; font-size: 12px; }
    .bongkaran-page h1 { font: 600 20px/1.4 Arial, sans-serif; color: var(--bongkaran-navy); }
    .bongkaran-page :is(h2, h3) { font: 600 16px/1.4 Arial, sans-serif; color: var(--bongkaran-navy); }
    .bongkaran-page h4 { font: 600 12px/1.5 Arial, sans-serif; color: var(--bongkaran-navy); }
    .bongkaran-page .bongkaran-heading { margin-bottom: 18px; }
    .bongkaran-page .bongkaran-heading nav { color: #8490a1; }
    .bongkaran-page .bongkaran-heading a { color: #5b718d; }
    .bongkaran-page .bongkaran-panel { border-color: var(--bongkaran-line); border-radius: 8px; background: #fff; box-shadow: 0 2px 6px rgb(30 58 95 / 4%); min-width: 0; }
    .bongkaran-page .bongkaran-panel-header { padding: 16px; border-color: var(--bongkaran-line); }
    .bongkaran-page .bongkaran-panel-header > .flex { flex-wrap: wrap; gap: 12px 20px; }
    .bongkaran-page .bongkaran-panel-header > .flex > div:first-child > .flex { margin-top: 5px; flex-wrap: wrap; gap: 6px 20px; color: #748091; }
    .bongkaran-page .bongkaran-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .bongkaran-page .bongkaran-actions :is(a, button) { min-height: 34px; padding: 7px 12px; border: 1px solid #cdd7e4; border-radius: 5px; background: #fff; color: var(--bongkaran-navy); box-shadow: none; font-weight: 500; transition: none; white-space: nowrap; }
    .bongkaran-page .bongkaran-actions > button:first-child { background: var(--bongkaran-navy); color: #fff; border-color: var(--bongkaran-navy); }
    .bongkaran-page .bongkaran-actions :is(a, button):hover { background: #edf2f8; }
    .bongkaran-page .bongkaran-actions > button:first-child:hover { background: #2b4c75; }
    .bongkaran-page .bongkaran-actions :is(svg, i) { width: 14px; height: 14px; font-size: 12px; margin-right: 6px; }
    .bongkaran-page .bongkaran-panel-body { padding: 16px; }
    .bongkaran-page .bongkaran-filters { margin-bottom: 16px; padding: 12px; background: #fafbfd; border: 1px solid #e7ebf1; border-radius: 6px; }
    .bongkaran-page .bongkaran-filters > .flex { gap: 12px; }
    .bongkaran-page .bongkaran-filters > .flex > .flex:first-child { gap: 12px 20px; }
    .bongkaran-page .bongkaran-filters .gap-3 { gap: 8px; }
    .bongkaran-page .bongkaran-filters .gap-4 { gap: 12px; }
    .bongkaran-page .bongkaran-filters .gap-4 > .flex { flex-wrap: wrap; }
    .bongkaran-page .bongkaran-filters label, .bongkaran-page .bongkaran-filters span { color: #617087; font-weight: 400; }
    .bongkaran-page input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]),
    .bongkaran-page select, .bongkaran-page textarea { min-height: 34px; padding: 7px 10px; border-color: #d5dde7; border-radius: 5px; background-color: #fff; box-shadow: none; font-size: 12px; }
    .bongkaran-page select { padding-right: 30px; }
    .bongkaran-page input:is([type="checkbox"], [type="radio"]) { width: 14px; height: 14px; color: var(--bongkaran-navy); }
    .bongkaran-page .bongkaran-filters button[type="submit"] { background: var(--bongkaran-navy); border: 1px solid var(--bongkaran-navy); border-radius: 5px; min-height: 34px; padding: 7px 12px; transition: none; }
    .bongkaran-page .bongkaran-filters .items-end > a { background: #fff; color: var(--bongkaran-navy); border: 1px solid #cdd7e4; border-radius: 5px; min-height: 34px; padding: 7px 12px; transition: none; }
    .bongkaran-page .bongkaran-filters .items-end > a:hover { background: #edf2f8; }
    .bongkaran-page .bongkaran-summary { display: flex; flex-wrap: wrap; gap: 4px 20px; padding: 10px 12px; background: #f5f7fa; border: 1px solid #e6ebf1; border-radius: 5px; color: #748091; }
    .bongkaran-page .bongkaran-summary strong { color: #536379; font-weight: 600; }
    .bongkaran-page :is(#manifestTable, #suratJalanTable) { width: 100%; min-width: 1400px; border-collapse: collapse; }
    .bongkaran-page thead th { background: #F5F7FA; color: #647184; font-size: 12px; font-weight: 600; letter-spacing: .01em; padding: 10px 12px; border-bottom: 1px solid var(--bongkaran-line); }
    .bongkaran-page :is(#manifestTable, #suratJalanTable) th { min-width: 86px; }
    .bongkaran-page :is(#manifestTable, #suratJalanTable) th:first-child { min-width: 64px; width: 64px; }
    .bongkaran-page td { padding: 10px 12px; border-color: var(--bongkaran-line); vertical-align: middle; color: #344256; line-height: 1.5; }
    .bongkaran-page tbody tr:hover { background: #f8fafc; }
    .bongkaran-page .bongkaran-pending { display: inline-flex; padding: 3px 7px; border-radius: 4px; background: #fcf3e5; color: #946b2c; font-weight: 500; }
    .bongkaran-page tbody td .text-blue-600 { color: var(--bongkaran-navy); }
    .bongkaran-page td > .inline-flex { border-radius: 4px; font-weight: 500; }
    .bongkaran-page td .bg-green-100 { background: #edf6f1; color: #34704f; }
    .bongkaran-page td .bg-gray-100 { background: #f1f3f6; color: #8b97a6; }
    .bongkaran-page :is(#manifestTable, #suratJalanTable) button.w-8 { background: var(--bongkaran-navy); border: 1px solid var(--bongkaran-navy); width: 28px; height: 28px; border-radius: 5px; box-shadow: none; transition: none; }
    .bongkaran-page :is(#manifestTable, #suratJalanTable) button.w-8:hover { background: #2b4c75; }
    .bongkaran-page [id^="dropdown-"] { border: 1px solid var(--bongkaran-line); border-radius: 6px; box-shadow: 0 4px 12px rgb(30 58 95 / 10%); }
    .bongkaran-page [id^="dropdown-"] a:not(.text-red-700) { color: var(--bongkaran-navy); }
    .bongkaran-page [id^="dropdown-"] a:hover { background: #f3f6fa; }
    .bongkaran-page :is(a, button, input, select, textarea):focus-visible { outline: 2px solid #718cac; outline-offset: 2px; box-shadow: none; }
    .bongkaran-page .overflow-x-auto::-webkit-scrollbar { height: 5px; }
    .bongkaran-page .overflow-x-auto::-webkit-scrollbar-thumb { background: #d5dde7; border-radius: 4px; }
    .bongkaran-page .bongkaran-panel-body > .border-t { margin-top: 16px; padding-top: 12px; border-color: var(--bongkaran-line); gap: 8px; }
    .bongkaran-page nav svg { width: 16px; height: 16px; }
    .bongkaran-page td[colspan] { padding: 28px 16px; }
    .bongkaran-page td[colspan] > div > svg { width: 32px; height: 32px; margin-bottom: 10px; }
    .bongkaran-page :is(#modalBuatSuratJalan, #modalEditSuratJalan, #modalBuatSuratJalanMassal) > div { border-radius: 8px; border-color: var(--bongkaran-line); box-shadow: 0 8px 30px rgb(30 58 95 / 12%); }
    .bongkaran-page :is(#modalBuatSuratJalan, #modalEditSuratJalan, #modalBuatSuratJalanMassal) button.bg-blue-600 { background: var(--bongkaran-navy); border-radius: 5px; }
    .bongkaran-page .bongkaran-date { position: relative; }
    .bongkaran-page .bongkaran-date-display { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); pointer-events: none; color: #344256; }
    .bongkaran-page .bongkaran-date input[type="date"] { color: transparent; }
    .bongkaran-page .bongkaran-date input::-webkit-datetime-edit { opacity: 0; }
    body:has(.bongkaran-page) #bulkResultOverlay { font: 12px/1.5 Arial, sans-serif; }
    body:has(.bongkaran-page) #bulkResultOverlay :is(div, button) { font-size: 12px; }
    body:has(.bongkaran-page) #bulkResultOverlay h3 { font: 600 16px/1.4 Arial, sans-serif; color: #1E3A5F; }
    body:has(.bongkaran-page) #bulkResultOverlay svg { width: 32px; height: 32px; }
    @media (max-width: 1100px) {
        .bongkaran-page .bongkaran-actions { width: 100%; }
    }
    @media (max-width: 640px) {
        .bongkaran-page .bongkaran-panel-header, .bongkaran-page .bongkaran-panel-body { padding: 12px; }
        .bongkaran-page .bongkaran-actions { gap: 6px; }
        .bongkaran-page .bongkaran-actions :is(a, button) { padding: 7px 9px; }
        .bongkaran-page .bongkaran-filters > .flex > .flex:first-child > .flex:last-child { flex-wrap: wrap; gap: 8px; }
    }
</style>
@endpush

@section('content')
<div class="bongkaran-page flex-1 p-6">
    <!-- Page Header -->
    <div class="bongkaran-heading flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Surat Jalan Bongkaran</h1>
            <nav class="flex text-sm text-gray-600 mt-1">
                <a href="{{ route('dashboard') }}" class="hover:text-blue-600">Dashboard</a>
                <span class="mx-2">/</span>
                <span class="text-gray-500">Surat Jalan Bongkaran</span>
            </nav>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-6 flex items-center">
            <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('success') }}</span>
            <button type="button" class="ml-auto text-green-600 hover:text-green-800" onclick="this.parentElement.remove()">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-6 flex items-center">
            <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span>{{ session('error') }}</span>
            <button type="button" class="ml-auto text-red-600 hover:text-red-800" onclick="this.parentElement.remove()">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    @endif

    <!-- Main Card -->
    <div class="bongkaran-panel bg-white rounded-lg shadow-sm border border-gray-200">
        <!-- Card Header -->
        <div class="bongkaran-panel-header px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Surat Jalan Bongkaran</h2>
                    <div class="flex items-center gap-4 mt-2">
                        <span class="text-sm text-gray-600">
                            <span class="font-medium">Kapal:</span> {{ $selectedKapal }}
                        </span>
                        <span class="text-sm text-gray-600">
                            <span class="font-medium">Voyage:</span> {{ $selectedVoyage }}
                        </span>
                    </div>
                </div>
                <div class="bongkaran-actions flex gap-2">
                    <button onclick="buatSuratJalanManual()" 
                            class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Tambah Surat Jalan
                    </button>
                    <button onclick="buatSuratJalanMassal()" 
                            class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Tambah Massal
                    </button>
                    <a href="{{ route('surat-jalan-bongkaran-batam.export', ['nama_kapal' => $selectedKapal, 'no_voyage' => $selectedVoyage, 'mode' => request('mode', 'manifest')] + request()->only(['search', 'types'])) }}" 
                       class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Download Excel
                    </a>
                    @can('tagihan-lolo-batam-view')
                    <a href="{{ route('tagihan-lolo-batam.index', ['tab' => 'kontainer']) }}" 
                       class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg transition-colors duration-200 shadow-sm" title="Buka Menu Tagihan LOLO Batam">
                        <i class="fas fa-boxes mr-2"></i>
                        Tagihan LOLO Batam
                    </a>
                    @endcan
                    <a href="{{ route('surat-jalan-bongkaran-batam.select-ship') }}" 
                       class="inline-flex items-center px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Ganti Kapal/Voyage
                    </a>
                </div>
            </div>
        </div>

        <!-- Card Body -->
        <div class="bongkaran-panel-body p-6">
            <!-- Search Form -->
            <form method="GET" action="{{ route('surat-jalan-bongkaran-batam.list') }}" class="bongkaran-filters mb-6">
                <input type="hidden" name="nama_kapal" value="{{ $selectedKapal }}">
                <input type="hidden" name="no_voyage" value="{{ $selectedVoyage }}">
                
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-6">
                        <!-- Mode Filter -->
                        <div class="flex items-center gap-3">
                            <label for="mode" class="text-sm font-medium text-gray-700 whitespace-nowrap">Tampilan:</label>
                            <select name="mode" id="mode" 
                                    class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    onchange="this.form.submit()">
                                <option value="manifest" {{ request('mode', 'manifest') == 'manifest' ? 'selected' : '' }}>Manifest</option>
                                <option value="surat_jalan" {{ request('mode') == 'surat_jalan' ? 'selected' : '' }}>Surat Jalan Bongkaran</option>
                            </select>
                        </div>

                        <!-- Lokasi Filter -->
                        <div class="flex items-center gap-3">
                            <label for="lokasi" class="text-sm font-medium text-gray-700 whitespace-nowrap">Lokasi:</label>
                            <select name="lokasi" id="lokasi" 
                                    class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                    onchange="this.form.submit()">
                                <option value="">Semua Lokasi</option>
                                <option value="jakarta" {{ request('lokasi') == 'jakarta' ? 'selected' : '' }}>Jakarta</option>
                                <option value="batam" {{ request('lokasi') == 'batam' ? 'selected' : '' }}>Batam</option>
                            </select>
                        </div>

                        <!-- Type Multi-select Filter -->
                        <div class="flex items-center gap-4">
                            <span class="text-sm font-medium text-gray-700">Tipe Kontainer:</span>
                            <div class="flex items-center gap-4">
                                @foreach(['LCL' => 'LCL', 'FCL BOOKING' => 'FCL Booking', 'FCL' => 'FCL', 'Cargo' => 'Cargo'] as $type => $label)
                                    <label class="inline-flex items-center cursor-pointer group">
                                        <input type="checkbox" name="types[]" value="{{ $type }}" 
                                               class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 transition-colors duration-200"
                                               {{ in_array($type, (array)request('types')) ? 'checked' : '' }}
                                               onchange="this.form.submit()">
                                        <span class="ml-2 text-sm text-gray-600 group-hover:text-blue-600 transition-colors duration-200">{{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    
                    <!-- Search and Filter Row -->
                    <div class="flex flex-col md:flex-row gap-4">
                        <div class="flex-1">
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Pencarian</label>
                            <input type="text" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" 
                                   id="search" 
                                   name="search" 
                                   placeholder="{{ request('mode') == 'surat_jalan' ? 'Cari nomor surat jalan, container, seal, term, supir, plat...' : 'Cari nomor BL, container, seal, term, kapal, voyage, barang...' }}" 
                                   value="{{ request('search') }}">
                        </div>
                        <div class="flex items-end gap-2">
                            <button type="submit" 
                                    class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                Cari
                            </button>
                            <a href="{{ route('surat-jalan-bongkaran-batam.list', ['nama_kapal' => $selectedKapal, 'no_voyage' => $selectedVoyage, 'mode' => request('mode', 'manifest')]) }}" 
                               class="inline-flex items-center px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                Reset
                            </a>
                        </div>
                    </div>
                </div>
            </form>

                    <!-- Debug Info -->
            @if(config('app.debug'))
                <div class="bongkaran-summary mb-4 p-3 bg-yellow-50 border border-yellow-200 rounded-lg text-sm">
                    <strong>Ringkasan data</strong>
                    @if(request('mode') == 'surat_jalan')
                        Total Surat Jalan: {{ $suratJalans->total() }}
                    @else
                        Total Manifest: {{ $manifests->total() }}
                    @endif
                </div>
            @endif

            <!-- Table -->
            @php
                $showKapalVoyage = empty($selectedKapal) || Str::contains(strtolower($selectedKapal), 'semua');
            @endphp
            <div class="relative">
                @if(request('mode') == 'surat_jalan')
                    <!-- Surat Jalan Bongkaran Table -->
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="suratJalanTable">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>

                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Urut</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Surat Jalan</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                @if($showKapalVoyage)
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kapal</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Voyage</th>
                                @endif
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Term</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Supir</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Plat</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Container</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type (Manifest)</th>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">LOLO</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Biaya LOLO</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Operator LOLO</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis Barang</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($suratJalans as $index => $sj)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-center">
                                        <div class="relative inline-block text-left">
                                            <button type="button" onclick="event.stopPropagation(); toggleDropdown('dropdown-sj-{{ $sj->id }}')"
                                                    class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 text-white rounded-full hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                </svg>
                                            </button>

                                            <div id="dropdown-sj-{{ $sj->id }}" class="hidden absolute left-0 z-50 mt-1 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 divide-y divide-gray-100">
                                                <div class="py-1">
                                                    @if($sj->menggunakan_lolo)
                                                        @can('tagihan-lolo-batam-create')
                                                        <a href="{{ route('tagihan-lolo-batam.create', ['bongkaran_ids' => $sj->id, 'tipe_operator' => $sj->tipe_operator_lolo ?: 'AYP', 'operator_karyawan_id' => $sj->operator_lolo_karyawan_id, 'operator' => $sj->operator_lolo_vendor]) }}"
                                                           class="group flex items-center px-3 py-2 text-xs text-emerald-700 hover:bg-emerald-50 hover:text-emerald-900">
                                                            <svg class="mr-2 h-4 w-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                            </svg>
                                                            Buat Tagihan LOLO
                                                        </a>
                                                        @endcan
                                                    @endif
                                                    <a href="#" onclick="editSuratJalan({{ $sj->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-indigo-700 hover:bg-indigo-50 hover:text-indigo-900">
                                                        <svg class="mr-2 h-4 w-4 text-indigo-400 group-hover:text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                        </svg>
                                                        Edit
                                                    </a>
                                                    <a href="#" onclick="printSJBongkaran({{ $sj->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-blue-700 hover:bg-blue-50 hover:text-blue-900">
                                                        <svg class="mr-2 h-4 w-4 text-blue-400 group-hover:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                        </svg>
                                                        Print
                                                    </a>
                                                    <a href="#" onclick="deleteSuratJalan({{ $sj->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-red-700 hover:bg-red-50 hover:text-red-900">
                                                        <svg class="mr-2 h-4 w-4 text-red-400 group-hover:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                        Hapus
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->manifest->nomor_urut ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="font-semibold text-gray-900">{{ $sj->nomor_surat_jalan ?: '-' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->tanggal_surat_jalan ? $sj->tanggal_surat_jalan->format('d/M/Y') : '-' }}</td>
                                    @if($showKapalVoyage)
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->manifest->nama_kapal ?? '-' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->manifest->no_voyage ?? '-' }}</td>
                                    @endif
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->term ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->supir ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $sj->no_plat ?: '-' }}</td>
                                    @php
                                        $noKontainer = $sj->no_kontainer ?? '';
                                        $cleanNo = str_replace([' ', '-'], '', $noKontainer);
                                        $isFreeuse = false;
                                        if ($cleanNo) {
                                            $isFreeuse = \App\Models\Kontainer::where(\DB::raw("REPLACE(REPLACE(nomor_seri_gabungan, ' ', ''), '-', '')"), $cleanNo)
                                                ->where(function($q) {
                                                    $q->where('keterangan', 'LIKE', '%FREE%USE%')
                                                      ->orWhere('vendor', 'LIKE', '%FREE%USE%');
                                                })->exists() 
                                                || \App\Models\StockKontainer::where(\DB::raw("REPLACE(REPLACE(nomor_seri_gabungan, ' ', ''), '-', '')"), $cleanNo)
                                                ->where('keterangan', 'LIKE', '%FREE%USE%')->exists();
                                        }
                                    @endphp
                                    <td class="px-4 py-3 text-sm {{ $isFreeuse ? 'font-bold text-gray-900' : 'text-gray-900' }}">
                                        <div>{{ $sj->no_kontainer ?: '-' }}</div>
                                        @if($sj->buntut_plat_kir)
                                            <div class="mt-0.5">
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium {{ $sj->buntut_asal === 'AYP' ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                                    Buntut {{ $sj->buntut_asal ?: 'AYP' }}: {{ $sj->buntut_plat_kir }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $sj->jenis_pengiriman ?: ($sj->tipe_kontainer ?: ($sj->manifest->tipe_kontainer ?? '-')) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($sj->menggunakan_lolo)
                                            <a href="{{ route('tagihan-lolo-batam.index', ['tab' => 'kontainer', 'search' => $sj->no_kontainer]) }}" 
                                               class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 border border-emerald-300 transition-colors" title="Lihat di Menu Tagihan LOLO Batam">
                                                <i class="fas fa-check mr-1 text-emerald-600"></i> LOLO
                                            </a>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-400">
                                                Tidak
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right text-sm whitespace-nowrap text-gray-900">
                                        @if($sj->menggunakan_lolo)
                                            @php
                                                preg_match('/(20|40|45)/', (string) $sj->size, $sizeMatch);
                                                $tarifLolo = $tarifLoloBatam->get($sizeMatch[1] ?? '');
                                                $tagihanLolo = $sj->tagihanLoloItem;
                                            @endphp
                                            @if($tagihanLolo)
                                                <span class="font-semibold">Rp {{ number_format($tagihanLolo->total, 0, ',', '.') }}</span>
                                                <span class="block text-xs text-gray-500">Tagihan</span>
                                            @elseif($sj->biaya_lolo !== null)
                                                <span class="font-semibold">Rp {{ number_format($sj->biaya_lolo, 0, ',', '.') }}</span>
                                                <span class="block text-xs text-gray-500">Surat jalan</span>
                                            @elseif($tarifLolo !== null)
                                                <span class="font-semibold">Rp {{ number_format($tarifLolo, 0, ',', '.') }}</span>
                                                <span class="block text-xs text-gray-500">Estimasi tarif</span>
                                            @else
                                                <span class="text-gray-400">Tarif belum tersedia</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        @include('surat-jalan-bongkaran-batam._operator-lolo', ['suratJalan' => $sj])
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $sj->lokasi ? ucfirst($sj->lokasi) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ Str::limit($sj->jenis_barang, 30) ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $showKapalVoyage ? 17 : 15 }}" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada data Surat Jalan</h3>
                                            <p class="text-gray-500">Belum ada surat jalan bongkaran yang tersedia untuk kapal dan voyage ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                @else
                    <!-- Manifest Table -->
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="manifestTable">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Surat Jalan</th>

                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Urut</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor BL</th>
                                @if($showKapalVoyage)
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kapal</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Voyage</th>
                                @endif
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nomor Container</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No Seal</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type (Manifest)</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Term</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Barang</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Penerima</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Operator LOLO</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($manifests as $index => $manifest)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-center">
                                        <div class="relative inline-block text-left">
                                            <button type="button" onclick="event.stopPropagation(); toggleDropdown('dropdown-{{ $manifest->id }}')"
                                                    class="inline-flex items-center justify-center w-8 h-8 bg-blue-600 text-white rounded-full hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                                                </svg>
                                            </button>

                                            <div id="dropdown-{{ $manifest->id }}" class="hidden absolute left-0 z-50 mt-1 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 divide-y divide-gray-100">
                                                <div class="py-1">
                                                    <!-- Opsi Buat/Tambah Surat Jalan - selalu tampil -->
                                                    <a href="#" onclick="buatSuratJalan({{ $manifest->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-indigo-700 hover:bg-indigo-50 hover:text-indigo-900">
                                                        <svg class="mr-2 h-4 w-4 text-indigo-400 group-hover:text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                                                        </svg>
                                                        @if($manifest->suratJalanBongkaranBatam)
                                                            Tambah Surat Jalan
                                                        @else
                                                            Buat Surat Jalan
                                                        @endif
                                                    </a>
                                                    
                                                    <!-- Opsi Edit - hanya tampil jika sudah ada surat jalan -->
                                                    @if($manifest->suratJalanBongkaranBatam)
                                                        <a href="#" onclick="editSuratJalan({{ $manifest->suratJalanBongkaranBatam->id }}); return false;" 
                                                           class="group flex items-center px-3 py-2 text-xs text-purple-700 hover:bg-purple-50 hover:text-purple-900">
                                                            <svg class="mr-2 h-4 w-4 text-purple-400 group-hover:text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                            </svg>
                                                            Edit Surat Jalan
                                                        </a>
                                                        <a href="#" onclick="deleteSuratJalan({{ $manifest->suratJalanBongkaranBatam->id }}); return false;" 
                                                           class="group flex items-center px-3 py-2 text-xs text-red-700 hover:bg-red-50 hover:text-red-900">
                                                            <svg class="mr-2 h-4 w-4 text-red-400 group-hover:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                            </svg>
                                                            Hapus Surat Jalan
                                                        </a>
                                                    @endif
                                                    <a href="#" onclick="printSJ({{ $manifest->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-blue-700 hover:bg-blue-50 hover:text-blue-900">
                                                        <svg class="mr-2 h-4 w-4 text-blue-400 group-hover:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                                                        </svg>
                                                        Print SJ
                                                    </a>
                                                    <a href="#" onclick="printBA({{ $manifest->id }}); return false;" 
                                                       class="group flex items-center px-3 py-2 text-xs text-green-700 hover:bg-green-50 hover:text-green-900">
                                                        <svg class="mr-2 h-4 w-4 text-green-400 group-hover:text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                        </svg>
                                                        Print BA
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        @if($manifest->suratJalanBongkaranBatam)
                                            <span class="font-semibold text-blue-600">{{ $manifest->suratJalanBongkaranBatam->nomor_surat_jalan }}</span>
                                        @else
                                            <span class="bongkaran-pending text-orange-600 font-medium">Perlu surat jalan</span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->nomor_urut ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <span class="font-semibold text-gray-900">{{ $manifest->nomor_bl ?: '-' }}</span>
                                    </td>
                                    @if($showKapalVoyage)
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->nama_kapal ?: '-' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->no_voyage ?: '-' }}</td>
                                    @endif
                                    @php
                                        $noKontainer = $manifest->nomor_kontainer ?? '';
                                        $cleanNo = str_replace([' ', '-'], '', $noKontainer);
                                        $isFreeuse = false;
                                        if ($cleanNo) {
                                            $isFreeuse = \App\Models\Kontainer::where(\DB::raw("REPLACE(REPLACE(nomor_seri_gabungan, ' ', ''), '-', '')"), $cleanNo)
                                                ->where(function($q) {
                                                    $q->where('keterangan', 'LIKE', '%FREE%USE%')
                                                      ->orWhere('vendor', 'LIKE', '%FREE%USE%');
                                                })->exists() 
                                                || \App\Models\StockKontainer::where(\DB::raw("REPLACE(REPLACE(nomor_seri_gabungan, ' ', ''), '-', '')"), $cleanNo)
                                                ->where('keterangan', 'LIKE', '%FREE%USE%')->exists();
                                        }
                                    @endphp
                                    <td class="px-4 py-3 text-sm {{ $isFreeuse ? 'font-bold text-gray-900' : 'text-gray-900' }}">{{ $manifest->nomor_kontainer ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->no_seal ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->size_kontainer ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $manifest->tipe_kontainer ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        {{ $manifest->term ? ($manifest->term_nama ? $manifest->term . ' - ' . $manifest->term_nama : $manifest->term) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ Str::limit($manifest->nama_barang, 30) ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">{{ Str::limit($manifest->penerima, 30) ?: '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900">
                                        @include('surat-jalan-bongkaran-batam._operator-lolo', ['suratJalan' => $manifest->suratJalanBongkaranBatam])
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $showKapalVoyage ? 14 : 12 }}" class="px-4 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <svg class="w-16 h-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada data Manifest</h3>
                                            <p class="text-gray-500">Belum ada data Manifest yang tersedia.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                @endif
            </div>

            <!-- Pagination -->
            @if((request('mode') == 'surat_jalan' && isset($suratJalans) && $suratJalans->hasPages()) || (request('mode') != 'surat_jalan' && isset($manifests) && $manifests->hasPages()))
                <div class="flex flex-col sm:flex-row justify-between items-center mt-6 pt-4 border-t border-gray-200">
                    <div class="text-sm text-gray-700 mb-4 sm:mb-0">
                        @if(request('mode') == 'surat_jalan')
                            Menampilkan {{ $suratJalans->firstItem() }} sampai {{ $suratJalans->lastItem() }} 
                            dari {{ $suratJalans->total() }} data
                        @else
                            Menampilkan {{ $manifests->firstItem() }} sampai {{ $manifests->lastItem() }} 
                            dari {{ $manifests->total() }} data
                        @endif
                    </div>
                    <div>
                        @if(request('mode') == 'surat_jalan')
                            {{ $suratJalans->appends(request()->query())->links() }}
                        @else
                            {{ $manifests->appends(request()->query())->links() }}
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Buat Surat Jalan -->
    <div id="modalBuatSuratJalan" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-lg bg-white">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-xl font-semibold text-gray-900">Buat Surat Jalan Bongkaran</h3>
                <button type="button" onclick="closeModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="formBuatSuratJalan" action="{{ route('surat-jalan-bongkaran-batam.store') }}" method="POST" class="mt-4" onsubmit="return handleFormSubmit(event)">
                @csrf
                <input type="hidden" name="manifest_id" id="modal_manifest_id">
                <input type="hidden" name="bl_id" id="modal_bl_id">
                <input type="hidden" name="nama_kapal" id="modal_nama_kapal" value="{{ $selectedKapal }}">
                <input type="hidden" name="no_voyage" id="modal_no_voyage" value="{{ $selectedVoyage }}">
                <input type="hidden" name="current_filter_kapal" value="{{ $selectedKapal }}">
                <input type="hidden" name="current_filter_voyage" value="{{ $selectedVoyage }}">
                
                <div class="max-h-[70vh] overflow-y-auto px-2">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Informasi Dasar -->
                        <div class="md:col-span-2">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Dasar</h4>
                        </div>

                        <!-- Nomor Surat Jalan -->
                        <div>
                            <label for="modal_nomor_surat_jalan" class="block text-sm font-medium text-gray-700 mb-1">
                                Nomor Surat Jalan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nomor_surat_jalan" id="modal_nomor_surat_jalan" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nomor surat jalan">
                        </div>

                        <!-- Tanggal Surat Jalan -->
                        <div>
                            <label for="modal_tanggal_surat_jalan" class="block text-sm font-medium text-gray-700 mb-1">
                                Tanggal Surat Jalan <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="tanggal_surat_jalan" id="modal_tanggal_surat_jalan" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Lokasi -->
                        <div>
                            <label for="modal_lokasi" class="block text-sm font-medium text-gray-700 mb-1">
                                Lokasi <span class="text-red-500">*</span>
                            </label>
                            <select name="lokasi" id="modal_lokasi" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih Lokasi</option>
                                <option value="jakarta">Jakarta</option>
                                <option value="batam" selected>Batam</option>
                            </select>
                        </div>

                        <!-- Lanjut Muat -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Lanjut Muat</label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" name="lanjut_muat" value="tidak" checked
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Tidak</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="lanjut_muat" value="ya"
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Ya</span>
                                </label>
                            </div>
                        </div>

                        <!-- Nomor Surat Jalan Sebelumnya -->
                        <div id="modal_nomor_sj_sebelumnya_wrapper" style="display: none;">
                            <label for="modal_nomor_sj_sebelumnya" class="block text-sm font-medium text-gray-700 mb-1">
                                Nomor Surat Jalan Sebelumnya <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nomor_sj_sebelumnya" id="modal_nomor_sj_sebelumnya"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nomor surat jalan sebelumnya">
                            <p class="mt-1 text-xs text-blue-600">Wajib diisi jika memilih lanjut muat</p>
                        </div>

                        <!-- Term -->
                        <div>
                            <label for="modal_term" class="block text-sm font-medium text-gray-700 mb-1">Term</label>
                            <select name="term" id="modal_term"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih term</option>
                                @foreach($terms as $term)
                                    <option value="{{ $term->kode }}">{{ $term->kode }} - {{ $term->nama_status }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Aktifitas -->
                        <div>
                            <label for="modal_aktifitas" class="block text-sm font-medium text-gray-700 mb-1">Aktifitas</label>
                            <select name="aktifitas" id="modal_aktifitas"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih aktifitas</option>
                                @foreach($masterKegiatans as $kegiatan)
                                    <option value="{{ $kegiatan->nama_kegiatan }}">{{ $kegiatan->nama_kegiatan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Menggunakan LOLO -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Menggunakan LOLO <span class="text-red-500">*</span>
                            </label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" name="menggunakan_lolo" value="tidak" onchange="toggleLoloOperator('create')" required
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Tidak</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="menggunakan_lolo" value="ya" onchange="toggleLoloOperator('create')" required
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Ya</span>
                                </label>
                            </div>
                        </div>

                        <div id="create_lolo_operator_fields" class="hidden md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                            <div>
                                <label for="create_tipe_operator_lolo" class="block text-sm font-medium text-gray-700 mb-1">Jenis Operator LOLO <span class="text-red-500">*</span></label>
                                <select id="create_tipe_operator_lolo" name="tipe_operator_lolo" onchange="toggleLoloOperator('create')" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    <option value="">Pilih jenis operator</option>
                                    <option value="AYP">Operator AYP</option>
                                    <option value="VENDOR">Vendor</option>
                                </select>
                            </div>
                            <div id="create_lolo_karyawan_fields" class="hidden">
                                <label for="create_operator_lolo_karyawan_id" class="block text-sm font-medium text-gray-700 mb-1">Nama Operator <span class="text-red-500">*</span></label>
                                <select id="create_operator_lolo_karyawan_id" name="operator_lolo_karyawan_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    <option value="">Pilih operator</option>
                                    @foreach($karyawanOperators as $operator)
                                        <option value="{{ $operator->id }}">{{ $operator->nama_lengkap }}{{ $operator->pekerjaan ? ' ('.$operator->pekerjaan.')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="create_lolo_vendor_fields" class="hidden">
                                <label for="create_operator_lolo_vendor" class="block text-sm font-medium text-gray-700 mb-1">Nama Vendor <span class="text-red-500">*</span></label>
                                <input id="create_operator_lolo_vendor" name="operator_lolo_vendor" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Ketik nama vendor">
                            </div>
                            <div class="md:col-span-2">
                                <label for="create_biaya_lolo" class="block text-sm font-medium text-gray-700 mb-1">Biaya LOLO</label>
                                <div class="flex"><span class="px-3 py-2 bg-gray-100 border border-r-0 border-gray-300 rounded-l-lg text-sm">Rp</span><input id="create_biaya_lolo" name="biaya_lolo" type="text" inputmode="numeric" class="w-full px-3 py-2 border border-gray-300 rounded-r-lg text-sm" placeholder="0"></div>
                                <p id="create_biaya_lolo_hint" class="mt-1 text-xs text-indigo-700">Tarif terisi otomatis berdasarkan ukuran kontainer.</p>
                            </div>
                        </div>

                        <!-- Informasi Penerimaan -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Pengiriman</h4>
                        </div>

                        <!-- Pengirim -->
                        <div>
                            <label for="modal_pengirim" class="block text-sm font-medium text-gray-700 mb-1">Pengirim</label>
                            <input type="text" name="pengirim" id="modal_pengirim"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nama pengirim">
                        </div>

                        <!-- Penerima -->
                        <div>
                            <label for="modal_penerima" class="block text-sm font-medium text-gray-700 mb-1">Penerima</label>
                            <input type="text" name="penerima" id="modal_penerima"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nama penerima">
                        </div>

                        <!-- Jenis Barang -->
                        <div>
                            <label for="modal_jenis_barang" class="block text-sm font-medium text-gray-700 mb-1">Jenis Barang</label>
                            <input type="text" name="jenis_barang" id="modal_jenis_barang"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan jenis barang">
                        </div>

                        <!-- Tujuan Alamat -->
                        <div>
                            <label for="modal_tujuan_alamat" class="block text-sm font-medium text-gray-700 mb-1">Tujuan Alamat</label>
                            <input type="text" name="tujuan_alamat" id="modal_tujuan_alamat"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan tujuan alamat">
                        </div>

                        <!-- Tujuan Pengiriman -->
                        <div class="flex flex-col gap-4">
                            <div>
                                <label for="modal_tujuan_pengambilan" class="block text-sm font-medium text-gray-700 mb-1">Tujuan Pengiriman</label>
                                <select name="tujuan_pengambilan" id="modal_tujuan_pengambilan"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Pilih tujuan pengiriman</option>
                                    @foreach($tujuanKegiatanUtamas as $tujuan)
                                        <option value="{{ $tujuan->ke }}" 
                                                data-uang-jalan-20="{{ $tujuan->uang_jalan_20ft ?? 0 }}" 
                                                data-uang-jalan-40="{{ $tujuan->uang_jalan_40ft ?? 0 }}">
                                            {{ $tujuan->ke }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- Gudang Tujuan -->
                            <div>
                                <label for="modal_gudang_tujuan" class="block text-sm font-medium text-gray-700 mb-1">Gudang Tujuan <span class="text-red-500">*</span></label>
                                <select name="gudang_tujuan" id="modal_gudang_tujuan"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                                    <option value="">Pilih gudang tujuan</option>
                                    @foreach($gudangs ?? [] as $gudang)
                                        <option value="{{ $gudang->id }}">
                                            {{ $gudang->nama_gudang }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Ring -->
                            <div>
                                <label for="modal_ring" class="block text-sm font-medium text-gray-700 mb-1">Ring</label>
                                <input type="text" name="ring" id="modal_ring" readonly
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Ring otomatis terisi">
                            </div>
                            
                            <!-- Full/Empty Radio (Visible for Batam) -->
                            <div id="modal_f_e_wrapper" class="hidden">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Status Muatan (F/E)</label>
                                <div class="flex space-x-4">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="f_e" value="Full" checked class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm text-gray-700">Full</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="f_e" value="Empty" class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm text-gray-700">Empty</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Jenis Pengiriman -->
                        <div>
                            <label for="modal_jenis_pengiriman" class="block text-sm font-medium text-gray-700 mb-1">Jenis Pengiriman</label>
                            <select name="jenis_pengiriman" id="modal_jenis_pengiriman"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih jenis pengiriman</option>
                                <option value="FCL">FCL</option>
                                <option value="LCL">LCL</option>
                                <option value="Cargo">Cargo</option>
                            </select>
                        </div>

                        <!-- Tanggal Ambil Barang -->
                        <div>
                            <label for="modal_tanggal_ambil_barang" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Ambil Barang</label>
                            <input type="date" name="tanggal_ambil_barang" id="modal_tanggal_ambil_barang"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Informasi Personal -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Personal</h4>
                        </div>

                        <!-- Supir -->
                        <div>
                            <label for="modal_supir" class="block text-sm font-medium text-gray-700 mb-1">Supir</label>
                            <select name="supir" id="modal_supir"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih supir</option>
                                @foreach($karyawanSupirs as $supir)
                                    <option value="{{ $supir->nama_panggilan }}" data-plat="{{ $supir->plat }}">
                                        {{ $supir->nama_panggilan }} ({{ $supir->nama_lengkap }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-blue-600">Nomor plat akan terisi otomatis saat memilih supir</p>
                        </div>

                        <!-- No Plat -->
                        <div>
                            <label for="modal_no_plat" class="block text-sm font-medium text-gray-700 mb-1">No Plat</label>
                            <input type="text" name="no_plat" id="modal_no_plat"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nomor plat">
                        </div>



                        <!-- Informasi Container -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Container</h4>
                        </div>

                        <!-- No Kontainer -->
                        <div>
                            <label for="modal_no_kontainer" class="block text-sm font-medium text-gray-700 mb-1">No Kontainer</label>
                            <input type="text" name="no_kontainer" id="modal_no_kontainer" readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50 text-gray-700">
                        </div>

                        <!-- No Seal -->
                        <div>
                            <label for="modal_no_seal" class="block text-sm font-medium text-gray-700 mb-1">No Seal</label>
                            <input type="text" name="no_seal" id="modal_no_seal" readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50 text-gray-700">
                        </div>

                        <!-- Nomor BL -->
                        <div>
                            <label for="modal_no_bl" class="block text-sm font-medium text-gray-700 mb-1">Nomor BL</label>
                            <input type="text" name="no_bl" id="modal_no_bl" readonly
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50 text-gray-700">
                        </div>

                        <!-- Size Kontainer -->
                        <div>
                            <label for="modal_size" class="block text-sm font-medium text-gray-700 mb-1">Size Kontainer</label>
                            <select name="size" id="modal_size"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih size kontainer</option>
                                <option value="20">20</option>
                                <option value="20ft">20ft</option>
                                <option value="40">40</option>
                                <option value="40ft">40ft</option>
                                <option value="40hc">40hc</option>
                            </select>
                        </div>

                        <!-- Buntut Berasal Dari -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Buntut Berasal Dari</label>
                            <div class="flex space-x-4 mt-2">
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="radio" name="buntut_asal" id="modal_buntut_asal_ayp" value="AYP" checked class="form-radio text-blue-600 focus:ring-blue-500" onchange="toggleBuntutSource('AYP', 'create')">
                                    <span class="ml-2 text-sm text-gray-700 font-medium">AYP</span>
                                </label>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="radio" name="buntut_asal" id="modal_buntut_asal_pb" value="PB" class="form-radio text-blue-600 focus:ring-blue-500" onchange="toggleBuntutSource('PB', 'create')">
                                    <span class="ml-2 text-sm text-gray-700 font-medium">PB</span>
                                </label>
                            </div>
                        </div>

                        <!-- PLAT / KIR Buntut -->
                        <div>
                            <label id="modal_buntut_label" for="modal_buntut_search_input" class="block text-sm font-medium text-gray-700 mb-1">
                                PLAT / KIR Buntut (AYP)
                            </label>
                            
                            <!-- Container jika AYP: Searchable Dropdown -->
                            <div id="wrapper_buntut_ayp_create" class="relative">
                                <div class="relative">
                                    <input type="text" id="modal_buntut_search_input"
                                           class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white"
                                           placeholder="Pilih atau cari PLAT / KIR Buntut..."
                                           autocomplete="off">
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 cursor-pointer text-gray-400 hover:text-gray-600" id="modal_buntut_toggle_btn">
                                        <svg id="modal_buntut_arrow" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Dropdown Options List -->
                                <div id="modal_buntut_options_list"
                                     class="absolute z-50 w-full mt-1 bg-white border border-gray-200 shadow-xl max-h-60 rounded-lg py-1 text-sm overflow-y-auto hidden">
                                    @if(isset($buntutAypList) && $buntutAypList->count() > 0)
                                        <div class="px-3 py-1.5 text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 sticky top-0 z-10">
                                            Buntut AYP (KIR / PLAT)
                                        </div>
                                        @foreach($buntutAypList as $b)
                                            @php
                                                $plat = trim($b->nomor_polisi ?? '');
                                                $kir = trim($b->no_kir ?? '');
                                                $val = ($plat && $plat !== '-' && $plat !== '0' && $kir && $kir !== '-') 
                                                    ? "$plat / $kir" 
                                                    : ($plat && $plat !== '-' && $plat !== '0' ? $plat : $kir);
                                                $desc = $b->jenis ? " ({$b->jenis})" : '';
                                                $fullLabel = $val . $desc;
                                            @endphp
                                            @if($val)
                                                <div class="modal-buntut-opt px-3 py-2 cursor-pointer hover:bg-blue-50 text-gray-800 transition-colors flex items-center justify-between"
                                                     data-value="{{ $val }}"
                                                     data-label="{{ $fullLabel }}"
                                                     data-search="{{ strtolower($fullLabel) }}">
                                                    <span>{{ $fullLabel }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    @endif
                                    @if(isset($chasisBatamList) && $chasisBatamList->count() > 0)
                                        <div class="px-3 py-1.5 text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 sticky top-0 z-10">
                                            Chasis Batam AYP
                                        </div>
                                        @foreach($chasisBatamList as $c)
                                            @php
                                                $fullLabel = $c->kode . ($c->tipe ? " ({$c->tipe})" : '');
                                            @endphp
                                            <div class="modal-buntut-opt px-3 py-2 cursor-pointer hover:bg-blue-50 text-gray-800 transition-colors flex items-center justify-between"
                                                 data-value="{{ $c->kode }}"
                                                 data-label="{{ $fullLabel }}"
                                                 data-search="{{ strtolower($fullLabel) }}">
                                                <span>{{ $fullLabel }}</span>
                                            </div>
                                        @endforeach
                                    @endif
                                    <div id="modal_buntut_empty" class="hidden px-4 py-3 text-xs text-gray-400 text-center italic">
                                        Tidak ada PLAT / KIR Buntut yang cocok
                                    </div>
                                </div>
                            </div>

                            <!-- Container jika PB: Input Manual -->
                            <div id="wrapper_buntut_pb_create" class="hidden">
                                <input type="text" id="modal_buntut_plat_kir_input"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Masukkan PLAT / KIR buntut secara manual"
                                       oninput="document.getElementById('modal_buntut_plat_kir').value = this.value">
                            </div>

                            <input type="hidden" name="buntut_plat_kir" id="modal_buntut_plat_kir" value="">
                        </div>

                        <!-- Informasi Packaging -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Packaging</h4>
                        </div>

                        <!-- Karton -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Karton</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="karton" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="karton" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Plastik -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Plastik</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="plastik" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="plastik" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Terpal -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Terpal</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="terpal" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="terpal" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Empty space for alignment -->
                        <div></div>

                        <!-- Informasi Keuangan -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Keuangan</h4>
                        </div>

                        <!-- RIT -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">RIT</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="rit" value="menggunakan_rit" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Menggunakan RIT</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="rit" value="tidak_menggunakan_rit" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Tidak Menggunakan RIT</span>
                                </label>
                            </div>
                        </div>

                        <!-- Uang Jalan -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Uang Jalan</label>
                            <div class="flex space-x-2">
                                <div class="flex space-x-4">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="uang_jalan_type" value="full" class="form-radio text-blue-600" checked>
                                        <span class="ml-2 text-sm">Full</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="uang_jalan_type" value="setengah" class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm">Setengah</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Uang Jalan Nominal -->
                        <div class="md:col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label for="modal_uang_jalan_nominal" class="block text-sm font-medium text-gray-700">Nominal Uang Jalan</label>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="tanpa_uang_jalan" id="modal_tanpa_uang_jalan" value="1" class="form-checkbox text-blue-600 rounded">
                                    <span class="ml-2 text-sm font-medium text-gray-700">Tidak Menggunakan Uang Jalan</span>
                                </label>
                            </div>
                            <input type="number" name="uang_jalan_nominal" id="modal_uang_jalan_nominal"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nominal uang jalan" min="0" step="1">
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex justify-end gap-3 mt-4 pt-3 border-t">
                    <button type="button" onclick="closeModal()"
                            class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitModal"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <span id="btnSubmitText">Simpan Surat Jalan</span>
                        <span id="btnSubmitLoading" class="hidden">
                            <svg class="animate-spin h-4 w-4 inline-block mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Buat Surat Jalan Massal -->
    <div id="modalBuatSuratJalanMassal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-5 mx-auto p-5 border w-11/12 max-w-6xl shadow-lg rounded-lg bg-white">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b">
                <div>
                    <h3 class="text-xl font-semibold text-gray-900">Buat Surat Jalan Massal</h3>
                    <p class="text-sm text-gray-500 mt-1">
                        Kapal: <strong>{{ $selectedKapal }}</strong> | Voyage: <strong>{{ $selectedVoyage }}</strong>
                    </p>
                </div>
                <button type="button" onclick="closeBulkModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="mt-4 max-h-[80vh] overflow-y-auto px-1">
                <!-- Alert area for bulk modal -->
                <div id="bulkModalAlertArea"></div>

                <!-- Shared Fields -->
                <div class="hidden">
                    <!-- Lokasi -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Lokasi</label>
                        <select id="bulk_lokasi" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="batam" selected>Batam</option>
                            <option value="jakarta">Jakarta</option>
                        </select>
                    </div>

                    <!-- Tujuan Pengiriman -->
                    <div>
                        <label for="bulk_tujuan_pengambilan" class="block text-sm font-medium text-gray-700 mb-1">Tujuan Pengiriman</label>
                        <select id="bulk_tujuan_pengambilan" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">Pilih tujuan pengiriman</option>
                        </select>
                    </div>

                    <!-- Status Muatan (F/E) -->
                    <div id="bulk_f_e_wrapper" class="hidden">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status Muatan (F/E)</label>
                        <div class="flex space-x-4 py-2">
                            <label class="inline-flex items-center">
                                <input type="radio" name="bulk_f_e" value="Full" class="form-radio text-indigo-600" checked>
                                <span class="ml-2 text-sm text-gray-700">Full</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" name="bulk_f_e" value="Empty" class="form-radio text-indigo-600">
                                <span class="ml-2 text-sm text-gray-700">Empty</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Guide -->
                <div class="mb-4 p-3 bg-indigo-50 border border-indigo-200 rounded-lg">
                    <h4 class="text-sm font-semibold text-indigo-800 mb-2">
                        <svg class="w-4 h-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Panduan Format Data (Semicolon-separated / Dipisahkan Titik Koma)
                    </h4>
                    <p class="text-xs text-indigo-700 mb-1">Setiap baris = 1 surat jalan. Kolom dipisahkan dengan <strong>Titik Koma (;)</strong>.</p>
                    @if(empty($selectedVoyage))
                    <div class="bg-white rounded px-3 py-2 text-xs text-indigo-900 font-mono overflow-x-auto border border-indigo-100">
                        No SJ ; Tanggal ; No Kontainer / BL ; Supir ; No Plat ; Sumber Buntut (AYP/PB) ; No PLAT/ KIR (AYP) ; No PLAT/KIR (PB) ; Aktifitas ; Lokasi ; Tujuan Pengiriman ; F/E (Full/Empty) ; Menggunakan LOLO (Ya/Tidak) ; No Voyage
                    </div>
                    <p class="text-xs text-indigo-600 mt-1">
                        <strong>Contoh:</strong> SJ-001;2026-06-27;CONT123;ANDI;B1234XX;AYP;BP 9000 AY; ;Bongkar;batam;Batu Ampar (PB);Full;Ya;VOY123
                    </p>
                    <p class="text-xs text-indigo-600 mt-1 italic">
                        *Untuk tujuan dengan ekspedisi ganda, tambahkan dalam kurung untuk membedakan, misal: <strong>Batu Ampar (PB)</strong> atau <strong>Batu Ampar (AYP)</strong>.
                    </p>
                    @else
                    <div class="bg-white rounded px-3 py-2 text-xs text-indigo-900 font-mono overflow-x-auto border border-indigo-100">
                        No SJ ; Tanggal ; No Kontainer / BL ; Supir ; No Plat ; Sumber Buntut (AYP/PB) ; No PLAT/ KIR (AYP) ; No PLAT/KIR (PB) ; Aktifitas ; Lokasi ; Tujuan Pengiriman ; F/E (Full/Empty) ; Menggunakan LOLO (Ya/Tidak)
                    </div>
                    <p class="text-xs text-indigo-600 mt-1">
                        <strong>Contoh:</strong> SJ-001;2026-06-27;CONT123;ANDI;B1234XX;AYP;BP 9000 AY; ;Bongkar;batam;Batu Ampar (PB);Full;Ya
                    </p>
                    <p class="text-xs text-indigo-600 mt-1 italic">
                        *Untuk tujuan dengan ekspedisi ganda, tambahkan dalam kurung untuk membedakan, misal: <strong>Batu Ampar (PB)</strong> atau <strong>Batu Ampar (AYP)</strong>.
                    </p>
                    @endif
                </div>

                <!-- Textarea Input -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Data Surat Jalan <span class="text-red-500">*</span>
                        <span class="text-xs text-gray-400 ml-2 font-normal">(dipisahkan titik koma)</span>
                    </label>
                    <textarea id="bulkTextarea" rows="10"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm font-mono focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"
                              placeholder="Masukkan data di sini...&#10;SJ-001;2026-06-27;CONT123;ANDI;B1234XX;AYP;BP 9000 AY; ;Bongkar;batam;Batu Ampar (PB);Full;Ya&#10;SJ-002;2026-06-27;CONT456;DEDI;B5678YY;PB; ;PB-123;Bongkar;batam;Batu Ampar (PB);Full;Tidak"></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center gap-3 mb-4">
                    <button type="button" onclick="parseBulkData()"
                            class="inline-flex items-center px-4 py-2 bg-indigo-100 hover:bg-indigo-200 text-indigo-800 text-sm font-medium rounded-lg transition-colors duration-200">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        Parse & Preview
                    </button>
                    <span id="bulkParseInfo" class="text-sm text-gray-500"></span>
                </div>

                <!-- Preview Table -->
                <div id="bulkPreviewContainer" class="hidden mb-4">
                    <h4 class="text-sm font-semibold text-gray-800 mb-2">Preview Data</h4>
                    <div class="overflow-x-auto border border-gray-200 rounded-lg">
                        <table class="min-w-full divide-y divide-gray-200 text-xs" id="bulkPreviewTable">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">#</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">No SJ</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">No Kontainer / BL</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Supir</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">No Plat</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Sumber Buntut</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">PLAT/KIR (AYP)</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">PLAT/KIR (PB)</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Aktifitas</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Tujuan Pengiriman</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">F/E</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">LOLO</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">Biaya</th>
                                    @if(empty($selectedVoyage))
                                    <th class="px-3 py-2 text-left font-medium text-gray-500 uppercase tracking-wider">No Voyage</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody id="bulkPreviewBody" class="bg-white divide-y divide-gray-100">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="flex justify-end gap-3 mt-4 pt-3 border-t">
                <button type="button" onclick="closeBulkModal()"
                        class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                    Batal
                </button>
                <button type="button" id="btnSubmitBulk" onclick="submitBulkSuratJalan()" disabled
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 disabled:bg-gray-400 disabled:cursor-not-allowed text-white text-sm font-medium rounded-lg transition-colors duration-200">
                    <span id="btnBulkSubmitText">Simpan Semua</span>
                    <span id="btnBulkSubmitLoading" class="hidden">
                        <svg class="animate-spin h-4 w-4 inline-block mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Menyimpan...
                    </span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Edit Surat Jalan -->
    <div id="modalEditSuratJalan" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-4xl shadow-lg rounded-lg bg-white">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-3 border-b">
                <h3 class="text-xl font-semibold text-gray-900">Edit Surat Jalan Bongkaran</h3>
                <button type="button" onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600 text-2xl">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>

            <!-- Modal Body -->
            <form id="formEditSuratJalan" method="POST" class="mt-4" onsubmit="return handleEditFormSubmit(event)">
                @csrf
                @method('PUT')
                <input type="hidden" name="surat_jalan_id" id="edit_modal_surat_jalan_id">
                <input type="hidden" name="manifest_id" id="edit_modal_manifest_id">
                <input type="hidden" name="bl_id" id="edit_modal_bl_id">
                <input type="hidden" name="nama_kapal" id="edit_modal_nama_kapal" value="{{ $selectedKapal }}">
                <input type="hidden" name="no_voyage" id="edit_modal_no_voyage" value="{{ $selectedVoyage }}">
                <input type="hidden" name="current_filter_kapal" value="{{ $selectedKapal }}">
                <input type="hidden" name="current_filter_voyage" value="{{ $selectedVoyage }}">
                
                <div class="max-h-[70vh] overflow-y-auto px-2">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Informasi Dasar -->
                        <div class="md:col-span-2">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Dasar</h4>
                        </div>

                        <!-- Nomor Surat Jalan -->
                        <div>
                            <label for="edit_modal_nomor_surat_jalan" class="block text-sm font-medium text-gray-700 mb-1">
                                Nomor Surat Jalan <span class="text-red-500">*</span>
                            </label>
                            <input type="text" name="nomor_surat_jalan" id="edit_modal_nomor_surat_jalan" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nomor surat jalan">
                        </div>

                        <!-- Lokasi -->
                        <div>
                            <label for="edit_modal_lokasi" class="block text-sm font-medium text-gray-700 mb-1">
                                Lokasi <span class="text-red-500">*</span>
                            </label>
                            <select name="lokasi" id="edit_modal_lokasi" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih Lokasi</option>
                                <option value="jakarta">Jakarta</option>
                                <option value="batam">Batam</option>
                            </select>
                        </div>

                        <!-- Tanggal Surat Jalan -->
                        <div>
                            <label for="edit_modal_tanggal_surat_jalan" class="block text-sm font-medium text-gray-700 mb-1">
                                Tanggal Surat Jalan <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="tanggal_surat_jalan" id="edit_modal_tanggal_surat_jalan" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Term -->
                        <div>
                            <label for="edit_modal_term" class="block text-sm font-medium text-gray-700 mb-1">Term</label>
                            <select name="term" id="edit_modal_term"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih term</option>
                                @foreach($terms as $term)
                                    <option value="{{ $term->kode }}">{{ $term->kode }} - {{ $term->nama_status }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Aktifitas -->
                        <div>
                            <label for="edit_modal_aktifitas" class="block text-sm font-medium text-gray-700 mb-1">Aktifitas</label>
                            <select name="aktifitas" id="edit_modal_aktifitas"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih aktifitas</option>
                                @foreach($masterKegiatans as $kegiatan)
                                    <option value="{{ $kegiatan->nama_kegiatan }}">{{ $kegiatan->nama_kegiatan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Menggunakan LOLO -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Menggunakan LOLO <span class="text-red-500">*</span>
                            </label>
                            <div class="flex space-x-4">
                                <label class="flex items-center">
                                    <input type="radio" name="menggunakan_lolo" id="edit_modal_menggunakan_lolo_tidak" value="tidak" onchange="toggleLoloOperator('edit')" required
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Tidak</span>
                                </label>
                                <label class="flex items-center">
                                    <input type="radio" name="menggunakan_lolo" id="edit_modal_menggunakan_lolo_ya" value="ya" onchange="toggleLoloOperator('edit')" required
                                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <span class="ml-2 text-sm text-gray-700">Ya</span>
                                </label>
                            </div>
                        </div>

                        <div id="edit_lolo_operator_fields" class="hidden md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4 rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                            <div>
                                <label for="edit_tipe_operator_lolo" class="block text-sm font-medium text-gray-700 mb-1">Jenis Operator LOLO <span class="text-red-500">*</span></label>
                                <select id="edit_tipe_operator_lolo" name="tipe_operator_lolo" onchange="toggleLoloOperator('edit')" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    <option value="">Pilih jenis operator</option>
                                    <option value="AYP">Operator AYP</option>
                                    <option value="VENDOR">Vendor</option>
                                </select>
                            </div>
                            <div id="edit_lolo_karyawan_fields" class="hidden">
                                <label for="edit_operator_lolo_karyawan_id" class="block text-sm font-medium text-gray-700 mb-1">Nama Operator <span class="text-red-500">*</span></label>
                                <select id="edit_operator_lolo_karyawan_id" name="operator_lolo_karyawan_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    <option value="">Pilih operator</option>
                                    @foreach($karyawanOperators as $operator)
                                        <option value="{{ $operator->id }}">{{ $operator->nama_lengkap }}{{ $operator->pekerjaan ? ' ('.$operator->pekerjaan.')' : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="edit_lolo_vendor_fields" class="hidden">
                                <label for="edit_operator_lolo_vendor" class="block text-sm font-medium text-gray-700 mb-1">Nama Vendor <span class="text-red-500">*</span></label>
                                <input id="edit_operator_lolo_vendor" name="operator_lolo_vendor" type="text" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" placeholder="Ketik nama vendor">
                            </div>
                            <div class="md:col-span-2">
                                <label for="edit_biaya_lolo" class="block text-sm font-medium text-gray-700 mb-1">Biaya LOLO</label>
                                <div class="flex"><span class="px-3 py-2 bg-gray-100 border border-r-0 border-gray-300 rounded-l-lg text-sm">Rp</span><input id="edit_biaya_lolo" name="biaya_lolo" type="text" inputmode="numeric" class="w-full px-3 py-2 border border-gray-300 rounded-r-lg text-sm" placeholder="0"></div>
                                <p id="edit_biaya_lolo_hint" class="mt-1 text-xs text-indigo-700">Tarif terisi otomatis berdasarkan ukuran kontainer.</p>
                            </div>
                        </div>

                        <!-- Informasi Pengiriman -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Pengiriman</h4>
                        </div>

                        <!-- Pengirim -->
                        <div>
                            <label for="edit_modal_pengirim" class="block text-sm font-medium text-gray-700 mb-1">Pengirim</label>
                            <input type="text" name="pengirim" id="edit_modal_pengirim"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nama pengirim">
                        </div>

                        <!-- Penerima -->
                        <div>
                            <label for="edit_modal_penerima" class="block text-sm font-medium text-gray-700 mb-1">Penerima</label>
                            <input type="text" name="penerima" id="edit_modal_penerima"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nama penerima">
                        </div>

                        <!-- Jenis Barang -->
                        <div>
                            <label for="edit_modal_jenis_barang" class="block text-sm font-medium text-gray-700 mb-1">Jenis Barang</label>
                            <input type="text" name="jenis_barang" id="edit_modal_jenis_barang"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Tujuan Alamat -->
                        <div>
                            <label for="edit_modal_tujuan_alamat" class="block text-sm font-medium text-gray-700 mb-1">Tujuan Alamat</label>
                            <input type="text" name="tujuan_alamat" id="edit_modal_tujuan_alamat"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan tujuan alamat">
                        </div>

                        <!-- Tujuan Pengambilan -->
                        <div class="flex flex-col gap-4">
                            <div>
                                <label for="edit_modal_tujuan_pengambilan" class="block text-sm font-medium text-gray-700 mb-1">Tujuan Pengiriman</label>
                                <select name="tujuan_pengambilan" id="edit_modal_tujuan_pengambilan"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Pilih tujuan pengiriman</option>
                                    @foreach($tujuanKegiatanUtamas as $tujuan)
                                        <option value="{{ $tujuan->ke }}" 
                                                data-uang-jalan-20="{{ $tujuan->uang_jalan_20ft ?? 0 }}" 
                                                data-uang-jalan-40="{{ $tujuan->uang_jalan_40ft ?? 0 }}">
                                            {{ $tujuan->ke }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            
                            <!-- Gudang Tujuan -->
                            <div>
                                <label for="edit_modal_gudang_tujuan" class="block text-sm font-medium text-gray-700 mb-1">Gudang Tujuan <span class="text-red-500">*</span></label>
                                <select name="gudang_tujuan" id="edit_modal_gudang_tujuan"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                                    <option value="">Pilih gudang tujuan</option>
                                    @foreach($gudangs ?? [] as $gudang)
                                        <option value="{{ $gudang->id }}">
                                            {{ $gudang->nama_gudang }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Ring -->
                            <div>
                                <label for="edit_modal_ring" class="block text-sm font-medium text-gray-700 mb-1">Ring</label>
                                <input type="text" name="ring" id="edit_modal_ring" readonly
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Ring otomatis terisi">
                            </div>

                            <!-- Full/Empty Radio (Visible for Batam) -->
                            <div id="edit_modal_f_e_wrapper" class="hidden">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Status Muatan (F/E)</label>
                                <div class="flex space-x-4">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="f_e" value="Full" class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm text-gray-700">Full</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="f_e" value="Empty" class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm text-gray-700">Empty</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Jenis Pengiriman -->
                        <div>
                            <label for="edit_modal_jenis_pengiriman" class="block text-sm font-medium text-gray-700 mb-1">Jenis Pengiriman</label>
                            <select name="jenis_pengiriman" id="edit_modal_jenis_pengiriman"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih jenis pengiriman</option>
                                <option value="FCL">FCL</option>
                                <option value="LCL">LCL</option>
                                <option value="Cargo">Cargo</option>
                            </select>
                        </div>

                        <!-- Tanggal Ambil Barang -->
                        <div>
                            <label for="edit_modal_tanggal_ambil_barang" class="block text-sm font-medium text-gray-700 mb-1">Tanggal Ambil Barang</label>
                            <input type="date" name="tanggal_ambil_barang" id="edit_modal_tanggal_ambil_barang"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Informasi Personal -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Personal</h4>
                        </div>

                        <!-- Supir -->
                        <div>
                            <label for="edit_modal_supir" class="block text-sm font-medium text-gray-700 mb-1">Supir</label>
                            <select name="supir" id="edit_modal_supir"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih supir</option>
                                @foreach($karyawanSupirs as $supir)
                                    <option value="{{ $supir->nama_panggilan }}" data-plat="{{ $supir->plat }}">
                                        {{ $supir->nama_panggilan }} ({{ $supir->nama_lengkap }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-blue-600">Nomor plat akan terisi otomatis saat memilih supir</p>
                        </div>

                        <!-- No Plat -->
                        <div>
                            <label for="edit_modal_no_plat" class="block text-sm font-medium text-gray-700 mb-1">No Plat</label>
                            <input type="text" name="no_plat" id="edit_modal_no_plat"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nomor plat">
                        </div>



                        <!-- Informasi Container -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Container</h4>
                        </div>

                        <!-- No Kontainer -->
                        <div>
                            <label for="edit_modal_no_kontainer" class="block text-sm font-medium text-gray-700 mb-1">No Kontainer</label>
                            <input type="text" name="no_kontainer" id="edit_modal_no_kontainer"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- No Seal -->
                        <div>
                            <label for="edit_modal_no_seal" class="block text-sm font-medium text-gray-700 mb-1">No Seal</label>
                            <input type="text" name="no_seal" id="edit_modal_no_seal"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Nomor BL -->
                        <div>
                            <label for="edit_modal_no_bl" class="block text-sm font-medium text-gray-700 mb-1">Nomor BL</label>
                            <input type="text" name="no_bl" id="edit_modal_no_bl"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <!-- Size Kontainer -->
                        <div>
                            <label for="edit_modal_size" class="block text-sm font-medium text-gray-700 mb-1">Size Kontainer</label>
                            <select name="size" id="edit_modal_size"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                <option value="">Pilih size kontainer</option>
                                <option value="20">20</option>
                                <option value="20ft">20ft</option>
                                <option value="40">40</option>
                                <option value="40ft">40ft</option>
                                <option value="40hc">40hc</option>
                            </select>
                        </div>

                        <!-- Buntut Berasal Dari -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Buntut Berasal Dari</label>
                            <div class="flex space-x-4 mt-2">
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="radio" name="buntut_asal" id="edit_modal_buntut_asal_ayp" value="AYP" checked class="form-radio text-blue-600 focus:ring-blue-500" onchange="toggleBuntutSource('AYP', 'edit')">
                                    <span class="ml-2 text-sm text-gray-700 font-medium">AYP</span>
                                </label>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="radio" name="buntut_asal" id="edit_modal_buntut_asal_pb" value="PB" class="form-radio text-blue-600 focus:ring-blue-500" onchange="toggleBuntutSource('PB', 'edit')">
                                    <span class="ml-2 text-sm text-gray-700 font-medium">PB</span>
                                </label>
                            </div>
                        </div>

                        <!-- PLAT / KIR Buntut -->
                        <div>
                            <label id="edit_modal_buntut_label" for="edit_modal_buntut_search_input" class="block text-sm font-medium text-gray-700 mb-1">
                                PLAT / KIR Buntut (AYP)
                            </label>
                            
                            <!-- Container jika AYP: Searchable Dropdown -->
                            <div id="wrapper_buntut_ayp_edit" class="relative">
                                <div class="relative">
                                    <input type="text" id="edit_modal_buntut_search_input"
                                           class="w-full px-3 py-2 pr-10 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white"
                                           placeholder="Pilih atau cari PLAT / KIR Buntut..."
                                           autocomplete="off">
                                    <div class="absolute inset-y-0 right-0 flex items-center pr-3 cursor-pointer text-gray-400 hover:text-gray-600" id="edit_modal_buntut_toggle_btn">
                                        <svg id="edit_modal_buntut_arrow" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </div>
                                </div>

                                <!-- Dropdown Options List -->
                                <div id="edit_modal_buntut_options_list"
                                     class="absolute z-50 w-full mt-1 bg-white border border-gray-200 shadow-xl max-h-60 rounded-lg py-1 text-sm overflow-y-auto hidden">
                                    @if(isset($buntutAypList) && $buntutAypList->count() > 0)
                                        <div class="px-3 py-1.5 text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 sticky top-0 z-10">
                                            Buntut AYP (KIR / PLAT)
                                        </div>
                                        @foreach($buntutAypList as $b)
                                            @php
                                                $plat = trim($b->nomor_polisi ?? '');
                                                $kir = trim($b->no_kir ?? '');
                                                $val = ($plat && $plat !== '-' && $plat !== '0' && $kir && $kir !== '-') 
                                                    ? "$plat / $kir" 
                                                    : ($plat && $plat !== '-' && $plat !== '0' ? $plat : $kir);
                                                $desc = $b->jenis ? " ({$b->jenis})" : '';
                                                $fullLabel = $val . $desc;
                                            @endphp
                                            @if($val)
                                                <div class="edit-modal-buntut-opt px-3 py-2 cursor-pointer hover:bg-blue-50 text-gray-800 transition-colors flex items-center justify-between"
                                                     data-value="{{ $val }}"
                                                     data-label="{{ $fullLabel }}"
                                                     data-search="{{ strtolower($fullLabel) }}">
                                                    <span>{{ $fullLabel }}</span>
                                                </div>
                                            @endif
                                        @endforeach
                                    @endif
                                    @if(isset($chasisBatamList) && $chasisBatamList->count() > 0)
                                        <div class="px-3 py-1.5 text-xs font-semibold text-gray-500 uppercase tracking-wider bg-gray-50 sticky top-0 z-10">
                                            Chasis Batam AYP
                                        </div>
                                        @foreach($chasisBatamList as $c)
                                            @php
                                                $fullLabel = $c->kode . ($c->tipe ? " ({$c->tipe})" : '');
                                            @endphp
                                            <div class="edit-modal-buntut-opt px-3 py-2 cursor-pointer hover:bg-blue-50 text-gray-800 transition-colors flex items-center justify-between"
                                                 data-value="{{ $c->kode }}"
                                                 data-label="{{ $fullLabel }}"
                                                 data-search="{{ strtolower($fullLabel) }}">
                                                <span>{{ $fullLabel }}</span>
                                            </div>
                                        @endforeach
                                    @endif
                                    <div id="edit_modal_buntut_empty" class="hidden px-4 py-3 text-xs text-gray-400 text-center italic">
                                        Tidak ada PLAT / KIR Buntut yang cocok
                                    </div>
                                </div>
                            </div>

                            <!-- Container jika PB: Input Manual -->
                            <div id="wrapper_buntut_pb_edit" class="hidden">
                                <input type="text" id="edit_modal_buntut_plat_kir_input"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                       placeholder="Masukkan PLAT / KIR buntut secara manual"
                                       oninput="document.getElementById('edit_modal_buntut_plat_kir').value = this.value">
                            </div>

                            <input type="hidden" name="buntut_plat_kir" id="edit_modal_buntut_plat_kir" value="">
                        </div>

                        <!-- Informasi Packaging -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Packaging</h4>
                        </div>

                        <!-- Karton -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Karton</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="karton" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="karton" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Plastik -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Plastik</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="plastik" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="plastik" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Terpal -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Terpal</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="terpal" value="ya" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Ya</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="terpal" value="tidak" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Tidak</span>
                                </label>
                            </div>
                        </div>

                        <!-- Empty space for alignment -->
                        <div></div>

                        <!-- Informasi Keuangan -->
                        <div class="md:col-span-2 mt-3">
                            <h4 class="text-md font-semibold text-gray-800 mb-2">Informasi Keuangan</h4>
                        </div>

                        <!-- RIT -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">RIT</label>
                            <div class="flex space-x-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="rit" value="menggunakan_rit" class="form-radio text-blue-600" checked>
                                    <span class="ml-2 text-sm">Menggunakan RIT</span>
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="rit" value="tidak_menggunakan_rit" class="form-radio text-blue-600">
                                    <span class="ml-2 text-sm">Tidak Menggunakan RIT</span>
                                </label>
                            </div>
                        </div>

                        <!-- Uang Jalan -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Uang Jalan</label>
                            <div class="flex space-x-2">
                                <div class="flex space-x-4">
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="uang_jalan_type" value="full" class="form-radio text-blue-600" checked>
                                        <span class="ml-2 text-sm">Full</span>
                                    </label>
                                    <label class="inline-flex items-center">
                                        <input type="radio" name="uang_jalan_type" value="setengah" class="form-radio text-blue-600">
                                        <span class="ml-2 text-sm">Setengah</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Uang Jalan Nominal -->
                        <div class="md:col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label for="edit_modal_uang_jalan_nominal" class="block text-sm font-medium text-gray-700">Nominal Uang Jalan</label>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="tanpa_uang_jalan" id="edit_modal_tanpa_uang_jalan" value="1" class="form-checkbox text-blue-600 rounded">
                                    <span class="ml-2 text-sm font-medium text-gray-700">Tidak Menggunakan Uang Jalan</span>
                                </label>
                            </div>
                            <input type="number" name="uang_jalan_nominal" id="edit_modal_uang_jalan_nominal"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                   placeholder="Masukkan nominal uang jalan" min="0" step="1">
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex justify-end gap-3 mt-4 pt-3 border-t">
                    <button type="button" onclick="closeEditModal()"
                            class="px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitEditModal"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                        <span id="btnSubmitEditText">Update Surat Jalan</span>
                        <span id="btnSubmitEditLoading" class="hidden">
                            <svg class="animate-spin h-4 w-4 inline-block mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>

function formatBongkaranDisplayDate(value) {
    if (!value) return '';
    const text = String(value);
    let match = text.match(/^(\d{4})-(\d{2})-(\d{2})(?:T.*)?$/);
    if (!match) {
        const local = text.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/);
        if (local) match = [local[0], local[3], local[2].padStart(2, '0'), local[1].padStart(2, '0')];
    }
    if (!match) return text;
    const date = new Date(`${match[1]}-${match[2]}-${match[3]}T00:00:00`);
    if (Number.isNaN(date.getTime())) return text;
    return new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })
        .format(date).replace(/ /g, '/').replace('Sept', 'Sep');
}

function refreshBongkaranDateDisplays() {
    document.querySelectorAll('.bongkaran-page .bongkaran-date').forEach(function(control) {
        const input = control.querySelector('input');
        control.querySelector('.bongkaran-date-display').textContent = formatBongkaranDisplayDate(input.value) || 'dd/mmm/yyyy';
    });
}

document.querySelectorAll('.bongkaran-page input[type="date"]').forEach(function(input) {
    const control = document.createElement('div');
    control.className = 'bongkaran-date';
    const display = document.createElement('span');
    display.className = 'bongkaran-date-display';
    display.setAttribute('aria-hidden', 'true');
    input.before(control);
    control.append(input, display);
    input.addEventListener('input', refreshBongkaranDateDisplays);
    input.addEventListener('change', refreshBongkaranDateDisplays);
    input.addEventListener('focus', refreshBongkaranDateDisplays);
});
document.querySelectorAll('.bongkaran-page > [id^="modal"]').forEach(function(modal) {
    new MutationObserver(refreshBongkaranDateDisplays).observe(modal, { attributes: true, attributeFilter: ['class'] });
});
document.querySelectorAll('.bongkaran-page form').forEach(function(form) {
    form.addEventListener('reset', function() { requestAnimationFrame(refreshBongkaranDateDisplays); });
});
refreshBongkaranDateDisplays();

// Helper to parse JSON response and handle HTML errors gracefully
function parseJsonResponse(response) {
    const contentType = response.headers.get('content-type');
    if (contentType && contentType.includes('application/json')) {
        return response.json().then(data => {
            if (!response.ok) {
                throw data;
            }
            return data;
        });
    } else {
        return response.text().then(text => {
            let errorMessage = `HTTP Error ${response.status}: ${response.statusText}`;
            if (response.status === 419) {
                errorMessage = 'Sesi Anda telah berakhir atau token keamanan kedaluwarsa. Silakan refresh halaman dan coba lagi.';
            } else if (response.status === 403) {
                errorMessage = 'Anda tidak memiliki izin (permission) untuk melakukan tindakan ini.';
            } else if (response.status === 500) {
                errorMessage = 'Terjadi kesalahan internal pada server. Silakan hubungi administrator.';
                if (text.includes('class="exception-message-wrapper"')) {
                    const match = text.match(/<h1 class="break-words[^>]*>([\s\S]*?)<\/h1>/);
                    if (match && match[1]) {
                        errorMessage += `\n\nDetail: ${match[1].trim()}`;
                    }
                }
            }
            throw { message: errorMessage };
        });
    }
}

// Data for destinations based on location
const destinations = {
    jakarta: {!! json_encode(collect($tujuanKegiatanUtamas)->map(function($tujuan) {
        return [
            'label' => $tujuan->ke,
            'value' => $tujuan->ke,
            'ring' => '',
            'uj20' => (float)($tujuan->uang_jalan_20ft ?? 0),
            'uj40' => (float)($tujuan->uang_jalan_40ft ?? 0),
        ];
    })) !!},
    batam: {!! json_encode(collect($pricelistUangJalanBatams)->flatMap(function($item) {
        if (!$item->wilayah) return [];
        return collect(explode(',', $item->wilayah))
            ->map(fn($w) => trim($w))
            ->filter()
            ->map(fn($subWilayah) => [
                'label' => $subWilayah . ' (Ring ' . $item->ring . ' - ' . $item->expedisi . ')',
                'value' => $subWilayah,
                'ring' => (string)$item->ring,
                'uj20_full' => (float)($item->tarif_20ft_full ?? 0),
                'uj20_empty' => (float)($item->tarif_20ft_empty ?? 0),
                'uj40_full' => (float)($item->tarif_40ft_full ?? 0),
                'uj40_empty' => (float)($item->tarif_40ft_empty ?? 0),
            ]);
    })->values()) !!}
};

// Function to update Tujuan Pengiriman options based on selected Lokasi
function updateDestinationOptions(modalType) {
    const prefix = modalType === 'create' ? 'modal_' : (modalType === 'edit' ? 'edit_modal_' : 'bulk_');
    const lokasiSelect = document.getElementById(prefix + 'lokasi');
    const tujuanSelect = document.getElementById(prefix + 'tujuan_pengambilan');
    const feWrapper = document.getElementById(prefix + 'f_e_wrapper');
    
    if (!lokasiSelect || !tujuanSelect) return;
    
    const selectedLokasi = lokasiSelect.value;
    const availableDestinations = destinations[selectedLokasi] || [];
    
    // Show/hide F/E wrapper based on location
    if (feWrapper) {
        if (selectedLokasi === 'batam') {
            feWrapper.classList.remove('hidden');
        } else {
            feWrapper.classList.add('hidden');
        }
    }
    
    // Remember current selection if any
    const currentValue = tujuanSelect.value;
    
    // Clear and add default option
    tujuanSelect.innerHTML = '<option value="">Pilih tujuan pengiriman</option>';
    
    // Add new options
    availableDestinations.forEach(dest => {
        const option = document.createElement('option');
        option.value = dest.value;
        option.text = dest.label;
        
        if (selectedLokasi === 'batam') {
            option.setAttribute('data-uj20-full', dest.uj20_full);
            option.setAttribute('data-uj20-empty', dest.uj20_empty);
            option.setAttribute('data-uj40-full', dest.uj40_full);
            option.setAttribute('data-uj40-empty', dest.uj40_empty);
            option.setAttribute('data-ring', dest.ring || '');
        } else {
            option.setAttribute('data-uang-jalan-20', dest.uj20);
            option.setAttribute('data-uang-jalan-40', dest.uj40);
            option.setAttribute('data-ring', '');
        }
        
        if (dest.value === currentValue) {
            option.selected = true;
        }
        
        tujuanSelect.appendChild(option);
    });
}
// Toggle dropdown menu for action buttons
function toggleDropdown(dropdownId) {
    // Close all other dropdowns first
    document.querySelectorAll('[id^="dropdown-"]').forEach(dropdown => {
        if (dropdown.id !== dropdownId) {
            dropdown.classList.add('hidden');
        }
    });
    
    // Toggle the clicked dropdown
    const dropdown = document.getElementById(dropdownId);
    if (dropdown) {
        dropdown.classList.toggle('hidden');
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('[onclick*="toggleDropdown"]') && !event.target.closest('[id^="dropdown-"]')) {
        document.querySelectorAll('[id^="dropdown-"]').forEach(dropdown => {
            dropdown.classList.add('hidden');
        });
    }
});

// Buat Surat Jalan Manual - Open modal without BL data
function buatSuratJalanManual() {
    // Show modal
    document.getElementById('modalBuatSuratJalan').classList.remove('hidden');
    
    // Clear Manifest and BL IDs
    document.getElementById('modal_manifest_id').value = '';
    document.getElementById('modal_bl_id').value = '';
    
    // Set default values
    document.getElementById('modal_nama_kapal').value = '{{ $selectedKapal }}';
    document.getElementById('modal_no_voyage').value = '{{ $selectedVoyage }}';
    
    // Nomor surat jalan dikosongkan
    document.getElementById('modal_nomor_surat_jalan').value = '';
    
    // Set default tanggal to today
    document.getElementById('modal_pengirim').value = '';
    document.getElementById('modal_tanggal_surat_jalan').value = new Date().toISOString().split('T')[0];
    
    // Clear all other fields
    document.getElementById('modal_no_bl').value = '';
    document.getElementById('modal_no_kontainer').value = '';
    document.getElementById('modal_no_seal').value = '';
    document.getElementById('modal_size').value = '';
    document.getElementById('create_biaya_lolo').value = '';
    document.getElementById('modal_jenis_barang').value = '';
    document.getElementById('modal_penerima').value = '';
    document.getElementById('modal_tujuan_alamat').value = '';
    document.getElementById('modal_lokasi').value = 'batam';
    
    // Remove readonly from fields
    document.getElementById('modal_no_bl').removeAttribute('readonly');
    document.getElementById('modal_no_kontainer').removeAttribute('readonly');
    document.getElementById('modal_no_seal').removeAttribute('readonly');
    document.getElementById('modal_size').removeAttribute('readonly');
    document.getElementById('modal_jenis_barang').removeAttribute('readonly');
    
    // Setup auto-fill and calculations
    setupModalSupirAutoFill();
    setupModalUangJalanCalculation('');
    setupModalLanjutMuatToggle();

    // Add listener for lokasi change
    const lokasiSelect = document.getElementById('modal_lokasi');
    if (lokasiSelect) {
        // Trigger initial update for destinations
        updateDestinationOptions('create');
        
        // Remove existing listener if any to avoid duplicates
        lokasiSelect.onchange = () => {
            updateDestinationOptions('create');
        };
    }
}

// Buat Surat Jalan function - Open modal and populate with Manifest data
function buatSuratJalan(manifestId) {
    // Show modal
    document.getElementById('modalBuatSuratJalan').classList.remove('hidden');
    
    // Fetch Manifest data
    fetch(`{{ route('api.manifest-batam.show', ['id' => ':id'], false) }}`.replace(':id', manifestId))
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Response was not JSON');
            }
            return response.json();
        })
        .then(data => {
            // Populate hidden Manifest ID
            document.getElementById('modal_manifest_id').value = manifestId;
            
            // Populate nama kapal and no voyage from Manifest data
            if (data.nama_kapal) {
                document.getElementById('modal_nama_kapal').value = data.nama_kapal;
            }
            if (data.no_voyage) {
                document.getElementById('modal_no_voyage').value = data.no_voyage;
            }
            
            // Nomor surat jalan dikosongkan
            document.getElementById('modal_nomor_surat_jalan').value = '';
            document.getElementById('modal_lokasi').value = 'batam';
            
            // Set default tanggal to today
            document.getElementById('modal_tanggal_surat_jalan').value = new Date().toISOString().split('T')[0];
            
            // Populate Manifest data fields (readonly)
            document.getElementById('modal_no_bl').value = data.nomor_bl || '';
            document.getElementById('modal_no_kontainer').value = data.nomor_kontainer || '';
            document.getElementById('modal_no_seal').value = data.no_seal || '';
            // Populate size with normalization
            const sizeSelect = document.getElementById('modal_size');
            const sizeVal = data.size_kontainer || '';
            sizeSelect.value = sizeVal;
            if (sizeSelect.value === '' && sizeVal !== '') {
                const normSize = sizeVal.toLowerCase().replace(/\s/g, '');
                if (normSize.includes('20')) sizeSelect.value = '20ft';
                else if (normSize.includes('40')) sizeSelect.value = '40ft';
            }
            sizeSelect.dispatchEvent(new Event('change'));
            document.getElementById('modal_pengirim').value = data.pengirim || '';
            document.getElementById('modal_penerima').value = data.penerima || data.pengirim || '';
            
            // Populate term if available with robust matching
            if (data.term || data.term_nama) {
                const termSelect = document.getElementById('modal_term');
                const termToMatch = (data.term || '').toLowerCase();
                const termNamaToMatch = (data.term_nama || '').toLowerCase();
                
                // Try direct match first
                termSelect.value = data.term || '';
                
                // If not matched, try searching through options
                if (termSelect.value === '') {
                    const options = termSelect.options;
                    for (let i = 0; i < options.length; i++) {
                        const optValue = options[i].value.toLowerCase();
                        const optText = options[i].text.toLowerCase();
                        
                        if (optValue === termToMatch || 
                            optText === termToMatch || 
                            optText.includes(termToMatch) ||
                            (termNamaToMatch && optText.includes(termNamaToMatch))) {
                            termSelect.value = options[i].value;
                            break;
                        }
                    }
                }
            }
            
            // Set jenis pengiriman if available
            if (data.jenis_pengiriman) {
                document.getElementById('modal_jenis_pengiriman').value = data.jenis_pengiriman;
            }
            
            // Set alamat pengiriman if available
            if (data.alamat_pengiriman) {
                document.getElementById('modal_tujuan_alamat').value = data.alamat_pengiriman;
            }
            
            // Setup auto-fill plat when supir is selected
            setupModalSupirAutoFill();
            
            // Setup auto-calculate uang jalan
            setupModalUangJalanCalculation(data.size_kontainer);

            // Add listener for lokasi change
            const lokasiSelect = document.getElementById('modal_lokasi');
            if (lokasiSelect) {
                lokasiSelect.onchange = () => {
                    updateDestinationOptions('create');
                    if (lokasiSelect.value === 'batam') {
                        document.getElementById('modal_jenis_barang').value = data.nama_barang || '';
                    }
                };
                // Initial trigger
                updateDestinationOptions('create');
                // Check if already batam on load
                if (lokasiSelect.value === 'batam') {
                    document.getElementById('modal_jenis_barang').value = data.nama_barang || '';
                }
            }
            
            // Setup toggle lanjut muat
            setupModalLanjutMuatToggle();
        })
        .catch(error => {
            console.error('Error fetching Manifest data:', error);
            closeModal();
            alert('Gagal mengambil data Manifest. ' + (error.message || 'Silakan coba lagi atau hubungi administrator.'));
        });
}

// Setup auto-fill plat nomor when supir is selected in modal
function setupModalSupirAutoFill() {
    const supirSelect = document.getElementById('modal_supir');
    const noPlatInput = document.getElementById('modal_no_plat');
    
    if (supirSelect && noPlatInput) {
        // Remove existing listener if any
        supirSelect.removeEventListener('change', handleModalSupirChange);
        // Add new listener
        supirSelect.addEventListener('change', handleModalSupirChange);
    }
}

function handleModalSupirChange(e) {
    const selectedOption = e.target.options[e.target.selectedIndex];
    const platNumber = selectedOption.getAttribute('data-plat');
    const noPlatInput = document.getElementById('modal_no_plat');
    
    if (platNumber && platNumber.trim() !== '') {
        noPlatInput.value = platNumber;
    }
}

// Setup auto-calculate uang jalan based on tujuan pengambilan in modal
function setupModalUangJalanCalculation(containerSize) {
    const tujuanPengambilanSelect = document.getElementById('modal_tujuan_pengambilan');
    const uangJalanNominalInput = document.getElementById('modal_uang_jalan_nominal');
    const uangJalanTypeRadios = document.querySelectorAll('input[name="uang_jalan_type"]');
    const sizeSelect = document.getElementById('modal_size');
    const tanpaUangJalanCheckbox = document.getElementById('modal_tanpa_uang_jalan');
    
    if (tanpaUangJalanCheckbox && uangJalanNominalInput) {
        tanpaUangJalanCheckbox.addEventListener('change', function() {
            if (this.checked) {
                uangJalanNominalInput.value = '0';
                uangJalanNominalInput.readOnly = true;
                uangJalanNominalInput.classList.add('bg-gray-100', 'text-gray-500');
            } else {
                uangJalanNominalInput.readOnly = false;
                uangJalanNominalInput.classList.remove('bg-gray-100', 'text-gray-500');
                calculateModalUangJalan();
            }
        });
    }

    function calculateModalUangJalan() {
        const selectedOption = tujuanPengambilanSelect.options[tujuanPengambilanSelect.selectedIndex];
        const ringInput = document.getElementById('modal_ring');
        if (ringInput) {
            ringInput.value = selectedOption ? (selectedOption.getAttribute('data-ring') || '') : '';
        }
        if (!selectedOption) return;
        if (tanpaUangJalanCheckbox && tanpaUangJalanCheckbox.checked) return;
        const uangJalan20 = parseFloat(selectedOption.getAttribute('data-uang-jalan-20')) || 0;
        const uangJalan40 = parseFloat(selectedOption.getAttribute('data-uang-jalan-40')) || 0;
        const uangJalanType = document.querySelector('input[name="uang_jalan_type"]:checked');
        const lokasiSelect = document.getElementById('modal_lokasi');
        const feType = document.querySelector('#modalBuatSuratJalan input[name="f_e"]:checked')?.value || 'Full';
        
        // Get current size from dropdown
        const currentSize = sizeSelect.value;
        const isBatam = lokasiSelect && lokasiSelect.value === 'batam';
        
        let uangJalan = 0;
        
        if (isBatam) {
            const uj20Full = parseFloat(selectedOption.getAttribute('data-uj20-full')) || 0;
            const uj20Empty = parseFloat(selectedOption.getAttribute('data-uj20-empty')) || 0;
            const uj40Full = parseFloat(selectedOption.getAttribute('data-uj40-full')) || 0;
            const uj40Empty = parseFloat(selectedOption.getAttribute('data-uj40-empty')) || 0;

            if (currentSize === '20' || currentSize === '20ft') {
                uangJalan = feType === 'Full' ? uj20Full : uj20Empty;
            } else if (currentSize === '40' || currentSize === '40ft' || currentSize === '40hc' || currentSize === '40 hc') {
                uangJalan = feType === 'Full' ? uj40Full : uj40Empty;
            } else {
                uangJalan = feType === 'Full' ? uj20Full : uj20Empty;
            }
        } else {
            const uangJalan20 = parseFloat(selectedOption.getAttribute('data-uang-jalan-20')) || 0;
            const uangJalan40 = parseFloat(selectedOption.getAttribute('data-uang-jalan-40')) || 0;
            
            // Determine uang jalan based on container size
            if (currentSize === '20' || currentSize === '20ft') {
                uangJalan = uangJalan20;
            } else if (currentSize === '40' || currentSize === '40ft' || currentSize === '40hc' || currentSize === '40 hc') {
                uangJalan = uangJalan40;
            } else {
                // Default to 20ft if size is not clear
                uangJalan = uangJalan20;
            }
        }
        
        // Apply half calculation if "setengah" is selected
        if (uangJalanType && uangJalanType.value === 'setengah') {
            uangJalan = uangJalan / 2;
        }
        
        if (uangJalan > 0) {
            uangJalanNominalInput.value = Math.round(uangJalan);
        }
    }
    
    if (tujuanPengambilanSelect && uangJalanNominalInput && sizeSelect) {
        // Remove existing listeners
        tujuanPengambilanSelect.removeEventListener('change', calculateModalUangJalan);
        sizeSelect.removeEventListener('change', calculateModalUangJalan);
        
        // Add new listeners
        tujuanPengambilanSelect.addEventListener('change', calculateModalUangJalan);
        sizeSelect.addEventListener('change', calculateModalUangJalan);
        
        uangJalanTypeRadios.forEach(radio => {
            radio.removeEventListener('change', calculateModalUangJalan);
            radio.addEventListener('change', calculateModalUangJalan);
        });

        // Add listener for F/E radio
        const feRadios = document.querySelectorAll('#modalBuatSuratJalan input[name="f_e"]');
        feRadios.forEach(radio => {
            radio.addEventListener('change', calculateModalUangJalan);
        });
    }
}

// Setup toggle for lanjut muat field in modal
function setupModalLanjutMuatToggle() {
    const lanjutMuatRadios = document.querySelectorAll('input[name="lanjut_muat"]');
    const nomorSjSebelumnyaWrapper = document.getElementById('modal_nomor_sj_sebelumnya_wrapper');
    const nomorSjSebelumnyaInput = document.getElementById('modal_nomor_sj_sebelumnya');
    
    function toggleNomorSjSebelumnya() {
        const lanjutMuatValue = document.querySelector('input[name="lanjut_muat"]:checked')?.value;
        
        if (lanjutMuatValue === 'ya') {
            nomorSjSebelumnyaWrapper.style.display = 'block';
            nomorSjSebelumnyaInput.setAttribute('required', 'required');
        } else {
            nomorSjSebelumnyaWrapper.style.display = 'none';
            nomorSjSebelumnyaInput.removeAttribute('required');
            nomorSjSebelumnyaInput.value = '';
        }
    }
    
    // Add event listeners
    lanjutMuatRadios.forEach(radio => {
        radio.removeEventListener('change', toggleNomorSjSebelumnya);
        radio.addEventListener('change', toggleNomorSjSebelumnya);
    });
    
    // Initialize on load
    toggleNomorSjSebelumnya();
}

// Sync and update Buntut (PLAT/KIR) hidden value before submission
function updateBuntutValue(modalType) {
    const isCreate = (modalType === 'create');
    const aypRadio = document.getElementById(isCreate ? 'modal_buntut_asal_ayp' : 'edit_modal_buntut_asal_ayp');
    const isAyp = aypRadio ? aypRadio.checked : true;
    const hidden = document.getElementById(isCreate ? 'modal_buntut_plat_kir' : 'edit_modal_buntut_plat_kir');
    
    if (isAyp) {
        const searchInput = document.getElementById(isCreate ? 'modal_buntut_search_input' : 'edit_modal_buntut_search_input');
        if (hidden && searchInput && !hidden.value && searchInput.value) {
            const optClass = isCreate ? '.modal-buntut-opt' : '.edit-modal-buntut-opt';
            const options = document.querySelectorAll(optClass);
            const query = searchInput.value.trim().toLowerCase();
            options.forEach(opt => {
                const val = opt.getAttribute('data-value') || '';
                const label = opt.getAttribute('data-label') || '';
                if (val.toLowerCase() === query || label.toLowerCase() === query) {
                    hidden.value = val;
                }
            });
        }
    } else {
        const input = document.getElementById(isCreate ? 'modal_buntut_plat_kir_input' : 'edit_modal_buntut_plat_kir_input');
        if (hidden && input) {
            hidden.value = input.value.trim();
        }
    }
}
window.updateBuntutValue = updateBuntutValue;

// Handle form submit with validation and loading state
function handleFormSubmit(event) {
    event.preventDefault();
    updateBuntutValue('create');
    
    const form = document.getElementById('formBuatSuratJalan');
    const submitBtn = document.getElementById('btnSubmitModal');
    const submitText = document.getElementById('btnSubmitText');
    const submitLoading = document.getElementById('btnSubmitLoading');
    
    // Validate required fields
    const nomorSuratJalan = document.getElementById('modal_nomor_surat_jalan').value.trim();
    const tanggalSuratJalan = document.getElementById('modal_tanggal_surat_jalan').value.trim();
    
    if (!nomorSuratJalan) {
        showModalAlert('Field Wajib Diisi!', 'Nomor Surat Jalan harus diisi sebelum menyimpan.', 'error');
        document.getElementById('modal_nomor_surat_jalan').focus();
        return false;
    }
    
    if (!tanggalSuratJalan) {
        showModalAlert('Field Wajib Diisi!', 'Tanggal Surat Jalan harus diisi sebelum menyimpan.', 'error');
        document.getElementById('modal_tanggal_surat_jalan').focus();
        return false;
    }
    
    // Validate nomor surat jalan sebelumnya if lanjut muat is 'ya'
    const lanjutMuat = document.querySelector('input[name="lanjut_muat"]:checked')?.value;
    if (lanjutMuat === 'ya') {
        const nomorSjSebelumnya = document.getElementById('modal_nomor_sj_sebelumnya').value.trim();
        if (!nomorSjSebelumnya) {
            showModalAlert('Field Wajib Diisi!', 'Nomor Surat Jalan Sebelumnya harus diisi jika memilih lanjut muat.', 'error');
            document.getElementById('modal_nomor_sj_sebelumnya').focus();
            return false;
        }
    }

    // Validate Menggunakan LOLO
    const menggunakanLolo = document.querySelector('#modalBuatSuratJalan input[name="menggunakan_lolo"]:checked')?.value;
    if (!menggunakanLolo) {
        showModalAlert('Field Wajib Diisi!', 'Pilihan Menggunakan LOLO harus dipilih (Ya atau Tidak).', 'error');
        return false;
    }
    if (menggunakanLolo === 'ya' && !document.getElementById('create_tipe_operator_lolo').value) {
        showModalAlert('Field Wajib Diisi!', 'Pilih jenis operator LOLO.', 'error');
        return false;
    }
    if (menggunakanLolo === 'ya') {
        const type = document.getElementById('create_tipe_operator_lolo').value;
        const selectedOperator = type === 'AYP' ? document.getElementById('create_operator_lolo_karyawan_id').value : document.getElementById('create_operator_lolo_vendor').value.trim();
        if (!selectedOperator) {
            showModalAlert('Field Wajib Diisi!', 'Pilih atau isi nama operator LOLO.', 'error');
            return false;
        }
    }

    // Validate Sumber Buntut
    const buntutAsal = document.querySelector('input[name="buntut_asal"]#modal_buntut_asal_ayp')?.checked ? 'AYP' : 'PB';
    if (buntutAsal === 'AYP') {
        const hiddenBuntut = document.getElementById('modal_buntut_plat_kir');
        const searchInputBuntut = document.getElementById('modal_buntut_search_input');
        let isValidBuntut = false;
        const val = hiddenBuntut ? hiddenBuntut.value.trim() : '';
        const modalOptions = document.querySelectorAll('.modal-buntut-opt');
        if (val) {
            modalOptions.forEach(opt => {
                if (opt.getAttribute('data-value') === val) isValidBuntut = true;
            });
        }
        if (!isValidBuntut && searchInputBuntut && searchInputBuntut.value.trim()) {
            const text = searchInputBuntut.value.trim().toLowerCase();
            modalOptions.forEach(opt => {
                if ((opt.getAttribute('data-value') || '').toLowerCase() === text || (opt.getAttribute('data-label') || '').toLowerCase() === text) {
                    isValidBuntut = true;
                    hiddenBuntut.value = opt.getAttribute('data-value');
                }
            });
        }
        if (!isValidBuntut) {
            showModalAlert('Validasi Gagal!', 'Data tidak ada, silahkan periksa kembali', 'error');
            if (searchInputBuntut) searchInputBuntut.focus();
            return false;
        }
    } else {
        const inputBuntut = document.getElementById('modal_buntut_plat_kir_input');
        const hiddenBuntut = document.getElementById('modal_buntut_plat_kir');
        if (hiddenBuntut && inputBuntut) hiddenBuntut.value = inputBuntut.value;
    }
    
    // Show loading state
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    submitLoading.classList.remove('hidden');
    
    // Submit form via AJAX
    const formData = new FormData(form);
    
    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(parseJsonResponse)
    .then(data => {
        // Success - redirect with success message
        if (data.redirect) {
            // Check if URL already has query parameters
            const separator = data.redirect.includes('?') ? '&' : '?';
            window.location.href = data.redirect + separator + 'success=1';
        } else {
            // Reload page to show success message
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Reset button state
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        submitLoading.classList.add('hidden');
        
        // Show error message
        let errorMessage = '';
        let errorTitle = 'Validasi Gagal!';
        
        if (error.errors && Object.keys(error.errors).length > 0) {
            // Laravel validation errors - format as list
            errorTitle = 'Validasi Gagal! Silakan periksa kembali data yang diinput:';
            const errorItems = [];
            
            for (const [field, messages] of Object.entries(error.errors)) {
                const fieldLabel = getFieldLabel(field);
                messages.forEach(msg => {
                    errorItems.push(`<li class="ml-4"><strong>${fieldLabel}:</strong> ${msg}</li>`);
                });
            }
            
            errorMessage = `<ul class="list-disc mt-2 text-sm">${errorItems.join('')}</ul>`;
        } else if (error.message) {
            errorMessage = error.message;
        } else {
            errorTitle = 'Terjadi Kesalahan!';
            errorMessage = 'Gagal menyimpan surat jalan. Silakan coba lagi atau hubungi administrator.';
        }
        
        showModalAlert(errorTitle, errorMessage, 'error');
    });
    
    return false;
}

// Get field label in Indonesian
function getFieldLabel(fieldName) {
    const labels = {
        'nomor_surat_jalan': 'Nomor Surat Jalan',
        'lokasi': 'Lokasi',
        'tanggal_surat_jalan': 'Tanggal Surat Jalan',
        'term': 'Term',
        'aktifitas': 'Aktifitas',
        'penerima': 'Penerima',
        'pengirim': 'Pengirim',
        'jenis_barang': 'Jenis Barang',
        'tujuan_alamat': 'Tujuan Alamat',
        'tujuan_pengambilan': 'Tujuan Pengambilan',
        'tujuan_pengiriman': 'Tujuan Pengiriman',
        'jenis_pengiriman': 'Jenis Pengiriman',
        'tanggal_ambil_barang': 'Tanggal Ambil Barang',
        'supir': 'Supir',
        'no_plat': 'No Plat',

        'no_kontainer': 'No Kontainer',
        'no_seal': 'No Seal',
        'no_bl': 'Nomor BL',
        'size': 'Size Kontainer',
        'karton': 'Karton',
        'plastik': 'Plastik',
        'terpal': 'Terpal',
        'rit': 'RIT',
        'uang_jalan_type': 'Tipe Uang Jalan',
        'uang_jalan_nominal': 'Nominal Uang Jalan',
        'lanjut_muat': 'Lanjut Muat',
        'menggunakan_lolo': 'Menggunakan LOLO',
        'nomor_sj_sebelumnya': 'Nomor Surat Jalan Sebelumnya',
        'nama_kapal': 'Nama Kapal',
        'no_voyage': 'No Voyage',
        'bl_id': 'BL ID',
        'buntut_asal': 'Sumber Buntut',
        'buntut_plat_kir': 'PLAT / KIR Buntut'
    };
    
    return labels[fieldName] || fieldName.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
}

// Show alert inside modal
function showModalAlert(title, message, type = 'error') {
    // Remove existing alert if any
    const existingAlert = document.querySelector('.modal-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `modal-alert mb-4 px-4 py-3 rounded-lg ${
        type === 'error' 
            ? 'bg-red-50 border border-red-200 text-red-800' 
            : 'bg-green-50 border border-green-200 text-green-800'
    }`;
    
    alertDiv.innerHTML = `
        <div class="flex items-start w-full">
            <svg class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                ${type === 'error' 
                    ? '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>'
                    : '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>'
                }
            </svg>
            <div class="flex-1">
                <div class="font-semibold mb-1">${title}</div>
                <div class="text-sm">${message}</div>
            </div>
            <button type="button" class="ml-3 flex-shrink-0 ${type === 'error' ? 'text-red-600 hover:text-red-800' : 'text-green-600 hover:text-green-800'}" onclick="this.parentElement.parentElement.remove()">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    `;
    
    const modalBody = document.querySelector('#formBuatSuratJalan');
    modalBody.insertBefore(alertDiv, modalBody.firstChild);
    
    // Auto-scroll to top of modal to show alert
    const modalContent = document.querySelector('#modalBuatSuratJalan .max-h-\\[70vh\\]');
    if (modalContent) {
        modalContent.scrollTop = 0;
    }
}

// Close modal function
function closeModal() {
    document.getElementById('modalBuatSuratJalan').classList.add('hidden');
    document.getElementById('formBuatSuratJalan').reset();
    
    // Reset lanjut muat field
    const nomorSjSebelumnyaWrapper = document.getElementById('modal_nomor_sj_sebelumnya_wrapper');
    const nomorSjSebelumnyaInput = document.getElementById('modal_nomor_sj_sebelumnya');
    if (nomorSjSebelumnyaWrapper) {
        nomorSjSebelumnyaWrapper.style.display = 'none';
    }
    if (nomorSjSebelumnyaInput) {
        nomorSjSebelumnyaInput.value = '';
        nomorSjSebelumnyaInput.removeAttribute('required');
    }
    
    // Reset button state
    const submitBtn = document.getElementById('btnSubmitModal');
    const submitText = document.getElementById('btnSubmitText');
    const submitLoading = document.getElementById('btnSubmitLoading');
    
    submitBtn.disabled = false;
    submitText.classList.remove('hidden');
    submitLoading.classList.add('hidden');
    
    // Reset buntut
    createBuntutDropdown.reset();
    const inputBuntut = document.getElementById('modal_buntut_plat_kir_input');
    if (inputBuntut) inputBuntut.value = '';
    toggleBuntutSource('AYP', 'create');
    const aypRadio = document.getElementById('modal_buntut_asal_ayp');
    if (aypRadio) aypRadio.checked = true;

    // Reset Menggunakan LOLO
    document.querySelectorAll('#modalBuatSuratJalan input[name="menggunakan_lolo"]').forEach(r => r.checked = false);
    document.getElementById('create_tipe_operator_lolo').value = '';
    document.getElementById('create_operator_lolo_karyawan_id').value = '';
    document.getElementById('create_operator_lolo_vendor').value = '';
    document.getElementById('create_biaya_lolo').value = '';
    toggleLoloOperator('create');

    // Remove any alerts
    const existingAlert = document.querySelector('.modal-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
}

// Toggle Buntut Source (AYP / PB)
function toggleBuntutSource(source, modalType) {
    const isCreate = (modalType === 'create');
    const aypWrapper = document.getElementById(isCreate ? 'wrapper_buntut_ayp_create' : 'wrapper_buntut_ayp_edit');
    const pbWrapper = document.getElementById(isCreate ? 'wrapper_buntut_pb_create' : 'wrapper_buntut_pb_edit');
    const label = document.getElementById(isCreate ? 'modal_buntut_label' : 'edit_modal_buntut_label');
    const input = document.getElementById(isCreate ? 'modal_buntut_plat_kir_input' : 'edit_modal_buntut_plat_kir_input');
    const hidden = document.getElementById(isCreate ? 'modal_buntut_plat_kir' : 'edit_modal_buntut_plat_kir');

    if (source === 'AYP') {
        if (aypWrapper) aypWrapper.classList.remove('hidden');
        if (pbWrapper) pbWrapper.classList.add('hidden');
        if (label) label.textContent = 'PLAT / KIR Buntut (AYP)';
    } else {
        if (aypWrapper) aypWrapper.classList.add('hidden');
        if (pbWrapper) pbWrapper.classList.remove('hidden');
        if (label) label.textContent = 'PLAT / KIR Buntut (PB - Manual)';
        if (hidden && input) hidden.value = input.value;
    }
}

// Searchable Dropdown Helper for Modal Create and Edit
function setupSearchableBuntut(prefix, optClass) {
    const searchInput = document.getElementById(prefix + 'search_input');
    const optionsList = document.getElementById(prefix + 'options_list');
    const arrow = document.getElementById(prefix + 'arrow');
    const toggleBtn = document.getElementById(prefix + 'toggle_btn');
    const hidden = document.getElementById(prefix + 'plat_kir');
    const emptyEl = document.getElementById(prefix + 'empty');
    const options = document.querySelectorAll('.' + optClass);

    function openDropdown() {
        if (optionsList) {
            optionsList.classList.remove('hidden');
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        }
    }

    function closeDropdown() {
        if (optionsList) {
            optionsList.classList.add('hidden');
            if (arrow) arrow.style.transform = 'rotate(0deg)';
        }
    }

    function filterOptions(q) {
        let matchCount = 0;
        options.forEach(opt => {
            const searchStr = opt.getAttribute('data-search') || '';
            if (!q || searchStr.includes(q.toLowerCase())) {
                opt.classList.remove('hidden');
                matchCount++;
            } else {
                opt.classList.add('hidden');
            }
        });
        if (emptyEl) {
            if (matchCount === 0) {
                emptyEl.classList.remove('hidden');
            } else {
                emptyEl.classList.add('hidden');
            }
        }
    }

    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            filterOptions('');
            openDropdown();
        });

        searchInput.addEventListener('input', function() {
            filterOptions(this.value);
            openDropdown();
            if (this.value.trim() === '') {
                if (hidden) hidden.value = '';
            }
        });
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            if (optionsList.classList.contains('hidden')) {
                filterOptions('');
                openDropdown();
                searchInput.focus();
            } else {
                closeDropdown();
            }
        });
    }

    options.forEach(opt => {
        opt.addEventListener('click', function(e) {
            e.stopPropagation();
            const val = this.getAttribute('data-value');
            const label = this.getAttribute('data-label');
            if (hidden) hidden.value = val;
            if (searchInput) searchInput.value = label;
            closeDropdown();
        });
    });

    return {
        setValue: function(val) {
            if (hidden) hidden.value = val || '';
            let label = val || '';
            options.forEach(opt => {
                if (opt.getAttribute('data-value') === val) {
                    label = opt.getAttribute('data-label');
                }
            });
            if (searchInput) searchInput.value = label;
        },
        reset: function() {
            if (hidden) hidden.value = '';
            if (searchInput) searchInput.value = '';
            closeDropdown();
            filterOptions('');
        },
        close: closeDropdown
    };
}

const createBuntutDropdown = setupSearchableBuntut('modal_buntut_', 'modal-buntut-opt');
const editBuntutDropdown = setupSearchableBuntut('edit_modal_buntut_', 'edit-modal-buntut-opt');

document.addEventListener('click', function(e) {
    if (!e.target.closest('#wrapper_buntut_ayp_create')) {
        createBuntutDropdown.close();
    }
    if (!e.target.closest('#wrapper_buntut_ayp_edit')) {
        editBuntutDropdown.close();
    }
});

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const modal = document.getElementById('modalBuatSuratJalan');
    if (event.target === modal) {
        closeModal();
    }
});

// Print SJ function - Print directly from BL data
function printSJ(blId) {
    // Open print page in new window/tab
    window.open('/surat-jalan-bongkaran-batam/print-from-bl/' + blId, '_blank');
}

// Print BA function - Print Berita Acara directly from BL data
function printBA(blId) {
    // Open print BA page in new window/tab
    window.open('/surat-jalan-bongkaran-batam/print-ba/' + blId, '_blank');
}

// Functions for Surat Jalan Bongkaran mode
function editSuratJalan(suratJalanId) {
    console.log('editSuratJalan called with ID:', suratJalanId);
    // Open edit modal and populate with Surat Jalan data
    openEditModal(suratJalanId);
}

// Edit Surat Jalan from BL (when BL already has Surat Jalan)
function editSuratJalanFromBL(suratJalanId) {
    console.log('editSuratJalanFromBL called with ID:', suratJalanId);
    // Open edit modal and populate with Surat Jalan data
    openEditModal(suratJalanId);
}

// Open edit modal and fetch surat jalan data
function openEditModal(suratJalanId) {
    console.log('openEditModal called with ID:', suratJalanId);
    // Show modal
    const modal = document.getElementById('modalEditSuratJalan');
    if (!modal) {
        console.error('ERROR: modalEditSuratJalan element not found in DOM!');
        alert('Error: Modal element not found in page.');
        return;
    }
    modal.classList.remove('hidden');
    console.log('Modal element hidden class removed. Style display status:', window.getComputedStyle(modal).display);
    console.log('modalEditSuratJalan parent tag:', modal.parentElement ? modal.parentElement.tagName : 'none');
    console.log('modalEditSuratJalan parent ID:', modal.parentElement ? modal.parentElement.id : 'none');
    console.log('modalEditSuratJalan parent classes:', modal.parentElement ? modal.parentElement.className : 'none');
    
    // Check all ancestors to see if any are hidden
    let parent = modal.parentElement;
    while (parent) {
        const style = window.getComputedStyle(parent);
        if (style.display === 'none') {
            console.warn('HIDDEN ANCESTOR DETECTED:', parent.tagName, 'ID:', parent.id, 'Classes:', parent.className);
        }
        parent = parent.parentElement;
    }
    
    const fetchUrl = `{{ route('api.surat-jalan-bongkaran-batam.show', ['id' => ':id'], false) }}`.replace(':id', suratJalanId);
    console.log('Starting fetch request to URL:', fetchUrl);

    // Fetch Surat Jalan data
    fetch(fetchUrl)
        .then(response => {
            console.log('Received response from server. Status:', response.status, 'OK:', response.ok);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('Response was not JSON');
            }
            return response.json();
        })
        .then(data => {
            console.log('openEditModal data received:', data);
            try {
                // Populate hidden ID
                document.getElementById('edit_modal_surat_jalan_id').value = suratJalanId;
                document.getElementById('edit_modal_manifest_id').value = data.manifest_id || '';
                document.getElementById('edit_modal_bl_id').value = data.bl_id || '';
                
                // Populate nama kapal and no voyage from surat jalan data
                if (data.nama_kapal) {
                    document.getElementById('edit_modal_nama_kapal').value = data.nama_kapal;
                }
                if (data.no_voyage) {
                    document.getElementById('edit_modal_no_voyage').value = data.no_voyage;
                }
                
                // Set form action URL
                document.getElementById('formEditSuratJalan').action = `/surat-jalan-bongkaran-batam/${suratJalanId}`;
                
                // Populate form fields
                document.getElementById('edit_modal_nomor_surat_jalan').value = data.nomor_surat_jalan || '';
                document.getElementById('edit_modal_lokasi').value = data.lokasi || '';
                document.getElementById('edit_modal_tanggal_surat_jalan').value = data.tanggal_surat_jalan || '';
                document.getElementById('edit_modal_ring').value = data.ring || '';
                
                // Populate term with robust matching
                const editTermSelect = document.getElementById('edit_modal_term');
                const editTermToMatch = (data.term || '').toLowerCase();
                const editTermNamaToMatch = (data.term_nama || '').toLowerCase();
                
                editTermSelect.value = data.term || '';
                if (editTermSelect.value === '') {
                    const options = editTermSelect.options;
                    for (let i = 0; i < options.length; i++) {
                        const optValue = options[i].value.toLowerCase();
                        const optText = options[i].text.toLowerCase();
                        if (optValue === editTermToMatch || 
                            optText === editTermToMatch || 
                            optText.includes(editTermToMatch) ||
                            (editTermNamaToMatch && optText.includes(editTermNamaToMatch))) {
                            editTermSelect.value = options[i].value;
                            break;
                        }
                    }
                }
                document.getElementById('edit_modal_aktifitas').value = data.aktifitas || '';
                document.getElementById('edit_modal_pengirim').value = data.pengirim || '';
                document.getElementById('edit_modal_penerima').value = data.penerima || '';
                document.getElementById('edit_modal_jenis_barang').value = data.jenis_barang || '';
                document.getElementById('edit_modal_tujuan_alamat').value = data.tujuan_alamat || '';
                document.getElementById('edit_modal_tujuan_pengambilan').value = data.tujuan_pengambilan || '';
                if (document.getElementById('edit_modal_gudang_tujuan')) {
                    document.getElementById('edit_modal_gudang_tujuan').value = data.gudang_tujuan || '';
                }
                document.getElementById('edit_modal_jenis_pengiriman').value = data.jenis_pengiriman || '';
                document.getElementById('edit_modal_tanggal_ambil_barang').value = data.tanggal_ambil_barang || '';
                
                document.getElementById('edit_modal_supir').value = data.supir || '';
                document.getElementById('edit_modal_no_plat').value = data.no_plat || '';

                
                document.getElementById('edit_modal_no_kontainer').value = data.no_kontainer || '';
                document.getElementById('edit_modal_no_seal').value = data.no_seal || '';
                document.getElementById('edit_modal_no_bl').value = data.no_bl || '';
                // Populate size with normalization
                const editSizeSelect = document.getElementById('edit_modal_size');
                const editSizeVal = data.size || '';
                editSizeSelect.value = editSizeVal;
                if (editSizeSelect.value === '' && editSizeVal !== '') {
                    const normSize = editSizeVal.toLowerCase().replace(/\s/g, '');
                    if (normSize.includes('20')) editSizeSelect.value = '20ft';
                    else if (normSize.includes('40')) editSizeSelect.value = '40ft';
                }

                // Populate buntut asal and plat/kir
                const buntutAsal = data.buntut_asal || 'AYP';
                const buntutPlatKir = data.buntut_plat_kir || '';
                const editAypRadio = document.getElementById('edit_modal_buntut_asal_ayp');
                const editPbRadio = document.getElementById('edit_modal_buntut_asal_pb');
                if (buntutAsal === 'PB') {
                    if (editPbRadio) editPbRadio.checked = true;
                    toggleBuntutSource('PB', 'edit');
                    const inputEl = document.getElementById('edit_modal_buntut_plat_kir_input');
                    if (inputEl) inputEl.value = buntutPlatKir;
                    const hiddenBuntut = document.getElementById('edit_modal_buntut_plat_kir');
                    if (hiddenBuntut) hiddenBuntut.value = buntutPlatKir;
                } else {
                    if (editAypRadio) editAypRadio.checked = true;
                    toggleBuntutSource('AYP', 'edit');
                    editBuntutDropdown.setValue(buntutPlatKir);
                }
                
                // Set radio buttons
                // Set radio buttons safely
                if (data.karton) {
                    const el = document.querySelector(`#modalEditSuratJalan input[name="karton"][value="${data.karton}"]`);
                    if (el) el.checked = true;
                }
                if (data.plastik) {
                    const el = document.querySelector(`#modalEditSuratJalan input[name="plastik"][value="${data.plastik}"]`);
                    if (el) el.checked = true;
                }
                if (data.terpal) {
                    const el = document.querySelector(`#modalEditSuratJalan input[name="terpal"][value="${data.terpal}"]`);
                    if (el) el.checked = true;
                }
                if (data.rit) {
                    const el = document.querySelector(`#modalEditSuratJalan input[name="rit"][value="${data.rit}"]`);
                    if (el) el.checked = true;
                }
                if (data.uang_jalan_type) {
                    const el = document.querySelector(`#modalEditSuratJalan input[name="uang_jalan_type"][value="${data.uang_jalan_type.toLowerCase()}"]`) ||
                               document.querySelector(`#modalEditSuratJalan input[name="uang_jalan_type"][value="${data.uang_jalan_type}"]`);
                    if (el) el.checked = true;
                }
                if (data.f_e) {
                    const feRadio = document.querySelector(`#modalEditSuratJalan input[name="f_e"][value="${data.f_e}"]`);
                    if (feRadio) feRadio.checked = true;
                }
                if (data.menggunakan_lolo !== undefined && data.menggunakan_lolo !== null) {
                    const isLolo = (data.menggunakan_lolo == 1 || data.menggunakan_lolo === true || data.menggunakan_lolo === '1');
                    const loloRadio = document.querySelector(`#modalEditSuratJalan input[name="menggunakan_lolo"][value="${isLolo ? 'ya' : 'tidak'}"]`);
                    if (loloRadio) loloRadio.checked = true;
                    document.getElementById('edit_tipe_operator_lolo').value = data.tipe_operator_lolo || '';
                    document.getElementById('edit_operator_lolo_karyawan_id').value = data.operator_lolo_karyawan_id || '';
                    document.getElementById('edit_operator_lolo_vendor').value = data.operator_lolo_vendor || '';
                    document.getElementById('edit_biaya_lolo').value = data.biaya_lolo === null || data.biaya_lolo === undefined ? '' : new Intl.NumberFormat('id-ID').format(Number(data.biaya_lolo));
                    toggleLoloOperator('edit');
                }
                
                // Convert to integer to remove decimal places
                const nominalValue = data.uang_jalan_nominal ? Math.round(parseFloat(data.uang_jalan_nominal)) : '';
                document.getElementById('edit_modal_uang_jalan_nominal').value = nominalValue;
                
                const editTanpaUangJalanCheckbox = document.getElementById('edit_modal_tanpa_uang_jalan');
                if (editTanpaUangJalanCheckbox) {
                    editTanpaUangJalanCheckbox.checked = (data.tanpa_uang_jalan == 1);
                    const uangJalanInput = document.getElementById('edit_modal_uang_jalan_nominal');
                    if (editTanpaUangJalanCheckbox.checked) {
                        uangJalanInput.readOnly = true;
                        uangJalanInput.classList.add('bg-gray-100', 'text-gray-500');
                    } else {
                        uangJalanInput.readOnly = false;
                        uangJalanInput.classList.remove('bg-gray-100', 'text-gray-500');
                    }
                }
                
                // Update destinations based on fetched lokasi
                updateDestinationOptions('edit');
                // Restore selection after update because updateDestinationOptions clears it
                if (data.tujuan_pengambilan) {
                    const editTujuanSelect = document.getElementById('edit_modal_tujuan_pengambilan');
                    const targetVal = data.tujuan_pengambilan.toLowerCase().trim();
                    let matched = false;
                    for (let i = 0; i < editTujuanSelect.options.length; i++) {
                        if (editTujuanSelect.options[i].value.toLowerCase().trim() === targetVal) {
                            editTujuanSelect.selectedIndex = i;
                            matched = true;
                            break;
                        }
                    }
                    if (!matched) {
                        editTujuanSelect.value = data.tujuan_pengambilan;
                    }
                }

                // Add listener for lokasi change in edit modal
                const editLokasiSelect = document.getElementById('edit_modal_lokasi');
                if (editLokasiSelect) {
                    editLokasiSelect.onchange = () => {
                        updateDestinationOptions('edit');
                        if (editLokasiSelect.value === 'batam') {
                            document.getElementById('edit_modal_jenis_barang').value = data.nama_barang_manifest || '';
                        }
                    };
                }

                // Setup auto-fill and auto-calculate functions
                setupEditModalSupirAutoFill();
                setupEditModalUangJalanCalculation(data.size);
                console.log('Successfully completed openEditModal populate block.');
            } catch (err) {
                console.error('CRITICAL ERROR in openEditModal populate block:', err);
                alert('JS Error: ' + err.message);
            }
        })
        .catch(error => {
            console.error('Error fetching Surat Jalan data:', error);
            alert('Error saat memuat data: ' + error.message);
            closeEditModal();
            
            // Show more detailed error message
            let errorMsg = 'Gagal mengambil data Surat Jalan. ';
            if (error.message) {
                errorMsg += error.message;
            } else if (error.error) {
                errorMsg += error.error;
            } else {
                errorMsg += 'Silakan coba lagi atau hubungi administrator.';
            }
            errorMsg += '\n\nID: ' + suratJalanId;
            
            alert(errorMsg);
        });
}

// Setup auto-fill plat nomor when supir is selected in edit modal
function setupEditModalSupirAutoFill() {
    const supirSelect = document.getElementById('edit_modal_supir');
    const noPlatInput = document.getElementById('edit_modal_no_plat');
    
    if (supirSelect && noPlatInput) {
        supirSelect.removeEventListener('change', handleEditModalSupirChange);
        supirSelect.addEventListener('change', handleEditModalSupirChange);
    }
}

function handleEditModalSupirChange(e) {
    const selectedOption = e.target.options[e.target.selectedIndex];
    const platNumber = selectedOption.getAttribute('data-plat');
    const noPlatInput = document.getElementById('edit_modal_no_plat');
    
    if (platNumber && platNumber.trim() !== '') {
        noPlatInput.value = platNumber;
    }
}

// Setup auto-calculate uang jalan in edit modal
function setupEditModalUangJalanCalculation(containerSize) {
    const tujuanPengambilanSelect = document.getElementById('edit_modal_tujuan_pengambilan');
    const uangJalanNominalInput = document.getElementById('edit_modal_uang_jalan_nominal');
    const uangJalanTypeRadios = document.querySelectorAll('#modalEditSuratJalan input[name="uang_jalan_type"]');
    const sizeSelect = document.getElementById('edit_modal_size');
    const tanpaUangJalanCheckbox = document.getElementById('edit_modal_tanpa_uang_jalan');
    
    if (tanpaUangJalanCheckbox && uangJalanNominalInput) {
        tanpaUangJalanCheckbox.addEventListener('change', function() {
            if (this.checked) {
                uangJalanNominalInput.value = '0';
                uangJalanNominalInput.readOnly = true;
                uangJalanNominalInput.classList.add('bg-gray-100', 'text-gray-500');
            } else {
                uangJalanNominalInput.readOnly = false;
                uangJalanNominalInput.classList.remove('bg-gray-100', 'text-gray-500');
                calculateEditModalUangJalan();
            }
        });
    }
    
    function calculateEditModalUangJalan() {
        const selectedOption = tujuanPengambilanSelect.options[tujuanPengambilanSelect.selectedIndex];
        const ringInput = document.getElementById('edit_modal_ring');
        if (ringInput) {
            ringInput.value = selectedOption ? (selectedOption.getAttribute('data-ring') || '') : '';
        }
        if (!selectedOption) return;
        if (tanpaUangJalanCheckbox && tanpaUangJalanCheckbox.checked) return;
        const uangJalan20 = parseFloat(selectedOption.getAttribute('data-uang-jalan-20')) || 0;
        const uangJalan40 = parseFloat(selectedOption.getAttribute('data-uang-jalan-40')) || 0;
        const uangJalanType = document.querySelector('#modalEditSuratJalan input[name="uang_jalan_type"]:checked');
        const lokasiSelect = document.getElementById('edit_modal_lokasi');
        const feType = document.querySelector('#modalEditSuratJalan input[name="f_e"]:checked')?.value || 'Full';
        
        const currentSize = sizeSelect.value;
        const isBatam = lokasiSelect && lokasiSelect.value === 'batam';
        let uangJalan = 0;
        
        if (isBatam) {
            const uj20Full = parseFloat(selectedOption.getAttribute('data-uj20-full')) || 0;
            const uj20Empty = parseFloat(selectedOption.getAttribute('data-uj20-empty')) || 0;
            const uj40Full = parseFloat(selectedOption.getAttribute('data-uj40-full')) || 0;
            const uj40Empty = parseFloat(selectedOption.getAttribute('data-uj40-empty')) || 0;

            if (currentSize === '20' || currentSize === '20ft') {
                uangJalan = feType === 'Full' ? uj20Full : uj20Empty;
            } else if (currentSize === '40' || currentSize === '40ft' || currentSize === '40hc' || currentSize === '40 hc') {
                uangJalan = feType === 'Full' ? uj40Full : uj40Empty;
            } else {
                uangJalan = feType === 'Full' ? uj20Full : uj20Empty;
            }
        } else {
            const uangJalan20 = parseFloat(selectedOption.getAttribute('data-uang-jalan-20')) || 0;
            const uangJalan40 = parseFloat(selectedOption.getAttribute('data-uang-jalan-40')) || 0;
            
            if (currentSize === '20' || currentSize === '20ft') {
                uangJalan = uangJalan20;
            } else if (currentSize === '40' || currentSize === '40ft' || currentSize === '40hc' || currentSize === '40 hc') {
                uangJalan = uangJalan40;
            } else {
                uangJalan = uangJalan20;
            }
        }
        
        if (uangJalanType && uangJalanType.value === 'setengah') {
            uangJalan = uangJalan / 2;
        }
        
        if (uangJalan > 0) {
            uangJalanNominalInput.value = Math.round(uangJalan);
        }
    }
    
    if (tujuanPengambilanSelect && uangJalanNominalInput && sizeSelect) {
        tujuanPengambilanSelect.removeEventListener('change', calculateEditModalUangJalan);
        sizeSelect.removeEventListener('change', calculateEditModalUangJalan);
        
        tujuanPengambilanSelect.addEventListener('change', calculateEditModalUangJalan);
        sizeSelect.addEventListener('change', calculateEditModalUangJalan);
        
        uangJalanTypeRadios.forEach(radio => {
            radio.removeEventListener('change', calculateEditModalUangJalan);
            radio.addEventListener('change', calculateEditModalUangJalan);
        });

        // Add listener for F/E radio in edit modal
        const feRadios = document.querySelectorAll('#modalEditSuratJalan input[name="f_e"]');
        feRadios.forEach(radio => {
            radio.addEventListener('change', calculateEditModalUangJalan);
        });
    }
}

// Handle edit form submit
function handleEditFormSubmit(event) {
    event.preventDefault();
    updateBuntutValue('edit');
    
    const form = document.getElementById('formEditSuratJalan');
    const submitBtn = document.getElementById('btnSubmitEditModal');
    const submitText = document.getElementById('btnSubmitEditText');
    const submitLoading = document.getElementById('btnSubmitEditLoading');
    
    // Validate required fields
    const nomorSuratJalan = document.getElementById('edit_modal_nomor_surat_jalan').value.trim();
    const tanggalSuratJalan = document.getElementById('edit_modal_tanggal_surat_jalan').value.trim();
    
    if (!nomorSuratJalan) {
        showEditModalAlert('Field Wajib Diisi!', 'Nomor Surat Jalan harus diisi sebelum menyimpan.', 'error');
        document.getElementById('edit_modal_nomor_surat_jalan').focus();
        return false;
    }
    
    if (!tanggalSuratJalan) {
        showEditModalAlert('Field Wajib Diisi!', 'Tanggal Surat Jalan harus diisi sebelum menyimpan.', 'error');
        document.getElementById('edit_modal_tanggal_surat_jalan').focus();
        return false;
    }

    // Validate Menggunakan LOLO
    const editMenggunakanLolo = document.querySelector('#modalEditSuratJalan input[name="menggunakan_lolo"]:checked')?.value;
    if (!editMenggunakanLolo) {
        showEditModalAlert('Field Wajib Diisi!', 'Pilihan Menggunakan LOLO harus dipilih (Ya atau Tidak).', 'error');
        return false;
    }
    if (editMenggunakanLolo === 'ya') {
        const type = document.getElementById('edit_tipe_operator_lolo').value;
        const selectedOperator = type === 'AYP' ? document.getElementById('edit_operator_lolo_karyawan_id').value : document.getElementById('edit_operator_lolo_vendor').value.trim();
        if (!type || !selectedOperator) {
            showEditModalAlert('Field Wajib Diisi!', 'Pilih atau isi operator LOLO.', 'error');
            return false;
        }
    }
    
    // Validate Sumber Buntut
    const editBuntutAsal = document.querySelector('input[name="buntut_asal"]#edit_modal_buntut_asal_ayp')?.checked ? 'AYP' : 'PB';
    if (editBuntutAsal === 'AYP') {
        const hiddenEditBuntut = document.getElementById('edit_modal_buntut_plat_kir');
        const searchInputEditBuntut = document.getElementById('edit_modal_buntut_search_input');
        let isValidEditBuntut = false;
        const val = hiddenEditBuntut ? hiddenEditBuntut.value.trim() : '';
        const editModalOptions = document.querySelectorAll('.edit-modal-buntut-opt');
        if (val) {
            editModalOptions.forEach(opt => {
                if (opt.getAttribute('data-value') === val) isValidEditBuntut = true;
            });
        }
        if (!isValidEditBuntut && searchInputEditBuntut && searchInputEditBuntut.value.trim()) {
            const text = searchInputEditBuntut.value.trim().toLowerCase();
            editModalOptions.forEach(opt => {
                if ((opt.getAttribute('data-value') || '').toLowerCase() === text || (opt.getAttribute('data-label') || '').toLowerCase() === text) {
                    isValidEditBuntut = true;
                    hiddenEditBuntut.value = opt.getAttribute('data-value');
                }
            });
        }
        if (!isValidEditBuntut) {
            showEditModalAlert('Validasi Gagal!', 'Data tidak ada, silahkan periksa kembali', 'error');
            if (searchInputEditBuntut) searchInputEditBuntut.focus();
            return false;
        }
    } else {
        const inputEditBuntut = document.getElementById('edit_modal_buntut_plat_kir_input');
        const hiddenEditBuntut = document.getElementById('edit_modal_buntut_plat_kir');
        if (hiddenEditBuntut && inputEditBuntut) hiddenEditBuntut.value = inputEditBuntut.value;
    }
    
    // Show loading state
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    submitLoading.classList.remove('hidden');
    
    // Submit form via AJAX
    const formData = new FormData(form);
    
    fetch(form.action, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(parseJsonResponse)
    .then(data => {
        // Success - redirect with success message
        if (data.redirect) {
            // Check if URL already has query parameters
            const separator = data.redirect.includes('?') ? '&' : '?';
            window.location.href = data.redirect + separator + 'success=1';
        } else {
            window.location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        
        // Reset button state
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        submitLoading.classList.add('hidden');
        
        // Show error message
        let errorMessage = '';
        let errorTitle = 'Validasi Gagal!';
        
        if (error.errors && Object.keys(error.errors).length > 0) {
            errorTitle = 'Validasi Gagal! Silakan periksa kembali data yang diinput:';
            const errorItems = [];
            
            for (const [field, messages] of Object.entries(error.errors)) {
                const fieldLabel = getFieldLabel(field);
                messages.forEach(msg => {
                    errorItems.push(`<li class="ml-4"><strong>${fieldLabel}:</strong> ${msg}</li>`);
                });
            }
            
            errorMessage = `<ul class="list-disc mt-2 text-sm">${errorItems.join('')}</ul>`;
        } else if (error.message) {
            errorMessage = error.message;
        } else {
            errorTitle = 'Terjadi Kesalahan!';
            errorMessage = 'Gagal mengupdate surat jalan. Silakan coba lagi atau hubungi administrator.';
        }
        
        showEditModalAlert(errorTitle, errorMessage, 'error');
    });
    
    return false;
}

// Show alert inside edit modal
function showEditModalAlert(title, message, type = 'error') {
    const existingAlert = document.querySelector('#modalEditSuratJalan .modal-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `modal-alert mb-4 px-4 py-3 rounded-lg ${
        type === 'error' 
            ? 'bg-red-50 border border-red-200 text-red-800' 
            : 'bg-green-50 border border-green-200 text-green-800'
    }`;
    
    alertDiv.innerHTML = `
        <div class="flex items-start w-full">
            <svg class="w-5 h-5 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                ${type === 'error' 
                    ? '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>'
                    : '<path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>'
                }
            </svg>
            <div class="flex-1">
                <div class="font-semibold mb-1">${title}</div>
                <div class="text-sm">${message}</div>
            </div>
            <button type="button" class="ml-3 flex-shrink-0 ${type === 'error' ? 'text-red-600 hover:text-red-800' : 'text-green-600 hover:text-green-800'}" onclick="this.parentElement.parentElement.remove()">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                </svg>
            </button>
        </div>
    `;
    
    const modalBody = document.querySelector('#formEditSuratJalan');
    modalBody.insertBefore(alertDiv, modalBody.firstChild);
    
    const modalContent = document.querySelector('#modalEditSuratJalan .max-h-\\[70vh\\]');
    if (modalContent) {
        modalContent.scrollTop = 0;
    }
}

// Close edit modal
function closeEditModal() {
    document.getElementById('modalEditSuratJalan').classList.add('hidden');
    document.getElementById('formEditSuratJalan').reset();
    
    const submitBtn = document.getElementById('btnSubmitEditModal');
    const submitText = document.getElementById('btnSubmitEditText');
    const submitLoading = document.getElementById('btnSubmitEditLoading');
    
    submitBtn.disabled = false;
    submitText.classList.remove('hidden');
    submitLoading.classList.add('hidden');
    
    // Reset buntut
    editBuntutDropdown.reset();
    const inputEditBuntut = document.getElementById('edit_modal_buntut_plat_kir_input');
    if (inputEditBuntut) inputEditBuntut.value = '';
    toggleBuntutSource('AYP', 'edit');
    const aypEditRadio = document.getElementById('edit_modal_buntut_asal_ayp');
    if (aypEditRadio) aypEditRadio.checked = true;

    const existingAlert = document.querySelector('#modalEditSuratJalan .modal-alert');
    if (existingAlert) {
        existingAlert.remove();
    }
}

// Close edit modal when clicking outside
document.addEventListener('click', function(event) {
    const editModal = document.getElementById('modalEditSuratJalan');
    if (event.target === editModal) {
        closeEditModal();
    }
});

function printSJBongkaran(suratJalanId) {
    // Print existing surat jalan bongkaran
    window.open('/surat-jalan-bongkaran-batam/' + suratJalanId + '/print', '_blank');
}

function deleteSuratJalan(suratJalanId) {
    if (confirm('Apakah Anda yakin ingin menghapus surat jalan ini?')) {
        // Create a form to submit delete request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/surat-jalan-bongkaran-batam/' + suratJalanId;
        form.style.display = 'none';

        // Add CSRF token
        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        form.appendChild(csrfInput);

        // Add DELETE method
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';
        form.appendChild(methodInput);

        document.body.appendChild(form);
        form.submit();
    }
}

// ============================================================
// BULK CREATE SURAT JALAN FUNCTIONS
// ============================================================

let bulkParsedRows = [];

function buatSuratJalanMassal() {
    document.getElementById('modalBuatSuratJalanMassal').classList.remove('hidden');
    document.getElementById('bulkTextarea').value = '';
    document.getElementById('bulkPreviewContainer').classList.add('hidden');
    document.getElementById('bulkPreviewBody').innerHTML = '';
    document.getElementById('bulkParseInfo').textContent = '';
    document.getElementById('btnSubmitBulk').disabled = true;
    document.getElementById('bulkModalAlertArea').innerHTML = '';
    bulkParsedRows = [];

    // Initialize lokasi and destination options
    const bulkLokasiSelect = document.getElementById('bulk_lokasi');
    if (bulkLokasiSelect) {
        bulkLokasiSelect.value = 'batam'; // Default to batam
        updateDestinationOptions('bulk');
        
        bulkLokasiSelect.onchange = () => {
            updateDestinationOptions('bulk');
        };
    }
}

function closeBulkModal() {
    document.getElementById('modalBuatSuratJalanMassal').classList.add('hidden');
    bulkParsedRows = [];
}

const tujuanData = {
    batam: [
        @foreach($pricelistUangJalanBatams as $t)
        {
            expedisi: {!! json_encode(strtoupper($t->expedisi)) !!},
            ring: {!! json_encode((string)$t->ring) !!},
            wilayahs: {!! json_encode(array_map('trim', explode(',', strtolower($t->wilayah)))) !!},
            uj20_full: {{ $t->tarif_20ft_full ?? 0 }},
            uj20_empty: {{ $t->tarif_20ft_empty ?? 0 }},
            uj40_full: {{ $t->tarif_40ft_full ?? 0 }},
            uj40_empty: {{ $t->tarif_40ft_empty ?? 0 }}
        },
        @endforeach
    ],
    bintan: []
};

async function parseBulkData() {
    const textarea = document.getElementById('bulkTextarea');
    const rawText = textarea.value.trim();

    if (!rawText) {
        showBulkAlert('Data Kosong', 'Silakan paste atau ketik data surat jalan terlebih dahulu.', 'error');
        return;
    }

    const parseInfo = document.getElementById('bulkParseInfo');
    const submitBtn = document.getElementById('btnSubmitBulk');
    const previewContainer = document.getElementById('bulkPreviewContainer');
    
    // Show loading indicator
    previewContainer.classList.remove('hidden');
    parseInfo.innerHTML = '<span class="text-blue-500 font-semibold">Mengecek ukuran kontainer...</span>';
    submitBtn.disabled = true;

    const lines = rawText.split('\n').filter(line => line.trim() !== '');
    const isVoyageEmpty = '{{ $selectedVoyage }}' === '';
    let columnKeys = [
        'nomor_surat_jalan', 'tanggal_surat_jalan', 'no_kontainer',
        'supir', 'no_plat', 'buntut_asal', 'buntut_plat_kir_ayp', 'buntut_plat_kir_pb',
        'aktifitas', 'lokasi', 'tujuan_pengiriman', 'f_e', 'menggunakan_lolo'
    ];
    if (isVoyageEmpty) {
        columnKeys.push('no_voyage');
    }

    // Ekstrak semua no_kontainer
    const noKontainers = [];
    lines.forEach(line => {
        const cols = line.split(';');
        const noKontainerCol = cols[2] ? cols[2].trim() : '';
        if (noKontainerCol) {
            noKontainers.push(noKontainerCol);
        }
    });

    let containerSizes = {};
    if (noKontainers.length > 0) {
        try {
            const response = await fetch('{{ route("surat-jalan-bongkaran-batam.check-container-sizes") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ no_kontainers: noKontainers })
            });
            const data = await response.json();
            if (data.success) {
                containerSizes = data.sizes;
            }
        } catch (error) {
            console.error('Error fetching container sizes:', error);
        }
    }

    bulkParsedRows = [];
    const tbody = document.getElementById('bulkPreviewBody');
    tbody.innerHTML = '';

    let warnings = [];
    let errors = [];

    lines.forEach((line, index) => {
        const cols = line.split(';');
        const row = {};

        columnKeys.forEach((key, colIndex) => {
            row[key] = (cols[colIndex] || '').trim();
        });

        if (!row.nomor_surat_jalan) {
            warnings.push(`Baris ${index + 1}: Nomor Surat Jalan kosong, baris ini akan diabaikan.`);
            return;
        }

        row._original_line = line; // Store original line for failure recovery
        bulkParsedRows.push(row);

        // Fungsi bantuan untuk format tanggal Excel di preview
        let displayTanggal = formatBongkaranDisplayDate(row.tanggal_surat_jalan) || '<span class="text-gray-400 italic">hari ini</span>';
        if (row.tanggal_surat_jalan && !isNaN(row.tanggal_surat_jalan) && parseInt(row.tanggal_surat_jalan) > 10000) {
            const serial = parseInt(row.tanggal_surat_jalan);
            const jsDate = new Date(Math.round((serial - 25569) * 86400 * 1000));
            const y = jsDate.getUTCFullYear();
            const m = String(jsDate.getUTCMonth() + 1).padStart(2, '0');
            const d = String(jsDate.getUTCDate()).padStart(2, '0');
            displayTanggal = formatBongkaranDisplayDate(`${y}-${m}-${d}`);
            row.tanggal_surat_jalan = `${y}-${m}-${d}`;
        }

        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50';

        let displayBiaya = 0;
        let matchedItem = null;
        let rowLokasi = (row.lokasi || 'batam').toLowerCase();
        if (rowLokasi !== 'batam' && rowLokasi !== 'jakarta') {
            rowLokasi = 'batam'; // Fallback to batam for Surat Jalan Bongkaran Batam
        }
        
        let searchTujuan = (row.tujuan_pengiriman || '').trim();
        const kontainerSize = containerSizes[row.no_kontainer] || '20'; // Default to 20 if unknown
        const displaySize = containerSizes[row.no_kontainer] || '<span class="text-amber-500 font-semibold" title="Default 20ft">20*</span>';
        
        let requestedExpedisi = null;
        let requestedRing = null;
        const matchTujuan = searchTujuan.match(/^(.*?)\s*\((?:Ring\s+(\d+)\s*-\s*)?([A-Za-z0-9]+)\)$/i);
        if (matchTujuan) {
            searchTujuan = matchTujuan[1].trim();
            requestedRing = matchTujuan[2] ? matchTujuan[2].trim() : null;
            requestedExpedisi = matchTujuan[3] ? matchTujuan[3].toUpperCase().trim() : null;
        }
        searchTujuan = searchTujuan.toLowerCase();

        if (tujuanData[rowLokasi]) {
            matchedItem = tujuanData[rowLokasi].find(item => {
                if (requestedExpedisi && item.expedisi !== requestedExpedisi) return false;
                if (requestedRing && item.ring != requestedRing) return false;
                return item.wilayahs.includes(searchTujuan);
            });
        }
        
        if (matchedItem) {
            const feType = row.f_e || 'Full';
            const isFull = (feType.toLowerCase() === 'full' || feType.toLowerCase() === 'f');
            
            if (rowLokasi === 'batam') {
                if (kontainerSize == '40' || kontainerSize == '45') {
                    displayBiaya = isFull ? matchedItem.uj40_full : matchedItem.uj40_empty;
                } else {
                    displayBiaya = isFull ? matchedItem.uj20_full : matchedItem.uj20_empty;
                }
            } else {
                displayBiaya = matchedItem.uj20 || 0;
            }
        }

        let loloDisplay = '';
        const rawLolo = (row.menggunakan_lolo || '').trim().toLowerCase();
        if (!rawLolo) {
            errors.push(`Baris ${index + 1}: Kolom Menggunakan LOLO wajib diisi (Ya / Tidak).`);
            loloDisplay = '<span class="text-red-600 font-bold">KOSONG</span>';
        } else if (!['ya', 'tidak', '1', '0', 'true', 'false'].includes(rawLolo)) {
            errors.push(`Baris ${index + 1}: Kolom Menggunakan LOLO bernilai "${row.menggunakan_lolo}". Harus "Ya" atau "Tidak".`);
            loloDisplay = `<span class="text-red-600 font-bold">${row.menggunakan_lolo}</span>`;
        } else {
            loloDisplay = (rawLolo === 'ya' || rawLolo === '1' || rawLolo === 'true')
                ? '<span class="text-green-600 font-semibold">Ya</span>'
                : '<span class="text-gray-600 font-medium">Tidak</span>';
        }

        const cellValues = [
            bulkParsedRows.length,
            row.nomor_surat_jalan,
            displayTanggal,
            row.no_kontainer || '-',
            row.supir || '-',
            row.no_plat || '-',
            row.buntut_asal || 'AYP',
            row.buntut_plat_kir_ayp || '-',
            row.buntut_plat_kir_pb || '-',
            row.aktifitas || '-',
            row.lokasi || 'batam',
            row.tujuan_pengiriman || '-',
            row.f_e || 'Full',
            loloDisplay,
            displaySize,
            displayBiaya > 0 ? 'Rp ' + displayBiaya.toLocaleString('id-ID') : '<span class="text-gray-400 italic">Auto (Berdasarkan Kontainer)</span>'
        ];

        if (isVoyageEmpty) {
            if (!row.no_voyage) {
                cellValues.push('<span class="text-red-600 font-bold">KOSONG</span>');
                errors.push(`Baris ${index + 1}: No Voyage kosong. Harap isi No Voyage atau pilih filter di halaman depan.`);
            } else {
                cellValues.push(row.no_voyage);
            }
        }

        cellValues.forEach((val, i) => {
            const td = document.createElement('td');
            td.className = 'px-3 py-2 whitespace-nowrap';
            if (i === 1) {
                td.className += ' font-semibold text-indigo-700';
            }
            td.innerHTML = val;
            tr.appendChild(td);
        });

        tbody.appendChild(tr);
    });

    // Show preview

    if (bulkParsedRows.length > 0) {
        previewContainer.classList.remove('hidden');
        
        if (errors.length > 0) {
            parseInfo.innerHTML = `<span class="text-red-600 font-semibold">Terdapat ${errors.length} baris bermasalah</span>`;
            submitBtn.disabled = true;
            showBulkAlert('Gagal Memproses Data', errors.join('<br>'), 'error');
        } else {
            parseInfo.innerHTML = `<span class="text-green-600 font-semibold">${bulkParsedRows.length} baris valid</span>` +
                (warnings.length > 0 ? ` | <span class="text-amber-600">${warnings.length} peringatan</span>` : '');
            submitBtn.disabled = false;
            
            if (warnings.length > 0) {
                showBulkAlert('Peringatan', warnings.join('<br>'), 'warning');
            } else {
                document.getElementById('bulkModalAlertArea').innerHTML = '';
            }
        }
    } else {
        previewContainer.classList.add('hidden');
        parseInfo.innerHTML = '<span class="text-red-600 font-semibold">Tidak ada baris valid ditemukan</span>';
        submitBtn.disabled = true;
        showBulkAlert('Tidak Ada Data', 'Tidak ada baris dengan Nomor Surat Jalan yang valid. Pastikan format data sesuai panduan.', 'error');
    }
}

function submitBulkSuratJalan() {
    if (bulkParsedRows.length === 0) {
        showBulkAlert('Error', 'Tidak ada data untuk disimpan. Silakan parse data terlebih dahulu.', 'error');
        return;
    }

    const submitBtn = document.getElementById('btnSubmitBulk');
    const submitText = document.getElementById('btnBulkSubmitText');
    const submitLoading = document.getElementById('btnBulkSubmitLoading');

    // Loading state
    submitBtn.disabled = true;
    submitText.classList.add('hidden');
    submitLoading.classList.remove('hidden');

    const bulkFEVal = document.querySelector('input[name="bulk_f_e"]:checked') ? document.querySelector('input[name="bulk_f_e"]:checked').value : 'Full';
    const payload = {
        nama_kapal: '{{ $selectedKapal }}',
        no_voyage: '{{ $selectedVoyage }}',
        lokasi: document.getElementById('bulk_lokasi').value,
        tujuan_pengambilan: document.getElementById('bulk_tujuan_pengambilan').value,
        f_e: bulkFEVal,
        rows: bulkParsedRows,
        _token: '{{ csrf_token() }}'
    };

    fetch('{{ route("surat-jalan-bongkaran-batam.store-bulk", [], false) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(payload)
    })
    .then(response => response.json())
    .then(data => {
        // Reset loading
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        submitLoading.classList.add('hidden');

        if (data.success) {
            let msg = data.message;
            if (data.errors && data.errors.length > 0) {
                msg += '<br><br><strong>Detail error:</strong><br>' + data.errors.join('<br>');
                showBulkOverlay('Sebagian Berhasil', msg, 'warning');
            } else {
                showBulkOverlay('Berhasil!', msg, 'success');
            }

            // Redirect after 4 seconds
            setTimeout(() => {
                if (data.redirect) {
                    window.location.href = data.redirect;
                } else {
                    window.location.reload();
                }
            }, 4000);
        } else {
            let errorMsg = data.message || 'Gagal menyimpan data.';
            if (data.errors && data.errors.length > 0) {
                errorMsg += '<br><br><strong>Detail:</strong><br>' + data.errors.join('<br>');
            }
            
            // If some succeeded, change title to "Sebagian Berhasil"
            let title = data.success_count > 0 ? 'Sebagian Berhasil' : 'Gagal';
            let alertType = data.success_count > 0 ? 'warning' : 'error';
            
            showBulkOverlay(title, errorMsg, alertType);
            
            if (data.failed_rows && data.failed_rows.length > 0) {
                // put failed rows back into textarea
                document.getElementById('bulkTextarea').value = data.failed_rows.join('\n');
                // parse again so preview updates with only failed rows
                parseBulkData(); 
            }
        }
    })
    .catch(error => {
        console.error('Bulk submit error:', error);
        submitBtn.disabled = false;
        submitText.classList.remove('hidden');
        submitLoading.classList.add('hidden');
        showBulkOverlay('Error', 'Terjadi kesalahan jaringan. Silakan coba lagi.', 'error');
    });
}

function showBulkAlert(title, message, type = 'error') {
    const alertArea = document.getElementById('bulkModalAlertArea');

    const colorMap = {
        'error': { bg: 'bg-red-50', border: 'border-red-200', text: 'text-red-800', btn: 'text-red-600 hover:text-red-800' },
        'success': { bg: 'bg-green-50', border: 'border-green-200', text: 'text-green-800', btn: 'text-green-600 hover:text-green-800' },
        'warning': { bg: 'bg-amber-50', border: 'border-amber-200', text: 'text-amber-800', btn: 'text-amber-600 hover:text-amber-800' }
    };
    const colors = colorMap[type] || colorMap['error'];

    alertArea.innerHTML = `
        <div class="mb-4 px-4 py-3 rounded-lg ${colors.bg} ${colors.border} border ${colors.text}">
            <div class="flex items-start">
                <div class="flex-1">
                    <div class="font-semibold mb-1">${title}</div>
                    <div class="text-sm">${message}</div>
                </div>
                <button type="button" class="ml-3 flex-shrink-0 ${colors.btn}" onclick="this.closest('.mb-4').remove()">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
        </div>
    `;
    alertArea.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

const tarifLoloBongkaran = @json($tarifLoloBatam);
function fillLoloCost(mode) {
    const modal = document.getElementById(mode === 'create' ? 'modalBuatSuratJalan' : 'modalEditSuratJalan');
    if (modal.querySelector('input[name="menggunakan_lolo"]:checked')?.value !== 'ya') return;
    const size = (document.getElementById(mode === 'create' ? 'modal_size' : 'edit_modal_size').value.match(/20|40|45/) || [])[0];
    const input = document.getElementById(`${mode}_biaya_lolo`);
    const hint = document.getElementById(`${mode}_biaya_lolo_hint`);
    if (size && Object.prototype.hasOwnProperty.call(tarifLoloBongkaran, size)) {
        input.value = new Intl.NumberFormat('id-ID').format(tarifLoloBongkaran[size]);
        hint.textContent = 'Tarif Master Pricelist LOLO Batam untuk kontainer ' + size + ' FT.';
    } else {
        input.value = '';
        hint.textContent = size ? 'Tarif belum tersedia. Isi biaya secara manual.' : 'Pilih ukuran kontainer untuk mengisi tarif otomatis.';
    }
}
['create', 'edit'].forEach(mode => {
    const modal = document.getElementById(mode === 'create' ? 'modalBuatSuratJalan' : 'modalEditSuratJalan');
    modal.querySelectorAll('input[name="menggunakan_lolo"]').forEach(radio => radio.addEventListener('change', () => {
        if (radio.checked && radio.value === 'ya') fillLoloCost(mode);
    }));
    document.getElementById(mode === 'create' ? 'modal_size' : 'edit_modal_size').addEventListener('change', () => fillLoloCost(mode));
    document.getElementById(`${mode}_biaya_lolo`).addEventListener('input', function() {
        const digits = this.value.replace(/\D/g, '');
        this.value = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
    });
});

function toggleLoloOperator(mode) {
    const modal = document.getElementById(mode === 'edit' ? 'modalEditSuratJalan' : 'modalBuatSuratJalan');
    const enabled = modal.querySelector('input[name="menggunakan_lolo"]:checked')?.value === 'ya';
    const fields = document.getElementById(`${mode}_lolo_operator_fields`);
    const type = document.getElementById(`${mode}_tipe_operator_lolo`);
    const employee = document.getElementById(`${mode}_operator_lolo_karyawan_id`);
    const vendor = document.getElementById(`${mode}_operator_lolo_vendor`);

    fields.classList.toggle('hidden', !enabled);
    type.required = enabled;
    employee.closest('div').classList.toggle('hidden', !enabled || type.value !== 'AYP');
    vendor.closest('div').classList.toggle('hidden', !enabled || type.value !== 'VENDOR');
    employee.required = enabled && type.value === 'AYP';
    vendor.required = enabled && type.value === 'VENDOR';
    employee.disabled = !employee.required;
    vendor.disabled = !vendor.required;
    type.disabled = !enabled;
}

function showBulkOverlay(title, message, type = 'error') {
    // Also update the in-modal alert
    showBulkAlert(title, message, type);

    // Remove existing overlay if any
    const existing = document.getElementById('bulkResultOverlay');
    if (existing) existing.remove();

    const iconMap = {
        'success': `<svg class="w-16 h-16 text-green-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`,
        'warning': `<svg class="w-16 h-16 text-amber-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>`,
        'error': `<svg class="w-16 h-16 text-red-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>`
    };

    const bgMap = {
        'success': 'bg-green-50 border-green-300',
        'warning': 'bg-amber-50 border-amber-300',
        'error': 'bg-red-50 border-red-300'
    };

    const overlay = document.createElement('div');
    overlay.id = 'bulkResultOverlay';
    overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.5);';
    overlay.innerHTML = `
        <div class="rounded-xl shadow-2xl p-8 max-w-lg w-full mx-4 border-2 ${bgMap[type] || bgMap['error']}" style="background:white;max-height:80vh;overflow-y:auto;">
            ${iconMap[type] || iconMap['error']}
            <h3 class="text-xl font-bold text-center mb-2">${title}</h3>
            <div class="text-sm text-gray-700 text-center mb-4">${message}</div>
            <button onclick="document.getElementById('bulkResultOverlay').remove()" class="w-full px-4 py-2 bg-gray-800 hover:bg-gray-900 text-white rounded-lg font-medium transition">Tutup</button>
        </div>
    `;
    document.body.appendChild(overlay);
}

</script>
@endpush
