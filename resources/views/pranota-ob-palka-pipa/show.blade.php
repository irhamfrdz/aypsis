@extends('layouts.app')

@section('title', 'Detail Pranota '.$pranota->nomor_pranota)

@section('content')
<div class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 lg:py-8">
    <a href="{{ route('ob-palka-pipa.pranota.index') }}" class="mb-5 inline-flex min-h-[44px] items-center text-sm font-medium text-purple-700 hover:underline">&larr; Kembali ke daftar pranota</a>
    <a href="{{ route('ob-palka-pipa.pranota.print', $pranota) }}" target="_blank" rel="noopener" class="mb-5 ml-3 inline-flex min-h-[44px] items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-50">Print Permohonan Transfer</a>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div><p class="mb-1 text-xs font-semibold uppercase tracking-widest text-purple-600">Pranota OB Palka/Pipa</p><h1 class="break-words text-2xl font-bold text-slate-900">{{ $pranota->nomor_pranota }}</h1><p class="mt-2 text-sm text-slate-500">Detail transaksi yang tergabung dalam pranota ini.</p></div>
        @if($pranota->status === 'belum_dibayar')
            @can('pembayaran-pranota-ob-antar-gudang-create')
                <a href="{{ route('pembayaran-pranota-ob-antar-gudang.create', ['palka_pipa_id' => $pranota->id]) }}" class="inline-flex min-h-[44px] items-center rounded-lg bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 focus-visible:ring-2 focus-visible:ring-purple-500 focus-visible:ring-offset-2">Bayar Pranota</a>
            @endcan
        @endif
    </div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border bg-white p-5"><p class="text-xs text-slate-500">Tanggal pranota</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $pranota->tanggal->format('d/m/Y') }}</p></div>
        <div class="rounded-xl border bg-white p-5"><p class="text-xs text-slate-500">Jumlah transaksi</p><p class="mt-2 text-lg font-semibold text-slate-900">{{ $pranota->transactions->count() }} transaksi</p></div>
        <div class="rounded-xl border bg-white p-5"><p class="text-xs text-slate-500">Status pembayaran</p><span class="mt-2 inline-flex rounded-md px-2 py-1 text-sm font-medium {{ $pranota->status === 'sudah_dibayar' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $pranota->status === 'sudah_dibayar' ? 'Lunas' : 'Belum Dibayar' }}</span></div>
        <div class="rounded-xl border border-purple-100 bg-purple-50 p-5"><p class="text-xs text-purple-700">Total pranota</p><p class="mt-2 break-words text-lg font-bold text-purple-950 tabular-nums">Rp {{ number_format((float) $pranota->total, 2, ',', '.') }}</p></div>
    </div>
    <div class="mb-6 overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Rekap per supir</h2><p class="mt-1 text-xs text-slate-500">Jumlah rit dihitung dari penjumlahan kolom Jumlah pada transaksi.</p></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500"><tr><th scope="col" class="px-5 py-3">Supir</th><th scope="col" class="px-5 py-3 text-right">Jumlah Rit</th><th scope="col" class="px-5 py-3 text-right">Jumlah Uang</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($driverSummaries as $driver)
                        <tr><td class="px-5 py-3 font-medium">{{ $driver['nama_supir'] }}</td><td class="px-5 py-3 text-right tabular-nums">{{ number_format((float) $driver['rit'], 2, ',', '.') }}</td><td class="whitespace-nowrap px-5 py-3 text-right tabular-nums">Rp {{ number_format((float) $driver['total'], 2, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="p-5 text-center text-slate-500">Belum ada transaksi.</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t bg-purple-50 font-semibold text-purple-900"><tr><th scope="row" class="px-5 py-3 text-left">Total</th><td class="px-5 py-3 text-right tabular-nums">{{ number_format((float) $totalRit, 2, ',', '.') }}</td><td class="whitespace-nowrap px-5 py-3 text-right tabular-nums">Rp {{ number_format((float) $totalUang, 2, ',', '.') }}</td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="mb-6 overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Rincian transaksi</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b bg-slate-50 text-left text-xs uppercase text-slate-500"><tr>
                    @foreach(['No.', 'Tanggal / Kartu OB', 'Jenis Barang', 'Supir / Kendaraan', 'Asal / Tujuan', 'Jumlah', 'Tarif', 'Total', 'Keterangan'] as $label)<th scope="col" class="whitespace-nowrap px-4 py-3 {{ in_array($label, ['Jumlah', 'Tarif', 'Total']) ? 'text-right' : '' }}">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pranota->transactions as $record)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="px-4 py-4 text-slate-400">{{ $loop->iteration }}</td>
                            <td class="px-4 py-4"><div class="whitespace-nowrap font-medium text-slate-800">{{ $record->tanggal->format('d/m/Y') }}</div><div class="mt-1 text-xs text-slate-500">{{ $record->no_kartu_ob ?: 'OB #'.$record->id }}</div></td>
                            <td class="px-4 py-4">{{ \App\Models\ObPalkaPipa::JENIS[$record->jenis] }}</td>
                            <td class="px-4 py-4"><div class="min-w-32 font-medium">{{ $record->nama_supir }}</div><div class="mt-1 text-xs text-slate-500">{{ $record->nomor_polisi }}</div></td>
                            <td class="px-4 py-4"><div class="min-w-32">{{ $record->asal }}</div><div class="mt-1 text-xs text-slate-500">Ke: {{ $record->tujuan }}</div></td>
                            <td class="px-4 py-4 text-right tabular-nums">{{ number_format((float) $record->jumlah, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right tabular-nums">Rp {{ number_format((float) $record->tarif, 2, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums">Rp {{ number_format((float) $record->total, 2, ',', '.') }}</td>
                            <td class="px-4 py-4"><div class="w-40 whitespace-pre-wrap break-words text-xs leading-5 text-slate-500">{{ $record->keterangan ?: '-' }}</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-8 text-center text-slate-500">Tidak ada transaksi pada pranota ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Pembayaran terkait</h2></div>
        @forelse($payments as $payment)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 last:border-0">
                <div><p class="font-medium text-slate-800">{{ $payment->nomor_pembayaran }}</p><p class="mt-1 text-xs text-slate-500">Tanggal kas: {{ $payment->tanggal_kas->format('d/m/Y') }}</p></div>
                @can('pembayaran-pranota-ob-antar-gudang-view')<a href="{{ route('pembayaran-pranota-ob-antar-gudang.show', $payment) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-purple-100 px-3 text-xs font-medium text-purple-700 hover:bg-purple-50">Detail Pembayaran</a>@endcan
            </div>
        @empty
            <p class="p-5 text-sm text-slate-500">Belum ada pembayaran terkait.</p>
        @endforelse
    </div>
</div>
@endsection
