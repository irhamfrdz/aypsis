@extends('layouts.app')

@section('title', 'View Report Uang Jalan')
@section('page_title', 'View Report Uang Jalan')

@section('content')
<div class="container mx-auto px-4 py-6">
    {{-- Header Section --}}
    <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border-l-4 border-amber-600">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center">
                <div class="p-3 bg-amber-50 rounded-lg mr-4">
                    <i class="fas fa-money-bill-wave text-amber-600 text-2xl"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Report Uang Jalan</h1>
                    <p class="text-sm text-gray-500 font-medium">
                        Periode: <span class="text-amber-600">{{ $startDate->format('d M Y') }}</span> s/d <span class="text-amber-600">{{ $endDate->format('d M Y') }}</span>
                    </p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('report.uang-jalan.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-bold rounded-lg transition duration-200">
                    <i class="fas fa-arrow-left mr-2"></i> Kembali
                </a>
                <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg shadow hover:shadow-md transition duration-200">
                    <i class="fas fa-print mr-2"></i> Cetak Report
                </button>
                <a href="{{ route('report.uang-jalan.export', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'search' => $search]) }}" 
                   class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-bold rounded-lg shadow hover:shadow-md transition duration-200">
                    <i class="fas fa-file-excel mr-2"></i> Export Excel
                </a>
            </div>
        </div>
    </div>

    {{-- Filter & Search Section --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" action="{{ route('report.uang-jalan.view') }}" class="flex flex-wrap items-end gap-4">
            <input type="hidden" name="start_date" value="{{ $startDate->format('Y-m-d') }}">
            <input type="hidden" name="end_date" value="{{ $endDate->format('Y-m-d') }}">
            
            <div class="flex-1 min-w-[250px]">
                <label class="block text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Pencarian Cepat</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="search" value="{{ $search }}" 
                           class="w-full pl-10 pr-4 py-2.5 bg-gray-50 border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white transition duration-200" 
                           placeholder="Cari Nomor Accurate, UJ/Pranota, Surat Jalan, Supir, atau Kontainer...">
                </div>
            </div>
            <button type="submit" class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-bold rounded-lg transition duration-200">
                Filter Data
            </button>
            @if($search)
                <a href="{{ route('report.uang-jalan.view', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d')]) }}" 
                   class="px-6 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold rounded-lg transition duration-200">
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- Table Section --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="uj-report-table min-w-full divide-y divide-gray-100">
                <colgroup>
                    @foreach([3, 11, 9, 10, 11, 9, 10, 4, 7, 6, 5, 8, 7] as $width)
                        <col style="width: {{ $width }}%">
                    @endforeach
                </colgroup>
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">No</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">Tanggal / No UJ / Pranota</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">No Bukti</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">Surat Jalan / Tipe</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">Nama Barang</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest text-amber-600 font-bold">Tujuan Ambil</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">Supir & Plat</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">NIK</th>
                        <th class="px-4 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-widest">Uang Jalan</th>
                        <th class="px-4 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-widest">Lain-lain</th>
                        <th class="px-4 py-4 text-right text-xs font-bold text-purple-600 uppercase tracking-widest">Adj. UJ</th>
                        <th class="px-4 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-widest font-bold text-amber-600">Total</th>
                        <th class="px-4 py-4 text-left text-xs font-bold text-gray-400 uppercase tracking-widest">Dibuat Oleh</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-50">
                    @php $totalAdj = 0; @endphp
                    @forelse($uangJalans as $index => $uj)
                        @php
                            $standalonePayment = $uj->_standalone_payment ?? null;
                            $relatedSJ = $uj->suratJalan ?? $uj->suratJalanBongkaran;
                            $typeLabel = $uj->_report_type ?? ($standalonePayment ? 'Aktivitas Lain' : ($uj->surat_jalan_id ? 'Muat' : ($uj->surat_jalan_bongkaran_id ? 'Bongkar' : '-')));
                            $sjNumber = $uj->suratJalan ? $uj->suratJalan->no_surat_jalan : ($uj->suratJalanBongkaran ? $uj->suratJalanBongkaran->nomor_surat_jalan : '-');
                            $supir = $relatedSJ->supir ?? '-';
                            $plat = $relatedSJ->no_plat ?? '-';
                            $nik = $relatedSJ->supirKaryawan->nik ?? '-';
                            $tujuanAmbil = $relatedSJ->tujuan_pengambilan ?? '-';
                            $namaBarang = $relatedSJ->jenis_barang ?? '-';
                            
                            $pembayaran = $uj->pranotaUangJalan->flatMap->pembayaranPranotaUangJalans->sortByDesc('tanggal_pembayaran')->first();
                            $noBukti = $uj->_report_nomor_bukti ?? ($standalonePayment ? ($standalonePayment->nomor_accurate ?: '-') : ($pembayaran ? $pembayaran->nomor_accurate : '-'));

                            $lainLain = ($uj->jumlah_mel ?? 0) + ($uj->jumlah_pelancar ?? 0) + ($uj->jumlah_kawalan ?? 0) + ($uj->jumlah_parkir ?? 0);

                            // Calculate total adjustment for this UJ
                            $ujAdjs = $adjustmentsByUjId[$uj->id] ?? collect();
                            $ujAdjTotal = 0;
                            foreach ($ujAdjs as $adj) {
                                $nominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));
                                $jenisPeny = strtolower($adj->jenis_penyesuaian ?? '');
                                if ($jenisPeny === 'penambahan') {
                                    $ujAdjTotal += $nominal;
                                } else {
                                    $ujAdjTotal -= $nominal;
                                }
                            }
                            $totalAdj += $ujAdjTotal;
                        @endphp
                        <tr class="hover:bg-amber-50/30 transition duration-150">
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-500 font-medium">{{ $uangJalans->firstItem() + $index }}</td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-800">{{ $uj->tanggal_uang_jalan->format('d/m/Y') }}</div>
                                <div class="text-xs text-gray-400 font-medium">{{ $uj->nomor_uang_jalan }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $noBukti }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-blue-600">{{ $sjNumber }}</div>
                                <span class="px-2 py-0.5 inline-flex text-[10px] leading-4 font-bold rounded-full {{ $typeLabel === 'Muat' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                                    {{ $typeLabel }}
                                </span>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-700">{{ $namaBarang }}</div>
                                @if($uj->_report_kontainer ?? null)
                                    <div class="text-xs text-gray-500">{{ $uj->_report_kontainer }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-xs font-bold text-gray-700 bg-amber-50 border border-amber-100 px-2 py-1 rounded w-fit">{{ $tujuanAmbil }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-gray-700">{{ $supir }}</div>
                                <div class="text-xs text-gray-400">{{ $plat }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $nik }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold text-gray-700">
                                {{ number_format($uj->jumlah_uang_jalan, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right text-sm text-gray-500">
                                {{ number_format($lainLain, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-semibold {{ $ujAdjTotal > 0 ? 'text-green-600' : ($ujAdjTotal < 0 ? 'text-red-600' : 'text-gray-400') }}">
                                @if($ujAdjTotal != 0)
                                    {{ $ujAdjTotal > 0 ? '+' : '' }}{{ number_format($ujAdjTotal, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right text-sm font-bold text-amber-600">
                                {{ number_format($uj->jumlah_total, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                <div class="text-xs font-medium text-gray-500">{{ $uj->createdBy->name ?? '-' }}</div>
                            </td>
                        </tr>

                        @if($uj->_report_note ?? null)
                        <tr class="bg-amber-50/60">
                            <td colspan="13" class="px-4 py-3 text-xs text-amber-800">
                                <strong>Keterangan rekonsiliasi:</strong> {{ $uj->_report_note }}
                            </td>
                        </tr>
                        @endif

                        {{-- Adjustment Rows --}}
                        @if($ujAdjs->isNotEmpty())
                            @foreach($ujAdjs as $adj)
                                @php
                                    $adjNominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));
                                    $adjJenis = strtolower($adj->jenis_penyesuaian ?? '');
                                    $isPembatalan = (($adj->_source_type ?? null) === 'pembatalan');
                                    $isPenambahan = !$isPembatalan && ($adjJenis === 'penambahan');
                                    $adjDate = $adj->tanggal_invoice ?? ($adj->tanggal ?? null);
                                    $adjNomorInvoice = $adj->nomor_invoice ?? ($adj->nomor ?? '-');
                                    $adjNomorBukti = $adj->_resolved_nomor_bukti ?? '-';
                                    $adjLabel = $isPembatalan ? 'Pengembalian Uang Jalan (Pembatalan SJ)' : ($adj->jenis_penyesuaian ?? 'Adjustment');
                                @endphp
                                <tr class="{{ $isPenambahan ? 'bg-green-50/50' : 'bg-red-50/50' }} border-l-4 {{ $isPenambahan ? 'border-l-green-400' : 'border-l-red-400' }}">
                                    <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-300"></td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        <div class="text-xs text-gray-500">{{ $adjDate ? \Carbon\Carbon::parse($adjDate)->format('d/m/Y') : '-' }}</div>
                                        <div class="text-xs font-medium {{ $isPenambahan ? 'text-green-600' : 'text-red-600' }}">{{ $adjNomorInvoice }}</div>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        <div class="text-xs text-gray-500">{{ $adjNomorBukti }}</div>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap" colspan="5">
                                        <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-bold rounded-full {{ $isPenambahan ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                            <i class="fas {{ $isPenambahan ? 'fa-plus-circle' : 'fa-minus-circle' }} mr-1"></i>
                                            {{ ucfirst($adjLabel) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2"></td>
                                    <td class="px-4 py-2"></td>
                                    <td class="px-4 py-2 whitespace-nowrap text-right text-xs font-semibold {{ $isPenambahan ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $isPenambahan ? '+' : '-' }}{{ number_format($adjNominal, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap text-right text-xs font-semibold {{ $isPenambahan ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $isPenambahan ? '+' : '-' }}{{ number_format($adjNominal, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-2"></td>
                                </tr>
                            @endforeach
                        @endif
                    @empty
                        <tr>
                            <td colspan="13" class="px-4 py-16 text-center">
                                <div class="flex flex-col items-center">
                                    <div class="p-4 bg-gray-50 rounded-full mb-3">
                                        <i class="fas fa-folder-open text-gray-300 text-4xl"></i>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-400">Tidak ada data ditemukan</h3>
                                    <p class="text-sm text-gray-300">Coba ubah filter atau rentang tanggal Anda.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($uangJalans->count() > 0)
                <tfoot class="bg-gray-50 border-t-2 border-gray-100">
                    <tr>
                        <th colspan="8" class="px-4 py-4 text-right text-xs font-bold text-gray-400 uppercase tracking-widest">Summary Total</th>
                        <th class="px-4 py-4 text-right text-sm font-bold text-gray-700">
                            {{ number_format($periodTotals['uang_jalan'], 0, ',', '.') }}
                        </th>
                        <th class="px-4 py-4 text-right text-sm font-bold text-gray-700">
                            {{ number_format($periodTotals['lain_lain'], 0, ',', '.') }}
                        </th>
                        <th class="px-4 py-4 text-right text-sm font-bold {{ $periodTotals['adjustment'] > 0 ? 'text-green-600' : ($periodTotals['adjustment'] < 0 ? 'text-red-600' : 'text-gray-400') }}">
                            @if($periodTotals['adjustment'] != 0)
                                {{ $periodTotals['adjustment'] > 0 ? '+' : '' }}{{ number_format($periodTotals['adjustment'], 0, ',', '.') }}
                            @else
                                -
                            @endif
                        </th>
                        <th class="px-4 py-4 text-right text-sm font-bold text-amber-600 bg-amber-50">
                            {{ number_format($periodTotals['grand_total'], 0, ',', '.') }}
                        </th>
                        <th></th>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        <div class="no-print border-t border-gray-100 px-6 py-4">{{ $uangJalans->links() }}</div>
    </div>
</div>

<style>
    .uj-report-table { width: 100%; table-layout: fixed; min-width: 1100px; }
    .uj-report-table th, .uj-report-table td { padding: 12px 6px; white-space: normal; overflow-wrap: anywhere; vertical-align: top; }
    .uj-report-table th { font-size: 10px; letter-spacing: .025em; }
    .uj-report-table td, .uj-report-table td .text-sm { font-size: 11px; }
    .uj-report-table td.text-right, .uj-report-table tfoot th.text-right { white-space: nowrap; font-size: 11px; }
    .uj-report-table td span { max-width: 100%; white-space: normal; }
    @media print {
        @page { size: A3 landscape; margin: 10mm; }
        .uj-report-table { min-width: 0; }
        .overflow-x-auto { overflow: visible !important; }
        body { background-color: white !important; }
        .flex.flex-1 { margin-left: 0 !important; }
        aside, nav, header, .no-print, button, a[href="{{ route('report.uang-jalan.index') }}"], form { display: none !important; }
        .container { width: 100% !important; max-width: none !important; padding: 0 !important; }
        .bg-white { box-shadow: none !important; border: none !important; }
        .rounded-xl { border-radius: 0 !important; }
        table { border-collapse: collapse !important; width: 100% !important; }
        th, td { border: 1px solid #e5e7eb !important; padding: 4px !important; }
        .bg-gray-50 { background-color: #f9fafb !important; -webkit-print-color-adjust: exact; }
    }
</style>
@endsection
