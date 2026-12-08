@extends('layouts.app')
@section('title', 'Pembayaran Pranota Batam')
@section('content')
<div class="max-w-7xl mx-auto p-6 space-y-6">
    <div class="flex justify-between items-center">
        <h1 class="text-2xl font-bold">Pembayaran Pranota Batam</h1>
        @can('pembayaran-pranota-batam-create')
        <a href="{{ route('pembayaran-pranota-batam.create') }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg">Buat Pembayaran</a>
        @endcan
    </div>
    @if(session('success'))<div class="p-4 bg-green-100 text-green-800 rounded-lg">{{ session('success') }}</div>@endif
    <form method="GET" class="flex gap-2">
        <input name="search" value="{{ request('search') }}" placeholder="Cari nomor pembayaran" class="border rounded-lg px-3 py-2">
        <button class="px-4 py-2 bg-gray-200 rounded-lg">Cari</button>
    </form>
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-100"><tr><th class="p-3">Nomor Pembayaran</th><th class="p-3">Tanggal</th><th class="p-3">Kas/Bank</th><th class="p-3">Dokumen</th><th class="p-3 text-right">Total</th><th class="p-3">Aksi</th></tr></thead>
            <tbody>
                @forelse($payments as $payment)
                <tr class="border-t"><td class="p-3">{{ $payment->nomor_pembayaran }}</td><td class="p-3">{{ $payment->tanggal_pembayaran->format('d/m/Y') }}</td><td class="p-3">{{ $payment->bankCoa?->nama_akun }}</td><td class="p-3">{{ $payment->items_count }}</td><td class="p-3 text-right">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td><td class="p-3"><a class="text-blue-600" href="{{ route('pembayaran-pranota-batam.show', $payment) }}">Detail</a></td></tr>
                @empty
                <tr><td colspan="6" class="p-8 text-center text-gray-500">Belum ada pembayaran pranota Batam.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection
