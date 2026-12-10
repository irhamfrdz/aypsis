@extends('layouts.app')
@section('title', 'Input Tagihan LOLO Batam Ver2')
@section('page_title', 'Tagihan LOLO Batam Ver2')
@section('content')
<div class="max-w-7xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-5">{{ $tagihan->exists ? 'Edit' : 'Tambah' }} Tagihan LOLO Batam Ver2</h1>
    @if($errors->any())<div class="bg-red-100 p-4 mb-4 rounded"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $tagihan->exists ? route('tagihan-lolo-batam-v2.update', $tagihan) : route('tagihan-lolo-batam-v2.store') }}" class="bg-white border rounded p-5">
        @csrf
        @if($tagihan->exists)@method('PUT')@endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <label>Nomor Tagihan <span class="text-red-600">*</span><input required maxlength="100" name="nomor_tagihan" value="{{ old('nomor_tagihan', $tagihan->nomor_tagihan) }}" class="block border rounded p-2 w-full"></label>
            <label>Tanggal Tagihan <span class="text-red-600">*</span><input required type="date" name="tanggal_tagihan" value="{{ old('tanggal_tagihan', $tagihan->tanggal_tagihan?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="block border rounded p-2 w-full"></label>
            @foreach(['vendor' => 'Vendor / Penerima Tagihan', 'kapal' => 'Kapal', 'voyage' => 'Voyage'] as $field => $label)
                <label>{{ $label }} {{ $field === 'vendor' ? '*' : '' }}<input {{ $field === 'vendor' ? 'required' : '' }} maxlength="255" name="{{ $field }}" value="{{ old($field, $tagihan->$field) }}" class="block border rounded p-2 w-full"></label>
            @endforeach
            <label>Keterangan<textarea name="keterangan" maxlength="10000" class="block border rounded p-2 w-full">{{ old('keterangan', $tagihan->keterangan) }}</textarea></label>
        </div>
        <h2 class="font-bold mb-2">Rincian LOLO</h2>
        <p class="text-sm text-gray-500 mb-3">Isi tarif dalam angka, contoh 125000 atau 125000.50. Total = tarif × jumlah.</p>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr><th>Kontainer *</th><th>Size</th><th>Tanggal LOLO *</th><th>Kegiatan *</th><th>Tarif (Rp) *</th><th>Jumlah *</th><th>Total (Rp)</th><th></th></tr></thead><tbody id="lolo-items"></tbody></table></div>
        <button type="button" id="add-item" class="text-blue-600 my-4">+ Tambah Rincian</button>
        <div class="text-right font-bold mb-6">Grand Total: Rp <span id="grand-total">0</span></div>
        <div class="flex gap-3"><button class="bg-blue-600 text-white px-5 py-2 rounded">Simpan</button><a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="border px-5 py-2 rounded">Kembali</a></div>
    </form>
</div>
<template id="item-template">
    <tr class="lolo-row">
        <td class="p-1"><input data-field="nomor_kontainer" required maxlength="100" aria-label="Nomor kontainer" class="border rounded p-2 w-40"></td>
        <td class="p-1"><select data-field="size" aria-label="Size kontainer" class="border rounded p-2"><option value="">-</option><option>20</option><option>40</option><option>45</option></select></td>
        <td class="p-1"><input data-field="tanggal_lolo" type="date" required aria-label="Tanggal LOLO" class="border rounded p-2"></td>
        <td class="p-1"><input data-field="kegiatan" required maxlength="255" aria-label="Kegiatan" class="border rounded p-2 w-40"></td>
        <td class="p-1"><input data-field="tarif" type="number" min="0" max="999999999" step="0.01" required aria-label="Tarif" class="border rounded p-2 w-36"></td>
        <td class="p-1"><input data-field="jumlah" type="number" min="1" max="1000" step="1" required aria-label="Jumlah" class="border rounded p-2 w-20"></td>
        <td class="p-2 whitespace-nowrap row-total">0</td><td><button type="button" class="remove-item text-red-600 p-2">Hapus</button></td>
    </tr>
</template>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const body = document.getElementById('lolo-items');
    const initial = {{ Illuminate\Support\Js::from(old('items', $tagihan->exists ? $tagihan->items->toArray() : [['jumlah' => 1, 'tanggal_lolo' => now()->format('Y-m-d')]])) }};
    const money = new Intl.NumberFormat('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let nextIndex = 0;
    function calculate() {
        let totalCents = 0;
        body.querySelectorAll('.lolo-row').forEach(row => {
            const cents = Math.round(Number(row.querySelector('[data-field="tarif"]').value || 0) * 100) * Number(row.querySelector('[data-field="jumlah"]').value || 0);
            row.querySelector('.row-total').textContent = money.format(cents / 100);
            totalCents += cents;
        });
        document.getElementById('grand-total').textContent = money.format(totalCents / 100);
    }
    function add(data = {}) {
        if (body.children.length >= 100) return;
        const row = document.getElementById('item-template').content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[data-field]').forEach(input => {
            input.name = `items[${nextIndex}][${input.dataset.field}]`;
            let value = data[input.dataset.field] ?? (input.dataset.field === 'jumlah' ? 1 : '');
            if (input.dataset.field === 'tanggal_lolo') value = String(value).slice(0, 10);
            input.value = value;
        });
        nextIndex++;
        row.querySelector('.remove-item').addEventListener('click', () => {
            if (body.children.length > 1) { row.remove(); calculate(); }
        });
        body.appendChild(row);
        calculate();
    }
    Object.values(initial).forEach(add);
    if (!body.children.length) add();
    document.getElementById('add-item').addEventListener('click', () => add());
    body.addEventListener('input', calculate);
});
</script>
@endsection
