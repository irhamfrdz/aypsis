<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permohonan Transfer BPJS {{ $pranota->nomor_pranota }}</title>
    @include('pranota-bpjs.partials.print-styles')
</head>
<body>
    <div class="toolbar"><span>Pratinjau permohonan transfer · A4 potret</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <main class="sheet">
        <header class="header">
            <div><div class="brand">AYPSIS</div><div class="company">PT. Alexindo YakinPrima Shipping</div><div class="subtitle">Administrasi Pembayaran BPJS</div></div>
            <div class="document"><div class="eyebrow">Permohonan Transfer</div><h1>Permohonan Transfer BPJS</h1><div class="reference">{{ $pranota->nomor_pranota }}</div></div>
        </header>
        <div class="meta">
            <div><strong>Tanggal Pranota</strong>{{ $pranota->tanggal_pranota?->format('d/m/Y') ?? '-' }}</div>
            <div class="accounts"><strong>Akun Bank</strong><div>-</div></div>
            <div><strong>Bank yang Digunakan</strong>-</div>
            <div><strong>Nomor Accurate</strong>-</div>
            <div><strong>Dibuat Oleh</strong>{{ $pranota->createdBy?->name ?? '-' }}</div>
        </div>
        <div class="note"><strong>Keterangan</strong>{{ $pranota->keterangan ?: '-' }}</div>
        <h2>Pranota yang Diajukan</h2>
        <table>
            <thead><tr><th>Nomor Pranota</th><th>Periode</th><th class="right">Nominal</th></tr></thead>
            <tbody>
                <tr>
                    <td>{{ $pranota->nomor_pranota }}</td>
                    <td>{{ sprintf('%02d', $pranota->periode_bulan) }}/{{ $pranota->periode_tahun }}</td>
                    <td class="right">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="total"><td colspan="2">Total Permohonan Transfer</td><td class="right">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td></tr>
                <tr class="total"><td colspan="2">Grand Total Karyawan yang Diajukan</td><td class="right">{{ number_format($pranota->total_karyawan, 0, ',', '.') }} Karyawan</td></tr>
            </tfoot>
        </table>
        <div class="signatures">
            <div class="signature">Dibuat oleh<div class="name">{{ $pranota->createdBy?->name ?? ' ' }}</div></div>
            <div class="signature">Diperiksa oleh<div class="name">&nbsp;</div></div>
            <div class="signature">Disetujui oleh<div class="name">&nbsp;</div></div>
        </div>
        <footer class="footer"><span>AYPSIS · Permohonan Transfer BPJS</span><span>{{ $pranota->nomor_pranota }}</span></footer>
    </main>
</body>
</html>
