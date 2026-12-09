@extends('layouts.app')
@section('title', isset($payment) ? 'Edit Pembayaran Pranota Batam' : 'Buat Pembayaran Pranota Batam')
@section('page_title', isset($payment) ? 'Edit Pembayaran Pranota Batam' : 'Buat Pembayaran Pranota Batam')

@push('styles')
<style>
    #batam-payment-form .select2-container .select2-selection--single {
        min-height: 42px;
        height: auto;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
        box-shadow: 0 1px 2px rgb(0 0 0 / 0.05);
    }
    #batam-payment-form .select2-container .select2-selection--single .select2-selection__rendered {
        padding: 10px 32px 10px 12px;
        color: #111827;
        font-size: 0.875rem;
        line-height: 20px;
    }
    #batam-payment-form .select2-container .select2-selection--single .select2-selection__arrow {
        height: 40px;
        right: 8px;
    }
    #batam-payment-form .select2-container--focus .select2-selection--single,
    #batam-payment-form .select2-container--open .select2-selection--single {
        border-color: #14b8a6;
        outline: 2px solid #14b8a6;
        outline-offset: 1px;
    }
    .select2-dropdown.batam-account-dropdown {
        border-color: #d1d5db;
        border-radius: 0.5rem;
        overflow: hidden;
        font-size: 0.875rem;
        box-shadow: 0 8px 20px rgb(0 0 0 / 0.1);
    }
    .batam-account-dropdown .select2-search--dropdown {
        padding: 8px;
    }
    .batam-account-dropdown .select2-search--dropdown .select2-search__field {
        padding: 8px 10px;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
    }
    .batam-account-dropdown .select2-search__field:focus {
        border-color: #14b8a6;
        outline: 1px solid #14b8a6;
    }
    .batam-account-dropdown .select2-results__option {
        padding: 8px 12px;
    }
    .batam-account-dropdown .select2-results__option--highlighted[aria-selected],
    .batam-account-dropdown .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: #0d9488;
        color: white;
    }
