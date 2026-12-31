@extends('layouts.app')

@php($editing = $invoice->exists)
@php($isPelindo = $invoice->jenis_biaya === 'pelindo')
@section('title', ($editing ? 'Ubah' : 'Tambah').' Invoice ATB')

@section('content')
<div class="mx-auto max-w-5xl p-6">
    <div class="mb-6 flex items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-900">{{ $editing ? 'Ubah' : 'Tambah' }} Invoice ATB</h1>
        <a href="{{ route('invoice-atb.index') }}" class="text-sm text-pink-700 hover:underline">Kembali</a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $editing ? route('invoice-atb.update', $invoice) : route('invoice-atb.store') }}" class="rounded border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        @if($editing) @method('PUT') @endif
        @if($editing)
            <p class="mb-5 text-sm text-gray-600">Nomor invoice: <strong>{{ $invoice->nomor_invoice }}</strong></p>
        @endif
        <div class="mb-5">
            @if($editing)
                <label for="jenis_biaya" class="mb-1 block text-sm font-medium">Jenis Biaya</label>
                <select id="jenis_biaya" name="jenis_biaya" class="w-full rounded border-gray-300 text-sm">
                    @unless($isPelindo)<option value="">Belum ditentukan</option>@endunless
                    @foreach(\App\Models\InvoiceAtb::JENIS_BIAYA as $key => $label)
                        @continue(($key === 'pelindo') !== $isPelindo)
                        <option value="{{ $key }}" @selected(old('jenis_biaya', $invoice->jenis_biaya) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            @else
                <input type="hidden" name="jenis_biaya" value="{{ old('jenis_biaya', $invoice->jenis_biaya) }}">
                <div class="flex items-center justify-between gap-3 rounded-lg bg-pink-50 p-4">
                    <div><span class="block text-xs text-gray-500">Jenis Biaya</span><strong class="text-pink-800">{{ \App\Models\InvoiceAtb::JENIS_BIAYA[old('jenis_biaya', $invoice->jenis_biaya)] ?? 'Pilih jenis biaya' }}</strong></div>
                    <a href="{{ route('invoice-atb.create') }}" class="text-sm text-pink-700 hover:underline">Ganti jenis biaya</a>
                </div>
            @endif
        </div>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="tanggal_transaksi" class="mb-2 block text-sm font-medium text-gray-700">Tanggal Invoice <span class="text-red-600">*</span></label>
                <input id="tanggal_transaksi" name="tanggal_transaksi" type="date" required value="{{ old('tanggal_transaksi', $invoice->tanggal_transaksi?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div>
                <label for="penerima" class="mb-2 block text-sm font-medium text-gray-700">Penerima</label>
                <input type="text" maxlength="255" placeholder="Masukkan nama penerima" id="penerima" name="penerima" value="{{ old('penerima', $invoice->penerima) }}" class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
            <div class="md:col-span-2">
                <label for="referensi" class="mb-2 block text-sm font-medium text-gray-700">Referensi</label>
                <input type="text" maxlength="255" placeholder="Masukkan nomor atau keterangan referensi" id="referensi" name="referensi" value="{{ old('referensi', $invoice->referensi) }}" class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-pink-500 focus:outline-none focus:ring-2 focus:ring-pink-200">
            </div>
        </div>
        <p class="mt-3 text-xs text-gray-500">Invoice diproses ke pranota terlebih dahulu sebelum pembayaran.</p>

        @if(in_array($invoice->jenis_biaya, ['buruh', 'trucking', 'tally', 'forklift', 'delivery_terminal', 'stripping']))
            @include('invoice-atb._buruh-voyage')
        @endif
        @if($isPelindo)
            @include('biaya-kapal.create._section-pelindo')
            <input id="pelindo_nominal" type="hidden">
        @elseif(in_array($invoice->jenis_biaya, ['buruh', 'delivery_terminal', 'stripping']))
            @include('invoice-atb._buruh-items')
        @elseif($invoice->jenis_biaya === 'trucking')
            @include('invoice-atb._trucking-items')
        @elseif($invoice->jenis_biaya === 'tally')
            @include('invoice-atb._tally-items')
        @elseif($invoice->jenis_biaya === 'forklift')
            @include('invoice-atb._forklift-items')
        @elseif($invoice->jenis_biaya === 'service_forklift')
            @include('invoice-atb._repair-items')
        @elseif($invoice->jenis_biaya === 'gaji_karyawan')
            @include('invoice-atb._salary-items')
        @else
        <div class="mt-7 flex items-center justify-between gap-2">
            <h2 class="text-lg font-semibold">Rincian Invoice</h2>
            <button id="add-item" type="button" class="rounded border border-pink-600 px-3 py-2 text-sm text-pink-700 hover:bg-pink-50">Tambah Rincian</button>
        </div>
        <div id="items" class="mt-3 space-y-3">
            @foreach(old('items') ?: ($editing && $invoice->items->isNotEmpty() ? $invoice->items->map(fn ($item) => $item->only(['uraian', 'jumlah', 'satuan', 'harga_satuan']))->toArray() : [['uraian' => '', 'jumlah' => 1, 'satuan' => '', 'harga_satuan' => '']]) as $index => $row)
                <div class="item-row grid gap-3 rounded border bg-gray-50 p-3 md:grid-cols-12">
                    <div class="md:col-span-5"><label class="block text-xs font-medium">Uraian *</label><input name="items[{{ $index }}][uraian]" value="{{ $row['uraian'] ?? '' }}" required maxlength="255" class="w-full rounded border-gray-300 text-sm"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-medium">Jumlah *</label><input name="items[{{ $index }}][jumlah]" value="{{ $row['jumlah'] ?? 1 }}" type="number" min="0.01" step="0.01" required class="w-full rounded border-gray-300 text-sm"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-medium">Satuan</label><input name="items[{{ $index }}][satuan]" value="{{ $row['satuan'] ?? '' }}" maxlength="50" class="w-full rounded border-gray-300 text-sm"></div>
                    <div class="md:col-span-2"><label class="block text-xs font-medium">Harga Satuan *</label><input name="items[{{ $index }}][harga_satuan]" value="{{ $row['harga_satuan'] ?? '' }}" type="number" min="0" step="0.01" required class="w-full rounded border-gray-300 text-sm"></div>
                    <div class="flex items-end md:col-span-1"><button type="button" class="remove-item rounded px-2 py-2 text-sm text-red-700 hover:bg-red-50" aria-label="Hapus rincian">Hapus</button></div>
                </div>
            @endforeach
        </div>
        <div class="mt-3 text-right text-sm font-semibold">Perkiraan total: <span id="estimated-total">Rp 0,00</span></div>
        @endif
        <div class="mt-5">
            <label for="catatan" class="mb-1 block text-sm font-medium">Catatan</label>
            <textarea id="catatan" name="catatan" rows="3" class="w-full rounded border-gray-300 text-sm">{{ old('catatan', $invoice->catatan) }}</textarea>
        </div>
        <div class="mt-6 flex justify-end gap-2">
            <a href="{{ route('invoice-atb.index') }}" class="rounded border px-4 py-2 text-sm">Batal</a>
            <button id="invoice-save" type="submit" class="rounded bg-pink-600 px-4 py-2 text-sm font-medium text-white hover:bg-pink-700 disabled:opacity-50">Simpan Invoice</button>
        </div>
    </form>
</div>

@if(!$isPelindo && !in_array($invoice->jenis_biaya, ['buruh', 'trucking', 'tally', 'forklift', 'gaji_karyawan', 'service_forklift', 'delivery_terminal', 'stripping']))
<script>
document.addEventListener('DOMContentLoaded', () => {
    const items = document.getElementById('items');
    const total = document.getElementById('estimated-total');
    let nextIndex = [...items.querySelectorAll('input[name^="items["]')].reduce((maxIndex, input) => {
        const match = input.name.match(/^items\[(\d+)\]/);
        return match ? Math.max(maxIndex, Number(match[1])) : maxIndex;
    }, -1) + 1;
    const updateTotal = () => {
        let amount = 0;
        items.querySelectorAll('.item-row').forEach(row => {
            const quantity = Number(row.querySelector('[name$="[jumlah]"]').value) || 0;
            const price = Number(row.querySelector('[name$="[harga_satuan]"]').value) || 0;
            amount += Math.round(quantity * price * 100) / 100;
        });
        total.textContent = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(amount);
    };
    document.getElementById('add-item').addEventListener('click', () => {
        if (items.querySelectorAll('.item-row').length >= 50) return;
        const row = items.querySelector('.item-row').cloneNode(true);
        row.querySelectorAll('input').forEach(input => {
            input.name = input.name.replace(/items\[\d+\]/, `items[${nextIndex}]`);
            input.value = input.name.endsWith('[jumlah]') ? '1' : '';
        });
        nextIndex++;
        items.appendChild(row);
        updateTotal();
    });
    items.addEventListener('click', event => {
        if (!event.target.classList.contains('remove-item')) return;
        if (items.querySelectorAll('.item-row').length <= 1) return;
        event.target.closest('.item-row').remove();
        updateTotal();
    });
    items.addEventListener('input', updateTotal);
    updateTotal();
});
</script>
@elseif($isPelindo)
<script>
    const selectedJenisBiaya = { nama: 'Tagihan Pelindo' };
    const jenisBiayaSelect = document.createElement('select');
    jenisBiayaSelect.add(new Option('Pelindo', 'pelindo', true, true));
    const nominalInput = document.getElementById('pelindo_nominal');
    const wrapper = document.getElementById('pelindo_wrapper');
    wrapper.classList.remove('hidden');
    wrapper.querySelectorAll('input, select').forEach(input => input.disabled = false);
    @include('biaya-kapal.create._js-pelindo')
</script>
@endif
@endsection
