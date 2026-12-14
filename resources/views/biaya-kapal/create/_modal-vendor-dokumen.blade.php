<dialog id="dokumen-vendor-dialog" aria-labelledby="dokumen-vendor-dialog-title"
        class="w-full max-w-md rounded-xl p-6 shadow-xl backdrop:bg-black/50">
    <h2 id="dokumen-vendor-dialog-title" class="mb-4 text-lg font-semibold">Tambah Vendor Biaya Dokumen</h2>
    <form action="{{ route('master.pricelist-biaya-dokumen.store') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="status" value="aktif">
        <label class="block text-sm font-medium">
            Nama Vendor
            <input name="nama_vendor" required maxlength="255" autofocus class="mt-1 w-full rounded-lg border-gray-300">
        </label>
        <label class="block text-sm font-medium">
            Biaya (Rp)
            <input type="number" name="biaya" required min="0" step="0.01" class="mt-1 w-full rounded-lg border-gray-300">
        </label>
        <label class="block text-sm font-medium">
            Keterangan
            <textarea name="keterangan" rows="2" class="mt-1 w-full rounded-lg border-gray-300"></textarea>
        </label>
        <p class="whitespace-pre-line text-sm text-red-600" role="alert" hidden></p>
        <div class="flex justify-end gap-2">
            <button type="button" class="rounded-lg bg-gray-100 px-4 py-2 disabled:opacity-50">Batal</button>
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-white disabled:opacity-50">Simpan Vendor</button>
        </div>
    </form>
</dialog>