</style>
@endpush
@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl border border-teal-100 bg-teal-50 text-teal-600"><i class="fas fa-file-invoice-dollar text-xl" aria-hidden="true"></i></div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">{{ isset($payment) ? 'Edit Pembayaran Pranota Batam - '.$payment->nomor_pembayaran : 'Buat Pembayaran Pranota Batam' }}</h1>
                <p class="mt-1 text-sm leading-relaxed text-gray-500">Lengkapi informasi pembayaran dan pilih dokumen yang akan dibayar.</p>
            </div>
        </div>
        <a href="{{ route('pembayaran-pranota-batam.index') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"><i class="fas fa-arrow-left text-xs" aria-hidden="true"></i> Daftar Pembayaran</a>
    </div>
    @if($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-800">
            <i class="fas fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
            <div><p class="font-semibold">Periksa kembali data pembayaran</p><ul class="mt-2 list-disc space-y-1 pl-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        </div>
    @endif
    @if(session('error'))
        <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><i class="fas fa-circle-exclamation mt-0.5" aria-hidden="true"></i><p>{{ session('error') }}</p></div>
    @endif
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-100 px-4 py-4 sm:px-5">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900"><i class="fas fa-filter text-teal-600" aria-hidden="true"></i> Filter Dokumen</h2>
            <p class="mt-1 text-xs text-gray-500">Batasi daftar berdasarkan tanggal dokumen sebelum memilih pembayaran.</p>
        </div>
        <form action="{{ (isset($payment) ? route('pembayaran-pranota-batam.edit', $payment) : route('pembayaran-pranota-batam.create')) }}" method="GET" class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3 lg:items-end">
            <div><label for="start-date" class="mb-1.5 block text-sm font-medium text-gray-700">Dari tanggal</label><input type="date" id="start-date" name="start_date" value="{{ request('start_date') }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500"></div>
            <div><label for="end-date" class="mb-1.5 block text-sm font-medium text-gray-700">Sampai tanggal</label><input type="date" id="end-date" name="end_date" value="{{ request('end_date') }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500"></div>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"><i class="fas fa-search text-xs" aria-hidden="true"></i> Filter Dokumen</button>
                <a href="{{ (isset($payment) ? route('pembayaran-pranota-batam.edit', $payment) : route('pembayaran-pranota-batam.create')) }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">Reset</a>
            </div>
        </form>
    </div>
    <form method="POST" action="{{ (isset($payment) ? route('pembayaran-pranota-batam.update', $payment) : route('pembayaran-pranota-batam.store')) }}" class="grid items-start gap-6 xl:grid-cols-3" id="batam-payment-form">
        @csrf
        @if(isset($payment)) @method('PUT') @endif
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="payment-info-heading">
                <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-4 sm:px-5">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-teal-50 text-sm font-bold text-teal-700">1</span>
                    <div><h2 id="payment-info-heading" class="font-semibold text-gray-900">Informasi Pembayaran</h2><p class="mt-0.5 text-xs text-gray-500">Isi tanggal dan akun yang digunakan untuk pembayaran.</p></div>
                </div>
                <div class="grid gap-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <label for="payment-date" class="mb-1.5 block text-sm font-medium text-gray-700">Tanggal pembayaran <span class="text-red-500" aria-hidden="true">*</span></label>
                        <input required type="date" id="payment-date" name="tanggal_pembayaran" value="{{ old('tanggal_pembayaran', isset($payment) ? $payment->tanggal_pembayaran->format('Y-m-d') : date('Y-m-d')) }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="accurate-number" class="mb-1.5 block text-sm font-medium text-gray-700">Nomor Accurate <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input id="accurate-number" name="nomor_accurate" maxlength="255" value="{{ old('nomor_accurate', $payment?->nomor_accurate) }}" placeholder="Masukkan nomor Accurate" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="bank-account" class="mb-1.5 block text-sm font-medium text-gray-700">Kas/Bank (Kredit) <span class="text-red-500" aria-hidden="true">*</span></label>
                        <select required id="bank-account" name="bank_coa_id" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                            <option value="">Pilih Kas/Bank</option>
                            @foreach($banks as $account)<option value="{{ $account->id }}" @selected(old('bank_coa_id', $payment?->bank_coa_id) == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </section>
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="account-lines-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 sm:px-5">
                    <div>
                        <h2 id="account-lines-heading" class="font-semibold text-gray-900">Rincian Akun Biaya / Hutang</h2>
                        <p class="mt-1 text-xs text-gray-500">Isi nominal dan memo setiap akun. Gunakan nominal negatif untuk potongan pajak/kredit. Selisih terhadap dokumen otomatis dicatat sebagai penyesuaian.</p>
                    </div>
                    <button type="button" id="batam-add-account" class="inline-flex items-center gap-2 rounded-lg bg-teal-50 px-3 py-2 text-sm font-semibold text-teal-700 hover:bg-teal-100 focus:outline-none focus:ring-2 focus:ring-teal-500"><i class="fas fa-plus text-xs" aria-hidden="true"></i> Tambah Akun</button>
                </div>
                @php
                    $accountRows = old('akun_items', isset($payment) ? $payment->akunItems->toArray() : [['akun_coa_id' => '', 'nominal' => '', 'keterangan' => '']]);
                    $accountRows = is_array($accountRows) && count($accountRows) ? array_values($accountRows) : [['akun_coa_id' => '', 'nominal' => '', 'keterangan' => '']];
                @endphp
                <div id="batam-account-rows" class="space-y-3 p-4 sm:p-5">
                    @foreach($accountRows as $index => $line)
                        @include('pembayaran-pranota-batam._akun-row', ['index' => $index, 'line' => $line])
                    @endforeach
                </div>
                <template id="batam-account-template">
                    @include('pembayaran-pranota-batam._akun-row', ['index' => '__INDEX__', 'line' => []])
                </template>
            </section>
            <section class="space-y-4" aria-labelledby="document-selection-heading">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg border border-teal-100 bg-teal-50 text-sm font-bold text-teal-700">2</span>
                    <div><h2 id="document-selection-heading" class="font-semibold text-gray-900">Pilih Dokumen</h2><p class="mt-0.5 text-xs text-gray-500">Opsional: pilih dokumen yang akan dibayar. Untuk biaya admin atau biaya langsung lainnya, cukup isi rincian akun tanpa memilih pranota.</p></div>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm leading-relaxed text-blue-800">
                    <i class="fas fa-circle-info mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <p>Nominal pranota top up kartu bensin Batam sudah termasuk biaya admin. Pranota biaya bensin yang belum dibayar dan tidak dibatalkan dapat dipilih. Lokasi biaya klaim dan dokumen mengikuti detailnya: Batam atau kosong dapat dibayar, Jakarta tidak termasuk. Biaya kapal lainnya mengikuti lokasi Batam atau kosong. Stock hanya lokasi Batam; stock harus sudah disetujui. Invoice dengan riwayat pembayaran DP dilanjutkan melalui menu <span class="font-semibold">Bayar Biaya Kapal</span>.</p>
                </div>
                @foreach($groups as $type => $group)
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-4 py-4 sm:px-5">
                            <h3 class="text-sm font-semibold text-gray-900">{{ $group['label'] }}</h3>
                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">{{ count($group['documents']) }} dokumen</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                                <caption class="sr-only">Pilih dokumen dari {{ $group['label'] }} untuk dibayar.</caption>
                                <thead class="bg-gray-50 text-xs uppercase tracking-wider text-gray-500">
                                    <tr><th scope="col" class="px-4 py-3 font-semibold sm:pl-5">Pilih</th><th scope="col" class="px-4 py-3 font-semibold">Nomor Dokumen</th><th scope="col" class="px-4 py-3 font-semibold">Tanggal</th><th scope="col" class="px-4 py-3 font-semibold">Penerima / Vendor</th><th scope="col" class="px-4 py-3 text-right font-semibold sm:pr-5">Nominal</th></tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($group['documents'] as $document)
                                        <tr class="batam-document-row transition-colors hover:bg-gray-50">
                                            <td class="px-4 py-4 sm:pl-5"><input type="checkbox" id="document-{{ $type }}-{{ $document['id'] }}" class="batam-document h-4 w-4 cursor-pointer rounded border-gray-300 accent-teal-600 focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40" name="{{ $type }}_ids[]" value="{{ $document['id'] }}" data-cents="{{ $document['cents'] }}" @checked(in_array($document['id'], old($type.'_ids', isset($payment) ? $payment->items->where('jenis', $type)->pluck(\App\Services\PembayaranPranotaBatamService::SOURCES[$type][1])->all() : []))) @disabled($document['cents'] <= 0) aria-label="Pilih {{ $document['number'] }}"></td>
                                            <td class="px-4 py-4"><label for="document-{{ $type }}-{{ $document['id'] }}" class="cursor-pointer whitespace-nowrap font-semibold text-gray-900">{{ $document['number'] }}</label></td>
                                            <td class="whitespace-nowrap px-4 py-4 text-gray-500">{{ $document['date'] }}</td>
                                            <td class="px-4 py-4 text-gray-600">{{ $document['recipient'] }}</td>
                                            <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums text-gray-900 sm:pr-5">Rp {{ number_format($document['cents'] / 100, 2, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-8 text-center"><i class="fas fa-folder-open mb-3 text-2xl text-gray-300" aria-hidden="true"></i><p class="text-sm font-medium text-gray-600">Tidak ada dokumen yang dapat dibayar</p><p class="mt-1 text-xs text-gray-400">Dokumen yang memenuhi ketentuan akan ditampilkan di sini.</p></td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </section>
        </div>
        <aside class="min-w-0 xl:sticky xl:top-24" aria-labelledby="payment-summary-heading">
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center gap-3 border-b border-gray-100 px-5 py-4">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-teal-50 text-sm font-bold text-teal-700">3</span>
                    <h2 id="payment-summary-heading" class="font-semibold text-gray-900">Ringkasan Pembayaran</h2>
                </div>
                <div class="space-y-5 p-5">
                    <div class="flex items-center justify-between gap-3 text-sm"><span class="text-gray-500">Dokumen dipilih</span><span id="batam-selected-count" class="font-semibold text-gray-900">0 dokumen</span></div>
                    <div class="rounded-xl border border-teal-100 bg-teal-50 p-4" role="status" aria-live="polite" aria-atomic="true">
                        <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Total Pembayaran</p>
                        <p id="batam-total" class="mt-2 break-words text-2xl font-bold tabular-nums text-teal-900">Rp 0</p>
                        <p class="mt-2 text-xs leading-relaxed text-teal-700">Mengikuti total nominal akun, termasuk biaya admin atau penyesuaian.</p>
                    </div>
                    <input type="hidden" name="total_pembayaran" id="batam-total-input" value="0">
                    <input type="hidden" name="total_dokumen" id="batam-documents-total-input" value="0">
                    <div class="space-y-2 border-b border-gray-100 pb-4 text-sm" aria-live="polite">
                        <div class="flex items-center justify-between gap-2"><span class="text-gray-500">Total dokumen</span><span id="batam-documents-total" class="font-semibold tabular-nums text-gray-900">Rp 0</span></div>
                        <div class="flex items-center justify-between gap-2"><span class="text-gray-500">Total nominal akun</span><span id="batam-accounts-total" class="font-semibold tabular-nums text-gray-900">Rp 0</span></div>
                        <div class="flex items-center justify-between gap-2"><span class="text-gray-500">Penyesuaian / biaya admin</span><span id="batam-accounts-difference" class="font-semibold tabular-nums">Rp 0</span></div>
                        <p id="batam-accounts-status" class="text-xs text-gray-500">Isi nominal akun sesuai dokumen yang dipilih.</p>
                    </div>
                    <div>
                        <label for="payment-notes" class="mb-1.5 block text-sm font-medium text-gray-700">Keterangan <span class="font-normal text-gray-400">(opsional)</span></label>
                        <textarea id="payment-notes" name="keterangan" maxlength="5000" rows="4" placeholder="Tambahkan catatan pembayaran..." class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">{{ old('keterangan', $payment?->keterangan) }}</textarea>
                    </div>
                    <div class="space-y-3 border-t border-gray-100 pt-5">
                        <button type="submit" id="batam-submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-teal-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none" disabled><i class="fas fa-check text-xs" aria-hidden="true"></i> Simpan Pembayaran</button>
                        <p class="text-center text-xs leading-relaxed text-gray-500" id="batam-selection-hint">Pembayaran tanpa pranota dapat disimpan berdasarkan rincian akun.</p>
                        <a href="{{ route('pembayaran-pranota-batam.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">Kembali</a>
                    </div>
                </div>
            </div>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('batam-payment-form');
    const accountRows = document.getElementById('batam-account-rows');
    let nextAccountIndex = accountRows.querySelectorAll('.batam-account-row').length;
    let submitting = false;
    function initAccountSearch(scope) {
        if (!window.jQuery || !window.jQuery.fn.select2) return;
        const $ = window.jQuery;
        $(scope).find('#bank-account, .batam-expense-account').each(function () {
            if ($(this).hasClass('select2-hidden-accessible')) return;
            $(this).select2({
                width: '100%',
                placeholder: this.id === 'bank-account' ? 'Pilih Kas/Bank' : 'Pilih Akun',
                minimumResultsForSearch: 0,
                dropdownCssClass: 'batam-account-dropdown',
                language: {
                    noResults: function () { return 'Akun tidak ditemukan'; },
                    searching: function () { return 'Mencari akun...'; }
                }
            }).on('select2:open', function () {
                const search = document.querySelector('.batam-account-dropdown .select2-search__field');
                if (search) {
                    search.placeholder = 'Cari nomor atau nama akun...';
                    search.focus();
                }
            });
        });
    }
    initAccountSearch(form);
    document.getElementById('batam-add-account').addEventListener('click', function () {
        if (accountRows.querySelectorAll('.batam-account-row').length >= 100) return;
        accountRows.insertAdjacentHTML('beforeend', document.getElementById('batam-account-template').innerHTML.replaceAll('__INDEX__', nextAccountIndex++));
        initAccountSearch(accountRows.lastElementChild);
        updateTotal();
    });
    accountRows.addEventListener('click', function (event) {
        const button = event.target.closest('.batam-remove-account');
        if (!button || accountRows.querySelectorAll('.batam-account-row').length <= 1) return;
        const row = button.closest('.batam-account-row');
        const select = row.querySelector('.batam-expense-account');
        if (window.jQuery && window.jQuery.fn.select2 && window.jQuery(select).hasClass('select2-hidden-accessible')) {
            window.jQuery(select).select2('destroy');
        }
        row.remove();
        updateTotal();
    });
    const money = amount => (amount / 100).toLocaleString('id-ID', {style: 'currency', currency: 'IDR'});
    function readAccountAmount(input, index) {
        const value = input.value.trim();
        let error = '';
        let cents = null;
        if (value === '') {
            error = 'Nominal akun baris ' + (index + 1) + ' belum diisi. Isi nominal atau hapus baris yang tidak digunakan.';
        } else if (!/^-?\d+(?:\.\d{1,2})?$/.test(value)) {
            error = 'Nominal akun baris ' + (index + 1) + ' harus berupa angka dengan maksimal 2 angka desimal. Gunakan tanda minus untuk potongan.';
        } else {
            const sign = value.startsWith('-') ? -1 : 1;
            const [whole, fraction = ''] = value.replace(/^-/, '').split('.');
            cents = sign * (Number(whole) * 100 + Number(fraction.padEnd(2, '0')));
            if (!Number.isSafeInteger(cents) || cents === 0 || Math.abs(cents) > 999999999999999) {
                cents = null;
                error = 'Nominal akun baris ' + (index + 1) + ' tidak boleh nol dan nilai absolutnya maksimal Rp 9.999.999.999.999,99.';
            }
        }
        input.setCustomValidity(error);
        input.setAttribute('aria-invalid', error ? 'true' : 'false');
        return { cents, error };
    }
    function updateTotal() {
        const selected = Array.from(form.querySelectorAll('.batam-document:checked:not(:disabled)'));
        const cents = selected.reduce((sum, input) => sum + Number(input.dataset.cents), 0);
        document.getElementById('batam-documents-total').textContent = money(cents);
        document.getElementById('batam-documents-total-input').value = (cents / 100).toFixed(2);
        const amounts = Array.from(accountRows.querySelectorAll('.batam-account-amount'));
        const accountAmounts = amounts.map(readAccountAmount);
        const totalAccounts = accountAmounts.reduce((sum, amount) => sum + (amount.cents ?? 0), 0);
        const difference = totalAccounts - cents;
        const invalidAmount = accountAmounts.find(amount => amount.error);
        const validAmounts = amounts.length > 0 && !invalidAmount;
        document.getElementById('batam-total').textContent = money(totalAccounts);
        document.getElementById('batam-total-input').value = (totalAccounts / 100).toFixed(2);
        document.getElementById('batam-submit').disabled = submitting || totalAccounts <= 0 || !validAmounts;
        document.getElementById('batam-accounts-total').textContent = money(totalAccounts);
        document.getElementById('batam-accounts-difference').textContent = money(difference);
        const status = document.getElementById('batam-accounts-status');
        if (invalidAmount) {
            status.textContent = invalidAmount.error;
        } else if (totalAccounts <= 0) {
            status.textContent = 'Total pembayaran setelah potongan harus lebih dari nol.';
        } else if (selected.length === 0) {
            status.textContent = 'Pembayaran tanpa pranota sebesar ' + money(totalAccounts) + ' mengikuti rincian akun.';
        } else if (difference !== 0) {
            status.textContent = 'Selisih ' + money(difference) + ' dicatat sebagai penyesuaian. Total pembayaran ' + money(totalAccounts) + '.';
        } else {
            status.textContent = 'Total akun sudah sesuai dengan total pembayaran.';
        }
        status.className = totalAccounts > 0 && validAmounts ? 'text-xs text-teal-700' : 'text-xs text-red-600';
        const rowCount = accountRows.querySelectorAll('.batam-account-row').length;
        accountRows.querySelectorAll('.batam-remove-account').forEach(button => { button.disabled = rowCount <= 1; });
        document.getElementById('batam-add-account').disabled = rowCount >= 100;
        document.getElementById('batam-selected-count').textContent = selected.length + ' dokumen';
        document.getElementById('batam-selection-hint').hidden = cents > 0;
        form.querySelectorAll('.batam-document').forEach(function (input) {
            input.closest('.batam-document-row').classList.toggle('bg-teal-50', input.checked && !input.disabled);
        });
    }
    form.addEventListener('change', updateTotal);
    form.addEventListener('input', updateTotal);
    form.addEventListener('submit', function (event) {
        updateTotal();
        if (document.getElementById('batam-submit').disabled) {
            event.preventDefault();
            return;
        }
        submitting = true;
        document.getElementById('batam-submit').disabled = true;
    });
    updateTotal();
});
</script>
@endpush
