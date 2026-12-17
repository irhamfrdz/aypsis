@php
    $isTransferRequest = request()->query('dokumen') === 'permohonan-transfer';
    $printAllocations = collect($accountAllocations ?? ($payment->journal_allocations ?: ($payment->bank_allocations ?? [])))
        ->sortBy(fn ($allocation) => (string) ($allocation['nomor_akun'] ?? '') === '2103.002' ? 1 : 0);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $isTransferRequest ? 'Permohonan Transfer' : 'Cetak' }} {{ $payment->nomor_pembayaran }}</title>
    @include('pranota-bpjs.partials.print-styles')
</head>
<body>
    <div class="toolbar"><span>Pratinjau {{ $isTransferRequest ? 'permohonan transfer' : 'bukti pembayaran' }} · A4 potret</span><button type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    <main class="sheet">
    <header class="header">
        <div><div class="brand">AYPSIS</div><div class="company">PT. Alexindo YakinPrima Shipping</div><div class="subtitle">Administrasi Pembayaran BPJS</div></div>
        <div class="document"><div class="eyebrow">{{ $isTransferRequest ? 'Permohonan Transfer' : 'Bukti Pembayaran' }}</div><h1>{{ $isTransferRequest ? 'Permohonan Transfer BPJS' : 'Pembayaran Pranota BPJS' }}</h1><div class="reference">{{ $payment->nomor_pembayaran }}</div>@unless($isTransferRequest)<span class="paid">LUNAS</span>@endunless</div>
    </header>
    <div class="meta">
        <div><strong>Tanggal Pembayaran</strong><br>{{ $payment->tanggal_pembayaran?->format('d/m/Y') ?? '-' }}</div>

        <div class="accounts"><strong>Akun Bank</strong>
            @forelse($printAllocations as $allocation)
                <div class="allocation"><span>{{ $allocation['nomor_akun'] }} - {{ $allocation['nama_akun'] }}</span><span>Rp {{ number_format((float) $allocation['subtotal'], 2, ',', '.') }}</span></div>
            @empty
                <div>{{ $payment->bank?->nama_akun ?? '-' }}</div>
            @endforelse
        </div>
        <div><strong>Bank yang Digunakan</strong><br>{{ $payment->akunCoa?->nama_akun ?? '-' }}</div>
        <div><strong>Nomor Accurate</strong><br>{{ $payment->nomor_accurate ?: '-' }}</div>
        <div><strong>Dibuat Oleh</strong><br>{{ $payment->createdBy?->name ?? '-' }}</div>
    </div>
    <div class="note"><strong>Keterangan</strong>{{ $payment->keterangan ?: '-' }}</div>
    <h2>Pranota yang Dibayar</h2>
    @include('pembayaran-pranota-bpjs.partials.periods', ['periodPranotas' => $payment->pranotas])
    <table><thead><tr><th>Nomor Pranota</th><th>Periode</th><th class="right">Dibayar</th></tr></thead><tbody>
        @foreach($payment->pranotas as $pranota)<tr><td>{{ $pranota->nomor_pranota }}</td><td>{{ $pranota->periode_label }}</td><td class="right">Rp {{ number_format($pranota->pivot->subtotal, 2, ',', '.') }}</td></tr>@endforeach
    </tbody><tfoot><tr class="total"><td colspan="2">Total Pembayaran</td><td class="right">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td></tr><tr class="total"><td colspan="2">Grand Total Karyawan yang Dibayarkan</td><td class="right">{{ number_format($paidEmployeeCount, 0, ',', '.') }} Karyawan</td></tr></tfoot></table>
    @if(! $isTransferRequest && $parts->isNotEmpty())
    <h2>Rincian Tipe yang Dibayar</h2>
    <table><thead><tr><th>Tipe</th><th class="right">Jumlah Karyawan</th><th>Akun Bank yang Digunakan</th><th class="right">Nominal</th><th class="right">TUNJANGAN</th><th class="right">BIAYA</th><th class="right">HUTANG</th></tr></thead><tbody>
        @foreach($parts as $part)
            @php($amounts = $journalAmounts[$part->komponen.'|'.$part->tipe] ?? ['tunjangan' => 0, 'biaya' => 0, 'hutang' => 0])
            <tr><td>{{ $part->tipe }}</td><td class="right">{{ number_format($employeeCounts[$part->komponen.'|'.$part->tipe] ?? 0, 0, ',', '.') }}</td><td>{{ $accountLabels[$part->komponen.'|'.$part->tipe] ?? '-' }}</td><td class="right">Rp {{ number_format($part->subtotal, 2, ',', '.') }}</td><td class="right">Rp {{ number_format($amounts['tunjangan'], 2, ',', '.') }}</td><td class="right">Rp {{ number_format($amounts['biaya'], 2, ',', '.') }}</td><td class="right">Rp {{ number_format($amounts['hutang'], 2, ',', '.') }}</td></tr>
        @endforeach
    </tbody><tfoot><tr class="total"><td>Total Rincian</td><td class="right">{{ number_format($paidEmployeeCount, 0, ',', '.') }}</td><td></td><td class="right">Rp {{ number_format($parts->sum('subtotal'), 2, ',', '.') }}</td><td class="right">Rp {{ number_format(collect($journalAmounts)->sum('tunjangan'), 2, ',', '.') }}</td><td class="right">Rp {{ number_format(collect($journalAmounts)->sum('biaya'), 2, ',', '.') }}</td><td class="right">Rp {{ number_format(collect($journalAmounts)->sum('hutang'), 2, ',', '.') }}</td></tr></tfoot></table>
    @endif
    <div class="signatures">
        <div class="signature">Dibuat oleh<div class="name">{{ $payment->createdBy?->name ?? ' ' }}</div></div>
        <div class="signature">Diperiksa oleh<div class="name">&nbsp;</div></div>
        <div class="signature">Disetujui oleh<div class="name">&nbsp;</div></div>
    </div>
    <footer class="footer"><span>AYPSIS · {{ $isTransferRequest ? 'Permohonan Transfer BPJS' : 'Bukti Pembayaran Pranota BPJS' }}</span><span>{{ $payment->nomor_pembayaran }}</span></footer>
    </main>
</body>
</html>
