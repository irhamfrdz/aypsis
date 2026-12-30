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
    <p class="mt-1 mb-6 text-sm text-slate-600">Seluruh detail premi dikumpulkan menjadi satu rekap per tanggal rekap. Jika tanggal tersebut sudah ada, detail baru otomatis ditambahkan ke rekap yang sama. Gunakan Tambah Baris Premi untuk menambahkan detail. Klik Salin lalu Tempel untuk menggunakan isian yang sama. Kolom bertanda * wajib diisi.</p>
    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <p id="premi-copy-status" role="status" aria-live="polite" class="mb-4 text-sm text-blue-700"></p>
    <form method="POST" action="{{ route('rekap-premi-abk.store') }}" id="premi-form">
        @csrf
        <section class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-5">
            <h2 class="font-bold text-slate-900">Informasi rekap</h2>
            <label for="tanggal-rekap" class="mt-4 mb-2 block text-sm font-medium text-slate-700">Tanggal rekap *</label>
            <input id="tanggal-rekap" type="date" name="tanggal_rekap" value="{{ old('tanggal_rekap', request('tanggal_rekap', now()->format('Y-m-d'))) }}" required class="w-full rounded-lg border-slate-300 text-sm sm:w-64">
            <p class="mt-2 text-xs text-slate-600">Detail baru otomatis masuk ke rekap tanggal ini. Tanggal premi tetap diisi pada masing-masing detail.</p>
        </section>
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
            <p class="text-sm text-blue-700">Satu rekap berisi <span id="premi-count">1</span> detail premi akan disimpan</p>
            <p class="mt-1 text-xl font-bold text-blue-900">Total: <span id="premi-total">Rp 0,00</span></p>
            <p class="mt-2 text-sm text-blue-700">Potongan BPJS TK: <span id="premi-bpjs-total">Rp 0,00</span></p>
            <p class="mt-1 text-xl font-bold text-blue-900">Total bersih: <span id="premi-net-total">Rp 0,00</span></p>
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
<script src="{{ asset('js/premi-abk-bpjs.js') }}"></script>
<script type="module">
(() => {
    const form = document.getElementById('premi-form');
    const list = document.getElementById('premi-list');
    const addButton = document.getElementById('add-premi');
    let copiedPremi = null;
    const copyFields = ['karyawan_id', 'jumlah', 'tanggal', 'no_kbj', 'nama_kapal', 'keterangan'];
    const copyStatus = document.getElementById('premi-copy-status');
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
            card.querySelector('.copy-premi').setAttribute('aria-label', `Salin premi ${position + 1}`);
            const pasteButton = card.querySelector('.paste-premi');
            pasteButton.disabled = copiedPremi === null;
            pasteButton.setAttribute('aria-label', `Tempel ke premi ${position + 1}`);
            // Sum in cents so ordinary rupiah decimals remain exact.
            total += Math.round((Number(card.querySelector('[data-field="jumlah"]').value) || 0) * 100);
        });
        document.getElementById('premi-count').textContent = entries.length;
        document.getElementById('premi-total').textContent = currency.format(total / 100);
        const deduction = entries.reduce((sum, card) => sum + (Number(card.dataset.bpjsCents) || 0), 0);
        document.getElementById('premi-bpjs-total').textContent = currency.format(deduction / 100);
        document.getElementById('premi-net-total').textContent = currency.format((total - deduction) / 100);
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
        card.querySelector('.copy-premi').addEventListener('click', () => {
            copiedPremi = Object.fromEntries(copyFields.map(field => [field, card.querySelector(`[data-field="${field}"]`).value]));
            copiedPremi.bpjs_tk_aktif = card.querySelector('[data-field="bpjs_tk_aktif"]').checked;
            copyStatus.textContent = `Isian Premi ${card.querySelector('.premi-number').textContent} disalin. Klik Tempel pada baris premi tujuan.`;
            updateSummary();
        });
        card.querySelector('.paste-premi').addEventListener('click', () => {
            if (copiedPremi === null) return;
            copyFields.forEach(field => {
                card.querySelector(`[data-field="${field}"]`).value = copiedPremi[field];
            });
            if (window.jQuery && jQuery.fn.select2) {
                jQuery(abkSelect).trigger('change');
            } else {
                abkSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
            dateInput.dispatchEvent(new Event('change', { bubbles: true }));
            const bpjs = card.querySelector('[data-field="bpjs_tk_aktif"]');
            bpjs.checked = copiedPremi.bpjs_tk_aktif;
            bpjs.dispatchEvent(new Event('change'));
            updateSummary();
            copyStatus.textContent = `Isian ditempel ke Premi ${card.querySelector('.premi-number').textContent}. Periksa dan ubah isian jika diperlukan.`;
        });
        card.querySelector('.remove-premi').addEventListener('click', () => {
            if (cards().length === 1) return;
            if (window.jQuery && jQuery.fn.select2) jQuery(abkSelect).select2('destroy');
            card.remove();
            updateSummary();
        });
        window.PremiBpjsTk.init(card);
    }

    function appendCard() {
        const html = document.getElementById('premi-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        list.insertAdjacentHTML('beforeend', html);
        const card = list.lastElementChild;
        initCard(card);
        return card;
    }

    list.addEventListener('premi-bpjs-updated', updateSummary);
    cards().forEach(initCard);
    updateSummary();
    addButton.addEventListener('click', () => {
        if (cards().length >= 50) return;
        const card = appendCard();
        updateSummary();
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
        card.querySelector('[data-field="karyawan_id"]').focus({ preventScroll: true });
    });
    form.addEventListener('submit', () => {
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
