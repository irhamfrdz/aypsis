@extends('layouts.app')

@section('title', 'Tambah Data Premi ABK')
@section('page_title', 'Tambah Data Premi ABK')

@push('styles')
<style>
    .premi-card select[data-field="karyawan_id"] + .select2-container .select2-selection--single {
        height: 42px;
        border-color: #cbd5e1;
        border-radius: 0.5rem;
    }
    .premi-card select[data-field="karyawan_id"] + .select2-container .select2-selection__rendered {
        line-height: 40px;
        font-size: 0.875rem;
    }
    .premi-card select[data-field="karyawan_id"] + .select2-container .select2-selection__arrow { height: 40px; }
</style>
@endpush

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8">
    <a href="{{ route('rekap-premi-abk.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-700"><i class="fas fa-arrow-left" aria-hidden="true"></i>Kembali ke rekap premi</a>
    <h1 class="text-2xl font-bold text-slate-900">Tambah Data Premi ABK</h1>
    <p class="mt-1 mb-6 text-sm text-slate-600">Isi satu atau beberapa premi sekaligus. Gunakan Tambah Baris Premi untuk menambahkan catatan berikutnya. Kolom bertanda * wajib diisi.</p>
    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @include('rekap-premi-abk.partials.clipboard-import')
    <form method="POST" action="{{ route('rekap-premi-abk.store') }}" id="premi-form">
        @csrf
        @php($premiRows = old('premis', [[]]))
        @php($premiRows = is_array($premiRows) && count($premiRows) ? $premiRows : [[]])
        <div id="premi-list" class="space-y-6">
            @foreach($premiRows as $index => $premi)
                @include('rekap-premi-abk.partials.premi-fields', ['index' => $index, 'premi' => is_array($premi) ? $premi : []])
            @endforeach
        </div>
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
            <button id="add-premi" type="button" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-100 disabled:opacity-50"><i class="fas fa-plus" aria-hidden="true"></i>Tambah Baris Premi</button>
            <p class="text-xs text-slate-500">Maksimal 50 premi dalam sekali simpan.</p>
        </div>
        <div class="mt-6 rounded-xl border border-blue-200 bg-blue-50 p-5" aria-live="polite">
            <p class="text-sm text-blue-700"><span id="premi-count">1</span> premi akan disimpan</p>
            <p class="mt-1 text-xl font-bold text-blue-900">Total: <span id="premi-total">Rp 0,00</span></p>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-3 rounded-b-xl border-t border-slate-200 bg-slate-50 px-6 py-4">
            <a href="{{ route('rekap-premi-abk.index') }}" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700" id="save-premis">Simpan Semua Premi</button>
        </div>
    </form>
    <template id="premi-template">
        @include('rekap-premi-abk.partials.premi-fields', ['index' => '__INDEX__', 'premi' => []])
    </template>
</div>
@endsection

