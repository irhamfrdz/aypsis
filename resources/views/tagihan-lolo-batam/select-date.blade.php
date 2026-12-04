@extends('layouts.app')

@section('title', 'Pilih Periode - Tagihan LOLO Batam')
@section('page_title', 'Tagihan LOLO Batam')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Tagihan LOLO Batam</h1>
        <p class="mt-2 text-sm text-gray-500">Pilih rentang tanggal untuk menampilkan data tagihan LOLO Batam.</p>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold text-gray-800">Pilih Periode Tanggal</h2>
        <p class="mb-6 text-sm text-gray-500">Data kontainer mengikuti tanggal surat jalan bongkaran atau tanggal langsir.</p>
        @if($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="GET" action="{{ route('tagihan-lolo-batam.index') }}" class="space-y-6">
            @foreach(request()->only(['tab', 'search', 'sumber', 'kapal', 'voyage', 'status_tagihan', 'status_pembayaran', 'vendor']) as $key => $value)
                @if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif
            @endforeach
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="start_date" class="mb-2 block text-sm font-medium text-gray-700">Dari Tanggal <span class="text-red-600">*</span></label>
                    <input id="start_date" name="start_date" type="date" required value="{{ old('start_date', now()->startOfMonth()->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="end_date" class="mb-2 block text-sm font-medium text-gray-700">Sampai Tanggal <span class="text-red-600">*</span></label>
                    <input id="end_date" name="end_date" type="date" required value="{{ old('end_date', now()->format('Y-m-d')) }}" class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tampilkan Data</button>
        </form>
    </div>
</div>
@endsection
