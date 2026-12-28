@extends('layouts.app')

@section('title', 'Lihat Pemakaian Ban')
@section('page_title', 'Lihat Pemakaian Ban')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl border border-gray-200 shadow-sm p-6">
        <h1 class="text-xl font-semibold mb-2">Lihat Pemakaian Ban</h1>
        <p class="text-sm text-gray-500 mb-6">Pilih aktiva dan rentang tanggal untuk melihat pemakaian ban dan barang lainnya (ban dalam, ban perut, cat, velg, dan lainnya).</p>
        @if($errors->any())
            <ul class="mb-4 text-sm text-red-600 list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
                <form method="GET" action="{{ route('stock-ban.pemakaian.hasil') }}" class="space-y-4">
                    <div>
                        <label for="pemakaian-unit" class="block text-sm font-medium text-gray-700 mb-2">Aktiva / Kendaraan</label>
                        <select name="unit" id="pemakaian-unit" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
                            <option value="">-- Pilih Aktiva --</option>
                            @foreach($mobils as $mobil)
                                <option value="{{ $mobil->id }}" @selected(old('unit') == $mobil->id)>{{ $mobil->nomor_polisi ?: $mobil->no_kir }}{{ $mobil->nama ? ' - ' . $mobil->nama : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="pemakaian-start" class="block text-sm font-medium text-gray-700 mb-2">Dari Tanggal</label>
                        <input type="date" id="pemakaian-start" name="start_date" required value="{{ old('start_date', now()->startOfMonth()->toDateString()) }}" class="w-full border border-gray-300 rounded-lg px-3 py-2"
                               onchange="document.getElementById('pemakaian-end').min = this.value">
                    </div>
                    <div>
                        <label for="pemakaian-end" class="block text-sm font-medium text-gray-700 mb-2">Sampai Tanggal</label>
                        <input type="date" id="pemakaian-end" name="end_date" required value="{{ old('end_date', now()->toDateString()) }}" min="{{ now()->startOfMonth()->toDateString() }}" class="w-full border border-gray-300 rounded-lg px-3 py-2">
                    </div>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('stock-ban.index') }}" class="px-4 py-2 border rounded-lg">Kembali</a>
                        <button type="submit" formaction="{{ route('stock-ban.pemakaian.print') }}" formtarget="_blank" class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700"><i class="fas fa-print mr-1"></i> Print</button>
                        <button type="submit" class="px-4 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700">Tampilkan Pemakaian</button>
                    </div>
                </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#pemakaian-unit').select2({
            placeholder: '-- Pilih Aktiva --',
            allowClear: true,
            minimumResultsForSearch: 0,
            width: '100%',
            language: {
                noResults: function () { return 'Aktiva tidak ditemukan'; }
            }
        });
    });
</script>
@endpush
