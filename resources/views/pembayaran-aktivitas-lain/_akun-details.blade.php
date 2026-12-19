@php
    $payment = $pembayaranAktivitasLain ?? null;
    $bankDirectionMode = $bankDirectionMode ?? false;
    $allowPerAccountMode = $allowPerAccountMode ?? false;
    $perAccountChecked = $allowPerAccountMode && (bool) old('gunakan_debit_kredit_per_akun', $payment?->gunakan_debit_kredit_per_akun);
    $detailRows = old('akun_details', $payment?->akun_details);
    if (empty($detailRows)) {
        $detailRows = [['akun_coa_id' => $payment?->akun_coa_id ?? '', 'nominal' => $payment?->jumlah ?? '']];
    }
@endphp
<div id="akun_details_field" data-bank-direction-mode="{{ $bankDirectionMode ? 'true' : 'false' }}" class="md:col-span-2 {{ in_array(old('jenis_aktivitas', $payment?->jenis_aktivitas ?? ''), ['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka']) ? '' : 'hidden' }}">
    <label class="block text-sm font-medium text-gray-700 mb-2">Rincian Akun Biaya <span class="text-red-500">*</span></label>
    @if($bankDirectionMode && ! $perAccountChecked && $payment && collect($payment->akun_details ?? [])->contains(fn ($detail) => ($detail['debit_kredit'] ?? null) !== ($payment->debit_kredit === 'debit' ? 'kredit' : 'debit')))
        <p class="mb-3 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">Rincian akun lama memiliki arah jurnal yang berbeda. Saat disimpan, arah semua akun akan mengikuti sisi berlawanan dari Bank/Kas dan total akan dihitung ulang.</p>
    @endif
    <div id="akun_details_rows" class="space-y-2">
        @foreach($detailRows as $index => $detail)
            <div class="akun-detail-row flex flex-wrap items-start gap-2">
                <div class="min-w-48 flex-1">
                    <select name="akun_details[{{ $index }}][akun_coa_id]" class="akun-detail-select w-full px-3 py-2 border border-gray-300 rounded-md text-sm" @disabled(!in_array(old('jenis_aktivitas', $payment?->jenis_aktivitas ?? ''), ['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka']))>
                        <option value="">Pilih Akun COA</option>
                        @foreach($akunBiaya as $akun)
                            <option value="{{ $akun->id }}" @selected(($detail['akun_coa_id'] ?? '') == $akun->id)>{{ $akun->nomor_akun }}@if($akun->kode_nomor && $akun->kode_nomor !== $akun->nomor_akun) ({{ $akun->kode_nomor }})@endif - {{ $akun->nama_akun }}</option>
                        @endforeach
                    </select>
                </div>
                @if(! $bankDirectionMode || $allowPerAccountMode)
                    <select name="akun_details[{{ $index }}][debit_kredit]" aria-label="Debit atau kredit untuk akun {{ $index + 1 }}" class="akun-detail-direction w-32 px-3 py-2 border border-gray-300 rounded-md text-sm {{ $perAccountChecked ? '' : 'hidden' }}" @disabled(! $perAccountChecked)>
                        @php $direction = $detail['debit_kredit'] ?? ($payment?->debit_kredit === 'debit' ? 'kredit' : 'debit'); @endphp
                        <option value="debit" @selected($direction === 'debit')>Debit</option>
                        <option value="kredit" @selected($direction === 'kredit')>Kredit</option>
                    </select>
                @endif
                <input type="number" name="akun_details[{{ $index }}][nominal]" value="{{ $detail['nominal'] ?? '' }}" min="1" step="1" placeholder="Jumlah (Rp)" aria-label="Jumlah rupiah untuk akun {{ $index + 1 }}" class="akun-detail-nominal w-48 px-3 py-2 border border-gray-300 rounded-md text-sm text-right" @disabled(!in_array(old('jenis_aktivitas', $payment?->jenis_aktivitas ?? ''), ['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka']))>
                <button type="button" class="remove-akun-detail px-3 py-2 text-red-700 border border-red-200 rounded-md text-sm">Hapus</button>
                <input type="text" name="akun_details[{{ $index }}][memo]" value="{{ $detail['memo'] ?? '' }}" maxlength="500" placeholder="Memo untuk akun ini (opsional)" aria-label="Memo untuk akun {{ $index + 1 }}" class="akun-detail-memo w-full px-3 py-2 border border-gray-300 rounded-md text-sm" @disabled(!in_array(old('jenis_aktivitas', $payment?->jenis_aktivitas ?? ''), ['Pembayaran Lain Lain', 'Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka']))>
            </div>
        @endforeach
    </div>
    <button type="button" id="add_akun_detail" class="mt-2 px-3 py-2 bg-blue-50 text-blue-700 border border-blue-200 rounded-md text-sm">Tambah Akun</button>
    <div id="akun_excel_import_wrap" class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3" style="display: {{ old('jenis_aktivitas', $payment?->jenis_aktivitas ?? '') === 'Pembayaran Kendaraan' ? 'block' : 'none' }}">
        <p class="text-sm font-medium text-emerald-900">Import rincian akun dari Excel</p>
        <p class="mt-1 text-xs text-emerald-800">Kolom: no.akun, nama akun, catatan, nilai bayar. Baris pertama harus berisi judul kolom.</p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <input type="file" id="akun_excel_import_file" accept=".xlsx,.xls,.csv" class="block max-w-full text-sm text-gray-700">
            <button type="button" id="akun_excel_import_button" class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white hover:bg-emerald-700">Import Excel</button>
        </div>
        <p id="akun_excel_import_status" class="mt-2 text-xs" role="status"></p>
    </div>
    <p class="mt-2 text-sm font-semibold text-gray-700"><span id="akun_details_total_label">Bank/Kas</span>: <span id="akun_details_total">Rp 0</span></p>
    <p id="akun_details_help" class="text-xs text-gray-500">{{ $bankDirectionMode ? 'Arah akun biaya mengikuti sisi berlawanan dari Bank/Kas.' : 'Bank/Kas menjadi lawan dari selisih debit dan kredit seluruh akun.' }}</p>
    @error('akun_details')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    @error('akun_details.*.akun_coa_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    @error('akun_details.*.debit_kredit')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    @error('akun_details.*.nominal')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
    @error('akun_details.*.memo')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
</div>

<template id="akun_detail_template">
    <div class="akun-detail-row flex flex-wrap items-start gap-2">
        <div class="min-w-48 flex-1">
            <select name="akun_details[__INDEX__][akun_coa_id]" class="akun-detail-select w-full px-3 py-2 border border-gray-300 rounded-md text-sm" required>
                <option value="">Pilih Akun COA</option>
                @foreach($akunBiaya as $akun)
                    <option value="{{ $akun->id }}">{{ $akun->nomor_akun }}@if($akun->kode_nomor && $akun->kode_nomor !== $akun->nomor_akun) ({{ $akun->kode_nomor }})@endif - {{ $akun->nama_akun }}</option>
                @endforeach
            </select>
        </div>
        @if(! $bankDirectionMode || $allowPerAccountMode)
            <select name="akun_details[__INDEX__][debit_kredit]" aria-label="Debit atau kredit per akun" class="akun-detail-direction w-32 px-3 py-2 border border-gray-300 rounded-md text-sm" required>
                <option value="debit">Debit</option>
                <option value="kredit">Kredit</option>
            </select>
        @endif
        <input type="number" name="akun_details[__INDEX__][nominal]" min="1" step="1" placeholder="Jumlah (Rp)" aria-label="Jumlah rupiah per akun" class="akun-detail-nominal w-48 px-3 py-2 border border-gray-300 rounded-md text-sm text-right" required>
        <button type="button" class="remove-akun-detail px-3 py-2 text-red-700 border border-red-200 rounded-md text-sm">Hapus</button>
        <input type="text" name="akun_details[__INDEX__][memo]" maxlength="500" placeholder="Memo untuk akun ini (opsional)" aria-label="Memo per akun" class="akun-detail-memo w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
    </div>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const activity = document.getElementById('jenis_aktivitas');
    const field = document.getElementById('akun_details_field');
    const rows = document.getElementById('akun_details_rows');
    const display = document.getElementById('jumlah_input_display');
    const hidden = document.getElementById('jumlah_input_value');
    const single = document.getElementById('akun_coa_select');
    const bank = document.getElementById('akun_bank_select');
    const bankDirection = document.getElementById('debit_kredit');
    const bankDirectionMode = field.dataset.bankDirectionMode === 'true';
    const perAccountCheckbox = document.getElementById('gunakan_debit_kredit_per_akun');
    const isPerAccount = () => activity.value === 'Pembayaran Lain Lain' && perAccountCheckbox?.checked;
    let nextIndex = Math.max(-1, ...[...rows.querySelectorAll('.akun-detail-select')]
        .map(select => Number(select.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;

    const isVehicle = () => ['Pembayaran Kendaraan', 'Pembayaran Pengantaran Palka'].includes(activity.value);
    const isMulti = () => activity.value === 'Pembayaran Lain Lain' || isVehicle();
    const balance = () => [...rows.querySelectorAll('.akun-detail-row')]
        .reduce((sum, row) => sum + (bankDirectionMode && !isPerAccount()
            ? (isVehicle() || bankDirection.value !== 'debit' ? 1 : -1)
            : (row.querySelector('.akun-detail-direction').value === 'debit' ? 1 : -1))
            * (Number(row.querySelector('.akun-detail-nominal').value) || 0), 0);
    const update = () => {
        const active = isMulti();
        const perAccountAvailable = activity.value === 'Pembayaran Lain Lain';
        if (perAccountCheckbox) {
            perAccountCheckbox.disabled = !perAccountAvailable;
            if (!perAccountAvailable) perAccountCheckbox.checked = false;
        }
        field.classList.toggle('hidden', !active);
        document.getElementById('akun_details_total_label').textContent = isVehicle() ? 'Total biaya' : 'Bank/Kas';
        document.getElementById('akun_details_help').textContent = isVehicle()
            ? (activity.value === 'Pembayaran Pengantaran Palka' ? 'Jumlah pembayaran dihitung dari total seluruh akun biaya pengantaran palka.' : 'Jumlah pembayaran dihitung dari total biaya per akun. Untuk KIR dan Lain Lain, total ini harus sama dengan total biaya kendaraan.')
            : isPerAccount() ? 'Bank/Kas menjadi lawan dari selisih debit dan kredit seluruh akun.'
            : bankDirectionMode ? 'Arah akun biaya mengikuti sisi berlawanan dari Bank/Kas.'
                : 'Bank/Kas menjadi lawan dari selisih debit dan kredit seluruh akun.';
        rows.querySelectorAll('.akun-detail-direction').forEach(select => {
            if (isVehicle()) select.value = 'debit';
            select.classList.toggle('hidden', isVehicle() || (bankDirectionMode && !isPerAccount()));
        });
        rows.querySelectorAll('select, input').forEach(input => {
            const directionInactive = input.classList.contains('akun-detail-direction') && (isVehicle() || (bankDirectionMode && !isPerAccount()));
            input.disabled = !active || directionInactive;
            input.required = active && !directionInactive && !input.classList.contains('akun-detail-memo');
        });
        if (active) window.initializeAkunDetailSelects?.();
        single.disabled = active || (activity.value === 'Pembayaran Kendaraan' && document.getElementById('lokasi_kendaraan_select').value === 'batam');
        single.required = !single.disabled;
        document.getElementById('akun_coa_field').classList.toggle('hidden', single.disabled);
        const net = balance();
        const bankLabel = bankDirectionMode && !isVehicle() && !isPerAccount()
            ? (bankDirection.value ? bankDirection.value.toUpperCase() + ' ' : 'Pilih arah: ')
            : (isVehicle() ? '' : net > 0 ? 'Kredit ' : net < 0 ? 'Debit ' : '');
        document.getElementById('akun_details_total').textContent = bankLabel + 'Rp ' + Math.abs(net).toLocaleString('id-ID');
        if (active) {
            const amount = Math.abs(net);
            hidden.value = amount || '';
            display.value = amount ? amount.toLocaleString('id-ID') : '';
            display.readOnly = true;
            display.classList.add('bg-gray-100');
            display.dataset.akunDetails = '1';
            display.dispatchEvent(new Event('input', { bubbles: true }));
            document.getElementById('journal_preview').classList.add('hidden');
        } else if (display.dataset.akunDetails) {
            display.readOnly = false;
            display.classList.remove('bg-gray-100');
            delete display.dataset.akunDetails;
        }
    };
    window.updateAkunDetails = update;
    window.initializeAkunDetailSelects = (container = rows) => {
        if (field.classList.contains('hidden') || !window.jQuery?.fn?.select2) return;
        window.jQuery(container).find('.akun-detail-select').not('.select2-hidden-accessible').select2({
            placeholder: 'Cari akun COA',
            allowClear: true,
            minimumResultsForSearch: 0,
            width: '100%'
        });
    };

    window.validateAkunDetails = () => {
        if (!isMulti()) return true;
        const details = [...rows.querySelectorAll('.akun-detail-row')];
        const ids = details.map(row => row.querySelector('.akun-detail-select').value);
        return details.length > 0 && ids.every(Boolean) && balance() !== 0
            && (!bankDirectionMode || isVehicle() || isPerAccount() || ['debit', 'kredit'].includes(bankDirection.value))
            && (bank.disabled || !ids.includes(bank.value))
            && details.every(row => {
                const value = Number(row.querySelector('.akun-detail-nominal').value);
                return Number.isSafeInteger(value) && value > 0
                    && (isPerAccount() ? ['debit', 'kredit'].includes(row.querySelector('.akun-detail-direction').value)
                        : bankDirectionMode ? true : isVehicle() ? row.querySelector('.akun-detail-direction').value === 'debit'
                        : ['debit', 'kredit'].includes(row.querySelector('.akun-detail-direction').value));
            });
    };

    rows.addEventListener('input', update);
    rows.addEventListener('change', update);
    rows.addEventListener('click', event => {
        if (!event.target.closest('.remove-akun-detail') || rows.children.length === 1) return;
        const row = event.target.closest('.akun-detail-row');
        const select = row.querySelector('.akun-detail-select');
        if (select.classList.contains('select2-hidden-accessible')) window.jQuery(select).select2('destroy');
        row.remove();
        update();
    });
    document.getElementById('add_akun_detail').addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', document.getElementById('akun_detail_template').innerHTML.replaceAll('__INDEX__', nextIndex++));
        window.initializeAkunDetailSelects(rows.lastElementChild);
        update();
    });
    activity.addEventListener('change', update);
    perAccountCheckbox?.addEventListener('change', update);
    bankDirection.addEventListener('change', update);
    document.getElementById('pembayaran_form').addEventListener('submit', update, true);
    update();
});
</script>
@endpush
