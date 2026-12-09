@extends('layouts.app')
@section('title', 'Pembayaran Pranota Batam')
@section('page_title', 'Pembayaran Pranota Batam')

@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl border border-teal-100 bg-teal-50 text-teal-600">
                <i class="fas fa-file-invoice-dollar text-xl" aria-hidden="true"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">Pembayaran Pranota Batam</h1>
                <p class="mt-1 text-sm leading-relaxed text-gray-500">Riwayat pembayaran biaya kapal, tagihan Batam, dan stock amprahan.</p>
            </div>
        </div>
        @can('pembayaran-pranota-batam-create')
            <a href="{{ route('pembayaran-pranota-batam.create') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                <i class="fas fa-plus text-xs" aria-hidden="true"></i>
                Buat Pembayaran
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div role="status" class="flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
            <i class="fas fa-circle-check mt-0.5" aria-hidden="true"></i>
            <p>{{ session('success') }}</p>
        </div>
    @endif

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <form action="{{ route('pembayaran-pranota-batam.index') }}" method="GET" class="border-b border-gray-200 bg-gray-50 p-4 sm:p-5">
            <label for="batam-payment-search" class="mb-2 block text-sm font-medium text-gray-700">Cari pembayaran</label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative min-w-0 flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-gray-400">
                        <i class="fas fa-search text-sm" aria-hidden="true"></i>
                    </div>
                    <input type="search" name="search" id="batam-payment-search" value="{{ request('search') }}" placeholder="Masukkan nomor pembayaran..." class="block w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-4 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex flex-1 items-center justify-center rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:flex-none">Cari</button>
                    @if(request()->filled('search'))
                        <a href="{{ route('pembayaran-pranota-batam.index') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 sm:flex-none">
                            <i class="fas fa-rotate-left text-xs" aria-hidden="true"></i>
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-4 sm:px-5">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold text-gray-900">Daftar Pembayaran</h2>
                <span class="inline-flex items-center rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700">{{ number_format($payments->total(), 0, ',', '.') }} transaksi</span>
            </div>
            @if($payments->total() > 0)
                <p class="text-xs text-gray-500">Menampilkan {{ $payments->firstItem() ?? 0 }}–{{ $payments->lastItem() ?? 0 }} dari {{ number_format($payments->total(), 0, ',', '.') }} hasil</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <caption class="sr-only">Daftar pembayaran pranota Batam beserta tanggal, kas atau bank, jumlah dokumen, dan total pembayaran.</caption>
                <thead class="border-t border-gray-200 bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 font-semibold sm:pl-5">No.</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">Nomor Pembayaran</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">Tanggal</th>
                        <th scope="col" class="px-4 py-3.5 font-semibold">Kas/Bank</th>
                        <th scope="col" class="px-4 py-3.5 text-center font-semibold">Dokumen</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-semibold">Total Pembayaran</th>
                        <th scope="col" class="px-4 py-3.5 text-right font-semibold sm:pr-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($payments as $payment)
                        <tr class="transition-colors hover:bg-teal-50">
                            <td class="px-4 py-4 text-gray-400 sm:pl-5">{{ $payments->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-4">
                                <a href="{{ route('pembayaran-pranota-batam.show', $payment) }}" class="whitespace-nowrap font-semibold text-gray-900 hover:text-teal-700 hover:underline focus:outline-none focus:ring-2 focus:ring-teal-500">{{ $payment->nomor_pembayaran }}</a>
                                <p class="mt-1 text-xs text-gray-500">Accurate: {{ $payment->nomor_accurate ?: '-' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-gray-600">{{ $payment->tanggal_pembayaran->format('d/m/Y') }}</td>
                            <td class="px-4 py-4"><span class="block min-w-32 font-medium text-gray-700">{{ $payment->bankCoa?->nama_akun ?: '-' }}</span></td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-600">
                                    <i class="fas fa-file-lines text-gray-400" aria-hidden="true"></i>
                                    {{ $payment->items_count }} dokumen
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums text-gray-900">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td>
                            <td class="px-4 py-4 text-right sm:pr-5">
                                @can('pembayaran-pranota-batam-edit')
                                    <a href="{{ route('pembayaran-pranota-batam.edit', $payment) }}" aria-label="Edit pembayaran {{ $payment->nomor_pembayaran }}" class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-white px-3 py-2 text-xs font-semibold text-amber-700 transition-colors hover:bg-amber-50 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                                        <i class="fas fa-pen" aria-hidden="true"></i> Edit
                                    </a>
                                @endcan
                                <a href="{{ route('pembayaran-pranota-batam.show', $payment) }}" aria-label="Lihat detail pembayaran {{ $payment->nomor_pembayaran }}" class="inline-flex items-center gap-2 rounded-lg border border-teal-200 bg-white px-3 py-2 text-xs font-semibold text-teal-700 transition-colors hover:border-teal-300 hover:bg-teal-100 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                                    <i class="fas fa-eye" aria-hidden="true"></i>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-14 text-center">
                                <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                                    <i class="fas {{ request()->filled('search') ? 'fa-search' : 'fa-file-invoice-dollar' }} text-2xl" aria-hidden="true"></i>
                                </div>
                                <h3 class="text-sm font-semibold text-gray-900">{{ request()->filled('search') ? 'Pembayaran tidak ditemukan' : 'Belum ada pembayaran pranota Batam' }}</h3>
                                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-gray-500">{{ request()->filled('search') ? 'Coba kata kunci lain atau reset pencarian untuk melihat seluruh pembayaran.' : 'Pembayaran yang sudah disimpan akan muncul di halaman ini.' }}</p>
                                @if(request()->filled('search') || $payments->currentPage() > 1)
                                    <a href="{{ route('pembayaran-pranota-batam.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 hover:underline">Lihat semua pembayaran <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t border-gray-200 bg-gray-50 px-4 py-4 sm:px-5">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
