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
        <p>Akun Biaya / Hutang / Potongan: {{ $payment->akunItems->count() ?: 1 }} akun</p>
        <p>Status: Lunas</p><p class="whitespace-pre-line">Keterangan: {{ $payment->keterangan ?: '-' }}</p>
    </div>
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <h2 class="border-b border-gray-100 px-5 py-4 font-semibold text-gray-900">Rincian Akun Biaya / Hutang</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500"><tr><th class="px-5 py-3">Akun</th><th class="px-5 py-3">Memo</th><th class="px-5 py-3 text-right">Nominal (+ Debit / - Kredit)</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($payment->akunItems as $line)
                        <tr><td class="px-5 py-4 font-medium text-gray-900">{{ $line->akunCoa?->nomor_akun }} - {{ $line->akunCoa?->nama_akun }}</td><td class="whitespace-pre-line px-5 py-4 text-gray-600">{{ $line->keterangan ?: '-' }}</td><td class="whitespace-nowrap px-5 py-4 text-right font-semibold tabular-nums">Rp {{ number_format($line->nominal, 2, ',', '.') }}</td></tr>
                    @empty
                        <tr><td class="px-5 py-4">{{ $payment->biayaCoa?->nama_akun }}</td><td class="px-5 py-4">-</td><td class="px-5 py-4 text-right">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t border-gray-200 bg-gray-50"><tr><td colspan="2" class="px-5 py-3 font-semibold">Total nominal akun</td><td class="whitespace-nowrap px-5 py-3 text-right font-semibold">Rp {{ number_format($payment->akunItems->isNotEmpty() ? $payment->akunItems->sum('nominal') : $payment->total_pembayaran, 2, ',', '.') }}</td></tr></tfoot>
            </table>
        </div>
    </div>
    <div class="bg-white rounded-lg overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-100"><tr><th class="p-3">Sumber</th><th class="p-3">Nomor Dokumen</th><th class="p-3 text-right">Nominal</th></tr></thead>
            <tbody>@foreach($payment->items as $item)<tr class="border-t"><td class="p-3">{{ \App\Services\PembayaranPranotaBatamService::SOURCES[$item->jenis][2] }}</td><td class="p-3">{{ $item->nomor_pranota }}</td><td class="p-3 text-right">Rp {{ number_format($item->subtotal, 2, ',', '.') }}</td></tr>@endforeach</tbody>
            <tfoot class="border-t">
                <tr><td colspan="2" class="p-3">Total Dokumen</td><td class="p-3 text-right">Rp {{ number_format($payment->total_dokumen, 2, ',', '.') }}</td></tr>
                <tr><td colspan="2" class="p-3">Penyesuaian / Biaya Admin</td><td class="p-3 text-right">Rp {{ number_format($payment->penyesuaian, 2, ',', '.') }}</td></tr>
                <tr class="border-t bg-teal-50 font-bold text-teal-900"><td colspan="2" class="p-3">Total Pembayaran</td><td class="p-3 text-right">Rp {{ number_format($payment->total_pembayaran, 2, ',', '.') }}</td></tr>
            </tfoot>
        </table>
    </div>
    <a href="{{ route('pembayaran-pranota-batam.index') }}" class="inline-block px-4 py-2 bg-gray-200 rounded">Kembali</a>
</div>
@endsection
