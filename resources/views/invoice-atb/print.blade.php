<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->nomor_invoice }} - Invoice ATB</title>
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; margin: 32px auto; max-width: 850px; font-size: 13px; }
        h1 { margin-bottom: 4px; }
        .muted { color: #6b7280; }
        .meta { display: flex; justify-content: space-between; margin: 24px 0; gap: 24px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 8px; border-bottom: 1px solid #d1d5db; text-align: left; }
        th { background: #f3f4f6; }
        .right { text-align: right; }
        .notes { margin-top: 30px; white-space: pre-wrap; }
        .actions { margin-bottom: 24px; }
        @media print { .actions { display: none; } body { margin: 0; max-width: none; } }
    </style>
</head>
<body>
    <div class="actions"><button onclick="window.print()">Cetak</button></div>
    <h1>Invoice ATB</h1>
    <div class="muted">Dokumen Alat Berat</div>
    <div class="meta">
        <div>
            <strong>Nomor:</strong> {{ $invoice->nomor_invoice }}<br>
            <strong>Tanggal:</strong> {{ $invoice->tanggal_transaksi?->format('d/m/Y') }}<br>
            <strong>Status:</strong> {{ ucfirst($invoice->status) }}<br>
            @if($invoice->jenis_biaya)
                <strong>Jenis biaya:</strong> {{ \App\Models\InvoiceAtb::JENIS_BIAYA[$invoice->jenis_biaya] ?? $invoice->jenis_biaya }}<br>
            @endif
        </div>
        <div>
            <strong>Penerima:</strong> {{ $invoice->penerima ?: '-' }}<br>
            @if(in_array($invoice->jenis_biaya, ['buruh', 'trucking', 'tally', 'forklift', 'delivery_terminal', 'stripping']))
                <strong>Kapal:</strong> {{ $invoice->nama_kapal ?: '-' }}<br>
                <strong>Voyage:</strong> {{ $invoice->no_voyage ?: '-' }}<br>
            @endif
            <strong>Referensi:</strong> {{ $invoice->referensi ?: '-' }}<br>
        </div>
    </div>
    <table>
        <thead><tr><th>No.</th><th>{{ in_array($invoice->jenis_biaya, ['trucking', 'tally', 'forklift']) ? 'Nomor BL / Kontainer' : 'Uraian' }}</th>@if($invoice->jenis_biaya === 'trucking')<th>Tanggal Kirim</th>@endif<th class="right">Jumlah</th><th>Satuan</th><th class="right">{{ $invoice->jenis_biaya === 'trucking' ? 'Harga per Trip' : ($invoice->jenis_biaya === 'forklift' ? 'Biaya' : 'Harga Satuan') }}</th><th class="right">Subtotal</th></tr></thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $item->uraian }}@if($invoice->jenis_biaya === 'forklift' && $item->keterangan)<div class="muted" style="white-space: pre-wrap; margin-top: 4px;">{{ $item->keterangan }}</div>@endif
                        @if($item->catatan_perbaikan)<div class="muted" style="white-space: pre-wrap; margin-top: 4px;">{{ $item->catatan_perbaikan }}</div>@endif</td>
                    @if($invoice->jenis_biaya === 'trucking')<td>{{ $item->tanggal_kirim?->format('d/m/Y') ?? '-' }}</td>@endif
                    <td class="right">{{ number_format((float) $item->jumlah, 2, ',', '.') }}</td><td>{{ $invoice->jenis_biaya === 'trucking' ? 'Trip' : ($item->satuan ?: '-') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->harga_satuan, 2, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr><th colspan="{{ $invoice->jenis_biaya === 'trucking' ? 6 : 5 }}" class="right">Total</th><th class="right">Rp {{ number_format((float) $invoice->total, 2, ',', '.') }}</th></tr></tfoot>
    </table>
    @if($invoice->catatan)
        <div class="notes"><strong>Catatan:</strong><br>{{ $invoice->catatan }}</div>
    @endif
</body>
</html>
