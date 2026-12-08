@extends('layouts.app')
@section('title', 'Detail Pembayaran Pranota Batam')
@section('content')
<div class="max-w-7xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-bold">Pembayaran {{ $payment->nomor_pembayaran }}</h1>
    @if(session('success'))<div class="p-4 bg-green-100 text-green-800 rounded-lg">{{ session('success') }}</div>@endif
    <div class="bg-white p-5 rounded-lg grid md:grid-cols-2 gap-4">
        <p>Tanggal: {{ $payment->tanggal_pembayaran->format('d/m/Y') }}</p>
        <p>Nomor Accurate: {{ $payment->nomor_accurate ?: '-' }}</p>
        <p>Kas/Bank (Kredit): {{ $payment->bankCoa?->nama_akun }}</p>
        <p>Akun Biaya / Hutang (Debit): {{ $payment->biayaCoa?->nama_akun }}</p>
        <p>Status: Lunas</p><p class="whitespace-pre-line">Keterangan: {{ $payment->keterangan ?: '-' }}</p>
    </div>
    <div class="bg-white rounded-lg overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-100"><tr><th class="p-3">Sumber</th><th class="p-3">Nomor Dokumen</th><th class="p-3 text-right">Nominal</th></tr></thead>
            <tbody>@foreach($payment->items as $item)<tr class="border-t"><td class="p-3">{{ \App\Services\PembayaranPranotaBatamService::SOURCES[$item->jenis][2] }}</td><td class="p-3">{{ $item->nomor_pranota }}</td><td class="p-3 text-right">Rp {{ number_format($item->subtotal, 2, ',', '.') }}</td></tr>@endforeach</tbody>
            <tfoot><tr class="border-t font-bold"><td colspan="2" class="p-3">Total Pembayaran</td><td class="p-3 text-right">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td></tr></tfoot>
        </table>
    </div>
    <a href="{{ route('pembayaran-pranota-batam.index') }}" class="inline-block px-4 py-2 bg-gray-200 rounded">Kembali</a>
</div>
@endsection
