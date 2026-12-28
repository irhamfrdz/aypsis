    @extends('layouts.app')

@section('title', 'Perhitungan Lembur Karyawan')
@section('page_title', 'Perhitungan Lembur Karyawan')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/payroll-perhitungan-lembur.css') }}?v={{ filemtime(public_path('css/payroll-perhitungan-lembur.css')) }}">
<link rel="stylesheet" href="{{ asset('css/payroll-overtime-history.css') }}?v={{ filemtime(public_path('css/payroll-overtime-history.css')) }}">
@endpush

@section('content')
<style>
    /* Paksa modal payroll lembur berada di layer teratas di atas sidebar fixed z-50 */
    #edit-pranota-modal,
    #riwayat-pranota-modal,
    #pranota-modal,
    #detailModal {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        z-index: 9999999 !important;
        box-sizing: border-box !important;
    }

    /* Modal center containers - memastikan modal selalu berada di dalam viewport */
    .modal-viewport-wrapper {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        width: 100vw !important;
        height: 100vh !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 16px !important;
        box-sizing: border-box !important;
        pointer-events: none !important;
        overflow: hidden !important;
    }

    /* Modal card / panel yang dibatasi tinggi viewport agar tidak terpotong */
    #form-edit-pranota,
    .modal-bounded-card {
        position: relative !important;
        pointer-events: auto !important;
        display: flex !important;
        flex-direction: column !important;
        width: 100% !important;
        max-width: 1250px !important;
        height: calc(100vh - 32px) !important;
        max-height: calc(100vh - 32px) !important;
        margin: auto !important;
        background-color: #ffffff !important;
        border-radius: 1rem !important;
        overflow: hidden !important;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
        border: 1px solid #e5e7eb !important;
    }

    /* Header & Footer Pinned (tidak boleh menyusut / terdorong) */
    .modal-pinned-header,
    .modal-pinned-footer {
        flex-shrink: 0 !important;
    }

    /* Body scrollable (hanya bagian dalam yang discroll) */
    .modal-scrollable-body {
        flex: 1 1 0% !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    /* Scrollable table container di dalam modal */
    .modal-table-scroll-container {
        overflow-x: auto !important;
        overflow-y: auto !important;
        max-height: 48vh !important;
        min-height: 160px !important;
    }

    #table-edit-modal-items thead {
        position: sticky !important;
        top: 0 !important;
        z-index: 10 !important;
        background-color: #f9fafb !important;
    }

    #table-edit-modal-items tfoot {
        position: sticky !important;
        bottom: 0 !important;
        z-index: 10 !important;
        background-color: #f9fafb !important;
    }
</style>
<div class="overtime-page">
    <div class="ot-content">
        
        <!-- Header Section -->
        <div class="ot-header">
            <div class="ot-header-inner">
                <div class="mb-4 sm:mb-0">
                    <h1 class="text-3xl font-bold text-gray-900">Perhitungan Lembur Karyawan</h1>
                    <p class="mt-1 text-sm text-gray-600">Perhitungan akumulasi jam dan uang lembur per karyawan</p>
                </div>
                <div class="ot-header-actions flex flex-wrap items-center gap-3">
                    <button type="button" onclick="openRiwayatPranotaModal()" class="inline-flex items-center px-4 py-2.5 bg-white border border-gray-300 text-gray-700 text-sm font-semibold rounded-lg hover:bg-gray-50 hover:text-blue-600 hover:border-blue-300 focus:outline-none transition-all duration-200 shadow-sm">
                        <i class="fas fa-history text-blue-600 mr-2"></i>
                        Riwayat Pranota
                        @if(isset($riwayatPranotaUser) && $riwayatPranotaUser->count() > 0)
                            <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-800">
                                {{ $riwayatPranotaUser->count() }}
                            </span>
                        @endif
                    </button>
                    <a href="{{ route('pranota-lembur-karyawan.index') }}" class="inline-flex items-center px-4 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold rounded-lg transition-all duration-200 shadow-sm" title="Lihat Semua Pranota Lembur Karyawan">
                        <i class="fas fa-list mr-2 text-gray-500"></i>
                        Semua Pranota
                    </a>
                </div>
            </div>
        </div>
        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg shadow-sm" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <p class="font-medium">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg shadow-sm" role="alert">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <p class="font-medium">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-orange-100 border-l-4 border-orange-500 text-orange-700 p-4 mb-6 rounded-r-lg shadow-sm" role="alert">
                <div class="flex items-start">
                    <i class="fas fa-exclamation-triangle mt-0.5 mr-2"></i>
                    <div>
                        <p class="font-bold mb-1">Terjadi Kesalahan:</p>
                        <ul class="list-disc ml-5 text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Filter Section -->
        <div class="ot-panel ot-filters">
            <h2 class="ot-filter-title"><i class="fa-solid fa-sliders" aria-hidden="true"></i>Filter Pencarian</h2>
            <form action="{{ route('payroll.perhitungan-lembur') }}" method="GET" class="space-y-4" id="filterForm">
                <div class="ot-filter-grid">
                    <!-- Search Karyawan -->
                    <div>
                        <label for="search" class="block text-xs font-semibold text-gray-700 mb-1">Cari Karyawan / NIK</label>
                        <input type="text" name="search" id="search" value="{{ request('search') }}"
                               placeholder="Nama atau NIK..."
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                    </div>

                    <!-- Group -->
                    <div>
                        <label for="grup" class="block text-xs font-semibold text-gray-700 mb-1">Group</label>
                        <select name="grup" id="grup"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs"
                                onchange="handleGrupFilterChange()">
                            <option value="">Semua Group</option>
                            @foreach($grupsList as $g)
                                <option value="{{ $g }}" {{ request('grup') == $g ? 'selected' : '' }}>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Sub Group -->
                    <div>
                        <label for="sub_grup" class="block text-xs font-semibold text-gray-700 mb-1">Sub Group</label>
                        <select name="sub_grup" id="sub_grup"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                            <option value="">Semua Sub Group</option>
                        </select>
                    </div>

                    <!-- Status Pranota -->
                    <div>
                        <label for="status_pranota" class="block text-xs font-semibold text-gray-700 mb-1">Status Pranota</label>
                        <select name="status_pranota" id="status_pranota"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                            <option value="">Semua Status</option>
                            <option value="belum" {{ request('status_pranota') == 'belum' ? 'selected' : '' }}>Belum Masuk Pranota</option>
                            <option value="sudah" {{ request('status_pranota') == 'sudah' ? 'selected' : '' }}>Sudah Masuk Pranota</option>
                        </select>
                    </div>

                    <div>
                        <label for="cabang" class="block text-xs font-semibold text-gray-700 mb-1">Cabang</label>
                        <select name="cabang" id="cabang"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                            <option value="">Semua Cabang</option>
                            @foreach($cabangs as $cabang)
                                <option value="{{ $cabang }}" @selected(request('cabang') == $cabang)>{{ $cabang }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Dari Tanggal -->
                    <div>
                        <label for="start_date" class="block text-xs font-semibold text-gray-700 mb-1">Dari Tanggal</label>
                        <input type="date" name="start_date" id="start_date" required
                               value="{{ $startDateStr }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                    </div>

                    <!-- Sampai Tanggal -->
                    <div>
                        <label for="end_date" class="block text-xs font-semibold text-gray-700 mb-1">Sampai Tanggal</label>
                        <input type="date" name="end_date" id="end_date" required
                               value="{{ $endDateStr }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-colors duration-200 text-xs">
                    </div>

                    <!-- Action Buttons -->
                    <div class="ot-filter-actions flex items-end gap-2 justify-end">
                        @if(request()->anyFilled(['search', 'grup', 'sub_grup', 'status_pranota', 'cabang']))
                            <a href="{{ route('payroll.perhitungan-lembur') }}" class="inline-flex items-center justify-center px-4 py-2 bg-gray-500 hover:bg-gray-600 text-white text-xs font-medium rounded-lg focus:outline-none transition-colors duration-200 h-[38px] shadow-sm">
                                Reset
                            </a>
                        @endif
                        <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium rounded-lg focus:outline-none transition-colors duration-200 h-[38px] shadow-sm cursor-pointer" title="Refresh & sinkronkan ulang perhitungan absensi terkini">
                            <i class="fas fa-sync-alt mr-1.5"></i>
                            Refresh Data
                        </button>
                        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-medium rounded-lg focus:outline-none transition-colors duration-200 h-[38px] shadow-sm cursor-pointer">
                            <i class="fas fa-filter mr-1.5"></i>
                            Filter Rekap
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Data Table -->
        <div class="ot-panel ot-results">
            @if(count($rekapData) > 0)
            <div class="ot-results-header">
                <div class="ot-results-heading">
                    <span class="ot-results-icon"><i class="fa-solid fa-list" aria-hidden="true"></i></span>
                    <div>
                    <h3 class="text-sm font-bold text-gray-900">Hasil Kalkulasi</h3>
                    <p class="text-xs text-gray-500 mt-1" id="karyawan-count-text">Ditemukan {{ count($rekapData) }} karyawan.</p>
                    </div>
                </div>
                <div class="ot-results-toolbar flex items-center gap-2">
                    <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center px-2.5 py-1.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 hover:text-emerald-600 text-xs font-semibold rounded-lg transition-colors duration-200 shadow-2xs cursor-pointer" title="Muat ulang kalkulasi data absensi">
                        <i class="fas fa-sync-alt text-xs mr-1 text-emerald-600"></i>
                        Refresh
                    </button>
                    <div class="relative w-48 sm:w-64">
                        <label for="quick-karyawan-search" class="sr-only">Cari cepat nama karyawan atau NIK</label>
                        <input type="text" id="quick-karyawan-search" placeholder="Cari cepat nama/NIK di tabel..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 shadow-xs">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </div>
                    </div>
                    <button type="button" id="btn-masukkan-pranota" class="hidden inline-flex items-center justify-center px-3 py-1.5 bg-blue-600 text-white text-xs font-semibold rounded-lg hover:bg-blue-700 focus:outline-none transition-colors duration-200 shadow-sm cursor-pointer mr-2">
                        <i class="fas fa-file-invoice mr-1.5"></i>
                        Masukkan Pranota
                    </button>
                </div>
            </div>
            @endif
            <div class="overflow-x-auto">
                <table class="ot-table min-w-full divide-y divide-gray-200">
                    <colgroup><col style="width:3%"><col style="width:4%"><col style="width:7%"><col style="width:30%"><col style="width:10%"><col style="width:10%"><col style="width:12%"><col style="width:12%"><col style="width:12%"></colgroup>
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-center w-10">
                                <input type="checkbox" id="check-all" aria-label="Pilih semua data lembur" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50">
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-16">
                                No
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                NIK
                            </th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Nama Karyawan
                            </th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Lembur (H. Biasa)
                            </th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Lembur (H. Libur)
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-bold text-orange-500 uppercase tracking-wider">
                                Uang Makan Lembur
                            </th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">
                                Total Bayar
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($rekapData as $id => $data)
                            @php
                                $umlTotal = $data['total_uang_makan_lembur'] ?? 0;
                                $grandTotal = $data['total_nominal'] + $umlTotal;
                                $totalJamKaryawan = $data['total_jam_biasa'] + $data['total_jam_libur'];
                                $isAllInPranota = !empty($data['is_all_in_pranota']);
                                $isPartialInPranota = !empty($data['is_partial_in_pranota']);
                                $pranotaNomorsStr = implode(', ', $data['pranota_nomors'] ?? []);
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors duration-150 data-row-karyawan {{ $isAllInPranota ? 'bg-emerald-50/25' : ($isPartialInPranota ? 'bg-amber-50/20' : '') }}"
                                data-nama="{{ strtolower($data['karyawan']->nama_lengkap ?? '') }}"
                                data-nik="{{ strtolower($data['karyawan']->nik ?? '') }}"
                                data-panggilan="{{ strtolower($data['karyawan']->nama_panggilan ?? '') }}">
                                <td class="px-4 py-4 whitespace-nowrap text-center">
                                    <input type="checkbox" aria-label="Pilih lembur {{ $data['karyawan']->nama_lengkap }}" value="{{ $data['karyawan']->id }}"
                                        data-jam-lembur="{{ $isAllInPranota ? $totalJamKaryawan : ($data['unpranota_jam'] ?? $totalJamKaryawan) }}"
                                        data-nominal-lembur="{{ $isAllInPranota ? $data['total_nominal'] : ($data['unpranota_nominal'] ?? $data['total_nominal']) }}"
                                        data-uang-makan-lembur="{{ $isAllInPranota ? $umlTotal : ($data['unpranota_uml'] ?? $umlTotal) }}"
                                        data-nominal-awal="{{ $isAllInPranota ? $grandTotal : ($data['unpranota_grand_total'] ?? $grandTotal) }}"
                                        class="row-checkbox rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                        title="{{ $isAllInPranota ? 'Data ini sudah pernah masuk pranota dan dapat dimasukkan kembali' : '' }}">
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $loop->iteration }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-indigo-600 text-sm font-semibold">
                                    {{ $data['karyawan']->nik }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <div class="ot-employee">
                                    <span class="ot-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim($data['karyawan']->nama_lengkap ?? 'K'), 0, 1)) }}</span>
                                    <div class="ot-employee-copy">
                                    <div class="ot-employee-name font-bold">{{ $data['karyawan']->nama_lengkap }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $data['karyawan']->penempatan ?? '-' }}</div>
                                    @php
                                        $daftarHari = $data['daftar_hari_lembur'] ?? [];
                                        $totalHariLembur = count($daftarHari);
                                        $hariLabels = array_column($daftarHari, 'label');
                                        $allHariFull = array_map(fn($d) => ($d['hari'] ?? '') . ', ' . ($d['tanggal'] ?? '') . ' (' . ($d['durasi_jam'] ?? '') . ' jam)', $daftarHari);
                                        $fullTooltip = implode(" \n", $allHariFull);
                                    @endphp
                                    @if($totalHariLembur > 0)
                                        <div class="ot-date-summary mt-1 flex items-center gap-1.5 flex-wrap" title="{{ $fullTooltip }}">
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                <i class="far fa-calendar-alt mr-1 text-indigo-500"></i> {{ $totalHariLembur }} Hari Lembur
                                            </span>
                                            <span class="text-[11px] text-gray-500 max-w-[200px] truncate">
                                                ({{ implode(', ', array_slice($hariLabels, 0, 3)) }}{{ $totalHariLembur > 3 ? ' +' . ($totalHariLembur - 3) . ' hr' : '' }})
                                            </span>
                                        </div>
                                    @endif
                                    @if($isAllInPranota)
                                        <div class="ot-status ot-status-complete mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200" title="Pranota: {{ $pranotaNomorsStr }}">
                                                <i class="fas fa-check-circle text-emerald-600"></i> Sudah Masuk Pranota ({{ $pranotaNomorsStr }})
                                            </span>
                                        </div>
                                    @elseif($isPartialInPranota)
                                        <div class="ot-status ot-status-partial mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-200" title="Pranota: {{ $pranotaNomorsStr }}">
                                                <i class="fas fa-exclamation-circle text-amber-600"></i> Sebagian di Pranota ({{ $data['pranota_dates_count'] }}/{{ $data['total_dates_count'] }} hari)
                                            </span>
                                        </div>
                                    @endif
                                        <button type="button" data-nama="{{ $data['karyawan']->nama_lengkap }}" class="btn-detail mt-2 inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                            <i class="far fa-calendar-alt" aria-hidden="true"></i> Pilih Tanggal
                                        </button>
                                        <div class="ot-selection-count text-xs text-indigo-600" aria-live="polite"></div>
                                    </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    @if($data['total_jam_biasa'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                             {{ $data['total_jam_biasa'] }} Jam
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                    @if($data['total_jam_libur'] > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                            {{ $data['total_jam_libur'] }} Jam
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                    @if($umlTotal > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                            Rp {{ number_format($umlTotal, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-bold total-payout-text text-emerald-600" data-jam-lembur="{{ $isAllInPranota ? $totalJamKaryawan : ($data['unpranota_jam'] ?? $totalJamKaryawan) }}" data-nominal-lembur="{{ $isAllInPranota ? $data['total_nominal'] : ($data['unpranota_nominal'] ?? $data['total_nominal']) }}" data-nominal-awal="{{ $isAllInPranota ? $grandTotal : ($data['unpranota_grand_total'] ?? $grandTotal) }}" data-uang-makan-lembur="{{ $isAllInPranota ? $umlTotal : ($data['unpranota_uml'] ?? $umlTotal) }}" data-adjustment="0">
                                    <span class="overtime-detail-data hidden" data-detail="{{ json_encode($data['detail']) }}"></span>
                                    <span class="ot-payout-amount">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                                    @if($isPartialInPranota)
                                        <div class="ot-remaining text-[10px] text-emerald-600 font-semibold no-underline">Sisa: Rp {{ number_format($data['unpranota_grand_total'], 0, ',', '.') }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="h-16 w-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                            <i class="fas fa-file-invoice-dollar text-2xl text-gray-400"></i>
                                        </div>
                                        <h3 class="text-sm font-medium text-gray-900">Tidak ada data lembur</h3>
                                        <p class="mt-1 text-sm text-gray-500">Silakan sesuaikan filter tanggal atau karyawan.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Modal Masukkan Pranota --}}
<div id="pranota-modal" class="fixed inset-0 z-[99999] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <!-- Background overlay -->
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" aria-hidden="true" onclick="closePranotaModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        
        <!-- Modal panel -->
        <form action="{{ route('pranota-lembur-karyawan.store') }}" method="POST" id="form-payout" class="relative z-10 inline-flex flex-col align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-6xl xl:max-w-7xl sm:w-full border border-gray-100 max-h-[90vh]">
            @csrf
            <input type="hidden" name="periode_mulai" value="{{ $startDateStr }}">
            <input type="hidden" name="periode_selesai" value="{{ $endDateStr }}">
            <!-- Header -->
            <div class="bg-white px-6 py-4 border-b border-gray-100 flex justify-between items-center shrink-0">
                <div class="flex items-center gap-3">
                    <div class="bg-blue-50 p-2 rounded-lg">
                        <i class="fas fa-file-invoice text-blue-600 text-lg"></i>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800" id="modal-title">Konfirmasi Masuk Pranota Lembur Karyawan</h3>
                </div>
                <button type="button" onclick="closePranotaModal()" class="text-gray-400 hover:text-gray-500 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <div class="bg-white px-6 py-5 flex-1 overflow-y-auto">
                <!-- Form Inputs -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Nomor Pranota</label>
                        <div class="flex rounded-md shadow-sm">
                            <input type="text" class="flex-1 min-w-0 block w-full px-3 py-2 rounded-none rounded-l-md border border-gray-300 sm:text-sm font-mono text-gray-700 bg-gray-50" readonly value="PML-1-{{ date('m') }}-{{ date('y') }}-XXX (Auto Generated)">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-1">Tanggal Pranota <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_pranota" id="modal_tanggal_pranota" class="block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm" value="{{ date('Y-m-d') }}">
                    </div>
                </div>

                <!-- Item Terpilih -->
                <div class="mb-2">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-sm font-semibold text-gray-800">Item Terpilih</h4>
                        <div class="relative">
                            <input type="text" id="modal-search-input" class="pl-8 pr-3 py-1.5 text-sm border border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 w-64 md:w-80" placeholder="Cari Nama atau NIK...">
                            <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            </div>
                        </div>
                    </div>
                    <div class="border border-gray-200 rounded-lg overflow-hidden flex flex-col">
                        <div class="custom-scrollbar">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50 sticky top-0 z-10">
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Karyawan</th>
                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Penempatan</th>
                                        <th scope="col" class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Jam</th>
                                        <th scope="col" class="px-3 py-2 text-right text-xs font-semibold text-emerald-600 uppercase tracking-wider">Total Uang Lembur</th>
                                        <th scope="col" class="px-3 py-2 text-right text-xs font-semibold text-orange-600 uppercase tracking-wider">U. Makan Lembur</th>
                                        <th scope="col" class="px-3 py-2 text-right text-xs font-semibold text-gray-700 uppercase tracking-wider">Nominal Awal</th>
                                        <th scope="col" class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Adjustment</th>
                                        <th scope="col" class="px-3 py-2 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Total Akhir</th>
                                        <th scope="col" class="px-3 py-2 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Catatan</th>
                                        <th scope="col" class="px-3 py-2 text-center text-xs font-semibold text-gray-500 uppercase tracking-wider">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="modal-item-list" class="bg-white divide-y divide-gray-100 text-sm">
                                    <!-- Populated by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            
            <div class="bg-gray-50 px-6 py-4 sm:flex sm:items-center sm:justify-between rounded-b-lg shrink-0 border-t border-gray-200">
                <!-- Footer Stats -->
                <div class="flex items-center gap-6 mb-4 sm:mb-0">
                    <div class="text-sm text-gray-500">
                        <span id="modal-item-count" class="font-medium text-gray-700">0</span> item
                    </div>
                    <div class="text-right sm:text-left">
                        <div class="text-xs text-gray-500">Total Nominal</div>
                        <div class="text-xl font-bold text-blue-600 leading-tight" id="modal-total-nominal">Rp 0</div>
                    </div>
                </div>
                
                <div class="sm:flex sm:flex-row-reverse">
                    <button type="submit" id="btn-simpan-pranota" class="w-full inline-flex justify-center rounded-lg border border-transparent shadow-sm px-5 py-2 bg-blue-600 text-sm font-medium text-white hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:ml-3 sm:w-auto transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        Simpan Pranota
                    </button>
                    <button type="button" onclick="closePranotaModal()" class="mt-3 w-full inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-5 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 sm:mt-0 sm:w-auto transition-colors">
                        Batal
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Detail -->
<div id="detailModal" class="fixed inset-0 z-[99999] hidden overflow-y-auto" aria-labelledby="detailTitle" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity" aria-hidden="true" onclick="closeDetailModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="relative z-10 inline-flex flex-col align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-6xl xl:max-w-7xl sm:w-full border border-gray-100 max-h-[90vh]">
            <div class="bg-white px-6 py-4 border-b border-gray-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="flex-shrink-0 flex items-center justify-center h-10 w-10 rounded-full bg-indigo-100 text-indigo-600">
                        <i class="fas fa-list"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900" id="detailTitle">
                            Rincian Lembur
                        </h3>
                        <p class="text-xs text-gray-500">Rincian jam, tarif, uang makan libur, dan adjustment per tanggal lembur</p>
                    </div>
                </div>
                <div class="flex items-center space-x-2 w-full sm:w-auto justify-end">
                    <label for="filterDetailTanggal" class="text-xs font-medium text-gray-700 whitespace-nowrap">Filter:</label>
                    <input type="text" id="filterDetailTanggal" placeholder="Cari tanggal..." class="px-2.5 py-1.5 border border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500 w-36 sm:w-48 shadow-sm">
                    <button type="button" id="btnRefreshDetail" class="text-xs bg-indigo-50 text-indigo-600 hover:bg-indigo-100 border border-indigo-200 px-3 py-1.5 rounded-lg transition-colors flex items-center font-medium shadow-sm" title="Refresh & Reset Centang">
                        <i class="fas fa-sync-alt mr-1.5"></i> Refresh
                    </button>
                    <button type="button" onclick="closeDetailModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-1.5 rounded-lg hover:bg-gray-100 ml-1">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
            <div class="bg-white p-4 sm:p-6 flex-1 overflow-x-auto overflow-y-auto" id="detailContent">
                <!-- Content will be injected here -->
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 flex justify-end shrink-0">
                <button type="button" onclick="closeDetailModal()" class="w-full sm:w-auto inline-flex justify-center rounded-lg border border-gray-300 shadow-sm px-5 py-2 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none transition-colors">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Riwayat Pranota Lembur Saya -->
<div id="riwayat-pranota-modal" class="overtime-history-modal fixed inset-0 hidden" aria-labelledby="modal-riwayat-title" role="dialog" aria-modal="true">
    <!-- Background overlay -->
    <div class="olh-overlay" aria-hidden="true" onclick="closeRiwayatPranotaModal()"></div>

    <!-- Center Container (Strictly Viewport-Bounded) -->
    <div class="olh-position">
        <!-- Modal panel -->
        <div class="olh-dialog">
            <!-- Header (Pinned at Top) -->
            <div class="olh-header">
                <div class="olh-heading">
                    <div class="olh-heading-icon">
                        <i class="fas fa-clock-rotate-left" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-gray-900" id="modal-riwayat-title">Riwayat Pranota Lembur</h3>
                        <p class="text-xs text-gray-500">Daftar semua pranota lembur karyawan yang telah dibuat di sistem</p>
                    </div>
                </div>
                <div class="olh-header-actions">
                    <a href="{{ route('pranota-lembur-karyawan.index') }}" class="inline-flex items-center text-xs font-semibold text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors">
                        <i class="fas fa-external-link-alt mr-1.5"></i>
                        Halaman Lengkap
                    </a>
                    <button type="button" onclick="closeRiwayatPranotaModal()" aria-label="Tutup riwayat pranota lembur" title="Tutup" class="olh-close text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-lg hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Body (Scrollable Middle Section) -->
            <div class="olh-body">
                <!-- Summary Stats Bar -->
                @php
                    $totalPranota = isset($riwayatPranotaUser) ? $riwayatPranotaUser->count() : 0;
                    $totalNominal = isset($riwayatPranotaUser) ? $riwayatPranotaUser->sum('total_setelah_adjustment') : 0;
                    $totalKaryawan = isset($riwayatPranotaUser) ? $riwayatPranotaUser->sum('karyawans_count') : 0;
                @endphp
                <div class="olh-summary">
                    <div class="olh-stat bg-slate-50 border border-slate-200/80 rounded-xl p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 font-medium">Total Pranota Dibuat</div>
                            <div class="text-lg font-bold text-gray-900">{{ $totalPranota }} Pranota</div>
                        </div>
                    </div>
                    <div class="olh-stat olh-stat-money bg-slate-50 border border-slate-200/80 rounded-xl p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 font-medium">Total Akumulasi Nominal</div>
                            <div class="text-lg font-bold text-emerald-600">Rp {{ number_format($totalNominal, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    <div class="olh-stat bg-slate-50 border border-slate-200/80 rounded-xl p-4 flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <div class="text-xs text-gray-500 font-medium">Total Karyawan Terekam</div>
                            <div class="text-lg font-bold text-gray-900">{{ $totalKaryawan }} Data Karyawan</div>
                        </div>
                    </div>
                </div>

                <!-- Search Filter & Actions inside modal -->
                <div class="olh-toolbar">
                    <div class="olh-search relative">
                        <label for="riwayat-search-input" class="sr-only">Cari nomor pranota, tanggal, atau pembuat</label>
                        <input type="search" id="riwayat-search-input" oninput="filterRiwayatPranota()" onkeyup="filterRiwayatPranota()" placeholder="Cari nomor pranota, tanggal, atau pembuat..." class="w-full pl-9 pr-3 py-2 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </div>
                    </div>
                    <span class="text-xs text-gray-500" id="riwayat-count-info" role="status" aria-live="polite">
                        Menampilkan {{ $totalPranota }} data
                    </span>
                </div>

                <!-- Table -->
                <div class="olh-table-frame">
                    <div class="olh-table-scroll">
                        <table class="min-w-full divide-y divide-gray-200" id="table-riwayat-pranota">
                            <colgroup><col style="width:3%"><col style="width:12%"><col style="width:8.5%"><col style="width:12%"><col style="width:10%"><col style="width:10%"><col style="width:8%"><col style="width:10%"><col style="width:9%"><col style="width:17.5%"></colgroup>
                            <thead class="bg-gray-50 sticky top-0 z-10">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-12">No</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Nomor Pranota</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th scope="col" class="px-4 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Dibuat Oleh</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Karyawan</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Nominal Awal</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Adjustment</th>
                                    <th scope="col" class="px-4 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Total Akhir</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                                    <th scope="col" class="px-4 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider w-36">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200 text-xs">
                                @forelse($riwayatPranotaUser ?? [] as $index => $item)
                                    <tr class="hover:bg-blue-50/50 transition-colors riwayat-row" data-nomor="{{ strtolower($item->nomor_pranota) }}" data-tanggal="{{ $item->tanggal_pranota ? $item->tanggal_pranota->format('d/m/Y') : '' }}" data-pembuat="{{ strtolower($item->creator->name ?? 'system') }}">
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-500">{{ $index + 1 }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <a href="{{ route('pranota-lembur-karyawan.show', $item->id) }}" target="_blank" class="font-mono font-bold text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1.5" title="Buka Detail">
                                                <span>{{ $item->nomor_pranota }}</span>
                                                <i class="fas fa-external-link-alt text-[10px] text-gray-400"></i>
                                            </a>
                                            <div class="text-[10px] text-gray-400 mt-0.5">{{ $item->created_at->diffForHumans() }}</div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                            {{ $item->tanggal_pranota ? $item->tanggal_pranota->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-gray-700">
                                            <div class="olh-creator flex items-center gap-1.5" title="{{ $item->creator->name ?? 'System' }}">
                                                <i class="fas fa-user-circle text-gray-400"></i>
                                                <span class="font-medium text-xs">{{ $item->creator->name ?? 'System' }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-center">
                                            <button type="button" onclick="toggleKaryawanRow({{ $item->id }})" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors cursor-pointer" title="Klik untuk lihat daftar karyawan">
                                                <i class="fas fa-users text-[10px]"></i>
                                                <span>{{ $item->karyawans_count ?? $item->karyawans->count() }} Orang</span>
                                                <i class="fas fa-chevron-down text-[9px] transition-transform duration-200" id="icon-chevron-{{ $item->id }}"></i>
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-medium text-gray-700">
                                            Rp {{ number_format($item->total_biaya, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-medium {{ $item->adjustment < 0 ? 'text-rose-600' : ($item->adjustment > 0 ? 'text-emerald-600' : 'text-gray-500') }}">
                                            {{ $item->adjustment > 0 ? '+' : '' }}Rp {{ number_format($item->adjustment, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-right font-bold text-emerald-600">
                                            Rp {{ number_format($item->total_setelah_adjustment, 0, ',', '.') }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-center">
                                            @if($item->pranota_puml_id)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-100 text-purple-800">
                                                    Masuk PUML
                                                </span>
                                            @elseif($item->status === 'draft')
                                                <span class="olh-status-draft inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-700">
                                                    Draft
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-blue-100 text-blue-800">
                                                    {{ ucfirst($item->status) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap text-center">
                                            <div class="olh-row-actions inline-flex items-center gap-1.5">
                                                <a href="{{ route('pranota-lembur-karyawan.show', $item->id) }}" target="_blank" class="p-1.5 rounded-md text-blue-600 hover:bg-blue-100 transition-colors" title="Lihat Rincian">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @php
                                                    $isPumlLocked = $item->pranota_puml_id && in_array(optional($item->pranotaPuml)->status, ['approved', 'paid']);
                                                @endphp
                                                @if(!$isPumlLocked)
                                                    <button type="button" onclick="openTambahKaryawanPranota({{ $item->id }})" class="p-1.5 rounded-md text-blue-600 hover:bg-blue-100 transition-colors cursor-pointer" title="Tambah Karyawan / Hari Lembur ke Pranota" aria-label="Tambah karyawan ke pranota {{ $item->nomor_pranota }}">
                                                        <i class="fas fa-user-plus"></i>
                                                    </button>
                                                    <button type="button" onclick="openEditPranotaModal({{ $item->id }})" class="p-1.5 rounded-md text-amber-600 hover:bg-amber-100 transition-colors cursor-pointer" title="Edit Pranota">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                @else
                                                    <button type="button" disabled class="p-1.5 rounded-md text-gray-300 cursor-not-allowed" title="Pranota terkunci (PUML {{ optional($item->pranotaPuml)->status ?? 'terkunci' }})">
                                                        <i class="fas fa-lock"></i>
                                                    </button>
                                                @endif
                                                <a href="{{ route('pranota-lembur-karyawan.export', $item->id) }}" class="p-1.5 rounded-md text-emerald-600 hover:bg-emerald-100 transition-colors" title="Export Excel">
                                                    <i class="fas fa-file-excel"></i>
                                                </a>
                                                <form action="{{ route('pranota-lembur-karyawan.destroy', $item->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pranota lembur {{ $item->nomor_pranota }}? Data detail karyawan di dalamnya akan ikut terhapus.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-1.5 rounded-md text-red-600 hover:bg-red-100 transition-colors cursor-pointer" title="Hapus Pranota">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <!-- Collapsible Sub-Row: Employee List -->
                                    <tr id="karyawan-row-{{ $item->id }}" class="hidden bg-slate-50/90 border-b border-gray-200">
                                        <td colspan="10" class="px-6 py-3">
                                            <div class="text-xs">
                                                <div class="font-bold text-gray-700 mb-2 flex items-center justify-between">
                                                    <div class="flex items-center gap-1.5">
                                                        <i class="fas fa-id-card text-blue-500"></i>
                                                        <span>Daftar Karyawan di Pranota {{ $item->nomor_pranota }}:</span>
                                                    </div>
                                                    <a href="{{ route('pranota-lembur-karyawan.export', $item->id) }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 hover:text-emerald-900 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 px-2 py-0.5 rounded transition-colors">
                                                        <i class="fas fa-file-excel text-emerald-600"></i>
                                                        <span>Export Excel</span>
                                                    </a>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                                    @foreach($item->karyawans as $d)
                                                        <div class="bg-white p-2.5 rounded-lg border border-gray-200 flex items-center justify-between gap-2 shadow-xs">
                                                            <div class="min-w-0">
                                                                <p class="font-semibold text-gray-900 truncate">{{ $d->karyawan->nama_lengkap ?? 'Karyawan' }}</p>
                                                                <p class="text-[10px] text-gray-500 font-mono">{{ $d->karyawan->nik ?? '-' }} &bull; {{ $d->jam_lembur }} Jam</p>
                                                            </div>
                                                            <span class="text-xs font-bold text-emerald-600 whitespace-nowrap">
                                                                Rp {{ number_format($d->total_akhir, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="empty-riwayat-row">
                                        <td colspan="10" class="px-6 py-12 text-center text-gray-500">
                                            <div class="flex flex-col items-center justify-center">
                                                <div class="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mb-3 text-gray-400">
                                                    <i class="fas fa-file-invoice text-xl"></i>
                                                </div>
                                                <p class="font-semibold text-gray-700 text-sm">Belum Ada Riwayat Pranota</p>
                                                <p class="text-xs text-gray-500 mt-1 max-w-sm">Pilih karyawan dari hasil kalkulasi lembur, lalu klik tombol "Masukkan Pranota" untuk membuat pranota lembur.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Footer (Pinned at Bottom) -->
            <div class="olh-footer">
                <a href="{{ route('pranota-lembur-karyawan.index') }}" class="text-xs text-blue-600 hover:text-blue-800 hover:underline flex items-center gap-1.5 font-medium">
                    <i class="fas fa-list-ul"></i>
                    <span>Buka Semua Data Pranota Lembur</span>
                </a>
                <button type="button" onclick="closeRiwayatPranotaModal()" class="w-full sm:w-auto px-5 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit Pranota Lembur -->
@include('pranota-lembur-karyawan.partials.add-employees')
<div id="edit-pranota-modal" class="fixed inset-0 hidden" aria-labelledby="modal-edit-title" role="dialog" aria-modal="true" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 9999999 !important;">
    <!-- Background overlay -->
    <div class="fixed inset-0 bg-gray-900/70 backdrop-blur-sm transition-opacity" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 9999998 !important; background-color: rgba(15, 23, 42, 0.75) !important;" aria-hidden="true" onclick="closeEditPranotaModal()"></div>

    <!-- Center Container (Strictly Viewport-Bounded) -->
    <div class="modal-viewport-wrapper fixed inset-0 flex items-center justify-center p-2 sm:p-4" style="position: fixed !important; top: 0 !important; left: 0 !important; right: 0 !important; bottom: 0 !important; width: 100vw !important; height: 100vh !important; z-index: 9999999 !important; pointer-events: none; display: flex !important; align-items: center !important; justify-content: center !important; padding: 16px !important; box-sizing: border-box !important;">
        <!-- Modal panel -->
        <form id="form-edit-pranota" method="POST" action="" class="modal-bounded-card relative flex flex-col bg-white rounded-2xl text-left overflow-hidden shadow-2xl border border-gray-200 w-full" style="position: relative !important; z-index: 9999999 !important; pointer-events: auto !important; width: 100% !important; max-width: 1250px !important; height: calc(100vh - 32px) !important; max-height: calc(100vh - 32px) !important; display: flex !important; flex-direction: column !important; margin: auto !important;">
            @csrf
            @method('PUT')
            <input type="hidden" name="periode_mulai" id="edit_periode_mulai" value="">
            <input type="hidden" name="periode_selesai" id="edit_periode_selesai" value="">

            <!-- Header (Pinned at Top) -->
            <div class="modal-pinned-header bg-white px-5 sm:px-6 py-3.5 border-b border-gray-100 flex flex-col md:flex-row justify-between items-start md:items-center gap-3 shrink-0" style="flex-shrink: 0 !important;">
                <div class="flex items-center gap-3">
                    <div class="bg-amber-50 p-2.5 rounded-xl text-amber-600 shadow-2xs">
                        <i class="fas fa-edit text-xl"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base sm:text-lg font-bold text-gray-900" id="modal-edit-title">Edit Pranota Lembur</h3>
                            <span id="edit-badge-nomor-pranota" class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200"></span>
                        </div>
                        <p class="text-xs text-gray-500">Perbarui tanggal pranota, nilai adjustment karyawan, catatan, atau sinkronkan jam absensi terkini</p>
                    </div>
                </div>
                <div class="flex items-center flex-wrap gap-2 w-full md:w-auto justify-end">
                    <button type="button" 
                            id="btn-refresh-edit-absensi" 
                            onclick="refreshAbsensiInEditModal()" 
                            class="inline-flex items-center text-xs font-semibold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 px-3 py-1.5 rounded-lg transition-all shadow-2xs cursor-pointer active:scale-95" 
                            title="Sinkronkan ulang jam absensi & nominal awal karyawan dengan data absensi terkini">
                        <i class="fas fa-sync-alt mr-1.5" id="icon-refresh-edit"></i>
                        <span>Sinkronkan Jam Absensi</span>
                    </button>
                    <a id="btn-edit-fullpage" href="#" target="_blank" class="inline-flex items-center text-xs font-semibold text-amber-700 hover:text-amber-800 bg-amber-50 hover:bg-amber-100 px-3 py-1.5 rounded-lg transition-colors border border-amber-200">
                        <i class="fas fa-external-link-alt mr-1.5"></i>
                        Halaman Lengkap
                    </a>
                    <button type="button" onclick="closeEditPranotaModal()" class="text-gray-400 hover:text-gray-600 transition-colors p-1 rounded-lg hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>

            <!-- Body (Scrollable Middle Section) -->
            <div class="modal-scrollable-body bg-white px-5 sm:px-6 py-4 flex-1 overflow-y-auto space-y-4" style="flex: 1 1 0% !important; min-height: 0 !important; overflow-y: auto !important;">
                <!-- Notification / Alert Box untuk Sinkronisasi Jam Absensi -->
                <div id="edit-modal-refresh-alert" class="hidden p-3.5 rounded-xl text-xs flex items-center justify-between transition-all"></div>
                <!-- Info Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Tanggal Pranota <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="tanggal_pranota" id="edit_tanggal_pranota" required
                               class="w-full px-3 py-1.5 border border-gray-300 rounded-lg text-xs font-medium focus:ring-2 focus:ring-amber-500 focus:border-amber-500 shadow-xs">
                    </div>
                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Periode Perhitungan</label>
                        <div class="text-xs font-semibold text-gray-800 flex items-center gap-1.5 mt-1" id="edit-periode-text">
                            -
                        </div>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-3">
                        <label class="block text-xs font-semibold text-gray-500 mb-1">Status Pranota</label>
                        <div class="mt-1" id="edit-status-badge">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">Draft</span>
                        </div>
                    </div>
                </div>

                <!-- Table Header & Search -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                    <div class="flex items-center gap-2">
                        <h4 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Daftar Karyawan di Pranota Ini</h4>
                        <span class="text-xs text-gray-500" id="edit-karyawan-count-info">(0 Karyawan)</span>
                    </div>
                    <div class="relative flex-1 max-w-xs">
                        <input type="text" id="edit-table-search-input" onkeyup="filterEditModalTable()" placeholder="Cari nama atau NIK..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-gray-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                        <div class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-gray-400">
                            <i class="fas fa-search text-xs"></i>
                        </div>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="border border-gray-200 rounded-xl overflow-hidden shadow-xs">
                    <div class="modal-table-scroll-container overflow-x-auto overflow-y-auto" style="overflow-x: auto !important; overflow-y: auto !important; max-height: 48vh !important; min-height: 160px !important;">
                        <table class="min-w-full divide-y divide-gray-200" id="table-edit-modal-items">
                            <thead class="bg-gray-50 sticky top-0 z-10 text-[11px] font-bold text-gray-500 uppercase tracking-wider shadow-xs" style="position: sticky !important; top: 0 !important; z-index: 10 !important; background-color: #f9fafb !important;">
                                <tr>
                                    <th scope="col" class="px-3 py-2 text-left w-10">No</th>
                                    <th scope="col" class="px-3 py-2 text-left">Karyawan</th>
                                    <th scope="col" class="px-3 py-2 text-center">Jam Lembur</th>
                                    <th scope="col" class="px-3 py-2 text-right">Nominal Awal</th>
                                    <th scope="col" class="px-3 py-2 text-right w-32">Adjustment (+/-)</th>
                                    <th scope="col" class="px-3 py-2 text-right">Total Akhir</th>
                                    <th scope="col" class="px-3 py-2 text-left">Catatan</th>
                                    <th scope="col" class="px-3 py-2 text-center w-12">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200 text-xs" id="edit-modal-items-tbody">
                                <!-- Populated dynamically by openEditPranotaModal(id) -->
                            </tbody>
                            <tfoot class="bg-gray-50 border-t-2 border-gray-200 font-bold text-xs text-gray-900 sticky bottom-0 z-10 shadow-xs" style="position: sticky !important; bottom: 0 !important; z-index: 10 !important; background-color: #f9fafb !important;">
                                <tr>
                                    <td colspan="3" class="px-3 py-2.5 text-right">TOTAL:</td>
                                    <td class="px-3 py-2.5 text-right" id="edit-tfoot-nominal-awal">Rp 0</td>
                                    <td class="px-3 py-2.5 text-right text-orange-600" id="edit-tfoot-adjustment">Rp 0</td>
                                    <td class="px-3 py-2.5 text-right text-emerald-700" id="edit-tfoot-total-akhir">Rp 0</td>
                                    <td colspan="2"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Footer (Pinned at Bottom) -->
            <div class="modal-pinned-footer bg-gray-50 px-5 sm:px-6 py-3 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center gap-3 shrink-0" style="flex-shrink: 0 !important;">
                <div class="text-xs text-gray-500 flex items-center gap-1.5">
                    <i class="fas fa-info-circle text-blue-500"></i>
                    <span>Karyawan yang dihapus akan kembali berstatus belum pranota.</span>
                </div>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <button type="button" onclick="closeEditPranotaModal()" class="w-full sm:w-auto px-5 py-2 bg-white border border-gray-300 rounded-lg text-xs font-semibold text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" id="btn-save-edit-pranota" class="w-full sm:w-auto inline-flex items-center justify-center px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold shadow-sm transition-colors cursor-pointer">
                        <i class="fas fa-save mr-1.5"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    document.querySelectorAll('.btn-detail').forEach(btn => {
        btn.addEventListener('click', function() {
            const tr = this.closest('tr');
            const nama = this.getAttribute('data-nama');
            let details = [];
            try {
                details = JSON.parse(tr.querySelector('.overtime-detail-data').getAttribute('data-detail'));
                // Cek apakah data sudah pernah diinisialisasi (sudah ada properti selected)
                let hasInitialized = details.some(r => r.hasOwnProperty('selected'));
                if (!hasInitialized) {
                    const allDatesInPranota = details.length > 0 && details.every(r => Boolean(r.is_in_pranota));
                    details.forEach(r => {
                        // Pada data campuran, hindari duplikasi otomatis. Jika semua tanggal
                        // sudah dipranotakan, pilih semuanya agar dapat langsung diproses ulang.
                        r.selected = allDatesInPranota || !r.is_in_pranota;
                    });
                    tr.querySelector('.overtime-detail-data').setAttribute('data-detail', JSON.stringify(details));
                }
            } catch (e) {
                console.error("Gagal parse details", e);
            }

            const btnEl = tr.querySelector('.overtime-detail-data');
            const filterInput = document.getElementById('filterDetailTanggal');
            filterInput.value = ''; // Reset filter when opening new modal

            // Recreate input to clear old event listeners
            const newFilterInput = filterInput.cloneNode(true);
            filterInput.parentNode.replaceChild(newFilterInput, filterInput);

            newFilterInput.addEventListener('input', function() {
                renderDetail();
            });

            // Set up Refresh Button
            const btnRefresh = document.getElementById('btnRefreshDetail');
            const newBtnRefresh = btnRefresh.cloneNode(true);
            btnRefresh.parentNode.replaceChild(newBtnRefresh, btnRefresh);

            newBtnRefresh.addEventListener('click', async function() {
                const icon = this.querySelector('i');
                icon.classList.add('fa-spin');

                try {
                    // Fetch latest data from server
                    const currentUrl = new URL(window.location.href);

                    // Add search param for this employee's NIK
                    const tr = btnEl.closest('tr');
                    const nik = tr.querySelector('td:nth-child(3)').innerText.trim();
                    const karyawanId = tr.querySelector('.row-checkbox').value;

                    currentUrl.searchParams.set('search', nik);

                    const response = await fetch(currentUrl.toString());
                    const htmlText = await response.text();

                    // Parse HTML
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(htmlText, 'text/html');

                    // Find the button for this employee using checkbox value
                    const newCheckbox = doc.querySelector(`input.row-checkbox[value="${karyawanId}"]`);
                    if (newCheckbox) {
                        const newBtn = newCheckbox.closest('tr').querySelector('.overtime-detail-data');
                        if (newBtn) {
                            let newDetails = JSON.parse(newBtn.getAttribute('data-detail'));

                            const allDatesInPranota = newDetails.length > 0 && newDetails.every(r => Boolean(r.is_in_pranota));
                            newDetails.forEach(r => r.selected = allDatesInPranota || !r.is_in_pranota);

                            // Update current button's attribute and details array
                            btnEl.setAttribute('data-detail', JSON.stringify(newDetails));
                            details = newDetails;
                        }
                    }
                } catch (e) {
                    console.error('Gagal merefresh data:', e);
                    alert('Gagal mengambil data terbaru dari server.');
                }

                newFilterInput.value = '';
                icon.classList.remove('fa-spin');
                renderDetail();
            });

            function renderDetail() {
                const filterVal = newFilterInput.value.toLowerCase().trim();

                let html = '<div class="overflow-x-auto border border-gray-200 rounded-lg shadow-sm"><table class="min-w-full divide-y divide-gray-200 text-left"><thead class="bg-gray-50"><tr>';
                html += '<th class="px-3 py-3 text-center w-10"><input type="checkbox" id="detail-check-all" aria-label="Pilih semua tanggal lembur" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"></th>';
                html += '<th class="px-3 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Tanggal</th>';
                html += '<th class="px-3 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Tipe Hari</th>';
                html += '<th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Jam Masuk</th>';
                html += '<th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Jam Pulang</th>';
                html += '<th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Durasi</th>';
                html += '<th class="px-3 py-3 text-left text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Tarif/Rule</th>';
                html += '<th class="px-3 py-3 text-right text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Nominal</th>';
                html += '<th class="px-3 py-3 text-right text-xs font-bold text-orange-600 uppercase tracking-wider whitespace-nowrap">U. Makan Libur</th>';
                html += '<th class="px-3 py-3 text-center text-xs font-bold text-gray-600 uppercase tracking-wider whitespace-nowrap">Adjustment</th>';
                html += '</tr></thead><tbody class="divide-y divide-gray-200 bg-white">';

                let totalNominalAwal = 0;
                let totalAdjustment = 0;
                let total = 0;
                let totalJam = 0;
                let totalBiasa = 0;
                let totalLibur = 0;
                let totalNominalLembur = 0;
                let totalUangMakanLembur = 0;
                let selectableCount = 0;
                let checkedCount = 0;
                let rowCount = 0;

                // Hitung total dari SEMUA data (tidak terpengaruh filter pencarian)
                if (details.length > 0) {
                    details.forEach((row) => {
                        selectableCount++;
                        if (row.selected !== false) {
                            checkedCount++;
                        }

                        let isChecked = row.selected !== false;

                        if (isChecked) {
                            let rowNominal = Number(row.nominal) || 0;
                            let rowUml = Number(row.uang_makan_lembur) || 0;
                            totalNominalLembur += rowNominal;
                            totalUangMakanLembur += rowUml;
                            totalNominalAwal += rowNominal + rowUml;
                            totalAdjustment += Number(row.adjustment || 0);
                            totalJam += Number(row.durasi_jam) || 0;
                            if (row.tipe_hari === 'Hari Biasa') {
                                totalBiasa += Number(row.durasi_jam) || 0;
                            } else {
                                totalLibur += Number(row.durasi_jam) || 0;
                            }
                        }
                    });
                }
                let allChecked = selectableCount > 0 && checkedCount === selectableCount;
                total = totalNominalAwal + totalAdjustment;

                if (details.length > 0) {
                    details.forEach((row, i) => {
                        // Apply filter untuk tampilan saja
                        if (filterVal && !String(row.tanggal).toLowerCase().includes(filterVal)) {
                            return; // Skip if filter doesn't match
                        }

                        rowCount++;
                        let isPranota = Boolean(row.is_in_pranota);
                        let isChecked = row.selected !== false;

                        let adjVal = Number(row.adjustment) || 0;
                        let adjColor = adjVal > 0 ? 'text-blue-600' : (adjVal < 0 ? 'text-red-600' : 'text-gray-400');
                        let umlVal = Number(row.uang_makan_lembur) || 0;
                        let rowBg = isPranota ? 'bg-emerald-50/30' : 'hover:bg-gray-50/80';

                        html += `<tr class="${rowBg} transition-colors">
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <input type="checkbox" aria-label="Pilih tanggal ${row.tanggal}" class="detail-row-cb rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50" data-idx="${i}" ${isChecked ? 'checked' : ''} title="${isPranota ? 'Sudah pernah masuk ke ' + (row.pranota_nomor || 'Pranota') + ' dan dapat dipilih kembali' : ''}">
                            </td>
                            <td class="px-3 py-2.5 text-sm text-gray-900 font-medium whitespace-nowrap">
                                <div><span class="font-semibold text-gray-800">${row.hari ? row.hari + ', ' : ''}</span>${row.tanggal}</div>
                                ${isPranota ? `<div class="mt-0.5"><span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200" title="Sudah masuk pranota"><i class="fas fa-check-circle mr-1 text-emerald-600"></i> Masuk ${row.pranota_nomor || 'Pranota'}</span></div>` : ''}
                            </td>
                            <td class="px-3 py-2.5 text-sm text-gray-600 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold ${row.tipe_hari === 'Hari Libur' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-gray-100 text-gray-700'}">${row.tipe_hari}</span>
                            </td>
                            <td class="px-3 py-2.5 text-sm text-center text-gray-800 font-mono whitespace-nowrap">${row.jam_masuk || '-'}</td>
                            <td class="px-3 py-2.5 text-sm text-center text-gray-800 font-mono whitespace-nowrap">${row.jam_pulang || '-'}</td>
                            <td class="px-3 py-2.5 text-sm text-center font-bold text-indigo-600 whitespace-nowrap">${row.durasi_jam} Jam</td>
                            <td class="px-3 py-2.5 text-sm text-gray-600 whitespace-nowrap">${row.rule}</td>
                            <td class="px-3 py-2.5 text-sm text-right font-bold text-emerald-600 whitespace-nowrap">Rp ${Number(row.nominal).toLocaleString('id-ID')}</td>
                            <td class="px-3 py-2.5 text-sm text-right whitespace-nowrap ${umlVal > 0 ? 'font-bold text-orange-600' : 'text-gray-400'}">${umlVal > 0 ? 'Rp ' + umlVal.toLocaleString('id-ID') : '-'}</td>
                            <td class="px-3 py-2.5 text-sm text-center whitespace-nowrap">
                                <input type="number" class="detail-adj-input w-28 px-2 py-1 border border-gray-300 rounded-md text-xs text-right font-mono focus:ring-1 focus:ring-indigo-400 focus:border-indigo-400 ${adjColor}" data-idx="${i}" value="${adjVal}" placeholder="0" step="1000">
                                ${adjVal !== 0 ? `<div class="text-xs mt-0.5 font-semibold ${adjColor}">${adjVal > 0 ? '+' : ''}${adjVal.toLocaleString('id-ID')}</div>` : ''}
                            </td>
                        </tr>`;
                    });

                    if (rowCount > 0) {
                        html += `<tr class="bg-gray-50 border-t-2 border-gray-200 font-semibold">
                            <td colspan="9" class="px-4 py-3 text-right text-sm font-bold text-gray-900 tracking-wide">TOTAL TERPILIH</td>
                            <td class="px-4 py-3 text-right text-sm font-bold text-emerald-700 whitespace-nowrap">Rp ${total.toLocaleString('id-ID')}</td>
                        </tr>`;
                    } else {
                        html += '<tr><td colspan="10" class="px-4 py-6 text-center text-sm text-gray-500">Tidak ada rincian yang cocok dengan pencarian</td></tr>';
                    }
                } else {
                    html += '<tr><td colspan="10" class="px-4 py-6 text-center text-sm text-gray-500">Tidak ada rincian</td></tr>';
                }
                html += '</tbody></table></div>';

                document.getElementById('detailContent').innerHTML = html;

                const checkAllCb = document.getElementById('detail-check-all');
                if (checkAllCb) {
                    checkAllCb.checked = allChecked && selectableCount > 0;
                    checkAllCb.disabled = selectableCount === 0;
                    checkAllCb.indeterminate = checkedCount > 0 && checkedCount < selectableCount;
                    checkAllCb.addEventListener('change', function() {
                        const checked = this.checked;
                        details.forEach(r => r.selected = checked);
                        btnEl.setAttribute('data-detail', JSON.stringify(details));
                        renderDetail();
                    });
                }

                document.querySelectorAll('.detail-row-cb').forEach(cb => {
                    cb.addEventListener('change', function() {
                        const idx = this.getAttribute('data-idx');
                        details[idx].selected = this.checked;
                        btnEl.setAttribute('data-detail', JSON.stringify(details));
                        renderDetail();
                    });
                });

                // Adjustment input listeners — update on blur/change agar tidak re-render saat sedang diketik
                document.querySelectorAll('.detail-adj-input').forEach(input => {
                    input.addEventListener('change', function() {
                        const idx = this.getAttribute('data-idx');
                        details[idx].adjustment = Number(this.value) || 0;
                        btnEl.setAttribute('data-detail', JSON.stringify(details));
                        renderDetail();
                    });
                    // Styling realtime saat mengetik
                    input.addEventListener('input', function() {
                        const val = Number(this.value) || 0;
                        this.classList.remove('text-blue-600', 'text-red-600', 'text-gray-400');
                        if (val > 0) this.classList.add('text-blue-600');
                        else if (val < 0) this.classList.add('text-red-600');
                        else this.classList.add('text-gray-400');
                    });
                });

                updateMainTable(totalJam, totalBiasa, totalLibur, total, totalNominalAwal, totalAdjustment, totalUangMakanLembur, totalNominalLembur);

                const cb = tr.querySelector('.row-checkbox');
                if (cb && cb.checked && typeof updateCartFromRow === 'function') {
                    if (checkedCount === 0) cb.checked = false;
                    updateCartFromRow(cb);
                }
            }

            function updateMainTable(totalJam, totalBiasa, totalLibur, totalNominal, totalNominalAwal, totalAdjustment, totalUml, totalLembur) {
                const selectionLabel = tr.querySelector('.ot-selection-count');
                selectionLabel.textContent = details.filter(row => row.selected !== false).length + ' hari dipilih';
                const payoutTd = tr.querySelector('.total-payout-text');
                if (payoutTd) {
                    payoutTd.setAttribute('data-jam-lembur', totalJam);
                    payoutTd.setAttribute('data-nominal-lembur', totalLembur !== undefined ? totalLembur : 0);
                    payoutTd.setAttribute('data-nominal-awal', totalNominalAwal !== undefined ? totalNominalAwal : totalNominal);
                    payoutTd.setAttribute('data-uang-makan-lembur', totalUml !== undefined ? totalUml : 0);
                    payoutTd.setAttribute('data-adjustment', totalAdjustment !== undefined ? totalAdjustment : 0);
                    const amountLabel = payoutTd.querySelector('.ot-payout-amount');
                    if (amountLabel) {
                        amountLabel.innerText = 'Rp ' + totalNominal.toLocaleString('id-ID');
                    } else {
                        payoutTd.innerText = 'Rp ' + totalNominal.toLocaleString('id-ID');
                    }
                }

                const biasaTd = tr.querySelector('td:nth-child(5)');
                if (biasaTd) {
                    biasaTd.innerHTML = totalBiasa > 0
                        ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">${totalBiasa} Jam</span>`
                        : `<span class="text-gray-400">-</span>`;
                }

                const liburTd = tr.querySelector('td:nth-child(6)');
                if (liburTd) {
                    liburTd.innerHTML = totalLibur > 0
                        ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">${totalLibur} Jam</span>`
                        : `<span class="text-gray-400">-</span>`;
                }

                const umlTd = tr.querySelector('td:nth-child(7)');
                if (umlTd) {
                    umlTd.innerHTML = totalUml > 0
                        ? `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">Rp ${totalUml.toLocaleString('id-ID')}</span>`
                        : `<span class="text-gray-400">-</span>`;
                }
            }

            document.getElementById('detailTitle').innerText = 'Rincian Lembur: ' + nama;
            renderDetail();
            document.getElementById('detailModal').classList.remove('hidden');
        });
    });

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }

    // --- LOGIKA PRANOTA MODAL ---
    let pranotaCart = JSON.parse(sessionStorage.getItem('lembur_pranota_cart')) || {};

    function saveCart() {
        sessionStorage.setItem('lembur_pranota_cart', JSON.stringify(pranotaCart));
    }

    function updateCartFromRow(cb) {
        const tr = cb.closest('tr');
        const karyawanId = cb.value;
        
        if (cb.checked) {
            const karyawanNik = tr.querySelector('td:nth-child(3)').innerText.trim();
            const nameTd = tr.querySelector('td:nth-child(4)');
            const karyawanName = nameTd.querySelector('.ot-employee-name').textContent.trim();
            const penempatanNode = nameTd.querySelector('div.text-xs');
            const penempatan = penempatanNode ? penempatanNode.innerText.trim() : '-';
            const payoutTd = tr.querySelector('.total-payout-text');
            
            let totalJam = payoutTd ? payoutTd.getAttribute('data-jam-lembur') : null;
            if (totalJam === null || totalJam === undefined || totalJam === '') {
                totalJam = cb.getAttribute('data-jam-lembur') || 0;
            }
            
            let nominalAwal = parseInt(payoutTd ? payoutTd.getAttribute('data-nominal-awal') : cb.getAttribute('data-nominal-awal'));
            let uangMakanLembur = parseInt(payoutTd ? payoutTd.getAttribute('data-uang-makan-lembur') : cb.getAttribute('data-uang-makan-lembur'));
            if (isNaN(uangMakanLembur)) uangMakanLembur = parseInt(cb.getAttribute('data-uang-makan-lembur')) || 0;
            
            let nominalLembur = parseInt(payoutTd ? payoutTd.getAttribute('data-nominal-lembur') : cb.getAttribute('data-nominal-lembur'));
            if (isNaN(nominalLembur)) {
                nominalLembur = parseInt(cb.getAttribute('data-nominal-lembur'));
                if (isNaN(nominalLembur)) nominalLembur = nominalAwal - uangMakanLembur;
            }
            if (nominalLembur < 0) nominalLembur = 0;

            let adjustment = parseInt(payoutTd ? payoutTd.getAttribute('data-adjustment') : 0) || 0;
            
            // Data tanggal lembur untuk memasukkan hari yang belum masuk pranota
            const detailData = tr.querySelector('.overtime-detail-data');
            let details = [];
            try {
                details = JSON.parse(detailData ? detailData.getAttribute('data-detail') : '[]');
            } catch(e) {}
            
            let selectedDates = [];
            if (Array.isArray(details) && details.length > 0) {
                let hasInitialized = details.some(d => d.hasOwnProperty('selected'));
                if (hasInitialized) {
                    let sumAwal = 0;
                    let sumLembur = 0;
                    let sumUml = 0;
                    let sumAdj = 0;
                    let sumJam = 0;
                    details.forEach(d => {
                        if (d.selected !== false) {
                            let n = Number(d.nominal) || 0;
                            let u = Number(d.uang_makan_lembur) || 0;
                            sumLembur += n;
                            sumUml += u;
                            sumAwal += n + u;
                            sumAdj += Number(d.adjustment) || 0;
                            sumJam += Number(d.durasi_jam) || 0;
                            selectedDates.push(d.tanggal);
                        }
                    });
                    nominalLembur = sumLembur;
                    nominalAwal = sumAwal;
                    uangMakanLembur = sumUml;
                    adjustment = sumAdj;
                    totalJam = sumJam;
                } else {
                    const allDatesInPranota = details.every(d => Boolean(d.is_in_pranota));
                    details.forEach(d => {
                        if (allDatesInPranota || !d.is_in_pranota) {
                            selectedDates.push(d.tanggal);
                        }
                    });
                }
            }

            if (details.length > 0 && selectedDates.length === 0) {
                cb.checked = false;
                delete pranotaCart[karyawanId];
                saveCart();
                document.dispatchEvent(new Event('cartUpdated'));
                return;
            }

            if (isNaN(nominalAwal)) {
                const payoutText = payoutTd ? payoutTd.innerText : '';
                nominalAwal = parseInt(payoutText.replace(/[^\d]/g, '')) || 0;
            }

            pranotaCart[karyawanId] = {
                id: karyawanId,
                nik: karyawanNik,
                name: karyawanName,
                penempatan: penempatan,
                totalJam: totalJam,
                nominalLembur: nominalLembur,
                uangMakanLembur: uangMakanLembur,
                nominalAwal: nominalAwal,
                adjustment: adjustment,
                basePayoutVal: nominalAwal + adjustment,
                selectedDates: selectedDates
            };
        } else {
            delete pranotaCart[karyawanId];
        }
        saveCart();
        document.dispatchEvent(new Event('cartUpdated'));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const checkAll = document.getElementById('check-all');
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const btnPranota = document.getElementById('btn-masukkan-pranota');

        function togglePranotaButton() {
            if (!btnPranota) return;
            const cartKeys = Object.keys(pranotaCart);
            if (cartKeys.length > 0) {
                btnPranota.classList.remove('hidden');
                btnPranota.innerHTML = `<i class="fas fa-file-invoice mr-1.5"></i> Masukkan Pranota (${cartKeys.length})`;
            } else {
                btnPranota.classList.add('hidden');
            }
        }

        document.addEventListener('cartUpdated', togglePranotaButton);

        const getEnabledCheckboxes = () => Array.from(rowCheckboxes).filter(cb => !cb.disabled);

        // Restore checkboxes state on load dan sinkronkan ulang isi data
        rowCheckboxes.forEach(cb => {
            if (cb.disabled) {
                delete pranotaCart[cb.value];
            } else if (pranotaCart[cb.value]) {
                cb.checked = true;
                updateCartFromRow(cb);
            }
        });
        saveCart();

        // Update check-all state initially
        if (checkAll && getEnabledCheckboxes().length > 0) {
            checkAll.checked = getEnabledCheckboxes().every(cb => cb.checked);
        }
        
        togglePranotaButton();

        if (checkAll) {
            checkAll.addEventListener('change', function() {
                const isChecked = this.checked;
                rowCheckboxes.forEach(cb => {
                    if (!cb.disabled) {
                        cb.checked = isChecked;
                        updateCartFromRow(cb);
                    }
                });
            });
        }

        rowCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                if (this.disabled) return;
                updateCartFromRow(this);
                const enabled = getEnabledCheckboxes();
                if (!this.checked && checkAll) checkAll.checked = false;
                if (enabled.length > 0 && enabled.every(c => c.checked) && checkAll) checkAll.checked = true;
            });
        });

        if (btnPranota) {
            btnPranota.addEventListener('click', function() {
                openPranotaModal();
            });
        }

        const formPayout = document.getElementById('form-payout');
        if (formPayout) {
            formPayout.addEventListener('submit', function(event) {
                if (Object.keys(pranotaCart).length === 0) {
                    event.preventDefault();
                    return;
                }
                sessionStorage.removeItem('lembur_pranota_cart');
            });
        }

        // Modal Search Logic
        const modalSearchInput = document.getElementById('modal-search-input');
        if (modalSearchInput) {
            modalSearchInput.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                const rows = document.querySelectorAll('#modal-item-list tr');
                
                rows.forEach(row => {
                    const nameNode = row.querySelector('td:nth-child(1) .font-bold');
                    const nikNode = row.querySelector('td:nth-child(1) .text-\\[10px\\]');
                    
                    if (nameNode && nikNode) {
                        const name = nameNode.innerText.toLowerCase();
                        const nik = nikNode.innerText.toLowerCase();
                        
                        if (name.includes(searchTerm) || nik.includes(searchTerm)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
        }
    });

    function openPranotaModal() {
        const modalList = document.getElementById('modal-item-list');
        const countSpan = document.getElementById('modal-item-count');
        
        modalList.innerHTML = '';
        
        const cartItems = Object.values(pranotaCart);
        
        cartItems.forEach(item => {
            const karyawanId = item.id;
            const karyawanNik = item.nik;
            const karyawanName = item.name;
            const penempatan = item.penempatan;
            const totalJam = item.totalJam + ' Jam';
            const nominalAwal = (item.nominalAwal !== undefined) ? item.nominalAwal : (item.basePayoutVal || 0);
            const adjustment = item.adjustment || 0;
            const totalAkhir = nominalAwal + adjustment;
            const umlVal = Number(item.uangMakanLembur) || 0;
            const lemburVal = Number(item.nominalLembur !== undefined ? item.nominalLembur : (nominalAwal - umlVal)) || 0;
            
            const trModal = document.createElement('tr');
            trModal.innerHTML = `
                <td class="px-3 py-2 whitespace-nowrap">
                    <div class="font-bold text-gray-900">${karyawanName}</div>
                    <div class="text-[10px] text-gray-500 font-mono">${karyawanNik}</div>
                    ${(item.selectedDates && item.selectedDates.length > 0) ? `
                        <div class="mt-0.5 text-[10px] text-indigo-600 font-semibold" title="${item.selectedDates.join(', ')}">
                            <i class="far fa-calendar-alt mr-0.5"></i> ${item.selectedDates.length} Hari Lembur
                        </div>
                    ` : ''}
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-gray-600">${penempatan}</td>
                <td class="px-3 py-2 whitespace-nowrap text-center text-gray-600 font-medium">
                    ${totalJam}
                    <input type="hidden" name="karyawans[${karyawanId}][kehadiran]" value="${totalJam}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-medium">
                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Rp ${new Intl.NumberFormat('id-ID').format(lemburVal)}</span>
                    <input type="hidden" name="karyawans[${karyawanId}][nominal_lembur]" value="${lemburVal}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-medium">
                    ${umlVal > 0 ? `<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-orange-50 text-orange-700 border border-orange-200">Rp ${new Intl.NumberFormat('id-ID').format(umlVal)}</span>` : `<span class="text-gray-400">-</span>`}
                    <input type="hidden" name="karyawans[${karyawanId}][uang_makan_lembur]" value="${umlVal}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-bold text-gray-900">
                    Rp ${new Intl.NumberFormat('id-ID').format(nominalAwal)}
                    <input type="hidden" name="karyawans[${karyawanId}][nominal_awal]" value="${nominalAwal}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right">
                    <input type="number" name="karyawans[${karyawanId}][adjustment]" class="modal-adjustment-input w-28 px-2 py-1 text-sm border border-gray-300 rounded shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500 text-right font-semibold ${adjustment > 0 ? 'text-blue-600' : (adjustment < 0 ? 'text-red-600' : '')}" value="${adjustment}" data-base-payout="${nominalAwal}">
                    <input type="hidden" name="karyawans[${karyawanId}][tanggal_lembur]" value='${JSON.stringify(item.selectedDates || [])}'>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-bold text-blue-700 modal-row-payout" data-current-payout="${totalAkhir}">Rp ${new Intl.NumberFormat('id-ID').format(totalAkhir)}</td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <input type="text" name="karyawans[${karyawanId}][catatan]" class="w-full min-w-[120px] px-2 py-1 text-sm border border-gray-300 rounded shadow-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-500" placeholder="Catatan...">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-center">
                    <button type="button" class="modal-remove-employee rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500">Lepas</button>
                </td>
            `;
            trModal.querySelector('.modal-remove-employee').addEventListener('click', function() {
                removePranotaCartItem(karyawanId, trModal);
            });
            modalList.appendChild(trModal);
        });
        
        countSpan.innerText = cartItems.length;
        updateModalTotal();
        
        // Add event listeners to adjustment inputs
        const adjInputs = document.querySelectorAll('.modal-adjustment-input');
        adjInputs.forEach(input => {
            input.addEventListener('input', function() {
                const base = parseInt(this.getAttribute('data-base-payout')) || 0;
                const adj = parseInt(this.value) || 0;
                const newPayout = base + adj;
                
                const tr = this.closest('tr');
                const payoutTd = tr.querySelector('.modal-row-payout');
                payoutTd.setAttribute('data-current-payout', newPayout);
                payoutTd.innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(newPayout);
                
                this.classList.remove('text-blue-600', 'text-red-600');
                if (adj > 0) this.classList.add('text-blue-600');
                else if (adj < 0) this.classList.add('text-red-600');

                // Sync back to cart
                const kId = this.name.match(/\[(\d+)\]/)?.[1];
                if (kId && pranotaCart[kId]) {
                    pranotaCart[kId].adjustment = adj;
                    pranotaCart[kId].basePayoutVal = newPayout;
                    saveCart();
                }

                updateModalTotal();
            });
        });

        // Add listener for uang makan inputs in modal
        const umInputs = document.querySelectorAll('.modal-uang-makan-input');
        umInputs.forEach(input => {
            input.addEventListener('input', function() {
                const val = parseInt(this.value) || 0;
                const kId = this.name.match(/\[(\d+)\]/)?.[1];
                if (kId && pranotaCart[kId]) {
                    pranotaCart[kId].uangMakan = val;
                    saveCart();
                }
            });
        });

        // Reset search input
        const searchInput = document.getElementById('modal-search-input');
        if (searchInput) searchInput.value = '';

        ensureModalsInBody();
        document.getElementById('pranota-modal').classList.remove('hidden');
    }

    function removePranotaCartItem(karyawanId, row) {
        delete pranotaCart[karyawanId];
        saveCart();
        document.querySelectorAll('.row-checkbox').forEach(cb => {
            if (cb.value === String(karyawanId)) cb.checked = false;
        });
        const checkAll = document.getElementById('check-all');
        const enabled = Array.from(document.querySelectorAll('.row-checkbox')).filter(cb => !cb.disabled);
        if (checkAll) checkAll.checked = enabled.length > 0 && enabled.every(cb => cb.checked);
        row.remove();
        document.dispatchEvent(new Event('cartUpdated'));
        updateModalTotal();
    }

    function updateModalTotal() {
        const payouts = document.querySelectorAll('.modal-row-payout');
        let total = 0;
        payouts.forEach(td => {
            total += parseInt(td.getAttribute('data-current-payout')) || 0;
        });
        document.getElementById('modal-total-nominal').innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        const count = Object.keys(pranotaCart).length;
        document.getElementById('modal-item-count').innerText = count;
        document.getElementById('btn-simpan-pranota').disabled = count === 0;
        const modalList = document.getElementById('modal-item-list');
        if (count === 0 && !modalList.querySelector('.modal-empty-cart')) {
            const emptyRow = document.createElement('tr');
            emptyRow.className = 'modal-empty-cart';
            emptyRow.innerHTML = '<td colspan="10" class="px-3 py-8 text-center text-sm text-gray-500">Tidak ada karyawan terpilih. Tutup konfirmasi dan pilih karyawan yang ingin dimasukkan.</td>';
            modalList.appendChild(emptyRow);
        }
    }

    function closePranotaModal() {
        document.getElementById('pranota-modal').classList.add('hidden');
    }

    function ensureModalsInBody() {
        ['pranota-modal', 'detailModal', 'riwayat-pranota-modal', 'edit-pranota-modal'].forEach(function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.setProperty('position', 'fixed', 'important');
                modal.style.setProperty('top', '0', 'important');
                modal.style.setProperty('left', '0', 'important');
                modal.style.setProperty('right', '0', 'important');
                modal.style.setProperty('bottom', '0', 'important');
                modal.style.setProperty('width', '100vw', 'important');
                modal.style.setProperty('height', '100vh', 'important');
                modal.style.setProperty('z-index', modalId === 'edit-pranota-modal' ? '9999999' : '9999990', 'important');
                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
            }
        });
    }

    // --- LOGIKA RIWAYAT PRANOTA MODAL ---
    function openRiwayatPranotaModal() {
        ensureModalsInBody();
        document.getElementById('riwayat-pranota-modal').classList.remove('hidden');
    }

    function closeRiwayatPranotaModal() {
        document.getElementById('riwayat-pranota-modal').classList.add('hidden');
    }

    function filterRiwayatPranota() {
        const input = (document.getElementById('riwayat-search-input').value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('.riwayat-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const nomor = (row.getAttribute('data-nomor') || '').toLowerCase();
            const tanggal = (row.getAttribute('data-tanggal') || '').toLowerCase();
            const pembuat = (row.getAttribute('data-pembuat') || '').toLowerCase();
            const isMatch = nomor.includes(input) || tanggal.includes(input) || pembuat.includes(input);
            
            row.style.display = isMatch ? '' : 'none';
            if (isMatch) visibleCount++;

            // Jika row disembunyikan, sembunyikan juga sub-row karyawannya jika sedang terbuka
            if (!isMatch) {
                const subRow = row.nextElementSibling;
                if (subRow && subRow.id && subRow.id.startsWith('karyawan-row-')) {
                    subRow.classList.add('hidden');
                }
            }
        });

        const countInfo = document.getElementById('riwayat-count-info');
        if (countInfo) {
            countInfo.innerText = `Menampilkan ${visibleCount} data`;
        }
    }

    function toggleKaryawanRow(id) {
        const row = document.getElementById('karyawan-row-' + id);
        const icon = document.getElementById('icon-chevron-' + id);
        if (row) {
            row.classList.toggle('hidden');
            if (icon) {
                if (row.classList.contains('hidden')) {
                    icon.classList.remove('rotate-180');
                } else {
                    icon.classList.add('rotate-180');
                }
            }
        }
    }

    // --- END LOGIKA PRANOTA MODAL ---

    // --- LOGIKA EDIT PRANOTA MODAL ---
    @php
        $riwayatPranotaMap = ($riwayatPranotaUser ?? collect())->mapWithKeys(function($item) {
            return [$item->id => [
                'id' => $item->id,
                'nomor_pranota' => $item->nomor_pranota,
                'tanggal_pranota' => $item->tanggal_pranota ? $item->tanggal_pranota->format('Y-m-d') : '',
                'periode_mulai' => $item->periode_mulai ? $item->periode_mulai->format('Y-m-d') : '',
                'periode_selesai' => $item->periode_selesai ? $item->periode_selesai->format('Y-m-d') : '',
                'periode_mulai_fmt' => $item->periode_mulai ? $item->periode_mulai->format('d/m/Y') : '',
                'periode_selesai_fmt' => $item->periode_selesai ? $item->periode_selesai->format('d/m/Y') : '',
                'total_biaya' => (float) $item->total_biaya,
                'adjustment' => (float) $item->adjustment,
                'total_setelah_adjustment' => (float) $item->total_setelah_adjustment,
                'status' => $item->status,
                'pranota_puml_id' => $item->pranota_puml_id,
                'karyawans' => $item->karyawans->map(function($d) {
                    $tglLembur = $d->tanggal_lembur;
                    if (is_string($tglLembur)) {
                        $tglLembur = json_decode($tglLembur, true);
                    }
                    $datesList = is_array($tglLembur) ? array_values(array_filter($tglLembur)) : [];
                    return [
                        'detail_id' => $d->id,
                        'karyawan_id' => $d->karyawan_id,
                        'nama_lengkap' => $d->karyawan->nama_lengkap ?? 'Karyawan',
                        'nik' => $d->karyawan->nik ?? '-',
                        'jam_lembur' => $d->jam_lembur ?? '0 Jam',
                        'nominal_awal' => (float) $d->nominal_awal,
                        'adjustment' => (float) $d->adjustment,
                        'total_akhir' => (float) $d->total_akhir,
                        'catatan' => $d->catatan ?? '',
                        'total_hari' => count($datesList),
                    ];
                })->values(),
            ]];
        });
    @endphp

    const riwayatPranotaData = @json($riwayatPranotaMap);

    function formatRupiahModal(val) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val));
    }

    window.currentEditingPranotaId = null;

    function openEditPranotaModal(id) {
        ensureModalsInBody();
        const item = riwayatPranotaData[id];
        if (!item) {
            alert('Data pranota tidak ditemukan.');
            return;
        }

        window.currentEditingPranotaId = id;

        // Reset alert box
        const alertBox = document.getElementById('edit-modal-refresh-alert');
        if (alertBox) {
            alertBox.classList.add('hidden');
            alertBox.innerHTML = '';
        }

        // Form action
        const form = document.getElementById('form-edit-pranota');
        let updateActionUrl = "{{ url('/payroll/pranota-lembur-karyawan') }}/" + id;
        if (window.location.pathname.includes('/master/')) {
            updateActionUrl = "{{ url('/master/payroll/pranota-lembur-karyawan') }}/" + id;
        }
        form.action = updateActionUrl;

        // Header info
        document.getElementById('edit-badge-nomor-pranota').innerText = item.nomor_pranota;
        const fullpageLink = document.getElementById('btn-edit-fullpage');
        if (fullpageLink) {
            let fullpageUrl = "{{ url('/payroll/pranota-lembur-karyawan') }}/" + id + "/edit";
            if (window.location.pathname.includes('/master/')) {
                fullpageUrl = "{{ url('/master/payroll/pranota-lembur-karyawan') }}/" + id + "/edit";
            }
            fullpageLink.href = fullpageUrl;
        }

        // Inputs
        document.getElementById('edit_tanggal_pranota').value = item.tanggal_pranota || '';
        document.getElementById('edit_periode_mulai').value = item.periode_mulai || '';
        document.getElementById('edit_periode_selesai').value = item.periode_selesai || '';

        const periodeText = document.getElementById('edit-periode-text');
        if (periodeText) {
            if (item.periode_mulai_fmt && item.periode_selesai_fmt) {
                periodeText.innerHTML = `<i class="far fa-calendar-alt text-blue-500 mr-1"></i> ${item.periode_mulai_fmt} &ndash; ${item.periode_selesai_fmt}`;
            } else {
                periodeText.innerHTML = '<span class="text-gray-400 italic">-</span>';
            }
        }

        // Status badge
        const statusBadge = document.getElementById('edit-status-badge');
        if (statusBadge) {
            if (item.pranota_puml_id) {
                statusBadge.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">Masuk PUML</span>';
            } else if (item.status === 'draft') {
                statusBadge.innerHTML = '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">Draft</span>';
            } else {
                statusBadge.innerHTML = `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">${item.status}</span>`;
            }
        }

        // Reset search input
        const searchInput = document.getElementById('edit-table-search-input');
        if (searchInput) searchInput.value = '';

        // Populate table
        const tbody = document.getElementById('edit-modal-items-tbody');
        tbody.innerHTML = '';

        item.karyawans.forEach((k, idx) => {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-amber-50/20 transition-colors row-item-edit';
            tr.setAttribute('data-karyawan-id', k.karyawan_id);
            tr.setAttribute('data-nama', (k.nama_lengkap || '').toLowerCase());
            tr.setAttribute('data-nik', (k.nik || '').toLowerCase());

            const adjClass = k.adjustment > 0 ? 'text-blue-600' : (k.adjustment < 0 ? 'text-rose-600' : 'text-gray-700');

            tr.innerHTML = `
                <td class="px-3 py-2 whitespace-nowrap text-gray-500 row-edit-num">${idx + 1}
                    <input type="hidden" name="karyawans[${idx}][detail_id]" value="${k.detail_id}">
                    <input type="hidden" name="karyawans[${idx}][karyawan_id]" value="${k.karyawan_id}">
                    <input type="hidden" name="karyawans[${idx}][jam_lembur]" class="item-jam-lembur-input" value="${k.jam_lembur}">
                    <input type="hidden" name="karyawans[${idx}][nominal_awal]" class="item-nominal-awal-hidden" value="${k.nominal_awal}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <div class="font-bold text-gray-900">${k.nama_lengkap}</div>
                    <div class="text-[10px] text-gray-500 font-mono flex items-center gap-1.5">
                        <span>${k.nik}</span>
                        ${k.total_hari > 0 ? `<span class="px-1.5 py-0.2 rounded-full text-[9px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">${k.total_hari} Hari</span>` : ''}
                    </div>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-center item-jam-cell">
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800 badge-jam-lembur">
                        ${k.jam_lembur}
                    </span>
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-medium text-gray-700 item-nominal-awal" data-val="${k.nominal_awal}">
                    ${formatRupiahModal(k.nominal_awal)}
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right">
                    <input type="number" 
                           name="karyawans[${idx}][adjustment]" 
                           class="edit-modal-adj-input w-28 px-2 py-1 text-xs border border-gray-300 rounded shadow-xs focus:ring-1 focus:ring-amber-500 focus:border-amber-500 text-right font-semibold ${adjClass}" 
                           value="${Math.round(k.adjustment)}" 
                           step="1000">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-right font-bold text-emerald-600 item-total-akhir" data-val="${k.total_akhir}">
                    ${formatRupiahModal(k.total_akhir)}
                </td>
                <td class="px-3 py-2 whitespace-nowrap">
                    <input type="text" 
                           name="karyawans[${idx}][catatan]" 
                           class="w-full min-w-[120px] px-2 py-1 text-xs border border-gray-300 rounded shadow-xs focus:ring-1 focus:ring-amber-500 focus:border-amber-500" 
                           placeholder="Catatan..." 
                           value="${k.catatan || ''}">
                </td>
                <td class="px-3 py-2 whitespace-nowrap text-center">
                    <button type="button" 
                            onclick="removeEditModalKaryawan(this)" 
                            class="p-1 rounded text-red-500 hover:bg-red-50 hover:text-red-700 transition-colors cursor-pointer" 
                            title="Keluarkan Karyawan dari Pranota Ini">
                        <i class="fas fa-trash-alt text-xs"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        // Attach listeners for adjustment inputs
        attachEditAdjListeners();
        updateEditModalTotals();

        // Switch modal: hide riwayat, show edit
        document.getElementById('riwayat-pranota-modal').classList.add('hidden');
        document.getElementById('edit-pranota-modal').classList.remove('hidden');
    }

    async function refreshAbsensiInEditModal() {
        if (!window.currentEditingPranotaId) {
            alert('ID Pranota tidak ditemukan.');
            return;
        }

        const btn = document.getElementById('btn-refresh-edit-absensi');
        const icon = document.getElementById('icon-refresh-edit');
        const alertBox = document.getElementById('edit-modal-refresh-alert');

        if (btn) btn.disabled = true;
        if (icon) icon.classList.add('fa-spin');

        let targetUrl = `{{ url('/payroll/pranota-lembur-karyawan') }}/${window.currentEditingPranotaId}/refresh-attendance`;
        if (window.location.pathname.includes('/master/')) {
            targetUrl = `{{ url('/master/payroll/pranota-lembur-karyawan') }}/${window.currentEditingPranotaId}/refresh-attendance`;
        }

        try {
            let response = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            });

            // Jika rute pertama 404, coba rute alternatif (fallback)
            if (response.status === 404) {
                const altUrl = targetUrl.includes('/master/') 
                    ? `{{ url('/payroll/pranota-lembur-karyawan') }}/${window.currentEditingPranotaId}/refresh-attendance`
                    : `{{ url('/master/payroll/pranota-lembur-karyawan') }}/${window.currentEditingPranotaId}/refresh-attendance`;
                
                response = await fetch(altUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });
            }

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Gagal menyinkronkan data absensi.');
            }

            const dataList = result.data || [];
            const mapUpdated = {};
            dataList.forEach(item => {
                mapUpdated[item.karyawan_id] = item;
            });

            const rows = document.querySelectorAll('#edit-modal-items-tbody tr.row-item-edit');
            let changedCount = 0;

            rows.forEach(row => {
                const kId = parseInt(row.getAttribute('data-karyawan-id') || 0);
                const updated = mapUpdated[kId];

                if (updated) {
                    const currentJamInput = row.querySelector('.item-jam-lembur-input');
                    const currentNominalTd = row.querySelector('.item-nominal-awal');
                    const currentNominalHidden = row.querySelector('.item-nominal-awal-hidden');
                    const badgeJam = row.querySelector('.badge-jam-lembur');
                    const adjInput = row.querySelector('.edit-modal-adj-input');
                    const totalAkhirTd = row.querySelector('.item-total-akhir');

                    const oldJam = currentJamInput ? currentJamInput.value : '';
                    const oldNominal = parseFloat(currentNominalTd?.getAttribute('data-val') || 0);

                    const newJam = updated.jam_lembur;
                    const newNominal = parseFloat(updated.nominal_awal || 0);
                    const adj = parseFloat(adjInput?.value || 0);
                    const newTotalAkhir = newNominal + adj;

                    const isChanged = (oldJam !== newJam || Math.round(oldNominal) !== Math.round(newNominal));

                    // Update values
                    if (badgeJam) badgeJam.innerText = newJam;
                    if (currentJamInput) currentJamInput.value = newJam;

                    if (currentNominalTd) {
                        currentNominalTd.setAttribute('data-val', newNominal);
                        currentNominalTd.innerText = formatRupiahModal(newNominal);
                    }
                    if (currentNominalHidden) currentNominalHidden.value = newNominal;

                    if (totalAkhirTd) {
                        totalAkhirTd.setAttribute('data-val', newTotalAkhir);
                        totalAkhirTd.innerText = formatRupiahModal(newTotalAkhir);
                    }

                    if (isChanged) {
                        changedCount++;
                        row.classList.add('bg-emerald-100/70', 'transition-colors', 'duration-700');
                        setTimeout(() => {
                            row.classList.remove('bg-emerald-100/70');
                        }, 2500);
                    }
                }
            });

            updateEditModalTotals();

            if (alertBox) {
                alertBox.className = 'p-3.5 rounded-xl text-xs flex items-center justify-between bg-emerald-50 border border-emerald-200 text-emerald-800 transition-all';
                alertBox.innerHTML = `
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-check"></i>
                        </div>
                        <div>
                            <div class="font-bold">Sinkronisasi Absensi Berhasil</div>
                            <div class="text-[11px] text-emerald-700 mt-0.5">
                                ${result.message} ${changedCount > 0 ? `<strong>${changedCount} karyawan</strong> mengalami pembaruan jumlah jam/nominal.` : 'Semua jam absensi sudah sesuai dengan data terkini.'}
                            </div>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-emerald-500 hover:text-emerald-700 p-1">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                alertBox.classList.remove('hidden');
            }

        } catch (err) {
            console.error('Error sinkronisasi absensi:', err);
            if (alertBox) {
                alertBox.className = 'p-3.5 rounded-xl text-xs flex items-center justify-between bg-rose-50 border border-rose-200 text-rose-800 transition-all';
                alertBox.innerHTML = `
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="fas fa-exclamation"></i>
                        </div>
                        <div>
                            <div class="font-bold">Gagal Menyinkronkan Absensi</div>
                            <div class="text-[11px] text-rose-700 mt-0.5">${err.message}</div>
                        </div>
                    </div>
                    <button type="button" onclick="this.parentElement.classList.add('hidden')" class="text-rose-500 hover:text-rose-700 p-1">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                alertBox.classList.remove('hidden');
            } else {
                alert('Gagal menyinkronkan jam absensi: ' + err.message);
            }
        } finally {
            if (btn) btn.disabled = false;
            if (icon) icon.classList.remove('fa-spin');
        }
    }

    function attachEditAdjListeners() {
        document.querySelectorAll('.edit-modal-adj-input').forEach(input => {
            input.addEventListener('input', function() {
                const tr = this.closest('tr');
                const awalTd = tr.querySelector('.item-nominal-awal');
                const awal = parseFloat(awalTd?.getAttribute('data-val') || 0);
                const adj = parseFloat(this.value || 0);
                const akhir = awal + adj;

                const akhirTd = tr.querySelector('.item-total-akhir');
                if (akhirTd) {
                    akhirTd.setAttribute('data-val', akhir);
                    akhirTd.innerText = formatRupiahModal(akhir);
                }

                this.classList.remove('text-blue-600', 'text-rose-600', 'text-gray-700');
                if (adj > 0) this.classList.add('text-blue-600');
                else if (adj < 0) this.classList.add('text-rose-600');
                else this.classList.add('text-gray-700');

                updateEditModalTotals();
            });
        });
    }

    function updateEditModalTotals() {
        const rows = document.querySelectorAll('#edit-modal-items-tbody tr.row-item-edit');
        let totalAwal = 0;
        let totalAdj = 0;
        let totalAkhir = 0;
        let count = 0;

        rows.forEach((row, idx) => {
            count++;
            const numCell = row.querySelector('.row-edit-num');
            if (numCell) {
                numCell.childNodes[0].nodeValue = (count) + ' ';
                const inputs = numCell.querySelectorAll('input');
                inputs.forEach(input => {
                    input.name = input.name.replace(/karyawans\[\d+\]/, `karyawans[${idx}]`);
                });
            }

            const adjInput = row.querySelector('.edit-modal-adj-input');
            if (adjInput) {
                adjInput.name = `karyawans[${idx}][adjustment]`;
            }

            const catatanInput = row.querySelector('input[name*="[catatan]"]');
            if (catatanInput) {
                catatanInput.name = `karyawans[${idx}][catatan]`;
            }

            const awal = parseFloat(row.querySelector('.item-nominal-awal')?.getAttribute('data-val') || 0);
            const adj = parseFloat(adjInput?.value || 0);
            const akhir = awal + adj;

            totalAwal += awal;
            totalAdj += adj;
            totalAkhir += akhir;
        });

        // Update tfoot
        const tfootAwal = document.getElementById('edit-tfoot-nominal-awal');
        if (tfootAwal) tfootAwal.innerText = formatRupiahModal(totalAwal);

        const tfootAdj = document.getElementById('edit-tfoot-adjustment');
        if (tfootAdj) tfootAdj.innerText = (totalAdj > 0 ? '+' : '') + formatRupiahModal(totalAdj);

        const tfootAkhir = document.getElementById('edit-tfoot-total-akhir');
        if (tfootAkhir) tfootAkhir.innerText = formatRupiahModal(totalAkhir);

        // Update count header
        const countInfo = document.getElementById('edit-karyawan-count-info');
        if (countInfo) countInfo.innerText = `(${count} Karyawan)`;

        // Disable save button if empty
        const saveBtn = document.getElementById('btn-save-edit-pranota');
        if (saveBtn) {
            saveBtn.disabled = count === 0;
            if (count === 0) {
                saveBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                saveBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        }
    }

    function removeEditModalKaryawan(btn) {
        const rows = document.querySelectorAll('#edit-modal-items-tbody tr.row-item-edit');
        if (rows.length <= 1) {
            alert('Pranota minimal harus memiliki 1 karyawan. Jika ingin menghapus seluruh pranota, gunakan tombol Hapus Pranota di tabel riwayat.');
            return;
        }

        const tr = btn.closest('tr');
        const nama = tr.querySelector('td:nth-child(2) .font-bold')?.innerText || 'karyawan ini';
        if (confirm(`Apakah Anda yakin ingin mengeluarkan ${nama} dari pranota ini?`)) {
            tr.remove();
            updateEditModalTotals();
        }
    }

    function filterEditModalTable() {
        const q = (document.getElementById('edit-table-search-input').value || '').toLowerCase().trim();
        const rows = document.querySelectorAll('#edit-modal-items-tbody tr.row-item-edit');
        rows.forEach(row => {
            const nama = row.getAttribute('data-nama') || '';
            const nik = row.getAttribute('data-nik') || '';
            row.style.display = (!q || nama.includes(q) || nik.includes(q)) ? '' : 'none';
        });
    }

    function closeEditPranotaModal() {
        document.getElementById('edit-pranota-modal').classList.add('hidden');
        document.getElementById('riwayat-pranota-modal').classList.remove('hidden');
    }
    // --- END LOGIKA EDIT PRANOTA MODAL ---

    const grupMap = @json($grupMap ?? []);
    const oldSubGrup = '{{ request('sub_grup') }}';
    const oldGrup = '{{ request('grup') }}';

    function handleGrupFilterChange() {
        const grupSelect = document.getElementById('grup');
        const subGrupSelect = document.getElementById('sub_grup');
        const selectedGrup = grupSelect.value;
        
        // Reset Sub Group options
        subGrupSelect.innerHTML = '<option value="">Semua Sub Group</option>';
        
        if (selectedGrup && grupMap[selectedGrup]) {
            const subs = grupMap[selectedGrup];
            subs.forEach(sub => {
                const option = document.createElement('option');
                option.value = sub;
                option.text = sub;
                subGrupSelect.appendChild(option);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        ensureModalsInBody();
        handleGrupFilterChange();
        if (oldSubGrup) {
            document.getElementById('sub_grup').value = oldSubGrup;
        }

        // Live instant table search
        const quickKaryawanInput = document.getElementById('quick-karyawan-search');
        function filterTableKaryawan(val) {
            const query = (val || '').toLowerCase().trim();
            const rows = document.querySelectorAll('.data-row-karyawan');
            let visibleCount = 0;
            rows.forEach(row => {
                const nama = row.getAttribute('data-nama') || '';
                const nik = row.getAttribute('data-nik') || '';
                const panggilan = row.getAttribute('data-panggilan') || '';
                const isMatch = !query || nama.includes(query) || nik.includes(query) || panggilan.includes(query);
                row.style.display = isMatch ? '' : 'none';
                if (isMatch) visibleCount++;
            });
            const countText = document.getElementById('karyawan-count-text');
            if (countText) {
                countText.innerText = query ? `Menampilkan ${visibleCount} dari ${rows.length} karyawan.` : `Ditemukan ${rows.length} karyawan.`;
            }
        }

        if (quickKaryawanInput) {
            quickKaryawanInput.addEventListener('input', function() {
                filterTableKaryawan(this.value);
            });
        }

        @if(session('open_riwayat') || request('open_riwayat'))
            openRiwayatPranotaModal();
        @endif
    });
</script>
@endpush
@endsection
