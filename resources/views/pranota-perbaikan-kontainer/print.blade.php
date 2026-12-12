<!DOCTYPE html>
<html lang="id">
@php
    // Fixed paper size: Half-Folio only
    $paperSize = 'Half-Folio';
    
    // Half-Folio paper dimensions and styles
    $currentPaper = [
        'size' => '8.5in 6.5in', // Folio width x half height
        'width' => '8.5in',
        'height' => '6.5in',
        'containerWidth' => '8.5in',
        'fontSize' => '9px',
        'headerH1' => '14px',
        'tableFont' => '8px',
        'signatureBottom' => '3mm'
    ];
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width={{ $currentPaper['width'] }}, initial-scale=1.0">
    <title>PRANOTA PERBAIKAN KONTAINER @if(isset($printType) && $printType === 'cat') (KHUSUS TAGIHAN CAT) @elseif(isset($printType) && $printType === 'perbaikan') (KHUSUS PERBAIKAN KONTAINER) @endif - {{ $pranota->nomor_pranota }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            size: {{ $currentPaper['size'] }} portrait;
            margin: 0;
        }

        html {
            width: {{ $currentPaper['width'] }};
            height: {{ $currentPaper['height'] }};
        }

        body {
            font-family: Arial, sans-serif;
            font-size: {{ $currentPaper['fontSize'] }};
            line-height: 1.3;
            color: #333;
            background: white;
            position: relative;
            width: {{ $currentPaper['width'] }};
            height: {{ $currentPaper['height'] }};
            margin: 0;
            padding: 0;
        }

        .no-print {
            display: block;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body { margin: 0; padding: 0; }
            .container {
                border: none !important;
                box-shadow: none !important;
            }
        }

        .container {
            width: {{ $currentPaper['containerWidth'] }};
            min-height: {{ $currentPaper['height'] }};
            margin: 0 auto;
            padding: 5mm 8mm;
            position: relative;
            box-sizing: border-box;
            background: white;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }

        .header h1 {
            font-size: {{ $currentPaper['headerH1'] }};
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .info-table {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 8px;
        }

        .info-table .label {
            width: 110px;
            font-weight: bold;
        }

        .info-table .separator {
            width: 15px;
            text-align: center;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
        }

        .items-table th, .items-table td {
            border: 1px solid #000;
            padding: 3px 4px;
            font-size: {{ $currentPaper['tableFont'] }};
            vertical-align: middle;
        }

        .items-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
        }

        .items-table td {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .text-center { text-align: center; }
        .history-section { margin-top: 12px; }
        .history-section h2 { font-size: 10px; margin-bottom: 6px; }
        .history-section h3 { font-size: 9px; margin: 8px 0 4px; page-break-after: avoid; }
        .history-table td { white-space: normal; overflow-wrap: anywhere; }
        .history-table thead { display: table-header-group; }
        .history-table tr { break-inside: avoid; page-break-inside: avoid; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }

        .summary-section {
            width: 100%;
            margin-top: 5px;
        }

        .summary-total-container {
            border-top: 1.5px solid #000;
            padding-top: 3px;
            display: flex;
            justify-content: flex-end;
            font-weight: bold;
            font-size: 10px;
        }

        .keterangan-section {
            margin-top: 5px;
            padding: 5px;
            border: 1px dashed #ccc;
            background-color: #fdfdfd;
            font-size: 8px;
        }

        .footer-signatures {
            margin-top: 20px;
            width: 100%;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: bottom;
            padding-top: 30px;
        }

        .signature-line {
            border-bottom: 1px solid #000;
            width: 140px;
            margin: 0 auto 3px;
        }

        .signature-label {
            font-size: 8px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Instruction Banner -->
    <div class="no-print" style="background: #fef3c7; padding: 10px; border: 1px solid #f59e0b; margin: 10px; font-size: 11px; border-radius: 5px;">
        <strong>⚠️ PENTING - Setting Print untuk Half-Folio:</strong><br>
        Setting Printer: Paper Size <b>Folio/Legal</b>, Scale: <b>100%</b>, Orientation: <b>Portrait</b>.<br>
        Potong kertas Folio menjadi 2 bagian secara horizontal setelah dicetak.
    </div>

    <!-- Print Button -->
    <div class="no-print" style="text-align: right; margin: 0 10px 10px 0;">
        <button onclick="window.print()" style="padding: 6px 15px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
            🖨️ Cetak Laporan
        </button>
    </div>

    @php
        $displayVendor = $pranota->vendor;
        if (is_array($pranota->items)) {
            $vendors = [];
            foreach ($pranota->items as $item) {
                $biayaRiil = floatval($item['biaya_riil'] ?? 0);
                $estimasi = floatval($item['estimasi_biaya'] ?? 0);
                $biayaCat = floatval($item['biaya_cat'] ?? 0);
                $biayaPerbaikanOnly = ($biayaRiil > 0) ? $biayaRiil : $estimasi;

                if (isset($printType) && $printType === 'cat') {
                    if ($biayaCat > 0 && !empty($item['vendor_cat'])) {
                        $vendors[] = trim($item['vendor_cat']);
                    }
                } elseif (isset($printType) && $printType === 'perbaikan') {
                    if ($biayaPerbaikanOnly > 0 && !empty($item['bengkel'])) {
                        $vendors[] = trim($item['bengkel']);
                    }
                }
            }
            if (!empty($vendors)) {
                $displayVendor = implode(', ', array_unique($vendors));
            }
        }
    @endphp

    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>PRANOTA PERBAIKAN KONTAINER @if(isset($printType) && $printType === 'cat') <br><span style="font-size: 11px; color: #555;">(KHUSUS TAGIHAN CAT)</span> @elseif(isset($printType) && $printType === 'perbaikan') <br><span style="font-size: 11px; color: #555;">(KHUSUS PERBAIKAN KONTAINER)</span> @endif</h1>
        </div>

        <!-- Info Section -->
        <table class="info-table">
            <tr>
                <td class="label">Nomor Pranota</td>
                <td class="separator">:</td>
                <td><strong>{{ $pranota->nomor_pranota }}</strong></td>
                <td class="label">Penerima</td>
                <td class="separator">:</td>
                <td>{{ $pranota->penerima ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Pranota</td>
                <td class="separator">:</td>
                <td>{{ $pranota->tanggal_pranota ? $pranota->tanggal_pranota->format('d F Y') : '-' }}</td>
                <td class="label">Vendor/Bengkel</td>
                <td class="separator">:</td>
                <td>{{ $displayVendor ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Bank / Rekening</td>
                <td class="separator">:</td>
                <td>{{ $pranota->bank ? $pranota->bank . ' - ' : '' }}{{ $pranota->rekening ?? '-' }}</td>
                <td class="label"></td>
                <td class="separator"></td>
                <td></td>
            </tr>
        </table>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%;">NO</th>
                    <th style="width: 11%;">NO. PERBAIKAN</th>
                    <th style="width: 11%;">TGL. PERBAIKAN</th>
                    <th style="width: 12%;">NO. KONTAINER</th>
                    <th style="width: 12%;">UKURAN & TIPE</th>
                    <th style="width: 12%;">BENGKEL</th>
                    <th style="width: 14%;">{{ (isset($printType) && $printType === 'cat') ? 'KETERANGAN CAT' : 'KETERANGAN KERUSAKAN' }}</th>
                    @if(!isset($printType) || $printType !== 'cat')
                    <th style="width: 11%;">ESTIMASI</th>
                    <th style="width: 12%;">REALISASI</th>
                    @else
                    <th style="width: 23%;">GRAND TOTAL</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $i = 1; $grandTotal = 0; $nomorBarisKontainer = []; @endphp
                @if(is_array($pranota->items))
                    @foreach($pranota->items as $item)
                    @php
                        $biayaRiil = floatval($item['biaya_riil'] ?? 0);
                        $estimasi = floatval($item['estimasi_biaya'] ?? 0);
                        $biayaCat = floatval($item['biaya_cat'] ?? 0);
                        
                        $biayaPerbaikanOnly = ($biayaRiil > 0) ? $biayaRiil : $estimasi;
                        
                        if (isset($printType) && $printType === 'cat') {
                            if ($biayaCat <= 0) continue;
                            $biayaTerpakai = $biayaCat;
                        } elseif (isset($printType) && $printType === 'perbaikan') {
                            if ($biayaPerbaikanOnly <= 0) continue;
                            $biayaTerpakai = $biayaPerbaikanOnly;
                        } else {
                            $biayaTerpakai = $biayaPerbaikanOnly + $biayaCat;
                        }
                        
                        $grandTotal += $biayaTerpakai;
                        if (!empty($item['no_kontainer'])) {
                            $nomorBarisKontainer[$item['no_kontainer']][] = $i;
                        }
                        
                        $perbaikan = $perbaikanById->get($item['id'] ?? null);
                        $tanggalPerbaikan = $perbaikan && $perbaikan->tanggal_masuk ? $perbaikan->tanggal_masuk->format('d/m/Y') : '-';
                    @endphp
                    <tr>
                        <td class="text-center">{{ $i++ }}</td>
                        <td class="text-center font-bold">{{ $item['no_perbaikan'] ?? '-' }}</td>
                        <td class="text-center">{{ $tanggalPerbaikan }}</td>
                        <td class="text-center">{{ $item['no_kontainer'] ?? '-' }}</td>
                        <td class="text-center">
                            {{ $item['ukuran'] ?? '' }}FT {{ $item['tipe'] ?? '' }}
                        </td>
                        <td>{{ (isset($printType) && $printType === 'cat') ? ($item['vendor_cat'] ?? '-') : ($item['bengkel'] ?? '-') }}</td>
                        <td style="white-space: normal;">
                            @if(isset($printType) && $printType === 'cat')
                                Pengecatan {{ (isset($item['jenis_cat']) && $item['jenis_cat'] === 'cat_full') ? 'Full' : 'Sebagian' }}
                            @else
                                {{ $item['keterangan_kerusakan'] ?? ($perbaikan->keterangan_kerusakan ?? '-') }}
                                @if(!empty($item['is_cat']) && $biayaCat > 0)
                                    <br><small style="color: blue;">(Pengecatan: {{ $item['jenis_cat'] === 'cat_full' ? 'Full' : 'Sebagian' }} oleh {{ $item['vendor_cat'] ?? '-' }} - Rp {{ number_format($biayaCat, 0, ',', '.') }})</small>
                                @endif
                            @endif
                        </td>
                        @if(!isset($printType) || $printType !== 'cat')
                        <td class="text-right">{{ number_format($estimasi, 0, ',', '.') }}</td>
                        @endif
                        <td class="text-right font-bold">{{ number_format($biayaTerpakai, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                    <tr style="background-color: #f9f9f9; font-weight: bold;">
                        <td colspan="{{ (isset($printType) && $printType === 'cat') ? 7 : 8 }}" class="text-right px-4">SUBTOTAL</td>
                        <td class="text-right">{{ number_format($grandTotal, 0, ',', '.') }}</td>
                    </tr>
                    @if(empty($printType) && $pranota->adjustment != 0)
                    <tr style="font-weight: bold;">
                        <td colspan="{{ (isset($printType) && $printType === 'cat') ? 7 : 8 }}" class="text-right px-4">ADJUSTMENT</td>
                        <td class="text-right">{{ number_format($pranota->adjustment, 0, ',', '.') }}</td>
                    </tr>
                    <tr style="background-color: #eee; font-weight: bold; font-size: 9px;">
                        <td colspan="{{ (isset($printType) && $printType === 'cat') ? 7 : 8 }}" class="text-right px-4">TOTAL AKHIR</td>
                        <td class="text-right">{{ number_format($grandTotal + $pranota->adjustment, 0, ',', '.') }}</td>
                    </tr>
                    @endif
                @else
                    <tr><td colspan="{{ (isset($printType) && $printType === 'cat') ? 8 : 9 }}" class="text-center" style="color: #999;">Tidak ada data item</td></tr>
                @endif
            </tbody>
        </table>

        @if($pranota->keterangan)
        <div class="keterangan-section">
            <strong>Catatan Tambahan:</strong> {{ $pranota->keterangan }}
        </div>
        @endif

        @php
            $kontainerDenganHistory = collect(array_keys($nomorBarisKontainer))
                ->filter(fn ($nomor) => $riwayatPerKontainer->get($nomor, collect())->isNotEmpty());
        @endphp
        @if($kontainerDenganHistory->isNotEmpty())
        <section class="history-section">
            <h2>HISTORY PERBAIKAN KONTAINER</h2>
            <p>Riwayat perbaikan termasuk item pranota ini. Biaya history hanya sebagai informasi dan tidak ditambahkan lagi ke total tagihan.</p>
            @foreach($kontainerDenganHistory as $nomorKontainer)
                <h3>No. {{ implode(', ', $nomorBarisKontainer[$nomorKontainer]) }} — Kontainer: {{ $nomorKontainer }}</h3>
                <table class="items-table history-table" style="margin-top: 6px;">
                    <thead>
                        <tr>
                            <th style="width: 10%;">Tanggal</th>
                            <th style="width: 12%;">No. Perbaikan</th>
                            <th style="width: 12%;">Pranota</th>
                            <th style="width: 14%;">Ex Customer</th>
                            <th style="width: 13%;">Nama Muatan</th>
                            <th style="width: 15%;">Keterangan</th>
                            <th style="width: 8%;">Estimasi</th>
                            <th style="width: 8%;">Biaya Riil</th>
                            <th style="width: 8%;">Biaya Cat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatPerKontainer->get($nomorKontainer) as $riwayat)
                            <tr>
                                <td class="text-center">{{ $riwayat->tanggal_perbaikan?->format('d/m/Y') ?? '-' }}</td>
                                <td>{{ $riwayat->no_perbaikan ?? '-' }}</td>
                                <td>{{ $riwayat->nomor_pranota }}@if($riwayat->pranota_sekarang ?? false)<br><strong>(Pranota ini)</strong>@endif</td>
                                <td>{{ $riwayat->ex_customer ?? '-' }}</td>
                                <td>
                                    {{ $riwayat->nama_muatan ?? '-' }}
                                    @if($riwayat->tanggal_muatan ?? null)
                                        <br><small>{{ $riwayat->tanggal_muatan->format('d/m/Y') }} / {{ $riwayat->voyage_muatan ?: '-' }}</small>
                                    @endif
                                </td>
                                <td>{{ $riwayat->keterangan_kerusakan ?? '-' }}</td>
                                <td class="text-right">{{ number_format($riwayat->estimasi_biaya ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($riwayat->biaya_riil ?? 0, 0, ',', '.') }}</td>
                                <td class="text-right">{{ number_format($riwayat->biaya_cat ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach
        </section>
        @endif

        <div class="footer-signatures">
            <table class="signature-table">
                <tr>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Dibuat Oleh</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Diperiksa Oleh</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label">Disetujui Oleh</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
