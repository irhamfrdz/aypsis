<!DOCTYPE html>
<html lang="id">
@php
    $papers = [
        'A4' => ['size' => 'A4', 'width' => '190mm', 'font' => '11px'],
        'Folio' => ['size' => '215.9mm 330.2mm', 'width' => '195.9mm', 'font' => '11px'],
        'Half-Folio' => ['size' => '215.9mm 165.1mm', 'width' => '195.9mm', 'font' => '10px'],
    ];
    $requestedPaper = request('paper_size', 'A4');
    $paperSize = is_string($requestedPaper) && isset($papers[$requestedPaper]) ? $requestedPaper : 'A4';
    $paper = $papers[$paperSize];
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permohonan Transfer - {{ $pranota->nomor_pranota }}</title>
    <style>
        @page { size: {{ $paper['size'] }}; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; color: #111; font-family: Arial, sans-serif; font-size: {{ $paper['font'] }}; line-height: 1.4; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; max-width: {{ $paper['width'] }}; margin: 16px auto; padding: 0 8px; font-size: 12px; }
        .toolbar a, .toolbar button { display: inline-flex; min-height: 40px; align-items: center; margin: 2px 0; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 5px; background: white; color: #111; text-decoration: none; cursor: pointer; font: inherit; }
        .toolbar a.active, .toolbar button { background: #6d28d9; border-color: #6d28d9; color: white; }
        .sheet { width: {{ $paper['width'] }}; max-width: calc(100% - 24px); margin: 0 auto 24px; padding: 8mm; background: white; }
        .company { margin-bottom: 8px; font-size: 11px; font-weight: bold; text-align: center; }
        h1 { margin: 0 0 14px; padding-bottom: 7px; border-bottom: 2px solid #222; text-align: center; font-size: 17px; letter-spacing: .4px; }
        .meta { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta td { padding: 3px 4px 3px 0; vertical-align: top; overflow-wrap: anywhere; }
        .meta .label { width: 105px; font-weight: bold; }
        .meta .separator { width: 10px; }
        .items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th, .items td { border: 1px solid #333; padding: 7px 6px; vertical-align: top; overflow-wrap: anywhere; }
        .items th { background: #f2f2f2; }
        .items tr { break-inside: avoid; page-break-inside: avoid; }
        .items thead { display: table-header-group; }
        .right { text-align: right; font-variant-numeric: tabular-nums; }
        .center { text-align: center; }
        .note { margin-top: 12px; padding: 8px; border: 1px solid #333; }
        .signatures { width: 100%; margin-top: 22px; border-collapse: collapse; break-inside: avoid; page-break-inside: avoid; }
        .signatures td { width: 33.33%; padding: 0 8px; text-align: center; vertical-align: top; }
        .signature-space { height: 52px; }
        .signature-name { display: block; border-top: 1px solid #333; padding-top: 4px; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .sheet { width: 100%; max-width: none; margin: 0; padding: 0; }
            .items th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <a href="{{ route('ob-palka-pipa.pranota.show', $pranota) }}">Detail Pranota</a>
            <span>Ukuran kertas:</span>
            @foreach(array_keys($papers) as $size)<a href="{{ route('ob-palka-pipa.pranota.print', [$pranota, 'paper_size' => $size]) }}" class="{{ $paperSize === $size ? 'active' : '' }}">{{ $size }}</a>@endforeach
        </div>
        <button type="button" onclick="window.print()">Cetak Permohonan Transfer</button>
    </div>
    <main class="sheet">
        <div class="company">PT. ALEXINDO YAKINPRIMA SHIPPING</div>
        <h1>PERMOHONAN TRANSFER</h1>
        <table class="meta">
            <tr><td class="label">Nomor Pranota</td><td class="separator">:</td><td><strong>{{ $pranota->nomor_pranota }}</strong></td></tr>
            <tr><td class="label">Tanggal Pranota</td><td class="separator">:</td><td>{{ $pranota->tanggal->format('d/m/Y') }}</td></tr>
            <tr><td class="label">Keperluan</td><td class="separator">:</td><td>Pembayaran OB Palka/Pipa kepada supir</td></tr>
        </table>
        <table class="items">
            <thead><tr><th style="width: 6%">No.</th><th>Nama Supir / Penerima</th><th style="width: 14%">Jumlah Rit</th><th style="width: 22%">Uang per Rit (Rp)</th><th style="width: 24%">Jumlah Uang (Rp)</th></tr></thead>
            <tbody>
                @forelse($driverSummaries as $driver)
                    <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $driver['nama_supir'] }}</td><td class="right">{{ number_format((float) $driver['rit'], 0, ',', '.') }}</td><td class="right">{{ number_format((float) $driver['rit'] > 0 ? (float) $driver['total'] / (float) $driver['rit'] : 0, 0, ',', '.') }}</td><td class="right">{{ number_format((float) $driver['total'], 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="5" class="center">Tidak ada transaksi pada pranota ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><th colspan="2" class="right">TOTAL</th><th class="right">{{ number_format((float) $totalRit, 0, ',', '.') }}</th><th></th><th class="right">Rp {{ number_format((float) $totalUang, 0, ',', '.') }}</th></tr></tfoot>
        </table>
        <div class="note"><strong>Keterangan:</strong> Rekap {{ $pranota->transactions->count() }} transaksi OB Palka/Pipa untuk {{ $driverSummaries->count() }} supir. Jumlah rit merupakan penjumlahan kolom Jumlah pada transaksi.</div>
        <table class="signatures"><tr>
            <td>Dibuat Oleh,<div class="signature-space"></div><span class="signature-name">Operasional</span></td>
            <td>Diperiksa Oleh,<div class="signature-space"></div><span class="signature-name">Finance / Accounting</span></td>
            <td>Disetujui Oleh,<div class="signature-space"></div><span class="signature-name">Direksi / Management</span></td>
        </tr></table>
    </main>
</body>
</html>
