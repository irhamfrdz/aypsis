<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pranota BPJS {{ $pranota->nomor_pranota }}</title>
    @include('pranota-bpjs.partials.print-styles')
</head>
<body>
    <div class="toolbar"><span>Pratinjau pranota BPJS · A4 potret</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <main class="sheet">
        <header class="header">
            <div><div class="brand">AYPSIS</div><div class="company">PT. Alexindo YakinPrima Shipping</div><div class="subtitle">Administrasi Pembayaran BPJS</div></div>
            <div class="document"><div class="eyebrow">Pranota</div><h1>Pranota BPJS</h1><div class="reference">{{ $pranota->nomor_pranota }}</div></div>
        </header>
        <div class="meta">
            <div><strong>Tanggal Pranota</strong>{{ $pranota->tanggal_pranota?->format('d/m/Y') ?? '-' }}</div>
            <div><strong>Periode</strong>{{ sprintf('%02d', $pranota->periode_bulan) }}/{{ $pranota->periode_tahun }}</div>
            <div><strong>Status</strong>{{ ucfirst($pranota->status) }}</div>
            <div><strong>Dibuat Oleh</strong>{{ $pranota->createdBy?->name ?? '-' }}</div>
            <div><strong>Jumlah Karyawan</strong>{{ number_format($pranota->total_karyawan, 0, ',', '.') }} Karyawan</div>
        </div>
        <div class="note"><strong>Keterangan</strong>{{ $pranota->keterangan ?: '-' }}</div>
        <h2>Ringkasan Pranota</h2>
        <table>
            <thead><tr><th>Komponen</th><th class="right">Nominal</th></tr></thead>
            <tbody>
                <tr><td>JKN</td><td class="right">Rp {{ number_format($pranota->total_bpjs_kesehatan, 2, ',', '.') }}</td></tr>
                <tr><td>BP Jamsostek</td><td class="right">Rp {{ number_format($pranota->total_bpjs_ketenagakerjaan, 2, ',', '.') }}</td></tr>
            </tbody>
            <tfoot><tr class="total"><td>Grand Total</td><td class="right">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td></tr></tfoot>
        </table>
        <h2>Rincian Iuran BPJS Karyawan</h2>
        <table>
            <thead><tr><th style="width:6%">No.</th><th>Nama Karyawan</th><th class="right">JKN</th><th class="right">BP Jamsostek</th><th class="right">Total</th></tr></thead>
            <tbody>
                @forelse($pranota->details as $detail)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $detail->karyawan_pranota?->nama_lengkap ?? '-' }}</td>
                        <td class="right">Rp {{ number_format((float) $detail->bpjs_kesehatan + (float) $detail->bpjs_ketenagakerjaan, 2, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float) $detail->total - (float) $detail->bpjs_kesehatan - (float) $detail->bpjs_ketenagakerjaan, 2, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format($detail->total, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Tidak ada rincian karyawan.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr class="total"><td colspan="4">Grand Total</td><td class="right">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td></tr></tfoot>
        </table>
        <div class="signatures">
            <div class="signature">Dibuat oleh<div class="name">{{ $pranota->createdBy?->name ?? ' ' }}</div></div>
            <div class="signature">Diperiksa oleh<div class="name">&nbsp;</div></div>
            <div class="signature">Disetujui oleh<div class="name">&nbsp;</div></div>
        </div>
        <footer class="footer"><span>AYPSIS · Pranota BPJS</span><span>{{ $pranota->nomor_pranota }}</span></footer>
    </main>
</body>
</html>
