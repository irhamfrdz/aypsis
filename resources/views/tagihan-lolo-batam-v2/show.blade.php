@extends('layouts.app')
@section('title', 'Detail Tagihan LOLO Batam Ver2')
@section('page_title', 'Tagihan LOLO Batam Ver2')
@section('content')
<div class="max-w-7xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-5">Detail Tagihan LOLO Batam Ver2</h1>
    @if(session('success'))<div class="bg-green-100 rounded p-3 mb-4">{{ session('success') }}</div>@endif
    <div class="flex gap-3 mb-5">
        <a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="border rounded px-4 py-2">Kembali</a>
        @can('tagihan-lolo-batam-v2-update')<a href="{{ route('tagihan-lolo-batam-v2.edit', $tagihan) }}" class="bg-blue-600 text-white rounded px-4 py-2">Edit</a>@endcan
        @can('tagihan-lolo-batam-v2-print')<a href="{{ route('tagihan-lolo-batam-v2.print', $tagihan) }}" target="_blank" class="border rounded px-4 py-2">Cetak</a>@endcan
        @can('tagihan-lolo-batam-v2-delete')<form method="POST" action="{{ route('tagihan-lolo-batam-v2.destroy', $tagihan) }}" onsubmit="return confirm('Hapus tagihan ini beserta rinciannya?')">@csrf @method('DELETE')<button class="bg-red-600 text-white rounded px-4 py-2">Hapus</button></form>@endcan
    </div>
    <div class="bg-white border rounded p-5">@include('tagihan-lolo-batam-v2._detail')</div>
</div>
@endsection
