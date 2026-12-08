<div class="batam-account-row rounded-lg border border-gray-200 bg-gray-50 p-4">
    <div class="grid gap-3 sm:grid-cols-2">
        <div class="min-w-0 sm:col-span-2">
            <label for="expense-account-{{ $index }}" class="mb-1.5 block text-sm font-medium text-gray-700">Akun Biaya / Hutang / Potongan <span class="text-red-500" aria-hidden="true">*</span></label>
            <select required id="expense-account-{{ $index }}" name="akun_items[{{ $index }}][akun_coa_id]" class="batam-expense-account block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
                <option value="">Pilih Akun</option>
                @foreach($accounts as $account)
                    <option value="{{ $account->id }}" @selected(($line['akun_coa_id'] ?? '') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="account-amount-{{ $index }}" class="mb-1.5 block text-sm font-medium text-gray-700">Nominal <span class="text-red-500" aria-hidden="true">*</span></label>
            <input required type="number" inputmode="decimal" id="account-amount-{{ $index }}" name="akun_items[{{ $index }}][nominal]" value="{{ $line['nominal'] ?? '' }}" min="-9999999999999.99" max="9999999999999.99" step="any" placeholder="0,00" class="batam-account-amount block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-right text-sm tabular-nums text-gray-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
            <p class="mt-1 text-xs text-gray-500">Positif untuk debit; negatif untuk potongan/kredit, misalnya -390000.</p>
        </div>
        <div>
            <label for="account-memo-{{ $index }}" class="mb-1.5 block text-sm font-medium text-gray-700">Memo <span class="font-normal text-gray-400">(opsional)</span></label>
            <input type="text" id="account-memo-{{ $index }}" name="akun_items[{{ $index }}][keterangan]" value="{{ $line['keterangan'] ?? '' }}" maxlength="255" placeholder="Catatan untuk akun ini" class="block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 focus:border-teal-500 focus:outline-none focus:ring-1 focus:ring-teal-500">
        </div>
    </div>
    <div class="mt-3 flex justify-end">
        <button type="button" class="batam-remove-account inline-flex items-center gap-2 rounded-lg px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-500 disabled:cursor-not-allowed disabled:opacity-40"><i class="fas fa-trash text-xs" aria-hidden="true"></i> Hapus Akun</button>
    </div>
</div>
