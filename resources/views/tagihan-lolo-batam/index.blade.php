@extends('layouts.app')

@section('title', 'Tagihan LOLO Batam')
@section('page_title', 'Tagihan LOLO Batam')

@section('content')
<style>
    .lolo-page { width: 100%; min-width: 0; }
    .lolo-page .lolo-actions > a { min-height: 40px; justify-content: center; white-space: nowrap; }
    .lolo-page .lolo-stat { gap: 12px; }
    .lolo-page .lolo-stat > div:first-child { min-width: 0; }
    .lolo-page .lolo-stat > div:last-child { flex-shrink: 0; width: 40px; height: 40px; }
    .lolo-page .lolo-filters input,
    .lolo-page .lolo-filters select { min-height: 42px; background-color: #fff; }
    .lolo-page .lolo-filters input:focus,
    .lolo-page .lolo-filters select:focus { outline: 2px solid #a5b4fc; outline-offset: 1px; border-color: #6366f1; }
    .lolo-page .lolo-table-scroll { max-height: 72vh; overflow: auto; }
    .lolo-page .lolo-table { width: 100%; min-width: 1480px; border-collapse: separate; border-spacing: 0; }
    .lolo-page .lolo-table thead th { position: sticky; top: 0; z-index: 10; background: #f8fafc; padding: 14px 16px; border-bottom: 1px solid #e2e8f0; font-size: 10px; letter-spacing: .04em; white-space: nowrap; }
    .lolo-page .lolo-table tbody td { padding: 14px 16px; vertical-align: top; border-bottom: 1px solid #f1f5f9; }
    .lolo-page .lolo-table tbody tr:last-child td { border-bottom: 0; }
    .lolo-page .lolo-table tbody tr:hover { background-color: #f8faff; }
    .lolo-page .lolo-operator { width: 260px; min-width: 260px; white-space: normal; }
    .lolo-page .lolo-operator select,
    .lolo-page .lolo-operator input[type="text"] { min-height: 36px; border: 1px solid #d1d5db; }
    .lolo-page .operator-save-status { display: block; white-space: normal; line-height: 1.5; }
    .lolo-page .lolo-status { min-width: 190px; max-width: 240px; white-space: normal; }
    .lolo-page .lolo-status a,
    .lolo-page .lolo-status > span { line-height: 1.5; text-align: left; }
    .lolo-page .lolo-modal-card { max-height: calc(100dvh - 32px); display: flex; flex-direction: column; }
    .lolo-page #modalPranotaForm { display: flex; flex-direction: column; min-height: 0; }
    .lolo-page .lolo-modal-body { min-height: 0; overflow-y: auto; }
    .lolo-page .lolo-modal-header,
    .lolo-page .lolo-modal-footer { flex-shrink: 0; }
    @media (max-width: 639px) {
        .lolo-page .lolo-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; }
        .lolo-page .lolo-actions > a { white-space: normal; padding: 10px; font-size: 12px; text-align: center; }
        .lolo-page .lolo-stat { padding: 16px; }
        .lolo-page .lolo-modal-header,
        .lolo-page .lolo-modal-body,
        .lolo-page .lolo-modal-footer { padding: 16px; }
    }
</style>
<div class="lolo-page mx-auto px-4 py-6 max-w-7xl">
    {{-- Header Section --}}
    <div class="flex flex-col xl:flex-row xl:items-start justify-between mb-6 gap-5 bg-white border border-gray-200 rounded-xl p-5 shadow-sm">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-indigo-600 uppercase tracking-wider mb-2">Operasional Batam</p>
            <h1 class="text-2xl font-bold text-gray-900">Tagihan LOLO Batam</h1>
            <p class="text-gray-500 text-sm mt-2 leading-relaxed">Pantau kontainer LOLO dan kelola penerbitan pranota tagihan.</p>
            @if($startDate && $endDate)
                <p class="inline-flex items-center gap-2 text-xs font-medium text-gray-600 mt-3"><i class="fas fa-calendar-alt text-indigo-500" aria-hidden="true"></i>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</p>
            @endif
        </div>
        <div class="lolo-actions flex flex-wrap items-center gap-2 xl:max-w-xl xl:justify-end">
            <a href="{{ route('tagihan-lolo-batam.index') }}" class="inline-flex items-center rounded-lg border border-indigo-200 bg-white px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Ganti Periode</a>
            @if(Route::has('pranota-lolo-batam.index'))
            <a href="{{ route('pranota-lolo-batam.index') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-150">
                <i class="fas fa-file-invoice mr-2"></i>
                Daftar Pranota
            </a>
            @endif
            <a href="{{ route('master.pricelist-lolo-batam.index') }}" class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-150">
                <i class="fas fa-tags mr-2"></i>
                Master Tarif
            </a>
            @can('tagihan-lolo-batam-export')
            <a href="{{ route('tagihan-lolo-batam.export', request()->query()) }}" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-all duration-150">
                <i class="fas fa-file-excel mr-2"></i>
                Export CSV
            </a>
            @endcan
        </div>
    </div>

    {{-- Alert Section --}}
    @if(session('success'))
    <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg shadow-sm flex items-center text-emerald-800 text-sm">
        <i class="fas fa-check-circle text-emerald-500 text-lg mr-3"></i>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-r-lg shadow-sm flex items-center text-red-800 text-sm">
        <i class="fas fa-exclamation-circle text-red-500 text-lg mr-3"></i>
        <span>{{ session('error') }}</span>
    </div>
    @endif

        {{-- ================= KONTAINER LOLO (BONGKARAN & LANGSIR) ================= --}}
        
        {{-- Statistics Cards for Containers --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <div class="lolo-stat bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Kontainer LOLO</p>
                    <h3 class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalKontainerLoloCount, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-400 mt-1">Bongkaran & Langsir Batam</p>
                </div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-cubes"></i>
                </div>
            </div>

            <div class="lolo-stat bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Belum Masuk Pranota</p>
                    <h3 class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($countBelumDitagihKontainer, 0, ',', '.') }}</h3>
                    <p class="text-xs text-amber-600 font-semibold mt-1">Siap dibuatkan pranota</p>
                </div>
                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-hourglass-half"></i>
                </div>
            </div>

            <div class="lolo-stat bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Sudah Masuk Pranota</p>
                    <h3 class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($countSudahDitagihKontainer, 0, ',', '.') }}</h3>
                    <p class="text-xs text-emerald-600 font-medium mt-1">Telah dibuatkan pranota</p>
                </div>
                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>

            <div class="lolo-stat bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Faktur Diterbitkan</p>
                    <h3 class="text-2xl font-bold text-indigo-700 mt-1">{{ number_format($totalTagihanCount, 0, ',', '.') }}</h3>
                    <p class="text-xs text-gray-400 mt-1">Invoice Tagihan LOLO</p>
                </div>
                <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-xl">
                    <i class="fas fa-receipt"></i>
                </div>
            </div>
        </div>

        {{-- Search & Filter Section for Containers --}}
        <div class="mb-6 bg-white p-5 rounded-xl border border-gray-200 shadow-sm">
            <div class="mb-4 border-b border-gray-100 pb-3">
                <h2 class="text-sm font-bold text-gray-800"><i class="fas fa-filter text-indigo-500 mr-2" aria-hidden="true"></i>Filter Kontainer</h2>
                <p class="text-xs text-gray-500 mt-1">Sesuaikan periode, sumber dokumen, dan status pranota.</p>
            </div>
            <form method="GET" action="{{ route('tagihan-lolo-batam.index') }}" class="lolo-filters grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="sm:col-span-2 lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari Kontainer / No. SJ / Kapal</label>
                    <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Nomor kontainer, surat jalan, kapal, supir..." class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sumber Dokumen</label>
                    <select name="sumber" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                        <option value="all" {{ ($sumber ?? '') == 'all' ? 'selected' : '' }}>Semua Sumber</option>
                        <option value="bongkaran" {{ ($sumber ?? '') == 'bongkaran' ? 'selected' : '' }}>Surat Jalan Bongkaran</option>
                        <option value="langsir" {{ ($sumber ?? '') == 'langsir' ? 'selected' : '' }}>Langsir Batam</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Kapal</label>
                    <select name="kapal" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">Semua Kapal</option>
                        @foreach($kapals as $namaKapal)
                            <option value="{{ $namaKapal }}" {{ $kapalFilter === $namaKapal ? 'selected' : '' }}>{{ $namaKapal }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Voyage</label>
                    <select name="voyage" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm bg-white">
                        <option value="">Semua Voyage</option>
                        @foreach($voyages as $nomorVoyage)
                            <option value="{{ $nomorVoyage }}" {{ $voyageFilter === $nomorVoyage ? 'selected' : '' }}>{{ $nomorVoyage }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Status Pranota</label>
                    <select name="status_tagihan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                        <option value="" {{ empty($statusTagihan) ? 'selected' : '' }}>Semua Status</option>
                        <option value="belum" {{ ($statusTagihan ?? '') == 'belum' ? 'selected' : '' }}>Belum Masuk Pranota</option>
                        <option value="sudah" {{ ($statusTagihan ?? '') == 'sudah' ? 'selected' : '' }}>Sudah Masuk Pranota</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" required value="{{ $startDate ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" required value="{{ $endDate ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                </div>

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-3 border-t border-gray-100 pt-4">
                    <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-semibold transition-colors flex items-center justify-center shadow-sm">
                        <i class="fas fa-search mr-1.5"></i> Filter
                    </button>
                    <a href="{{ route('tagihan-lolo-batam.index') }}" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 rounded-lg text-sm transition-colors" title="Reset Filter">
                        <i class="fas fa-undo mr-1.5" aria-hidden="true"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Batch Selection / Container Table Section --}}
        <div>
            {{-- Floating / Top Multi-Select Action Banner --}}
            <div id="selectionBanner" class="hidden mb-4 p-4 bg-indigo-50 border border-indigo-200 rounded-xl flex flex-col sm:flex-row items-center justify-between gap-3 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shrink-0" id="selectedCountBadge">0</span>
                    <div>
                        <p class="text-sm font-bold text-indigo-900"><span id="selectedCountText">0</span> Kontainer LOLO dipilih</p>
                        <p class="text-xs text-indigo-700">Pilihan mencakup semua halaman sesuai filter aktif. Buat satu pranota dari kontainer yang dipilih.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="clearAllSelections()" class="px-3 py-1.5 text-xs text-gray-600 hover:text-gray-800 bg-white border border-gray-300 rounded-lg">
                        Batal Pilihan
                    </button>
                    <button type="button" onclick="openCreatePranotaModal()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold shadow-sm transition-all flex items-center">
                        <i class="fas fa-file-invoice mr-1.5"></i> Buat Pranota dari Kontainer Terpilih
                    </button>
                </div>
            </div>

            {{-- Pending Containers Table Card --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-5 py-4 border-b border-gray-200">
                    <div><h2 class="text-sm font-bold text-gray-800">Daftar Kontainer LOLO</h2><p class="text-xs text-gray-500 mt-1">Pilih kontainer yang belum masuk pranota untuk membuat tagihan.</p></div>
                    <span class="text-xs text-gray-500 whitespace-nowrap">{{ number_format($pendingContainers->total(), 0, ',', '.') }} data sesuai filter</span>
                </div>
                <div class="lolo-table-scroll" tabindex="0" role="region" aria-label="Daftar kontainer LOLO, gulir untuk melihat seluruh kolom">
                    <table class="lolo-table min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50/75">
                            <tr>
                                <th class="px-4 py-3.5 text-center w-10">
                                    <input type="checkbox" id="selectAllContainers" aria-label="Pilih semua kontainer sesuai filter di semua halaman" onchange="toggleSelectAllContainers(this)" class="rounded text-indigo-600 focus:ring-indigo-500">
                                </th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">No. Surat Jalan / Transaksi</th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Tanggal</th>
                                <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Sumber</th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Nomor Kontainer</th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Nama Kapal</th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider">Voyage</th>
                                <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Size</th>
                                <th class="px-4 py-3.5 text-right text-xs font-bold text-gray-600 uppercase tracking-wider">Total Tarif</th>
                                <th class="px-4 py-3.5 text-left text-xs font-bold text-gray-600 uppercase tracking-wider min-w-[230px]">Operator</th>
                                <th class="px-4 py-3.5 text-center text-xs font-bold text-gray-600 uppercase tracking-wider">Status Pranota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($pendingContainers as $c)
                            <tr class="hover:bg-gray-50/75 transition-colors {{ $c->is_billed ? 'bg-gray-50/30' : '' }}">
                                <td class="px-4 py-4 text-center">
                                    @if(!$c->is_billed)
                                        <input type="checkbox" 
                                               name="selected_containers[]" 
                                               value="{{ $c->sumber }}_{{ $c->id }}" 
                                               data-sumber="{{ $c->sumber }}"
                                               data-id="{{ $c->id }}"
                                               data-tanggal-lolo="{{ $c->tanggal?->format('Y-m-d') ?? '' }}"
                                               data-sj="{{ $c->nomor_surat_jalan ?: '-' }}"
                                               data-no-kontainer="{{ $c->no_kontainer ?: '-' }}"
                                                data-size="{{ preg_replace('/[^0-9]/', '', (string)$c->size) ?: ($c->size ?: '20') }}"
                                                data-tipe="{{ $c->tipe_kontainer ?: 'FULL' }}"
                                                data-kapal="{{ $c->kapal !== '-' ? $c->kapal : '' }}"
                                                data-voyage="{{ $c->voyage !== '-' ? $c->voyage : '' }}"
                                                data-lokasi="{{ $c->lokasi ?: '' }}"
                                                data-tarif="{{ $c->total_tarif ?? 0 }}"
                                                onchange="updateContainerSelection()" 
                                                class="container-checkbox rounded text-indigo-600 focus:ring-indigo-500">
                                    @else
                                        <span class="text-gray-300"><i class="fas fa-lock text-xs" title="Sudah masuk pranota"></i></span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-semibold text-gray-800">
                                    {{ $c->nomor_surat_jalan ?: '-' }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ $c->tanggal ? date('d/m/Y', strtotime($c->tanggal)) : '-' }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-center">
                                    @if($c->sumber === 'bongkaran')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                            Bongkaran
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800">
                                            Langsir
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">
                                    {{ $c->no_kontainer ?: '-' }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $c->kapal ?: '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $c->voyage ?: '-' }}</td>
                                <td class="px-4 py-4 whitespace-nowrap text-center text-sm font-semibold text-gray-800">
                                    {{ $c->display_size ?? ($c->size ? $c->size.'\'' : '20\'') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-right font-semibold text-emerald-700 text-sm">
                                    {{ $c->formatted_total_tarif }}
                                </td>
                                <td class="lolo-operator px-4 py-4 text-sm">
                                    @if($c->is_billed)
                                        @if($c->tipe_operator === 'AYP')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                <i class="fas fa-user-tie mr-1 text-blue-500"></i> AYP: {{ $c->operator ?: 'Operator AYP' }}
                                            </span>
                                        @elseif($c->tipe_operator === 'VENDOR')
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                                <i class="fas fa-building mr-1 text-purple-500"></i> Vendor: {{ $c->operator ?: 'Vendor' }}
                                            </span>
                                        @elseif($c->operator)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-gray-50 text-gray-700 border border-gray-200">
                                                {{ $c->operator }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    @else
                                        <div id="row_operator_{{ $c->sumber }}_{{ $c->id }}" class="flex flex-col gap-1.5 min-w-[210px]">
                                            <div class="flex items-center gap-3">
                                                <label class="inline-flex items-center text-xs font-semibold text-gray-700 cursor-pointer">
                                                    <input type="radio" 
                                                           name="operators[{{ $c->sumber }}][{{ $c->id }}][tipe]" 
                                                           value="AYP" 
                                                           @checked(($c->tipe_operator ?: 'AYP') === 'AYP')
                                                           onchange="toggleRowOperator('{{ $c->sumber }}', {{ $c->id }}, this.value)" 
                                                           class="text-indigo-600 focus:ring-indigo-500 text-xs">
                                                    <span class="ml-1 text-xs">Operator AYP</span>
                                                </label>
                                                <label class="inline-flex items-center text-xs font-semibold text-gray-700 cursor-pointer">
                                                    <input type="radio" 
                                                           name="operators[{{ $c->sumber }}][{{ $c->id }}][tipe]" 
                                                           value="VENDOR" 
                                                           @checked($c->tipe_operator === 'VENDOR')
                                                           onchange="toggleRowOperator('{{ $c->sumber }}', {{ $c->id }}, this.value)" 
                                                           class="text-indigo-600 focus:ring-indigo-500 text-xs">
                                                    <span class="ml-1 text-xs">Vendor</span>
                                                </label>
                                            </div>

                                            <div id="row_operator_ayp_{{ $c->sumber }}_{{ $c->id }}" @class(['hidden' => $c->tipe_operator === 'VENDOR'])>
                                                <select name="operators[{{ $c->sumber }}][{{ $c->id }}][karyawan_id]" 
                                                        onchange="saveRowOperator('{{ $c->sumber }}', {{ $c->id }})"
                                                        class="w-full text-xs py-1 px-2.5 rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 bg-white">
                                                    <option value="">-- Pilih Operator AYP --</option>
                                                    @foreach($karyawanOperators as $ko)
                                                        <option value="{{ $ko->id }}" @selected($c->operator_karyawan_id == $ko->id)>{{ $ko->nama_lengkap }}{{ $ko->pekerjaan ? ' ('.$ko->pekerjaan.')' : ($ko->divisi ? ' ('.$ko->divisi.')' : '') }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div id="row_operator_vendor_{{ $c->sumber }}_{{ $c->id }}" @class(['hidden' => $c->tipe_operator !== 'VENDOR'])>
                                                <input type="text" 
                                                       name="operators[{{ $c->sumber }}][{{ $c->id }}][vendor_nama]" 
                                                       value="{{ $c->tipe_operator === 'VENDOR' ? $c->operator : '' }}"
                                                       maxlength="255"
                                                       onchange="saveRowOperator('{{ $c->sumber }}', {{ $c->id }})"
                                                       placeholder="Ketik nama vendor..." 
                                                       class="w-full text-xs py-1 px-2.5 rounded-lg border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                                            </div>
                                            <span class="operator-save-status text-xs text-gray-500" role="status" aria-live="polite"></span>
                                        </div>
                                    @endif
                                </td>
                                <td class="lolo-status px-4 py-4 text-center">
                                    @if($c->is_billed)
                                        @if($c->tagihan_id)
                                        <a href="{{ route('pranota-lolo-batam.show', $c->tagihan_id) }}" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 hover:bg-emerald-200 border border-emerald-300 transition-colors" title="Klik untuk lihat pranota/faktur">
                                            <i class="fas fa-check-circle mr-1 text-emerald-600"></i>
                                            Sudah Masuk Pranota ({{ $c->nomor_tagihan }})
                                        </a>
                                        @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            <i class="fas fa-check-circle mr-1 text-emerald-600"></i>
                                            Sudah Masuk Pranota
                                        </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                                            <i class="fas fa-clock mr-1 text-amber-600"></i> Belum Masuk Pranota
                                        </span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="11" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-boxes text-4xl text-gray-300 mb-3 block"></i>
                                    <p class="text-base font-semibold">Tidak ditemukan data kontainer LOLO Batam.</p>
                                    <p class="text-xs text-gray-400 mt-1">Data kontainer dari Surat Jalan Bongkaran Batam atau Langsir Batam yang menggunakan LOLO akan otomatis muncul di sini.</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($pendingContainers->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/50">
                    {{ $pendingContainers->links() }}
                </div>
                @endif
            </div>
        </div>

        {{-- ================= MODAL POPUP BUAT PRANOTA LOLO BATAM ================= --}}
        <div id="createPranotaModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="relative flex min-h-screen items-center justify-center p-4">
                {{-- Backdrop --}}
                <div class="fixed inset-0 z-0 bg-gray-900/60 backdrop-blur-sm transition-opacity" onclick="closeCreatePranotaModal()"></div>

                {{-- Modal Dialog Card --}}
                <div class="lolo-modal-card relative z-10 my-4 w-full max-w-7xl bg-white rounded-2xl text-left overflow-hidden shadow-2xl border border-gray-100">
                    <form action="{{ route('tagihan-lolo-batam.store') }}" method="POST" id="modalPranotaForm">
                        @csrf
                        {{-- Hidden Form Fields --}}
                        <input type="hidden" name="vendor" id="modal_vendor" value="">
                        <input type="hidden" name="status_pembayaran" id="modal_status_pembayaran" value="Belum Lunas">
                        <input type="hidden" name="tanggal_bayar" id="modal_tanggal_bayar" value="">
                        <input type="hidden" name="kapal" id="modal_kapal" value="">
                        <input type="hidden" name="voyage" id="modal_voyage" value="">
                        <input type="hidden" name="keterangan" id="modal_keterangan" value="">
                        <input type="hidden" name="tipe_operator" id="modal_tipe_operator" value="AYP">
                        <input type="hidden" name="operator_karyawan_id" id="modal_operator_karyawan_id" value="">
                        <input type="hidden" name="operator" id="modal_operator" value="">

                        {{-- Modal Header --}}
                        <div class="lolo-modal-header bg-indigo-600 px-6 py-4 flex items-center justify-between gap-3 text-white shadow-sm">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-lg border border-white/20">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <div>
                                    <h3 id="modal-title" class="text-base font-bold text-white leading-tight">Buat Pranota Tagihan LOLO Batam</h3>
                                    <p class="text-xs text-indigo-100 mt-0.5">Penerbitan pranota tagihan dari kontainer yang dipilih</p>
                                </div>
                            </div>
                            <button type="button" onclick="closeCreatePranotaModal()" class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors" title="Tutup Modal">
                                <i class="fas fa-times text-sm"></i>
                            </button>
                        </div>

                        {{-- Modal Body --}}
                        <div class="lolo-modal-body p-6 space-y-4">
                            {{-- Pranota Metadata Section (Nomor & Tanggal Pranota) --}}
                            <div class="bg-gray-50 border border-gray-200/80 rounded-xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 shadow-sm">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1 flex items-center">
                                        <i class="fas fa-barcode text-indigo-600 mr-1.5"></i> Nomor Pranota <span class="text-red-500 ml-0.5">*</span>
                                    </label>
                                    <input type="text" 
                                           name="nomor_tagihan" 
                                           id="modal_nomor_tagihan" 
                                           value="{{ $nomorTagihan ?? '' }}" 
                                           required 
                                           class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm font-bold text-indigo-900 tracking-wide focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm uppercase">
                                    <p class="text-[11px] text-gray-400 mt-1">Default: 2 digit kode (LB) - 2 digit bulan - 2 digit tahun - 6 digit no urut</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1 flex items-center">
                                        <i class="fas fa-calendar-alt text-indigo-600 mr-1.5"></i> Tanggal Pranota <span class="text-red-500 ml-0.5">*</span>
                                    </label>
                                    <input type="date" 
                                           name="tanggal_tagihan" 
                                           id="modal_tanggal_tagihan" 
                                           value="{{ date('Y-m-d') }}" 
                                           required 
                                           class="w-full px-3.5 py-2 bg-white border border-gray-300 rounded-lg text-sm font-semibold text-gray-800 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm">
                                    <p class="text-[11px] text-gray-400 mt-1">Tanggal penerbitan pranota</p>
                                </div>
                            </div>

                            {{-- Selected Containers Detail Section --}}
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <h4 class="text-xs font-bold text-gray-700 uppercase tracking-wider flex items-center">
                                        <i class="fas fa-cubes text-indigo-600 mr-2"></i> Rincian Kontainer Terpilih (<span id="modalSelectedCount">0 Kontainer</span>)
                                    </h4>
                                </div>

                                <div class="border border-gray-200 rounded-xl overflow-x-auto shadow-sm">
                                    <table class="min-w-[1100px] w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50 text-xs font-bold text-gray-600 uppercase border-b border-gray-200">
                                            <tr>
                                                <th class="px-3 py-3 text-center w-10">#</th>
                                                <th class="px-4 py-3 text-left">No. Kontainer</th>
                                                <th class="px-3 py-3 text-center">Size</th>
                                                <th class="px-4 py-3 text-left">Sumber / No. SJ</th>
                                                <th class="px-4 py-3 text-left">Tanggal LOLO</th>
                                                <th class="px-4 py-3 text-left min-w-[180px]">Operator</th>
                                                <th class="px-3 py-3 text-center">Jumlah LOLO</th>
                                                <th class="px-4 py-3 text-right w-44">Tarif per LOLO (Rp)</th>
                                                <th class="px-4 py-3 text-right w-32">Subtotal (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="modalItemsTableBody" class="divide-y divide-gray-200 bg-white text-xs">
                                            {{-- Dynamically populated via JS --}}
                                        </tbody>
                                        <tfoot class="bg-gray-50/80 font-bold text-gray-800 border-t border-gray-200">
                                            <tr>
                                                <td colspan="7" class="px-4 py-3.5 text-right text-xs uppercase tracking-wider text-gray-600">Total Tagihan:</td>
                                                <td></td>
                                                <td class="px-4 py-3.5 text-right text-base text-indigo-700 font-extrabold" id="modalGrandTotal">Rp 0</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Footer --}}
                        <div class="lolo-modal-footer bg-gray-50 px-6 py-4 border-t border-gray-200 flex flex-col sm:flex-row items-center justify-between gap-3">
                            <div class="text-xs text-gray-500">
                                Pastikan seluruh data kontainer dan operator telah sesuai sebelum menerbitkan pranota.
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="closeCreatePranotaModal()" class="px-4 py-2 bg-white hover:bg-gray-100 text-gray-700 border border-gray-300 rounded-xl text-xs font-bold transition-all">
                                    Batal
                                </button>
                                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition-all flex items-center">
                                    <i class="fas fa-check-circle mr-1.5"></i> Simpan & Terbitkan Pranota
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

</div>

@push('scripts')
<script>
    const filteredContainers = {{ \Illuminate\Support\Js::from($selectableContainers) }};
    const containersByKey = new Map(filteredContainers.map(item => [`${item.sumber}_${item.id}`, item]));
    const selectionFilters = new URLSearchParams(window.location.search);
    ['kontainer_page', 'faktur_page'].forEach(key => selectionFilters.delete(key));
    selectionFilters.sort();
    const selectionStorageKey = 'lolo-batam-selection';
    const selectionScope = selectionFilters.toString();
    let selectedContainerKeys = new Set();
    try {
        const saved = JSON.parse(sessionStorage.getItem(selectionStorageKey) || 'null');
        if (saved?.scope === selectionScope && Array.isArray(saved.keys)) {
            selectedContainerKeys = new Set(saved.keys.filter(key => containersByKey.has(key)));
        }
    } catch (_) { /* Selection still works when browser storage is unavailable. */ }

    function persistContainerSelection() {
        try {
            sessionStorage.setItem(selectionStorageKey, JSON.stringify({scope: selectionScope, keys: [...selectedContainerKeys]}));
        } catch (_) {}
    }

    function syncContainerCheckboxes() {
        document.querySelectorAll('.container-checkbox').forEach(cb => {
            cb.checked = selectedContainerKeys.has(cb.value);
        });
    }

    function toggleRowOperator(sumber, id, tipe) {
        const aypBox = document.getElementById(`row_operator_ayp_${sumber}_${id}`);
        const vendorBox = document.getElementById(`row_operator_vendor_${sumber}_${id}`);
        if (tipe === 'AYP') {
            if (aypBox) aypBox.classList.remove('hidden');
            if (vendorBox) vendorBox.classList.add('hidden');
        } else {
            if (aypBox) aypBox.classList.add('hidden');
            if (vendorBox) vendorBox.classList.remove('hidden');
        }
        saveRowOperator(sumber, id);
    }

    async function saveRowOperator(sumber, id) {
        const row = document.getElementById(`row_operator_${sumber}_${id}`);
        if (!row || row.dataset.saving === '1') return;
        const status = row.querySelector('.operator-save-status');
        const tipe = row.querySelector('input[type="radio"]:checked').value;
        const karyawanId = row.querySelector('select').value;
        const vendorName = row.querySelector('input[type="text"]').value.trim();
        if ((tipe === 'AYP' && !karyawanId) || (tipe === 'VENDOR' && !vendorName)) {
            status.textContent = tipe === 'AYP' ? 'Pilih operator untuk menyimpan.' : 'Isi nama vendor untuk menyimpan.';
            return;
        }
        row.dataset.saving = '1';
        const controls = [...row.querySelectorAll('input, select')];
        controls.forEach(control => control.disabled = true);
        status.textContent = 'Menyimpan operator...';
        status.className = 'operator-save-status text-xs text-gray-500';
        try {
            const url = {{ \Illuminate\Support\Js::from(route('tagihan-lolo-batam.operator.update', ['sumber' => '__SOURCE__', 'id' => '__ID__'], false)) }}
                .replace('__SOURCE__', encodeURIComponent(sumber)).replace('__ID__', encodeURIComponent(id));
            const response = await fetch(url, {
                method: 'PATCH',
                headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                body: JSON.stringify({tipe, karyawan_id: tipe === 'AYP' ? karyawanId : null, vendor_nama: tipe === 'VENDOR' ? vendorName : null}),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Gagal menyimpan operator.');
            const item = containersByKey.get(`${sumber}_${id}`);
            if (item) {
                item.tipe_operator = tipe;
                item.operator_karyawan_id = tipe === 'AYP' ? karyawanId : null;
                item.operator = tipe === 'AYP' ? row.querySelector('select').selectedOptions[0].text : vendorName;
            }
            status.textContent = 'Operator tersimpan.';
            status.className = 'operator-save-status text-xs text-green-600';
        } catch (error) {
            status.textContent = error.message || 'Gagal menyimpan operator. Pilih ulang untuk mencoba kembali.';
            status.className = 'operator-save-status text-xs text-red-600';
        } finally {
            row.dataset.saving = '0';
            controls.forEach(control => control.disabled = false);
        }
    }

    function toggleSelectAllContainers(masterCheckbox) {
        selectedContainerKeys = new Set(masterCheckbox.checked ? containersByKey.keys() : []);
        syncContainerCheckboxes();
        updateContainerSelection();
    }

    function updateContainerSelection() {
        document.querySelectorAll('.container-checkbox').forEach(cb => {
            if (cb.checked) selectedContainerKeys.add(cb.value);
            else selectedContainerKeys.delete(cb.value);
        });
        persistContainerSelection();
        const count = selectedContainerKeys.size;
        const master = document.getElementById('selectAllContainers');
        if (master) {
            master.checked = count > 0 && count === containersByKey.size;
            master.indeterminate = count > 0 && count < containersByKey.size;
            master.disabled = containersByKey.size === 0;
        }
        const banner = document.getElementById('selectionBanner');
        const badge = document.getElementById('selectedCountBadge');
        const text = document.getElementById('selectedCountText');

        if (count > 0) {
            banner.classList.remove('hidden');
            badge.innerText = count;
            text.innerText = count;
        } else {
            banner.classList.add('hidden');
            const master = document.getElementById('selectAllContainers');
            if (master) master.checked = false;
        }
    }

    function clearAllSelections() {
        selectedContainerKeys.clear();
        const checkboxes = document.querySelectorAll('.container-checkbox');
        checkboxes.forEach(cb => cb.checked = false);
        const master = document.getElementById('selectAllContainers');
        if (master) master.checked = false;
        updateContainerSelection();
    }

    function formatNumber(num) {
        return new Intl.NumberFormat('id-ID').format(Math.round(num));
    }

    function toggleModalTanggalBayar() {
        const status = document.getElementById('modal_status_pembayaran').value;
        const box = document.getElementById('modal_tanggal_bayar_box');
        const inp = document.getElementById('modal_tanggal_bayar');
        if (status === 'Lunas') {
            box.classList.remove('hidden');
            inp.required = true;
            if (!inp.value) {
                inp.value = new Date().toISOString().split('T')[0];
            }
        } else {
            box.classList.add('hidden');
            inp.required = false;
        }
    }

    function toggleModalOperatorTipe(tipe) {
        const aypBox = document.getElementById('modal_operator_ayp_box');
        const vendorBox = document.getElementById('modal_operator_vendor_box');
        if (tipe === 'AYP') {
            aypBox.classList.remove('hidden');
            vendorBox.classList.add('hidden');
        } else {
            aypBox.classList.add('hidden');
            vendorBox.classList.remove('hidden');
        }
    }

    function recalculateModalItem() {
        let total = 0;
        const allTarif = document.querySelectorAll('[id^="modal_item_tarif_"]');
        allTarif.forEach((el) => {
            const itemTarif = parseFloat(el.value) || 0;
            const idx = el.id.replace('modal_item_tarif_', '');
            const jumlah = parseInt(document.getElementById('modal_item_jumlah_' + idx).value, 10) || 0;
            const subtotal = itemTarif * jumlah;
            document.getElementById('modal_item_subtotal_' + idx).innerText = 'Rp ' + formatNumber(subtotal);
            total += subtotal;
        });

        document.getElementById('modalGrandTotal').innerText = 'Rp ' + formatNumber(total);
    }

    function updateModalLoloDates(idx) {
        const jumlah = Math.max(1, parseInt(document.getElementById('modal_item_jumlah_' + idx).value, 10) || 1);
        const container = document.getElementById('modal_item_dates_' + idx);
        const existing = Array.from(container.querySelectorAll('input')).map(input => input.value);
        container.innerHTML = Array.from({length: jumlah}, (_, i) => `<label class="block text-[11px] text-gray-600">LOLO ${i + 1}<input type="date" name="items[${idx}][tanggal_lolo_list][]" value="${existing[i] ?? (existing[0] || container.dataset.defaultDate || '')}" required class="block w-36 px-2 py-1.5 text-xs rounded-lg border border-gray-300"></label>`).join('');
        recalculateModalItem();
    }

    function openCreatePranotaModal() {
        const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
        const selectedCheckboxes = [...selectedContainerKeys].map(key => {
            const item = containersByKey.get(key);
            const attributes = {
                'data-sumber': item.sumber, 'data-id': item.id,
                'data-tanggal-lolo': item.tanggal?.slice(0, 10) || '',
                'data-sj': item.nomor_surat_jalan || '-', 'data-no-kontainer': item.no_kontainer || '-',
                'data-size': item.size || '20', 'data-tipe': item.tipe_kontainer || 'FULL',
                'data-kapal': item.kapal === '-' ? '' : item.kapal,
                'data-voyage': item.voyage === '-' ? '' : item.voyage, 'data-tarif': item.total_tarif || 0,
            };
            return {item, getAttribute: name => escapeHtml(attributes[name])};
        });
        if (selectedCheckboxes.length === 0) {
            alert('Silakan pilih minimal satu kontainer terlebih dahulu.');
            return;
        }

        const tableBody = document.getElementById('modalItemsTableBody');
        tableBody.innerHTML = '';
        let grandTotal = 0;
        let detectedKapal = '';
        let detectedVoyage = '';
        let hasAyp = false;
        let hasVendor = false;
        let firstOperatorTipe = '';
        let firstOperatorKaryawanId = '';
        let firstOperatorName = '';

        selectedCheckboxes.forEach((cb, idx) => {
            const sumber = cb.getAttribute('data-sumber');
            const id = cb.getAttribute('data-id');
            const tanggalLolo = cb.getAttribute('data-tanggal-lolo') || '';
            const sj = cb.getAttribute('data-sj');
            const noKontainer = cb.getAttribute('data-no-kontainer');
            const rawSize = cb.getAttribute('data-size') || '20';
            const size = rawSize.replace(/[^0-9]/g, '') || rawSize;
            const tipe = cb.getAttribute('data-tipe');
            const kapal = cb.getAttribute('data-kapal');
            const voyage = cb.getAttribute('data-voyage');
            const tarif = parseFloat(cb.getAttribute('data-tarif')) || 0;
            grandTotal += tarif;

            if (!detectedKapal && kapal && kapal !== '-') detectedKapal = kapal;
            if (!detectedVoyage && voyage && voyage !== '-') detectedVoyage = voyage;

            // Get row operator info
            const rowOpTipeRadio = document.querySelector(`input[name="operators[${sumber}][${id}][tipe]"]:checked`);
            const opTipe = rowOpTipeRadio ? rowOpTipeRadio.value : (cb.item.tipe_operator || 'AYP');
            
            let opKaryawanId = '';
            let opKaryawanName = '';
            let opVendorName = '';
            let opDisplayText = '';
            let itemOperatorName = '';

            if (opTipe === 'AYP') {
                hasAyp = true;
                const sel = document.querySelector(`select[name="operators[${sumber}][${id}][karyawan_id]"]`);
                if (sel && sel.value) {
                    opKaryawanId = sel.value;
                    opKaryawanName = escapeHtml(sel.options[sel.selectedIndex].text);
                    itemOperatorName = opKaryawanName;
                    opDisplayText = `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200"><i class="fas fa-user-tie mr-1 text-blue-500"></i> ${opKaryawanName}</span>`;
                } else if (cb.item.operator_karyawan_id) {
                    opKaryawanId = cb.item.operator_karyawan_id;
                    itemOperatorName = escapeHtml(cb.item.operator || 'Operator AYP');
                    opDisplayText = `<span class="text-xs text-blue-700">${itemOperatorName}</span>`;
                } else {
                    itemOperatorName = 'Operator AYP';
                    opDisplayText = `<span class="text-xs text-gray-500 font-medium">Operator AYP</span>`;
                }
            } else {
                hasVendor = true;
                const inp = document.querySelector(`input[name="operators[${sumber}][${id}][vendor_nama]"]`);
                opVendorName = inp ? escapeHtml(inp.value.trim()) : escapeHtml(cb.item.operator || '');
                itemOperatorName = opVendorName || 'Vendor';
                opDisplayText = `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200"><i class="fas fa-building mr-1 text-purple-500"></i> ${itemOperatorName}</span>`;
            }

            if (!firstOperatorTipe) {
                firstOperatorTipe = opTipe;
                firstOperatorKaryawanId = opKaryawanId;
                firstOperatorName = itemOperatorName;
            }

            const rowHtml = `
                <tr class="hover:bg-gray-50/75 transition-colors">
                    <td class="px-3 py-3 text-center text-gray-500 font-semibold">${idx + 1}</td>
                    <td class="px-4 py-3 font-bold text-gray-900">
                        ${noKontainer}
                        <input type="hidden" name="items[${idx}][nomor_kontainer]" value="${noKontainer}">
                        <input type="hidden" name="items[${idx}][size]" value="${size}">
                        <input type="hidden" name="items[${idx}][tipe_kontainer]" value="${tipe}">
                        <input type="hidden" name="items[${idx}][sumber_data]" value="${sumber}">
                        <input type="hidden" name="items[${idx}][${sumber === 'bongkaran' ? 'surat_jalan_bongkaran_id' : 'langsir_batam_id'}]" value="${id}">
                        <input type="hidden" name="items[${idx}][nomor_surat_jalan]" value="${sj !== '-' ? sj : ''}">
                        <input type="hidden" name="items[${idx}][kegiatan]" value="LOLO ${sumber === 'bongkaran' ? 'Bongkaran' : 'Langsir'} Batam (${sj})">
                        <input type="hidden" name="items[${idx}][keterangan]" value="${kapal ? 'Kapal: ' + kapal : ''} ${voyage ? 'Voy: ' + voyage : ''}">
                        <input type="hidden" name="items[${idx}][tipe_operator]" value="${opTipe}">
                        <input type="hidden" name="items[${idx}][operator_karyawan_id]" value="${opKaryawanId}">
                        <input type="hidden" name="items[${idx}][operator]" value="${itemOperatorName}">
                    </td>
                    <td class="px-3 py-3 text-center font-semibold text-gray-700">${size}'</td>
                    <td class="px-4 py-3 text-gray-600 text-xs">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold ${sumber === 'bongkaran' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800'} mr-1.5 uppercase">${sumber}</span>
                        <span class="font-medium">${sj}</span>
                    </td>
                    <td class="px-4 py-3"><div id="modal_item_dates_${idx}" data-default-date="${tanggalLolo}" class="space-y-1.5"><label class="block text-[11px] text-gray-600">LOLO 1<input type="date" name="items[${idx}][tanggal_lolo_list][]" value="${tanggalLolo}" required class="block w-36 px-2 py-1.5 text-xs rounded-lg border border-gray-300"></label></div></td>
                    <td class="px-4 py-3">
                        ${opDisplayText}
                    </td>
                    <td class="px-3 py-3 text-center">
                        <input type="number" name="items[${idx}][jumlah]" id="modal_item_jumlah_${idx}" value="1" min="1" step="1" required oninput="updateModalLoloDates(${idx})" class="w-16 px-2 py-1.5 text-center text-xs rounded-lg border border-gray-300 focus:ring-indigo-500 focus:border-indigo-500">
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <span class="text-xs text-gray-500 font-semibold">Rp</span>
                            <input type="number" 
                                   name="items[${idx}][tarif]" 
                                   value="${tarif}" 
                                   min="0" 
                                   step="any"
                                   oninput="recalculateModalItem()" 
                                   id="modal_item_tarif_${idx}" 
                                   class="w-32 px-2.5 py-1.5 text-right text-xs font-bold text-emerald-700 rounded-lg border border-gray-300 focus:ring-indigo-500 focus:border-indigo-500 bg-emerald-50/20">
                        </div>
                    </td>
                    <td class="px-4 py-3 text-right font-bold text-indigo-700" id="modal_item_subtotal_${idx}">Rp ${formatNumber(tarif)}</td>
                </tr>
            `;
            tableBody.insertAdjacentHTML('beforeend', rowHtml);
        });

        document.getElementById('modalSelectedCount').innerText = selectedCheckboxes.length + ' Kontainer';
        document.getElementById('modalGrandTotal').innerText = 'Rp ' + formatNumber(grandTotal);

        if (detectedKapal) document.getElementById('modal_kapal').value = detectedKapal;
        if (detectedVoyage) document.getElementById('modal_voyage').value = detectedVoyage;

        if (hasAyp && hasVendor) {
            document.getElementById('modal_tipe_operator').value = 'CAMPURAN';
            document.getElementById('modal_operator_karyawan_id').value = '';
            document.getElementById('modal_operator').value = 'Campuran (AYP & Vendor)';
        } else if (hasAyp) {
            document.getElementById('modal_tipe_operator').value = 'AYP';
            document.getElementById('modal_operator_karyawan_id').value = firstOperatorKaryawanId;
            document.getElementById('modal_operator').value = firstOperatorName;
        } else {
            document.getElementById('modal_tipe_operator').value = 'VENDOR';
            document.getElementById('modal_operator_karyawan_id').value = '';
            document.getElementById('modal_operator').value = firstOperatorName || 'Vendor';
        }

        // Show modal
        document.getElementById('createPranotaModal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeCreatePranotaModal() {
        document.getElementById('createPranotaModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function initializeContainerSelection() {
        syncContainerCheckboxes();
        if (document.getElementById('selectionBanner')) updateContainerSelection();
        document.getElementById('modalPranotaForm')?.addEventListener('formdata', event => {
            const items = [];
            const itemKeys = [];
            for (const [key, value] of event.formData.entries()) {
                const match = key.match(/^items\[(\d+)\]\[([^\]]+)\](\[\])?$/);
                if (!match) continue;
                const [, index, field, array] = match;
                items[index] ??= {};
                if (array) (items[index][field] ??= []).push(value);
                else items[index][field] = value;
                itemKeys.push(key);
            }
            itemKeys.forEach(key => event.formData.delete(key));
            event.formData.set('items_json', JSON.stringify(items));
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeContainerSelection);
    } else {
        initializeContainerSelection();
    }
</script>
@endpush
@endsection

