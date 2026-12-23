@extends('layouts.app')
@section('title', 'Gabungkan Pranota BPJS')
@section('page_title', 'Gabungkan Pranota BPJS')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 max-w-7xl mx-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-2">Pilih Pranota yang Ingin Digabung</h1>
    <p class="text-sm text-gray-600 mb-4">Centang minimal 2 pranota untuk diunduh dalam satu Excel dengan format export BPJS. Semua status dan periode dapat dipilih. Rincian setiap pranota disertakan, termasuk karyawan yang muncul di beberapa pranota. Pranota asal tetap tersimpan.</p>
    @if(isset($errors) && $errors->any())
        <div role="alert" class="rounded-lg bg-red-50 text-red-700 p-4 mb-4">{{ $errors->first() }}</div>
    @endif
    <form id="bpjs-merge-form" method="POST" action="{{ route('pranota-bpjs.merge') }}">
        @csrf
        <div class="flex flex-wrap gap-4 mb-4">
            <div>
                <label for="merge-search" class="block text-sm font-medium mb-1">Cari nomor atau keterangan</label>
                <input id="merge-search" type="search" class="rounded-lg border-gray-300" placeholder="Cari pranota...">
            </div>
            <div>
                <label for="merge-period" class="block text-sm font-medium mb-1">Periode</label>
                <select id="merge-period" class="rounded-lg border-gray-300">
                    <option value="">Semua periode</option>
                    @foreach($pranotas->map(fn ($p) => str_pad($p->periode_bulan, 2, '0', STR_PAD_LEFT).'/'.$p->periode_tahun)->unique() as $period)
                        <option value="{{ $period }}">{{ $period }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white mb-4">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-3 text-left">Pilih</th><th class="p-3 text-left">Nomor / Keterangan</th><th class="p-3 text-left">Tanggal</th><th class="p-3 text-left">Periode</th><th class="p-3 text-right">Karyawan</th><th class="p-3 text-right">Total</th><th class="p-3 text-left">Status</th></tr></thead>
                <tbody>
                @foreach($pranotas as $pranota)
                    @php($period = str_pad($pranota->periode_bulan, 2, '0', STR_PAD_LEFT).'/'.$pranota->periode_tahun)
                    <tr data-merge-row data-period="{{ $period }}" class="border-t border-gray-100">
                        <td class="p-3"><input type="checkbox" name="pranota_ids[]" value="{{ $pranota->id }}" aria-label="Pilih {{ $pranota->nomor_pranota }}" @checked(in_array($pranota->id, old('pranota_ids', [])))></td>
                        <td class="p-3"><label class="cursor-pointer" data-merge-label>{{ $pranota->nomor_pranota }}</label><p class="text-xs text-gray-500">{{ $pranota->keterangan }}</p></td>
                        <td class="p-3 whitespace-nowrap">{{ $pranota->tanggal_pranota->format('d/m/Y') }}</td>
                        <td class="p-3">{{ $period }}</td>
                        <td class="p-3 text-right">{{ $pranota->total_karyawan }}</td>
                        <td class="p-3 text-right whitespace-nowrap">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td>
                        <td class="p-3">{{ ucfirst($pranota->status) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            <p id="merge-empty" class="p-6 text-center text-gray-500" @if($pranotas->isNotEmpty()) hidden @endif>Tidak ada pranota berisi rincian yang sesuai dengan pencarian.</p>
        </div>
        <p id="merge-summary" class="text-sm text-gray-700 mb-2" aria-live="polite"></p>
        <p id="merge-warning" class="text-sm text-red-700 mb-3" role="alert"></p>
        <div class="flex flex-wrap gap-2">
            <button id="merge-submit" type="submit" disabled class="rounded-lg bg-teal-600 text-white px-4 py-2 disabled:opacity-50">Download Excel Gabungan</button>
            <button id="merge-clear" type="button" class="rounded-lg border border-gray-300 px-4 py-2">Batalkan Pilihan</button>
            <a href="{{ route('pranota-bpjs.index') }}" class="rounded-lg border border-gray-300 px-4 py-2">Kembali</a>
        </div>
    </form>
</div>
<script src="{{ asset('js/pranota-bpjs-merge.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-merge.js')) }}" defer></script>
@endsection