@push('scripts')
<script type="module">
import { clipboardHeader, parseClipboard } from @json(asset('js/premi-abk-clipboard.js'));
(() => {
    const form = document.getElementById('premi-form');
    const list = document.getElementById('premi-list');
    const addButton = document.getElementById('add-premi');
    let nextIndex = Math.max(-1, ...Array.from(list.children, card => Number(card.dataset.index) || 0)) + 1;
    const cards = () => Array.from(list.querySelectorAll('.premi-card'));
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' });

    function updateSummary() {
        const entries = cards();
        let total = 0;
        entries.forEach((card, position) => {
            card.querySelector('.premi-number').textContent = position + 1;
            const remove = card.querySelector('.remove-premi');
            remove.disabled = entries.length === 1;
            remove.setAttribute('aria-label', `Hapus premi ${position + 1}`);
            // Sum in cents so ordinary rupiah decimals remain exact.
            total += Math.round((Number(card.querySelector('[data-field="jumlah"]').value) || 0) * 100);
        });
        document.getElementById('premi-count').textContent = entries.length;
        document.getElementById('premi-total').textContent = currency.format(total / 100);
        addButton.disabled = entries.length >= 50;
    }

    function initCard(card) {
        const abkSelect = card.querySelector('[data-field="karyawan_id"]');
        function updateAbk() {
            const selected = abkSelect.selectedOptions[0];
            card.querySelector('[data-field="nik"]').value = selected?.dataset.nik || '';
            card.querySelector('[data-field="bagian"]').value = selected?.dataset.pekerjaan || '';
        }
        if (window.jQuery && jQuery.fn.select2) {
            jQuery(abkSelect).select2({
                width: '100%', placeholder: '-- Pilih ABK --', allowClear: true,
                minimumResultsForSearch: 0,
                language: { noResults: () => 'ABK tidak ditemukan', searching: () => 'Mencari ABK...' },
            }).on('change', updateAbk);
        } else {
            abkSelect.addEventListener('change', updateAbk);
        }
        updateAbk();
        const dateInput = card.querySelector('[data-field="tanggal"]');
        function updateMasa() {
            card.querySelector('[data-field="masa"]').value = dateInput.value ? Number(dateInput.value.split('-')[1]) || '' : '';
        }
        dateInput.addEventListener('input', updateMasa);
        dateInput.addEventListener('change', updateMasa);
        updateMasa();
        card.querySelector('[data-field="jumlah"]').addEventListener('input', updateSummary);
        card.querySelector('.remove-premi').addEventListener('click', () => {
            if (cards().length === 1) return;
            if (window.jQuery && jQuery.fn.select2) jQuery(abkSelect).select2('destroy');
            card.remove();
            updateSummary();
        });
    }

    function appendCard(values = {}) {
        const html = document.getElementById('premi-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        list.insertAdjacentHTML('beforeend', html);
        const card = list.lastElementChild;
        Object.entries(values).forEach(([key, value]) => {
            const input = card.querySelector(`[data-field="${key}"]`);
            if (input) input.value = value;
        });
        initCard(card);
        return card;
    }

    const pasteInput = document.getElementById('premi-paste-input');
    const pasteStatus = document.getElementById('clipboard-status');
    const applyPaste = document.getElementById('apply-premi-paste');
    const preview = document.getElementById('clipboard-preview');
    const previewBody = document.getElementById('clipboard-preview-body');
    const abks = Array.from(list.querySelector('[data-field="karyawan_id"]').options)
        .filter(option => option.value)
        .map(option => ({id: option.value, nik: option.dataset.nik, nama: option.dataset.nama}));
    const defaultDate = document.getElementById('premi-template').content.querySelector('[data-field="tanggal"]').value;
    const isBlank = card => ['karyawan_id', 'jumlah', 'no_kbj', 'nama_kapal', 'keterangan'].every(key => !card.querySelector(`[data-field="${key}"]`).value.trim())
        && card.querySelector('[data-field="tanggal"]').value === defaultDate;
    let parsedRows = [];

    function showPasteStatus(message, error = false) {
        pasteStatus.textContent = message;
        pasteStatus.className = 'mt-2 text-sm ' + (error ? 'text-red-700' : 'text-slate-600');
    }

    function reviewPaste() {
        parsedRows = [];
        previewBody.replaceChildren();
        preview.classList.add('hidden');
        applyPaste.disabled = true;
        if (!pasteInput.value.trim()) {
            showPasteStatus('Pratinjau akan muncul setelah data ditempel.');
            return;
        }
        try {
            parsedRows = parseClipboard(pasteInput.value, abks);
            parsedRows.forEach(row => {
                const tr = document.createElement('tr');
                const values = [row.number, row.abk ? `${row.abk.nama} (${row.abk.nik})` : row.identity,
                    row.errors.length ? row.values.jumlah : currency.format(Number(row.values.jumlah)), row.values.tanggal,
                    row.values.no_kbj, row.values.nama_kapal, row.values.keterangan || '-',
                    row.errors.length ? row.errors.join(' ') : 'Siap dimasukkan'];
                values.forEach((value, index) => {
                    const td = document.createElement('td');
                    td.className = 'px-3 py-3 align-top ' + (index === 7 ? 'min-w-48 ' + (row.errors.length ? 'text-red-700' : 'text-emerald-700') : 'whitespace-pre-wrap break-words text-slate-700');
                    td.textContent = String(value);
                    tr.appendChild(td);
                });
                previewBody.appendChild(tr);
            });
            preview.classList.remove('hidden');
            const invalid = parsedRows.filter(row => row.errors.length).length;
            applyPaste.disabled = invalid > 0;
            showPasteStatus(invalid ? `${invalid} dari ${parsedRows.length} baris perlu diperbaiki. Perbaiki data di Excel atau kolom tempelan, lalu periksa kembali.` : `${parsedRows.length} premi siap dimasukkan ke formulir.`, invalid > 0);
        } catch (error) {
            showPasteStatus(error.message, true);
        }
    }
    pasteInput.addEventListener('input', reviewPaste);
    document.getElementById('clear-premi-paste').addEventListener('click', () => {
        pasteInput.value = '';
        reviewPaste();
    });
    document.getElementById('copy-premi-format').addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(clipboardHeader);
            showPasteStatus('Judul kolom disalin. Tempel ke Excel, isi data, lalu salin kembali ke sini.');
        } catch {
            const formatText = document.getElementById('premi-format-text');
            document.getElementById('copy-format-fallback').classList.remove('hidden');
            formatText.value = clipboardHeader;
            formatText.focus();
            formatText.select();
            showPasteStatus('Salin judul kolom yang ditampilkan dengan Ctrl+C.');
        }
    });
    applyPaste.addEventListener('click', () => {
        reviewPaste();
        if (!parsedRows.length || applyPaste.disabled) return;
        const emptyCards = cards().filter(isBlank);
        if (cards().length - emptyCards.length + parsedRows.length > 50) {
            showPasteStatus('Jumlah isian dan data tempelan melebihi 50 premi. Kurangi baris sebelum melanjutkan.', true);
            return;
        }
        // Preserve filled cards; only replace unused blank cards.
        emptyCards.forEach(card => {
            const select = card.querySelector('[data-field="karyawan_id"]');
            if (window.jQuery && jQuery.fn.select2) jQuery(select).select2('destroy');
            card.remove();
        });
        const count = parsedRows.length;
        parsedRows.forEach(row => appendCard(row.values));
        updateSummary();
        pasteInput.value = '';
        reviewPaste();
        showPasteStatus(`${count} premi ditambahkan ke formulir. Periksa isian, lalu klik Simpan Semua Premi.`);
        list.scrollIntoView({behavior: 'smooth', block: 'start'});
    });

    cards().forEach(initCard);
    updateSummary();
    addButton.addEventListener('click', () => {
        if (cards().length >= 50) return;
        const card = appendCard();
        updateSummary();
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        card.querySelector('[data-field="karyawan_id"]').focus({ preventScroll: true });
    });
    form.addEventListener('submit', event => {
        if (pasteInput.value.trim()) {
            event.preventDefault();
            showPasteStatus('Data tempelan belum dimasukkan. Klik Masukkan ke Formulir atau Bersihkan Tempelan sebelum menyimpan.', true);
            pasteInput.focus();
            return;
        }
        const saveButton = document.getElementById('save-premis');
        saveButton.disabled = true;
        saveButton.textContent = 'Menyimpan...';
    });
    window.addEventListener('pageshow', () => {
        const saveButton = document.getElementById('save-premis');
        saveButton.disabled = false;
        saveButton.textContent = 'Simpan Semua Premi';
    });
})();
</script>
@endpush
