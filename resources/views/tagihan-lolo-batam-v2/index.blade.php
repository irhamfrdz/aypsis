@extends('layouts.app')
@section('title', 'Tagihan LOLO Batam Ver2')
@section('page_title', 'Tagihan LOLO Batam Ver2')
@section('content')
<div class="max-w-7xl mx-auto p-6">
    <div class="flex justify-between items-center mb-6">
        <div><h1 class="text-2xl font-bold">Tagihan LOLO Batam Ver2</h1><p class="text-gray-500">Pencatatan tagihan LOLO secara manual.</p></div>
        @can('tagihan-lolo-batam-v2-create')<a href="{{ route('tagihan-lolo-batam-v2.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">Tambah Tagihan</a>@endcan
    </div>
    @if(session('success'))<div class="bg-green-100 p-3 mb-4 rounded">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="bg-red-100 p-3 mb-4 rounded">{{ $errors->first() }}</div>@endif
    <form method="GET" class="flex flex-wrap gap-3 mb-4">
        <input name="search" value="{{ request('search') }}" placeholder="Nomor, vendor, kapal, voyage" aria-label="Cari tagihan" class="border rounded p-2">
        <label>Dari <input type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="border rounded p-2"></label>
        <label>Sampai <input type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="border rounded p-2"></label>
        <button class="bg-gray-800 text-white px-4 rounded">Cari</button>
        <a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="p-2">Reset</a>
    </form>
    <div class="bg-white overflow-x-auto rounded border mb-4">
        <table class="w-full text-sm"><thead class="bg-gray-100"><tr><th class="p-3 text-left">Nomor Tagihan</th><th class="p-3 text-left">Tanggal</th><th class="p-3 text-left">Vendor</th><th class="p-3 text-left">Kapal / Voyage</th><th class="p-3 text-right">Total</th><th class="p-3">Aksi</th></tr></thead>
        <tbody>@forelse($tagihans as $tagihan)<tr class="border-t">
            <td class="p-3">{{ $tagihan->nomor_tagihan }}</td><td class="p-3">{{ $tagihan->tanggal_tagihan->format('d/m/Y') }}</td><td class="p-3">{{ $tagihan->vendor }}</td><td class="p-3">{{ $tagihan->kapal ?: '-' }} / {{ $tagihan->voyage ?: '-' }}</td><td class="p-3 text-right whitespace-nowrap">Rp {{ number_format($tagihan->total_tagihan, 2, ',', '.') }}</td>
            <td class="p-3 text-center"><a class="text-blue-600" href="{{ route('tagihan-lolo-batam-v2.show', $tagihan) }}">Detail</a></td>
        </tr>@empty<tr><td colspan="6" class="p-6 text-center text-gray-500">Belum ada tagihan.</td></tr>@endforelse</tbody></table>
    </div>
    {{ $tagihans->links() }}
</div>
@endsection
