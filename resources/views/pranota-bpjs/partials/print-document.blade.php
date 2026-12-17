@php
    $printPranotas = $pranotas ?? collect([$pranota]);
    $printReference = $printPranotas->pluck('nomor_pranota')->implode(', ');
    $printTotal = $printPranotas->sum(fn ($item) => (int) round($item->grand_total * 100)) / 100;
    $printCreators = $printPranotas->map(fn ($item) => $item->createdBy?->name)->filter()->unique()->implode(', ') ?: '-';
    $printNotes = $printPranotas->filter(fn ($item) => filled($item->keterangan))->map(fn ($item) => ($printPranotas->count() > 1 ? $item->nomor_pranota.': ' : '').$item->keterangan)->implode('; ') ?: '-';
@endphp
    <main class="sheet">
        <header class="header">
            <div><div class="brand">AYPSIS</div><div class="company">PT. Alexindo YakinPrima Shipping</div><div class="subtitle">Administrasi Pembayaran BPJS</div></div>
            <div class="document"><div class="eyebrow">Permohonan Transfer</div><h1>Permohonan Transfer BPJS</h1><div class="reference">{{ $printReference }}</div></div>
        </header>
        <div class="meta">
            <div><strong>Tanggal Pranota</strong>{{ $printPranotas->map(fn ($item) => $item->tanggal_pranota?->format('d/m/Y'))->filter()->unique()->implode(', ') ?: '-' }}</div>
            <div><strong>Bank yang Digunakan</strong>-</div>
            <div><strong>Nomor Accurate</strong>-</div>
            <div><strong>Dibuat Oleh</strong>{{ $printCreators }}</div>
            <div><strong>Jumlah Karyawan</strong>{{ number_format($employeeCount, 0, ',', '.') }} Karyawan</div>
        </div>
        <div class="note"><strong>Keterangan</strong>{{ $printNotes }}</div>
        <h2>Pranota yang Diajukan</h2>
        <table>
            <thead><tr><th>Nomor Pranota</th><th>Periode</th><th class="right">Nominal</th></tr></thead>
            <tbody>
                @foreach($printPranotas as $item)
                <tr><td>{{ $item->nomor_pranota }}</td><td>{{ $item->periode_label }}</td><td class="right">Rp {{ number_format($item->grand_total, 2, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="total"><td colspan="2">Total Permohonan Transfer</td><td class="right">Rp {{ number_format($printTotal, 2, ',', '.') }}</td></tr>
                <tr class="total"><td colspan="2">Grand Total Karyawan yang Diajukan</td><td class="right">{{ number_format($employeeCount, 0, ',', '.') }} Karyawan</td></tr>
            </tfoot>
        </table>
        <h2>Rincian Akun</h2>
        <table>
            <thead><tr><th>Akun</th><th class="right">Jumlah Karyawan</th><th class="right">Nominal</th></tr></thead>
            <tbody>
                @forelse($accountAllocations as $allocation)
                    <tr><td>@if($allocation['nomor_akun']){{ $allocation['nomor_akun'] }} - @endif{{ $allocation['nama_akun'] }}</td><td class="right">{{ number_format($allocation['employee_count'], 0, ',', '.') }}</td><td class="right">Rp {{ number_format($allocation['subtotal'], 2, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Tidak ada alokasi akun.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr class="total"><td>Total</td><td class="right">{{ number_format($employeeCount, 0, ',', '.') }}</td><td class="right">Rp {{ number_format($accountAllocations->sum('subtotal'), 2, ',', '.') }}</td></tr></tfoot>
        </table>
        <div class="signatures">
            <div class="signature">Dibuat oleh<div class="name">{{ $printCreators }}</div></div>
            <div class="signature">Diperiksa oleh<div class="name">&nbsp;</div></div>
            <div class="signature">Disetujui oleh<div class="name">&nbsp;</div></div>
        </div>
        <footer class="footer"><span>AYPSIS · Permohonan Transfer BPJS</span><span>{{ $printReference }}</span></footer>
    </main>
