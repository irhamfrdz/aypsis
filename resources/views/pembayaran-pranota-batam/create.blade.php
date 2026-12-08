@extends('layouts.app')
@section('title', 'Buat Pembayaran Pranota Batam')
@section('page_title', 'Buat Pembayaran Pranota Batam')
@section('content')
<div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-xl border border-teal-100 bg-teal-50 text-teal-600"><i class="fas fa-file-invoice-dollar text-xl" aria-hidden="true"></i></div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">Buat Pembayaran Pranota Batam</h1>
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
        <form action="{{ route('pembayaran-pranota-batam.create') }}" method="GET" class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-3 lg:items-end">
            <div><label for="start-date" class="mb-1.5 block text-sm font-medium text-gray-700">Dari tanggal</label><input type="date" id="start-date" name="start_date" value="{{ request('start_date') }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500"></div>
            <div><label for="end-date" class="mb-1.5 block text-sm font-medium text-gray-700">Sampai tanggal</label><input type="date" id="end-date" name="end_date" value="{{ request('end_date') }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500"></div>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2"><i class="fas fa-search text-xs" aria-hidden="true"></i> Filter Dokumen</button>
                <a href="{{ route('pembayaran-pranota-batam.create') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-600 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">Reset</a>
            </div>
        </form>
    </div>
    <form method="POST" action="{{ route('pembayaran-pranota-batam.store') }}" class="grid items-start gap-6 xl:grid-cols-3" id="batam-payment-form">
        @csrf
        <div class="min-w-0 space-y-6 xl:col-span-2">
            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="payment-info-heading">
                <div class="flex items-center gap-3 border-b border-gray-100 px-4 py-4 sm:px-5">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-teal-50 text-sm font-bold text-teal-700">1</span>
                    <div><h2 id="payment-info-heading" class="font-semibold text-gray-900">Informasi Pembayaran</h2><p class="mt-0.5 text-xs text-gray-500">Isi tanggal dan akun yang digunakan untuk pembayaran.</p></div>
                </div>
                <div class="grid gap-5 p-4 sm:grid-cols-2 sm:p-5">
                    <div>
                        <label for="payment-date" class="mb-1.5 block text-sm font-medium text-gray-700">Tanggal pembayaran <span class="text-red-500" aria-hidden="true">*</span></label>
                        <input required type="date" id="payment-date" name="tanggal_pembayaran" value="{{ old('tanggal_pembayaran', date('Y-m-d')) }}" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="accurate-number" class="mb-1.5 block text-sm font-medium text-gray-700">Nomor Accurate <span class="font-normal text-gray-400">(opsional)</span></label>
                        <input id="accurate-number" name="nomor_accurate" maxlength="255" value="{{ old('nomor_accurate') }}" placeholder="Masukkan nomor Accurate" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label for="bank-account" class="mb-1.5 block text-sm font-medium text-gray-700">Kas/Bank (Kredit) <span class="text-red-500" aria-hidden="true">*</span></label>
                        <select required id="bank-account" name="bank_coa_id" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                            <option value="">Pilih Kas/Bank</option>
                            @foreach($banks as $account)<option value="{{ $account->id }}" @selected(old('bank_coa_id') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="expense-account" class="mb-1.5 block text-sm font-medium text-gray-700">Akun Biaya / Hutang (Debit) <span class="text-red-500" aria-hidden="true">*</span></label>
                        <select required id="expense-account" name="biaya_coa_id" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                            <option value="">Pilih Akun</option>
                            @foreach($accounts as $account)<option value="{{ $account->id }}" @selected(old('biaya_coa_id') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </section>
            <section class="space-y-4" aria-labelledby="document-selection-heading">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg border border-teal-100 bg-teal-50 text-sm font-bold text-teal-700">2</span>
                    <div><h2 id="document-selection-heading" class="font-semibold text-gray-900">Pilih Dokumen</h2><p class="mt-0.5 text-xs text-gray-500">Centang satu atau beberapa dokumen yang akan dibayar.</p></div>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm leading-relaxed text-blue-800">
                    <i class="fas fa-circle-info mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <p>Biaya kapal dan stock hanya lokasi Batam; stock harus sudah disetujui. Invoice dengan riwayat pembayaran DP dilanjutkan melalui menu <span class="font-semibold">Bayar Biaya Kapal</span>.</p>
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
                                            <td class="px-4 py-4 sm:pl-5"><input type="checkbox" id="document-{{ $type }}-{{ $document['id'] }}" class="batam-document h-4 w-4 cursor-pointer rounded border-gray-300 accent-teal-600 focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40" name="{{ $type }}_ids[]" value="{{ $document['id'] }}" data-cents="{{ $document['cents'] }}" @checked(in_array($document['id'], old($type.'_ids', []))) @disabled($document['cents'] <= 0) aria-label="Pilih {{ $document['number'] }}"></td>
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
                        <p class="mt-2 text-xs leading-relaxed text-teal-700">Dihitung otomatis dari dokumen yang dipilih.</p>
                    </div>
                    <input type="hidden" name="total_pembayaran" id="batam-total-input" value="0">
                    <div>
                        <label for="payment-notes" class="mb-1.5 block text-sm font-medium text-gray-700">Keterangan <span class="font-normal text-gray-400">(opsional)</span></label>
                        <textarea id="payment-notes" name="keterangan" maxlength="5000" rows="4" placeholder="Tambahkan catatan pembayaran..." class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">{{ old('keterangan') }}</textarea>
                    </div>
                    <div class="space-y-3 border-t border-gray-100 pt-5">
                        <button type="submit" id="batam-submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-teal-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-gray-200 disabled:text-gray-400 disabled:shadow-none" disabled><i class="fas fa-check text-xs" aria-hidden="true"></i> Simpan Pembayaran</button>
                        <p class="text-center text-xs leading-relaxed text-gray-500" id="batam-selection-hint">Pilih minimal satu dokumen untuk melanjutkan.</p>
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
    function updateTotal() {
        const selected = Array.from(form.querySelectorAll('.batam-document:checked:not(:disabled)'));
        const cents = selected.reduce((sum, input) => sum + Number(input.dataset.cents), 0);
        document.getElementById('batam-total').textContent = (cents / 100).toLocaleString('id-ID', {style: 'currency', currency: 'IDR'});
        document.getElementById('batam-total-input').value = (cents / 100).toFixed(2);
        document.getElementById('batam-submit').disabled = cents <= 0;
        document.getElementById('batam-selected-count').textContent = selected.length + ' dokumen';
        document.getElementById('batam-selection-hint').hidden = cents > 0;
        form.querySelectorAll('.batam-document').forEach(function (input) {
            input.closest('.batam-document-row').classList.toggle('bg-teal-50', input.checked && !input.disabled);
        });
    }
    form.addEventListener('change', updateTotal);
    form.addEventListener('submit', function () { document.getElementById('batam-submit').disabled = true; });
    updateTotal();
});
</script>
@endpush
