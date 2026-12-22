@extends('layouts.app')

@section('title', 'Invoice ATB')

@section('content')
<div class="p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Invoice ATB</h1>
            <p class="text-sm text-gray-500">Tagihan biaya ATB untuk diproses ke pranota sebelum pembayaran.</p>
        </div>
        @can('invoice-atb-create')
            <a href="{{ route('invoice-atb.create') }}" class="rounded bg-pink-600 px-4 py-2 text-sm font-medium text-white hover:bg-pink-700">Tambah Invoice</a>
        @endcan
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-green-200 bg-green-50 p-3 text-green-800">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded border border-red-200 bg-red-50 p-3 text-red-800">{{ $errors->first() }}</div>
    @endif
    @can('invoice-atb-update')
        <button type="button" id="open-pranota" class="mb-4 hidden rounded bg-pink-600 px-4 py-2 text-sm font-medium text-white">Masukkan ke Pranota (<span id="selected-count">0</span>)</button>
    @endcan
    <form method="GET" class="mb-4 flex gap-2">
        <input type="search" name="search" value="{{ $search }}" placeholder="Cari nomor invoice, penerima, atau referensi" class="w-full max-w-md rounded border-gray-300 text-sm">
        <button class="rounded bg-gray-800 px-4 py-2 text-sm text-white">Cari</button>
        @if($search !== '')
            <a href="{{ route('invoice-atb.index') }}" class="rounded border px-4 py-2 text-sm">Reset</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-gray-700">
                <tr>
                    <th class="px-4 py-3">@can('invoice-atb-update')<input type="checkbox" id="select-all-invoices" aria-label="Pilih semua invoice yang tersedia">@endcan</th>
                    <th class="px-4 py-3">Nomor Invoice</th><th class="px-4 py-3">Nomor Referensi</th><th class="px-4 py-3">Jenis Biaya</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Penerima</th>
                    <th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3">
                            @can('invoice-atb-update')
                                @if(!$invoice->pranota_atb_id && $invoice->status === 'terbit' && (float) $invoice->total > 0)
                                    <input type="checkbox" class="invoice-select" value="{{ $invoice->id }}" data-number="{{ $invoice->nomor_invoice }}" data-total="{{ $invoice->total }}" aria-label="Pilih {{ $invoice->nomor_invoice }}">
                                @endif
                            @endcan
                        </td>
                        <td class="px-4 py-3 font-medium">
                            {{ $invoice->nomor_invoice }}
                        </td>
                        <td class="px-4 py-3">{{ $invoice->referensi ?: '-' }}</td>
                        <td class="px-4 py-3">{{ \App\Models\InvoiceAtb::JENIS_BIAYA[$invoice->jenis_biaya] ?? ($invoice->jenis_biaya ?: '-') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $invoice->tanggal_transaksi?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $invoice->penerima ?: '-' }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format((float) $invoice->total, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            {{ $invoice->pranota_atb_id ? 'Sudah Masuk Pranota' : 'Belum Masuk Pranota' }}
                            @if($invoice->pranotaAtb)
                                <span class="mt-1 block text-xs text-pink-700">{{ $invoice->pranotaAtb->nomor_pranota }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <a href="{{ route('invoice-atb.print', $invoice) }}" target="_blank" class="mr-2 text-pink-700 hover:underline">Cetak</a>
                            @can('invoice-atb-update')
                                @unless($invoice->pranota_atb_id)
                                <a href="{{ route('invoice-atb.edit', $invoice) }}" class="mr-2 text-blue-700 hover:underline">Ubah</a>
                                @endunless
                            @endcan
                            @can('invoice-atb-delete')
                                @unless($invoice->pranota_atb_id)
                                <form method="POST" action="{{ route('invoice-atb.destroy', $invoice) }}" class="inline" onsubmit="return confirm('Hapus invoice ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-700 hover:underline">Hapus</button>
                                </form>
                                @endunless
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Belum ada Invoice ATB.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
</div>
@can('invoice-atb-update')
    @include('invoice-atb._pranota-modal')
@endcan
@endsection
