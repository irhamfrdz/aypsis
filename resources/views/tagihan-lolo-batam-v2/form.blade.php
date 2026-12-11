@extends('layouts.app')
@section('title', 'Input Tagihan LOLO Batam Ver2')
@section('page_title', 'Tagihan LOLO Batam Ver2')
@section('content')
<style>
    .lolo-v2-form { max-width: 1280px; margin: 0 auto; padding: 24px; color: #334155; }
    .lolo-v2-form .lf-header { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
    .lolo-v2-form .lf-eyebrow { margin-bottom: 6px; color: #6366f1; font-size: 10px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
    .lolo-v2-form h1 { color: #0f172a; font-size: 22px; font-weight: 700; line-height: 1.4; }
    .lolo-v2-form .lf-description { margin-top: 6px; color: #64748b; font-size: 13px; line-height: 1.6; }
    .lolo-v2-form .lf-card { margin-bottom: 20px; overflow: hidden; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 1px 3px rgb(15 23 42 / 4%); }
    .lolo-v2-form .lf-section-head { display: flex; align-items: center; gap: 12px; padding: 20px 24px; border-bottom: 1px solid #e2e8f0; }
    .lolo-v2-form .lf-section-icon { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 38px; height: 38px; border-radius: 11px; background: #eef2ff; color: #4f46e5; }
    .lolo-v2-form h2 { color: #0f172a; font-size: 14px; font-weight: 700; }
    .lolo-v2-form .lf-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; padding: 24px; }
    .lolo-v2-form .lf-fields > label { display: block; min-width: 0; color: #475569; font-size: 12px; font-weight: 600; }
    .lolo-v2-form input:not([type="hidden"]),
    .lolo-v2-form select,
    .lolo-v2-form textarea { min-height: 42px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: #334155; font-size: 13px; font-weight: 400; line-height: 1.5; }
    .lolo-v2-form .lf-fields input,
    .lolo-v2-form .lf-fields textarea { display: block; width: 100%; margin-top: 8px; }
    .lolo-v2-form textarea { min-height: 88px; resize: vertical; }
    .lolo-v2-form input:focus,
    .lolo-v2-form select:focus,
    .lolo-v2-form textarea:focus { outline: 3px solid #e0e7ff; border-color: #818cf8; }
    .lolo-v2-form input::placeholder { color: #94a3b8; }
    .lolo-v2-form input[readonly] { background: #f8fafc; color: #64748b; cursor: default; }
    .lolo-v2-form .lf-required { color: #e11d48; }
    .lolo-v2-form .lf-error { margin-bottom: 20px; padding: 16px 20px; border: 1px solid #fecdd3; border-radius: 12px; background: #fff1f2; color: #be123c; font-size: 13px; line-height: 1.7; }
    .lolo-v2-form .lf-error ul { margin-top: 6px; padding-left: 20px; list-style: disc; }
    .lolo-v2-form .lf-table-scroll { overflow-x: auto; }
    .lolo-v2-form table { width: 100%; min-width: 1140px; border-collapse: collapse; font-size: 13px; }
    .lolo-v2-form th { padding: 14px 12px; border-bottom: 1px solid #e2e8f0; background: #f8fafc; color: #64748b; font-size: 10px; font-weight: 700; letter-spacing: .04em; text-align: left; text-transform: uppercase; white-space: nowrap; }
    .lolo-v2-form td { padding: 16px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .lolo-v2-form th:first-child, .lolo-v2-form td:first-child { padding-left: 24px; }
    .lolo-v2-form th:last-child, .lolo-v2-form td:last-child { padding-right: 24px; }
    .lolo-v2-form tbody tr:hover { background: #fafbff; }
    .lolo-v2-form [data-field="tarif"] { width: 140px; text-align: right; }
    .lolo-v2-form [data-field="jumlah"] { width: 80px; text-align: center; }
    .lolo-v2-form [data-field="nomor_kontainer"] { text-transform: uppercase; }
    .lolo-v2-form .select2-container { min-width: 210px; }
    .lolo-v2-form .select2-container--default .select2-selection--single { height: 42px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; }
    .lolo-v2-form .select2-container--default .select2-selection--single .select2-selection__rendered { padding: 6px 32px 6px 12px; color: #334155; font-size: 13px; line-height: 28px; }
    .lolo-v2-form .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; right: 6px; }
    .lolo-v2-form .select2-container--focus .select2-selection--single { border-color: #818cf8; outline: 3px solid #e0e7ff; }
    .lolo-v2-form .row-total { min-width: 130px; text-align: right; color: #4338ca; font-weight: 700; font-variant-numeric: tabular-nums; }
    .lolo-v2-form .remove-item { display: inline-flex; align-items: center; justify-content: center; min-height: 38px; padding: 8px 10px; border: 1px solid #fecdd3; border-radius: 8px; background: #fff1f2; color: #be123c; font-size: 12px; }
    .lolo-v2-form .remove-item:hover { background: #ffe4e6; }
    .lolo-v2-form .lf-detail-actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 24px; }
    .lolo-v2-form .lf-button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 42px; padding: 10px 16px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; color: #475569; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; }
    .lolo-v2-form .lf-button:hover { background: #f8fafc; }
    .lolo-v2-form .lf-button:focus-visible, .lolo-v2-form .remove-item:focus-visible { outline: 3px solid #c7d2fe; outline-offset: 2px; }
    .lolo-v2-form .lf-primary { border-color: #4f46e5; background: #4f46e5; color: #fff; }
    .lolo-v2-form .lf-primary:hover { background: #4338ca; }
    .lolo-v2-form .lf-add { border-color: #c7d2fe; background: #eef2ff; color: #4338ca; }
    .lolo-v2-form .lf-summary { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 22px 24px; border-top: 1px solid #e0e7ff; background: #eef2ff; }
    .lolo-v2-form .lf-summary-label { color: #4338ca; font-size: 12px; font-weight: 700; }
    .lolo-v2-form .lf-grand-total { color: #312e81; font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
    .lolo-v2-form .lf-footer { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 20px 24px; }
    .lolo-v2-form .lf-footer-actions { display: flex; gap: 10px; }
    @media (max-width: 639px) {
        .lolo-v2-form { padding: 16px 12px; }
        .lolo-v2-form h1 { font-size: 19px; }
        .lolo-v2-form .lf-header { align-items: flex-start; flex-direction: column; }
        .lolo-v2-form .lf-fields { grid-template-columns: minmax(0, 1fr); padding: 18px; gap: 16px; }
        .lolo-v2-form .lf-section-head, .lolo-v2-form .lf-detail-actions, .lolo-v2-form .lf-summary, .lolo-v2-form .lf-footer { padding: 18px; }
        .lolo-v2-form .lf-detail-actions, .lolo-v2-form .lf-summary, .lolo-v2-form .lf-footer { align-items: stretch; flex-direction: column; gap: 12px; }
        .lolo-v2-form .lf-footer-actions > * { flex: 1; }
        .lolo-v2-form .lf-grand-total { font-size: 22px; }
    }
</style>
<div class="lolo-v2-form">
    <div class="lf-header">
        <div><p class="lf-eyebrow">Operasional Batam / Tagihan Manual</p><h1>{{ $tagihan->exists ? 'Edit' : 'Tambah' }} Tagihan LOLO Batam Ver2</h1><p class="lf-description">Lengkapi informasi tagihan dan rincian biaya LOLO di bawah ini.</p></div>
        <a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="lf-button"><i class="fas fa-arrow-left" aria-hidden="true"></i> Daftar Tagihan</a>
    </div>
    @if($errors->any())<div class="lf-error" role="alert"><strong>Periksa kembali data berikut:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $tagihan->exists ? route('tagihan-lolo-batam-v2.update', $tagihan) : route('tagihan-lolo-batam-v2.store') }}">
        @csrf
        @if($tagihan->exists)@method('PUT')@endif
        <section class="lf-card" aria-labelledby="info-tagihan-title">
        <div class="lf-section-head"><span class="lf-section-icon"><i class="fas fa-file-invoice" aria-hidden="true"></i></span><div><h2 id="info-tagihan-title">Informasi Tagihan</h2><p class="lf-description">Kolom bertanda <span class="lf-required">*</span> wajib diisi.</p></div></div>
        <div class="lf-fields">
            <label>Nomor Tagihan<input readonly aria-readonly="true" value="{{ $tagihan->exists ? $tagihan->nomor_tagihan : 'Otomatis saat disimpan' }}" class="block border rounded p-2 w-full"><span class="lf-description" style="display: block;">{{ $tagihan->exists ? 'Nomor tagihan tetap saat data diperbarui.' : 'Format: LB2-YYYYMM-000001, sesuai bulan tanggal tagihan.' }}</span></label>
            <label>Tanggal Tagihan <span class="text-red-600">*</span><input required type="date" name="tanggal_tagihan" value="{{ old('tanggal_tagihan', $tagihan->tanggal_tagihan?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="block border rounded p-2 w-full"></label>
            <label>Keterangan<textarea name="keterangan" maxlength="10000" class="block border rounded p-2 w-full">{{ old('keterangan', $tagihan->keterangan) }}</textarea></label>
        </div>
        </section>
        <section class="lf-card" aria-labelledby="rincian-lolo-title">
            @if(!$tagihan->exists)
            <div class="p-4 border-b bg-green-50">
                <label for="lolo-excel" class="block text-sm font-semibold mb-2">Import Excel Rincian LOLO</label>
                <div class="flex flex-wrap items-center gap-3">
                    <input id="lolo-excel" type="file" accept=".xlsx,.xls" class="text-sm max-w-full">
                    <button type="button" id="import-lolo-excel" class="lf-button">Import Excel</button>
                    <a href="{{ route('tagihan-lolo-batam-v2.items.template') }}" class="text-sm underline">Download Template</a>
                </div>
                <p class="text-xs text-gray-600 mt-2">Data Excel ditambahkan ke rincian form dan disimpan setelah klik Simpan Tagihan. Maksimal total 100 rincian, file .xlsx/.xls 5 MB. Tarif kosong menjadi Rp1.800, jumlah kosong menjadi 1. Tanggal: YYYY-MM-DD atau tanggal Excel. Operator opsional: isi ID yang tercantum di pilihan operator. Hapus baris contoh pada template.</p>
                <p id="import-lolo-status" role="status" class="text-sm mt-2"></p>
            </div>
            @endif
            <div class="lf-section-head"><span class="lf-section-icon"><i class="fas fa-cubes" aria-hidden="true"></i></span><div><h2 id="rincian-lolo-title">Rincian LOLO</h2><p class="lf-description">Isi tarif dalam angka, contoh 125000 atau 125000.50. Total = tarif &times; jumlah.</p></div></div>
            <div class="lf-table-scroll" tabindex="0" role="region" aria-label="Rincian LOLO, gulir untuk melihat seluruh kolom"><table><thead><tr><th scope="col">Kontainer *</th><th scope="col">Size</th><th scope="col">Tanggal LOLO *</th><th scope="col">Operator</th><th scope="col" style="text-align: right;">Tarif (Rp) *</th><th scope="col" style="text-align: center;">Jumlah *</th><th scope="col" style="text-align: right;">Total (Rp)</th><th scope="col">Aksi</th></tr></thead><tbody id="lolo-items"></tbody></table></div>
            <div class="lf-detail-actions"><button type="button" id="add-item" class="lf-button lf-add"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Rincian</button><span class="lf-description" style="margin: 0;">Maksimal 100 rincian per tagihan.</span></div>
            <div class="lf-summary"><div><p class="lf-summary-label">GRAND TOTAL</p><p class="lf-description">Jumlah seluruh biaya pada rincian LOLO.</p></div><div class="lf-grand-total" role="status" aria-live="polite">Rp <span id="grand-total">0</span></div></div>
        </section>
        <div class="lf-card lf-footer"><p class="lf-description" style="margin: 0;">Pastikan data dan rincian biaya sudah sesuai sebelum menyimpan.</p><div class="lf-footer-actions"><a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="lf-button">Kembali</a><button type="submit" class="lf-button lf-primary"><i class="fas fa-save" aria-hidden="true"></i> Simpan Tagihan</button></div></div>
    </form>
</div>
<template id="item-template">
    <tr class="lolo-row">
        <td class="p-1"><select data-field="nomor_kontainer" required aria-label="Nomor kontainer" style="width: 230px;"><option value="">Pilih kontainer...</option></select></td>
        <td class="p-1"><select data-field="size" aria-label="Size kontainer" class="border rounded p-2"><option value="">-</option><option>20</option><option>40</option><option>45</option></select></td>
        <td class="p-1"><input data-field="tanggal_lolo" type="date" required aria-label="Tanggal LOLO" class="border rounded p-2"></td>
        <td class="p-1"><select data-field="operator_karyawan_id" aria-label="Operator LOLO" class="border rounded p-2" style="min-width: 180px;">
            <option value="">Pilih operator...</option>
            @foreach($operators as $operator)
                <option value="{{ $operator->id }}">{{ $operator->nama_lengkap }} (#{{ $operator->id }})</option>
            @endforeach
        </select></td>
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
            const defaults = {jumlah: 1, tarif: 1800};
            let value = data[input.dataset.field] ?? defaults[input.dataset.field] ?? '';
            if (input.dataset.field === 'tanggal_lolo') value = String(value).slice(0, 10);
            if (input.dataset.field === 'nomor_kontainer' && value) {
                input.add(new Option(value, value, true, true));
            } else {
                if (input.dataset.field === 'operator_karyawan_id' && value && !Array.from(input.options).some(option => option.value === String(value))) {
                    input.add(new Option(`${data.operator || 'Operator'} (#${value})`, value));
                }
                input.value = value;
            }
        });
        nextIndex++;
        row.querySelector('.remove-item').addEventListener('click', () => {
            if (body.children.length > 1) {
                window.jQuery(row.querySelector('[data-field="nomor_kontainer"]')).select2('destroy');
                row.remove(); calculate();
            }
        });
        body.appendChild(row);
        const select = window.jQuery(row.querySelector('[data-field="nomor_kontainer"]'));
        select.select2({
            placeholder: 'Cari nomor kontainer...',
            allowClear: true,
            width: '230px',
            tags: false,
            ajax: {
                url: {{ Illuminate\Support\Js::from(route('tagihan-lolo-batam-v2.kontainers', [], false)) }},
                dataType: 'json',
                delay: 250,
                data: params => ({q: params.term || '', page: params.page || 1}),
                processResults: data => data,
            },
            language: {
                searching: () => 'Mencari kontainer...',
                noResults: () => 'Kontainer tidak ditemukan.',
                errorLoading: () => 'Gagal memuat kontainer. Silakan coba lagi.',
                loadingMore: () => 'Memuat kontainer lainnya...',
            },
        });
        select.on('select2:select', event => {
            const size = String(event.params.data.ukuran || '').replace(/\D/g, '');
            if (['20', '40', '45'].includes(size)) row.querySelector('[data-field="size"]').value = size;
        });
        calculate();
    }
    Object.values(initial).forEach(add);
    if (!body.children.length) add();
    document.getElementById('add-item').addEventListener('click', () => add());
    document.getElementById('import-lolo-excel')?.addEventListener('click', async function() {
        const status = document.getElementById('import-lolo-status');
        const file = document.getElementById('lolo-excel').files[0];
        status.textContent = '';
        if (!file) { status.textContent = 'Pilih file Excel terlebih dahulu.'; return; }
        const formData = new FormData();
        formData.append('file_excel', file);
        formData.append('_token', document.querySelector('#add-item').closest('form').querySelector('[name="_token"]').value);
        this.disabled = true;
        status.textContent = 'Membaca Excel...';
        try {
            const response = await fetch({{ Illuminate\Support\Js::from(route('tagihan-lolo-batam-v2.items.import', [], false)) }}, {
                method: 'POST', headers: {Accept: 'application/json'}, body: formData,
            });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Import gagal.');
            const emptyRows = Array.from(body.children).filter(row => !row.querySelector('[data-field="nomor_kontainer"]').value);
            if (body.children.length - emptyRows.length + result.items.length > 100) throw new Error('Total rincian setelah import melebihi 100.');
            emptyRows.forEach(row => {
                window.jQuery(row.querySelector('[data-field="nomor_kontainer"]')).select2('destroy');
                row.remove();
            });
            result.items.forEach(add);
            status.textContent = `${result.items.length} rincian berhasil dimuat. Periksa lalu klik Simpan Tagihan.`;
            document.getElementById('lolo-excel').value = '';
        } catch (error) {
            status.textContent = error.message || 'Import gagal. Silakan coba lagi.';
        } finally {
            this.disabled = false;
        }
    });
    body.addEventListener('input', calculate);
});
</script>
@endsection
