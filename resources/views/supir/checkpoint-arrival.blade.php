@extends('layouts.supir')

@section('title', 'Checkpoint Kedatangan')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
    <a href="{{ route('supir.dashboard') }}" class="text-indigo-600 hover:underline">Kembali ke Dashboard Supir</a>
    <div class="bg-white rounded-xl shadow p-6 space-y-4">
        <h1 class="text-xl font-bold">Checkpoint Kedatangan</h1>
        <p>{{ $document->no_surat_jalan ?? $document->nomor_surat_jalan }} · {{ $document->no_plat }}</p>
        <p class="text-sm text-gray-500">Catat saat kendaraan sudah tiba. Kedatangan gudang customer dan pelabuhan dicatat terpisah dari penyelesaian surat jalan.</p>
        @if(session('success'))
            <p class="text-green-700 bg-green-50 p-3 rounded">{{ session('success') }}</p>
        @endif
        @foreach(\App\Models\SuratJalanArrival::LOCATIONS as $location => $label)
            @php($arrival = $arrivals->get($location))
            <div class="border rounded-lg p-4">
                <p class="font-semibold">{{ $label }}: <span class="{{ $arrival ? 'text-green-700' : 'text-gray-500' }}">{{ $arrival ? 'Sudah Sampai' : 'Belum Tercatat' }}</span></p>
                @if($arrival)
                    <p class="text-sm text-gray-600 mt-1">{{ $arrival->arrived_at->format('d/m/Y H:i') }} · {{ $arrival->recorder_name }}</p>
                @endif
            </div>
        @endforeach
        @if($errors->any())
            <ul class="text-red-600 text-sm list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @if($arrivals->count() < count(\App\Models\SuratJalanArrival::LOCATIONS))
            <form action="{{ route('supir.checkpoint.arrival.store', [$type, $document->id]) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="arrival_location" class="block text-sm font-medium mb-1">Lokasi Kedatangan</label>
                    <select id="arrival_location" name="location" required class="w-full border rounded-lg p-2">
                        <option value="">Pilih lokasi</option>
                        @foreach(\App\Models\SuratJalanArrival::LOCATIONS as $location => $label)
                            @unless($arrivals->has($location))
                                <option value="{{ $location }}" @selected(old('location') === $location)>{{ $label }}</option>
                            @endunless
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="arrived_at" class="block text-sm font-medium mb-1">Tanggal dan Jam Tiba</label>
                    <input type="datetime-local" id="arrived_at" name="arrived_at" value="{{ old('arrived_at', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" required class="w-full border rounded-lg p-2">
                </div>
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg">Simpan Kedatangan</button>
            </form>
        @endif
    </div>
</div>
@endsection
