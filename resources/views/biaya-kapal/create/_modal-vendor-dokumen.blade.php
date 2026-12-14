<dialog id="dokumen-vendor-dialog" aria-labelledby="dokumen-vendor-dialog-title"
        class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-900/60">
    <div class="flex items-center gap-3 border-b border-slate-200 bg-slate-50 px-6 py-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-700" aria-hidden="true">
            <i class="fas fa-building"></i>
        </span>
        <h2 id="dokumen-vendor-dialog-title" class="text-lg font-semibold leading-tight">Tambah Vendor Biaya Dokumen</h2>
    </div>
    <form action="{{ route('master.pricelist-biaya-dokumen.store') }}" method="POST">
        @csrf
        <input type="hidden" name="status" value="aktif">
        <div class="space-y-4 px-6 py-5">
            <label class="block text-sm font-medium">
                Nama Vendor <span class="text-red-600" aria-hidden="true">*</span>
                <input name="nama_vendor" required maxlength="255" autofocus
                       placeholder="Masukkan nama vendor"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </label>
            <label class="block text-sm font-medium">
                Biaya (Rp) <span class="text-red-600" aria-hidden="true">*</span>
                <input type="number" name="biaya" required min="0" step="0.01" inputmode="decimal"
                       placeholder="0"
                       class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </label>
            <label class="block text-sm font-medium">
                Keterangan <span class="font-normal text-slate-500">(opsional)</span>
                <textarea name="keterangan" rows="3" placeholder="Tambahkan catatan jika diperlukan"
                          class="mt-1.5 block w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
            </label>
            <p class="whitespace-pre-line rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700" role="alert" hidden></p>
        </div>
        <div class="flex flex-wrap justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-4">
            <button type="button" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-100 focus-visible:outline-indigo-600 disabled:opacity-50">Batal</button>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus-visible:outline-indigo-600 disabled:opacity-50">Simpan Vendor</button>
        </div>
    </form>
</dialog>
