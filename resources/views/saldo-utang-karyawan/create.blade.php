@extends('layouts.app')

@section('title', (isset($transaksi) ? 'Edit' : 'Tambah').' Transaksi Utang Karyawan - AYPSIS')

@push('styles')
<style>
.employee-picker .select2-container { width: 100% !important; }
.employee-picker .select2-container--default .select2-selection--single {
    min-height: 42px; height: auto; padding: 8px 12px;
    background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px;
    font-size: 12px;
}
.employee-picker .select2-container--default .select2-selection--single .select2-selection__rendered { padding-left: 0; line-height: 24px; color: #111827; }
.employee-picker .select2-container--default .select2-selection--single .select2-selection__arrow { top: 8px; right: 8px; }
.employee-picker .select2-container--open .select2-selection--single,
.employee-picker .select2-container--focus .select2-selection--single { border-color: #6366f1; }
.employee-search-dropdown { border-color: #e5e7eb; font-size: 12px; }
.employee-search-dropdown .select2-search__field { border: 1px solid #e5e7eb !important; border-radius: 8px; padding: 8px !important; }
.account-picker .select2-container { width: 100% !important; min-width: 0; }
.account-picker .select2-container--default .select2-selection--single {
    min-height: 42px; height: auto; padding: 8px 12px;
    background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 12px; font-size: 12px;
}
.account-picker .select2-selection--single .select2-selection__rendered { padding-left: 0; padding-right: 20px; line-height: 24px; color: #111827; }
.account-picker .select2-container--default .select2-selection--single .select2-selection__arrow { top: 8px; right: 8px; }
.account-picker .select2-container--open .select2-selection--single,
.account-picker .select2-container--focus .select2-selection--single { border-color: #6366f1; }
.account-search-dropdown { border-color: #e5e7eb; font-size: 12px; }
.account-search-dropdown .select2-search__field { border: 1px solid #e5e7eb !important; border-radius: 8px; padding: 8px !important; }
</style>
@endpush

@section('content')
<div class="container mx-auto px-4 py-8 max-w-2xl">
    <!-- Back Button & Title -->
    <div class="flex items-center space-x-4 mb-8">
        <a href="{{ route('saldo-utang-karyawan.index') }}" class="w-10 h-10 bg-white border border-gray-200 rounded-xl flex items-center justify-center text-gray-500 hover:text-gray-900 shadow-sm transition-all duration-200">
            <i class="fas fa-arrow-left text-xs"></i>
        </a>
        <div>
            <h1 class="text-xl font-black text-gray-900 tracking-tight">{{ isset($transaksi) ? 'Edit' : 'Tambah' }} Transaksi Utang</h1>
            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mt-0.5">Catat pinjaman baru atau pelunasan manual untuk karyawan</p>
        </div>
    </div>

    <!-- Alert Error -->
    @if(session('error'))
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl flex items-center">
            <div class="w-8 h-8 bg-rose-100 rounded-lg flex items-center justify-center mr-3">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <span class="font-bold text-sm">{{ session('error') }}</span>
        </div>
    @endif

    <!-- Form Card -->
    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-sm" role="alert">
            <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden p-8">
        <form action="{{ isset($transaksi) ? route('saldo-utang-karyawan.transaksi.update', ['karyawan' => $transaksi->karyawan_id, 'transaksi' => $transaksi->id]) : route('saldo-utang-karyawan.store') }}" method="POST" class="account-picker">
            @csrf
            @isset($transaksi) @method('PUT') @endisset
            
            <div class="space-y-6">
                <!-- Employee Selector -->
                <div class="employee-picker">
                    <label for="karyawan_id" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Pilih Karyawan</label>
                    <select name="karyawan_id" id="karyawan_id" class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('karyawan_id') border-rose-300 @enderror">
                        <option value="">-- Pilih Karyawan --</option>
                        @foreach($karyawans as $karyawan)
                            <option value="{{ $karyawan->id }}" data-nama-bank="{{ $karyawan->nama_bank ?? '' }}" data-no-rekening="{{ $karyawan->akun_bank ?? '' }}" {{ old('karyawan_id', $transaksi->karyawan_id ?? null) == $karyawan->id ? 'selected' : '' }}>
                                {{ strtoupper($karyawan->nama_lengkap) }} ({{ $karyawan->nik ?? 'TANPA NIK' }})
                            </option>
                        @endforeach
                    </select>
                    @error('karyawan_id')
                        <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Date -->
                <div>
                    <label for="tanggal" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Tanggal Transaksi</label>
                    <input type="date" 
                           name="tanggal" 
                           id="tanggal" 
                           value="{{ old('tanggal', isset($transaksi) ? $transaksi->tanggal->format('Y-m-d') : date('Y-m-d')) }}"
                           class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('tanggal') border-rose-300 @enderror">
                    @error('tanggal')
                        <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Type -->
                <div>
                    <label for="tipe" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Tipe Transaksi</label>
                    <select name="tipe" id="tipe" class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('tipe') border-rose-300 @enderror">
                        <option value="pengurangan" {{ old('tipe', $transaksi->tipe ?? 'penambahan') == 'pengurangan' ? 'selected' : '' }}>Debit (Pembayaran Utang Karyawan)</option>
                        <option value="penambahan" {{ old('tipe', $transaksi->tipe ?? 'penambahan') == 'penambahan' ? 'selected' : '' }}>Kredit (Utang Baru Karyawan)</option>
                    </select>
                    @error('tipe')
                        <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Nominal -->
                <div>
                    <label for="nominal" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Grand Total (Rupiah)</label>
                    <div class="relative rounded-xl shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <span class="text-gray-400 text-xs font-bold">Rp</span>
                        </div>
                        <input type="text"
                               id="nominal" 
                               value="0,00"
                               readonly aria-describedby="grand-total-help"
                               class="block w-full pl-9 pr-3 py-2.5 text-xs text-gray-900 bg-gray-50 border border-gray-200 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 @error('nominal') border-rose-300 @enderror">
                    </div>
                    <p id="grand-total-help" class="mt-2 text-xs text-gray-400">Dihitung otomatis dari nominal seluruh rincian akun COA.</p>
                    @error('nominal')
                        <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <div>
                    <label for="bank_coa_id" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Akun Bank / Kas</label>
                    <select id="bank_coa_id" name="bank_coa_id" required class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="">-- Pilih Akun Bank / Kas --</option>
                        @foreach($bankAccounts as $account)
                            <option value="{{ $account->id }}" @selected(old('bank_coa_id', $transaksi->bank_coa_id ?? null) == $account->id)>{{ $account->nomor_akun }} — {{ $account->nama_akun }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-[10px] font-black text-gray-400 uppercase tracking-widest">Rincian Akun COA</h2>
                        <button id="add-coa" type="button" class="rounded-xl bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-100 transition-colors duration-200"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Akun</button>
                    </div>
                    <div id="coa-rows" class="space-y-3">
                        @foreach(old('rincian_coa', !empty($transaksi?->rincian_coa ?? []) ? $transaksi->rincian_coa : [['coa_id' => '', 'memo' => '']]) as $index => $row)
                            @include('saldo-utang-karyawan.partials.coa-row')
                        @endforeach
                    </div>
                    <template id="coa-row-template">@include('saldo-utang-karyawan.partials.coa-row', ['index' => '__INDEX__', 'row' => []])</template>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_bank_karyawan" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Nama Bank Karyawan</label>
                        <input type="text" id="nama_bank_karyawan" name="nama_bank_karyawan" value="{{ old('nama_bank_karyawan', $transaksi->nama_bank_karyawan ?? null) }}" maxlength="255" placeholder="Contoh: BCA, BRI, Mandiri" class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('nama_bank_karyawan') border-rose-300 @enderror">
                        @error('nama_bank_karyawan')<span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label for="no_rekening_karyawan" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">No. Rekening Karyawan</label>
                        <input type="text" inputmode="numeric" id="no_rekening_karyawan" name="no_rekening_karyawan" value="{{ old('no_rekening_karyawan', $transaksi->no_rekening_karyawan ?? null) }}" maxlength="100" placeholder="Masukkan nomor rekening" class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('no_rekening_karyawan') border-rose-300 @enderror">
                        @error('no_rekening_karyawan')<span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>@enderror
                    </div>
                </div>

                <!-- Reference -->
                <div>
                    <label for="nomor_accurate" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Nomor Accurate <span class="text-rose-500">*</span></label>
                    <input type="text" name="nomor_accurate" id="nomor_accurate" value="{{ old('nomor_accurate', $transaksi->nomor_accurate ?? null) }}" required maxlength="255" placeholder="Masukkan nomor Accurate"
                           class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('nomor_accurate') border-rose-300 @enderror">
                    @error('nomor_accurate')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="referensi" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Referensi / Judul</label>
                    <input type="text" 
                           name="referensi" 
                           id="referensi" 
                           value="{{ old('referensi', $transaksi->referensi ?? null) }}"
                           placeholder="Contoh: Pinjaman Baru, Bayar Cash, dll."
                           class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500 @error('referensi') border-rose-300 @enderror">
                    @error('referensi')
                        <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Note -->
                <div>
                    <label for="keterangan" class="block text-[10px] font-black text-gray-400 uppercase tracking-widest mb-2">Keterangan Tambahan (Opsional)</label>
                    <textarea name="keterangan" 
                              id="keterangan" 
                              rows="3" 
                              placeholder="Catatan pelengkap transaksi..."
                              class="block w-full text-xs bg-gray-50 border border-gray-200 rounded-xl py-2.5 px-3 focus:ring-indigo-500 focus:border-indigo-500">{{ old('keterangan', $transaksi->keterangan ?? null) }}</textarea>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="mt-8 flex justify-end space-x-2">
                <a href="{{ route('saldo-utang-karyawan.index') }}" class="px-5 py-3 border border-gray-200 text-gray-700 font-bold rounded-xl text-xs uppercase tracking-wider hover:bg-gray-50 transition-colors duration-200">
                    Batal
                </a>
                <button type="submit" class="px-5 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-100 transition-all duration-200 text-xs uppercase tracking-wider">
                    {{ isset($transaksi) ? 'Simpan Perubahan' : 'Simpan Transaksi' }}
                </button>
            </div>
        </form>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const employeeSelect = document.getElementById('karyawan_id');
    function fillEmployeeBank() {
        const selected = employeeSelect.selectedOptions[0];
        document.getElementById('nama_bank_karyawan').value = selected?.dataset.namaBank || '';
        document.getElementById('no_rekening_karyawan').value = selected?.dataset.noRekening || '';
    }
    // Preserve submitted bank details when the form returns after validation errors.
    if (!@json(isset($transaksi) || session()->hasOldInput('nama_bank_karyawan') || session()->hasOldInput('no_rekening_karyawan'))) fillEmployeeBank();
    if (typeof jQuery !== 'undefined') {
        jQuery(employeeSelect).on('change.employeeBank', fillEmployeeBank);
    } else {
        employeeSelect.addEventListener('change', fillEmployeeBank);
    }
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        const employee = jQuery('#karyawan_id');
        employee.select2({
            width: '100%',
            placeholder: '-- Pilih Karyawan --',
            minimumResultsForSearch: 0,
            dropdownCssClass: 'employee-search-dropdown',
            language: {
                noResults: () => 'Karyawan tidak ditemukan',
                searching: () => 'Mencari karyawan...'
            }
        });
        employee.on('select2:open', () => {
            const search = document.querySelector('.employee-search-dropdown .select2-search__field');
            if (search) {
                search.placeholder = 'Cari nama atau NIK karyawan...';
                search.setAttribute('aria-label', 'Cari nama atau NIK karyawan');
                search.focus();
            }
        });
    }
    const rows = document.getElementById('coa-rows');
    const add = document.getElementById('add-coa');
    function initAccountSearch(select) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2 || jQuery(select).hasClass('select2-hidden-accessible')) return;
        const account = jQuery(select);
        account.select2({
            width: '100%',
            placeholder: select.options[0].text,
            minimumResultsForSearch: 0,
            dropdownCssClass: 'account-search-dropdown',
            language: {
                noResults: () => 'Akun tidak ditemukan',
                searching: () => 'Mencari akun...'
            }
        });
        account.on('select2:open', () => {
            const search = document.querySelector('.account-search-dropdown .select2-search__field');
            if (search) {
                search.placeholder = 'Cari nomor atau nama akun...';
                search.setAttribute('aria-label', 'Cari nomor atau nama akun');
                search.focus();
            }
        });
    }
    initAccountSearch(document.getElementById('bank_coa_id'));
    rows.querySelectorAll('select').forEach(initAccountSearch);
    let nextIndex = Math.max(-1, ...Array.from(rows.querySelectorAll('select'), select => Number(select.name.match(/\[(\d+)\]/)[1]))) + 1;
    function updateTotal() {
        const totalCents = Array.from(rows.querySelectorAll('.coa-amount')).reduce((total, input) => {
            const amount = Number(input.value);
            return total + (Number.isFinite(amount) && amount > 0 ? Math.round(amount * 100) : 0);
        }, 0);
        document.getElementById('nominal').value = (totalCents / 100).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    rows.addEventListener('input', updateTotal);
    function updateButtons() {
        const buttons = rows.querySelectorAll('.remove-coa');
        buttons.forEach(button => {
            button.disabled = buttons.length <= 1;
            button.classList.toggle('opacity-40', button.disabled);
        });
        add.disabled = buttons.length >= 100;
        updateTotal();
    }
    add.addEventListener('click', () => {
        if (rows.children.length >= 100) return;
        const html = document.getElementById('coa-row-template').innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        rows.insertAdjacentHTML('beforeend', html);
        updateButtons();
        const select = rows.lastElementChild.querySelector('select');
        initAccountSearch(select);
        if (typeof jQuery !== 'undefined' && jQuery(select).hasClass('select2-hidden-accessible')) {
            jQuery(select).select2('open');
        } else {
            select.focus();
        }
    });
    rows.addEventListener('click', event => {
        const button = event.target.closest('.remove-coa');
        if (!button || rows.children.length <= 1) return;
        const row = button.closest('.coa-row');
        const select = row.querySelector('select');
        if (typeof jQuery !== 'undefined' && jQuery(select).hasClass('select2-hidden-accessible')) {
            jQuery(select).off('select2:open').select2('destroy');
        }
        row.remove();
        updateButtons();
    });
    updateButtons();
});
</script>
@endsection
