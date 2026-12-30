@extends('layouts.app')

@section('title', 'Pranota OB Palka/Pipa')

@section('content')
<div class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 lg:py-8">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div><p class="mb-1 text-xs font-semibold uppercase tracking-widest text-purple-600">Aktivitas Kapal</p><h1 class="text-2xl font-bold tracking-tight text-slate-900">Pranota OB Palka/Pipa</h1><p class="mt-2 text-sm text-slate-500">Lihat rincian transaksi dan pantau pembayaran setiap pranota.</p></div>
        <a href="{{ route('ob-palka-pipa.index') }}" class="inline-flex min-h-[44px] items-center rounded-lg border border-purple-200 bg-white px-4 py-2 text-sm font-semibold text-purple-700 hover:bg-purple-50 focus-visible:ring-2 focus-visible:ring-purple-500">Daftar Transaksi OB</a>
    </div>
    @if($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border bg-white p-5 shadow-sm"><p class="text-xs font-medium text-slate-500">Pranota sesuai filter</p><p class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">{{ number_format($pranotas->total(), 0, ',', '.') }} <span class="text-sm font-normal text-slate-400">pranota</span></p></div>
        <div class="rounded-xl border border-purple-100 bg-purple-50 p-5"><p class="text-xs font-medium text-purple-700">Total sesuai filter</p><p class="mt-2 break-words text-2xl font-bold text-purple-950 tabular-nums">Rp {{ number_format((float) $total, 2, ',', '.') }}</p></div>
    </div>
    <form method="GET" action="{{ route('ob-palka-pipa.pranota.index') }}" class="mb-6 grid items-end gap-4 rounded-xl border bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-6">
        <div><label for="search" class="mb-2 block text-xs font-medium text-slate-600">Pencarian</label><input id="search" name="search" value="{{ request('search') }}" maxlength="255" placeholder="Nomor pranota, kartu OB, supir..." class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-purple-500"></div>
        <div>
            <label for="status" class="mb-2 block text-xs font-medium text-slate-600">Status pembayaran</label>
            <select id="status" name="status" class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-purple-500">
                <option value="">Semua status</option><option value="belum_dibayar" @selected(request('status') === 'belum_dibayar')>Belum Dibayar</option><option value="sudah_dibayar" @selected(request('status') === 'sudah_dibayar')>Lunas</option>
            </select>
        </div>
        <div><label for="tanggal-dari" class="mb-2 block text-xs font-medium text-slate-600">Tanggal dari</label><input id="tanggal-dari" name="tanggal_dari" type="date" value="{{ request('tanggal_dari') }}" class="min-h-[44px] w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-purple-500"></div>
        <div><label for="tanggal-sampai" class="mb-2 block text-xs font-medium text-slate-600">Tanggal sampai</label><input id="tanggal-sampai" name="tanggal_sampai" type="date" value="{{ request('tanggal_sampai') }}" class="min-h-[44px] w-full min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-purple-500"></div>
        <div>
            <label for="per-page" class="mb-2 block text-xs font-medium text-slate-600">Data per halaman</label>
            <select id="per-page" name="per_page" onchange="this.form.requestSubmit()" class="min-h-[44px] w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-purple-500 focus:ring-purple-500">@foreach([10, 20, 50, 100] as $size)<option value="{{ $size }}" @selected($pranotas->perPage() === $size)>{{ $size }}</option>@endforeach</select>
        </div>
        <div class="flex gap-2"><button class="min-h-[44px] flex-1 rounded-lg bg-purple-600 px-3 py-2 text-sm font-semibold text-white hover:bg-purple-700 focus-visible:ring-2 focus-visible:ring-purple-500">Filter</button><a href="{{ route('ob-palka-pipa.pranota.index') }}" class="inline-flex min-h-[44px] items-center rounded-lg border px-3 py-2 text-sm text-slate-600 hover:bg-slate-50">Reset</a></div>
    </form>
    <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
        <div class="border-b px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Daftar pranota</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500"><tr>
                    @foreach(['No.', 'Nomor Pranota', 'Tanggal', 'Transaksi', 'Total', 'Status', 'Aksi'] as $label)<th scope="col" class="whitespace-nowrap px-5 py-3 {{ $label === 'Total' ? 'text-right' : '' }}">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pranotas as $pranota)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4 text-xs text-slate-400">{{ $pranotas->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-4"><a href="{{ route('ob-palka-pipa.pranota.show', $pranota) }}" class="whitespace-nowrap font-semibold text-purple-700 hover:underline">{{ $pranota->nomor_pranota }}</a></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $pranota->tanggal->format('d/m/Y') }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $pranota->transactions_count }} transaksi</td>
                            <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-slate-900 tabular-nums">Rp {{ number_format((float) $pranota->total, 2, ',', '.') }}</td>
                            <td class="px-5 py-4"><span class="inline-flex whitespace-nowrap rounded-md px-2 py-1 text-xs font-medium {{ $pranota->status === 'sudah_dibayar' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $pranota->status === 'sudah_dibayar' ? 'Lunas' : 'Belum Dibayar' }}</span></td>
                            <td class="px-5 py-4"><div class="flex gap-2"><a href="{{ route('ob-palka-pipa.pranota.show', $pranota) }}" class="inline-flex min-h-[40px] items-center rounded-lg border border-purple-100 px-3 text-xs font-medium text-purple-700 hover:bg-purple-50">Detail</a><a href="{{ route('ob-palka-pipa.pranota.print', $pranota) }}" target="_blank" rel="noopener" class="inline-flex min-h-[40px] items-center rounded-lg border border-slate-200 px-3 text-xs font-medium text-slate-700 hover:bg-slate-50" aria-label="Print pranota {{ $pranota->nomor_pranota }}">Print</a></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-14 text-center"><p class="font-medium text-slate-700">Belum ada pranota yang sesuai.</p><p class="mt-2 text-xs text-slate-400">Ubah filter atau buat pranota dari daftar transaksi OB Palka/Pipa.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t px-5 py-4">@if($pranotas->hasPages()){{ $pranotas->links() }}@else<p class="text-xs text-slate-500">Menampilkan {{ $pranotas->firstItem() ?? 0 }}–{{ $pranotas->lastItem() ?? 0 }} dari {{ $pranotas->total() }} pranota</p>@endif</div>
    </div>
</div>
@endsection
