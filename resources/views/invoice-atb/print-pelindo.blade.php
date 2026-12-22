<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $invoice->nomor_invoice }} - Tagihan Pelindo</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; color: #172033; font-size: 12px; margin: 28px auto; max-width: 920px; padding: 0 16px; }
        header { border-bottom: 2px solid #172033; padding-bottom: 16px; }
        h1 { font-size: 24px; margin: 12px 0 6px; }
        h2 { font-size: 14px; margin: 24px 0 8px; }
        .muted { color: #526071; }
        .meta { display: flex; justify-content: space-between; gap: 24px; margin: 20px 0; }
        .meta div { flex: 1; line-height: 1.8; overflow-wrap: anywhere; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #cbd5e1; text-align: left; vertical-align: top; }
        th { background: #eef2f6; font-size: 11px; }
        .right { text-align: right; white-space: nowrap; }
        .group { background: #f8fafc; font-weight: bold; }
        .summary { width: 58%; margin: 20px 0 0 auto; }
        .grand-total { font-weight: bold; font-size: 14px; border-top: 2px solid #172033; }
        .notes { margin-top: 24px; white-space: pre-wrap; overflow-wrap: anywhere; }
        .signatures { display: flex; justify-content: space-around; text-align: center; margin-top: 36px; break-inside: avoid; }
        .signatures div { min-width: 160px; }
        .signature-line { margin-top: 64px; border-top: 1px solid #526071; padding-top: 6px; }
        .actions { display: flex; gap: 12px; align-items: center; margin-bottom: 24px; }
        .actions button, .actions a { border: 1px solid #cbd5e1; border-radius: 4px; background: white; color: #172033; padding: 9px 14px; font: inherit; text-decoration: none; cursor: pointer; }
        .actions button { background: #172033; color: white; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        @media print { .actions { display: none; } body { margin: 0; padding: 0; max-width: none; font-size: 11px; } .summary { break-inside: avoid; } }
    </style>
</head>
<body>
@php
    $saved = $invoice->pelindo_data ?? [];
    $calculated = $saved['calculated'] ?? [];
    $details = collect($saved['details'] ?? []);
    $groups = $details->groupBy(fn ($detail) => json_encode([$detail['nama_kapal'] ?? '-', $detail['no_voyage'] ?? '-', $detail['lokasi'] ?? '-']));
    $money = fn ($value) => number_format((float) $value, 2, ',', '.');
    $quantity = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    $subtotal = 0;
@endphp
    <div class="actions">
        <button type="button" onclick="window.print()">Cetak Tagihan Pelindo</button>
        <a href="{{ route('invoice-atb.index') }}">Kembali ke Invoice ATB</a>
    </div>
    <header>
        <strong>PT. Alexindo YakinPrima Shipping</strong>
        <h1>TAGIHAN PELINDO</h1>
        <div class="muted">Invoice ATB · {{ $invoice->nomor_invoice }}</div>
    </header>
    <div class="meta">
        <div>
            <strong>Nomor invoice:</strong> {{ $invoice->nomor_invoice }}<br>
            <strong>Tanggal:</strong> {{ $invoice->tanggal_transaksi?->format('d/m/Y') }}<br>
            <strong>Status:</strong> {{ ucfirst($invoice->status ?? '') }}
        </div>
        <div>
            <strong>Penerima:</strong> {{ $invoice->penerima ?: '-' }}<br>
            <strong>Referensi:</strong> {{ $invoice->referensi ?: '-' }}<br>
            <strong>Mata uang:</strong> Rupiah (IDR)
        </div>
    </div>
    @if($details->isNotEmpty())
        <table>
            <thead><tr><th>No.</th><th>Aktivitas / Kontainer</th><th>S/T/S</th><th class="right">Jumlah</th><th class="right">Tarif (Rp)</th><th class="right">Total (Rp)</th></tr></thead>
            <tbody>
            @foreach($groups as $lines)
                <tr class="group"><td colspan="6">{{ $lines->first()['nama_kapal'] ?? '-' }} · Voyage {{ $lines->first()['no_voyage'] ?? '-' }} · {{ $lines->first()['lokasi'] ?? '-' }}</td></tr>
                @foreach($lines as $line)
                    @php
                        $rc = $line['rc'] ?? [];
                        $penumpukan = $line['penumpukan'] ?? [];
                        $count = (float) ($line['jumlah'] ?? 1);
                        $lineTotal = $rc ? (float) ($line['biaya'] ?? 0) : $count * (float) ($line['biaya'] ?? 0);
                        $rate = $rc ? ($rc['tarif'] ?? ($count > 0 ? $lineTotal / $count : 0)) : ($line['biaya'] ?? 0);
                        $activity = $rc['sumber_tarif'] ?? $penumpukan['masa'] ?? $line['jenis_tagihan'] ?? '-';
                        $number = $rc['nomor_kontainer'] ?? $penumpukan['nomor_kontainer'] ?? null;
                        $isDays = $penumpukan || ($rc && in_array(strtolower(trim($activity)), ['masa 2', 'masa 3'], true));
                        $subtotal += round($lineTotal, 2);
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $activity }}@if($rc)<span class="muted"> (RC)</span>@elseif($penumpukan)<span class="muted"> (Penumpukan)</span>@endif
                            @if($number)<br><strong>{{ $number }}</strong>@endif
                            @if($penumpukan)<br><span class="muted">{{ $penumpukan['tanggal_masuk'] ?? '-' }} s/d {{ $penumpukan['tanggal_selesai'] ?? $penumpukan['tanggal_naik_kapal'] ?? '-' }}</span>@endif
                        </td>
                        <td>{{ $line['ukuran'] ?? '-' }} / {{ ucfirst($line['status_kontainer'] ?? '-') }}</td>
                        <td class="right">{{ $quantity($count) }}{{ $isDays ? ' hari' : ($rc ? ' box' : '') }}</td>
                        <td class="right">{{ $money($rate) }}</td>
                        <td class="right">{{ $money($lineTotal) }}</td>
                    </tr>
                @endforeach
            @endforeach
            </tbody>
        </table>
        <table class="summary">
            <tbody>
                <tr><td>Subtotal tagihan</td><td class="right">Rp {{ $money($subtotal) }}</td></tr>
                <tr><td>Admin nota</td><td class="right">Rp {{ $money($calculated['pelindo_biaya_admin_nota'] ?? 0) }}</td></tr>
                <tr><td>Kebersihan</td><td class="right">Rp {{ $money($calculated['pelindo_biaya_kebersihan'] ?? 0) }}</td></tr>
                <tr><td>Palka ({{ $quantity($calculated['pelindo_jumlah_palka'] ?? 0) }})</td><td class="right">Rp {{ $money($calculated['pelindo_biaya_palka'] ?? 0) }}</td></tr>
                <tr><td>PPN</td><td class="right">Rp {{ $money($calculated['ppn'] ?? 0) }}</td></tr>
                <tr><td>Materai</td><td class="right">Rp {{ $money($calculated['pelindo_biaya_materai'] ?? 0) }}</td></tr>
                <tr><td>Adjustment</td><td class="right">Rp {{ $money($calculated['adjustment'] ?? 0) }}</td></tr>
                <tr class="grand-total"><td>Grand Total</td><td class="right">Rp {{ $money($invoice->total) }}</td></tr>
            </tbody>
        </table>
    @else
        <table>
            <thead><tr><th>Uraian</th><th class="right">Jumlah</th><th class="right">Harga Satuan (Rp)</th><th class="right">Subtotal (Rp)</th></tr></thead>
            <tbody>@foreach($invoice->items as $item)<tr><td>{{ $item->uraian }}</td><td class="right">{{ $quantity($item->jumlah) }}</td><td class="right">{{ $money($item->harga_satuan) }}</td><td class="right">{{ $money($item->subtotal) }}</td></tr>@endforeach</tbody>
            <tfoot><tr class="grand-total"><td colspan="3">Grand Total</td><td class="right">Rp {{ $money($invoice->total) }}</td></tr></tfoot>
        </table>
    @endif
    @if($invoice->catatan)<div class="notes"><strong>Catatan:</strong><br>{{ $invoice->catatan }}</div>@endif
    <div class="signatures"><div>Dibuat oleh<div class="signature-line">Nama / Tanda tangan</div></div><div>Disetujui oleh<div class="signature-line">Nama / Tanda tangan</div></div></div>
</body>
</html>
