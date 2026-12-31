<!DOCTYPE html>
<html lang="id">
@php
    $paperMap = [
        'A4' => ['size' => '210mm 297mm', 'width' => '210mm'],
        'Custom-215' => ['size' => '215mm 297mm', 'width' => '215mm'],
        'Folio' => ['size' => '215.9mm 330.2mm', 'width' => '215.9mm'],
        'Half-A4' => ['size' => '210mm 148.5mm', 'width' => '210mm'],
        'Half-Custom-215' => ['size' => '215mm 148.5mm', 'width' => '215mm'],
        'Half-Folio' => ['size' => '215.9mm 165.1mm', 'width' => '215.9mm'],
    ];
    $requestedPaper = request('paper_size', 'A4');
    $paperSize = is_string($requestedPaper) && isset($paperMap[$requestedPaper]) ? $requestedPaper : 'A4';
    $currentPaper = $paperMap[$paperSize];
    $namaKapal = $premis->pluck('nama_kapal')->filter()->unique()->implode(', ');
@endphp
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Permohonan Premi {{ $rekap->tanggal->format('d-m-Y') }}</title>
    <style>
        @page { size: {{ $currentPaper['size'] }}; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #0f172a; font: 12px Arial, sans-serif; }
        .toolbar { display: flex; gap: 12px; align-items: center; justify-content: space-between; margin: 20px auto; max-width: 1200px; padding: 0 16px; }
        .toolbar button { padding: 10px 20px; background: #2563eb; border: 0; border-radius: 6px; color: white; font-weight: bold; cursor: pointer; }
        .document { margin: 0 auto 24px; padding: 28px; width: {{ $currentPaper['width'] }}; max-width: 100%; background: #fff; }
        header { padding-bottom: 16px; border-bottom: 2px solid #0f172a; }
        .company { font-size: 13px; font-weight: bold; letter-spacing: .4px; }
        h1 { margin: 10px 0 6px; font-size: 20px; }
        .meta { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 12px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; table-layout: fixed; font-size: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 6px; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #f1f5f9; text-align: left; }
        .money { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .muted { display: block; margin-top: 4px; font-size: 9px; color: #64748b; }
        .total { font-weight: bold; background: #f8fafc; }
        .note { margin-top: 12px; font-size: 10px; color: #64748b; line-height: 1.5; }
        .notes { white-space: pre-line; }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .document { width: auto; max-width: none; margin: 0; padding: 0; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">@include('components.paper-selector', ['selectedSize' => $paperSize])<button type="button" onclick="window.print()">Print / Simpan PDF</button></div>
    <main class="document">
        <header>
            <div class="company">PT. ALEXINDO YAKINPRIMA</div>
            <h1>DAFTAR PERMOHONAN PREMI</h1>
            <div class="company">{{ $namaKapal ?: '-' }}</div>
            <div class="meta"><span>Nomor: Rekap #{{ $rekap->id }}</span><span>Tanggal: {{ $rekap->tanggal->translatedFormat('d F Y') }}</span><span>Jumlah detail: {{ $premis->count() }}</span></div>
        </header>
        <table>
            <caption style="text-align:left; margin-bottom:8px">Rincian premi dan potongan BPJS TK (rupiah)</caption>
            <colgroup><col style="width:5%"><col style="width:29%"><col style="width:18%"><col style="width:16%"><col style="width:16%"><col style="width:16%"></colgroup>
            <thead><tr><th>NO</th><th>NAMA &amp; NIK</th><th>JABATAN</th><th class="money">JUMLAH</th><th class="money">BPJS</th><th class="money">TOTAL</th></tr></thead>
            <tbody>
                @forelse($premis as $premi)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $premi->nama_abk }}</strong><span class="muted">NIK {{ $premi->nik }}</span></td>
                        <td>{{ $premi->bagian ?: '-' }}</td>
                        <td class="money">{{ number_format($premi->jumlah, 2, ',', '.') }}</td>
                        <td class="money">{{ number_format($premi->potongan_bpjs_tk, 2, ',', '.') }}<span class="muted">{{ $premi->bpjs_tk_snapshot['label'] ?? $premi->bpjs_tk_snapshot['nomor_pranota'] ?? '' }}</span></td>
                        <td class="money"><strong>{{ number_format($premi->jumlah_bersih, 2, ',', '.') }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada detail premi.</td></tr>
                @endforelse
                <tr class="total"><td colspan="3">TOTAL</td><td class="money">{{ number_format($premis->sum('jumlah'), 2, ',', '.') }}</td><td class="money">{{ number_format($premis->sum('potongan_bpjs_tk'), 2, ',', '.') }}</td><td class="money">{{ number_format($premis->sum('jumlah_bersih'), 2, ',', '.') }}</td></tr>
            </tbody>
        </table>
        <p class="note">Potongan BPJS TK mengikuti status dan nominal yang tersimpan pada setiap detail premi. Data master yang berubah tidak mengubah nominal pada rekap ini.</p>
    </main>
</body>
</html>
