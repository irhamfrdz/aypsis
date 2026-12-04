<div class="pelindo-section rounded-lg border-2 border-blue-200 bg-blue-50 p-4" data-section-index="{{ $index }}">
    <div class="mb-4 flex items-center justify-between">
        <h4 class="pelindo-section-title font-semibold text-gray-800">Kapal (Tagihan Pelindo)</h4>
        <button type="button" class="pelindo-remove-kapal hidden rounded-lg bg-red-500 px-3 py-1 text-sm text-white hover:bg-red-600">Hapus</button>
    </div>
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">Kapal <span class="text-red-500">*</span></label>
            <select name="pelindo_sections[{{ $index }}][kapal]" class="pelindo-kapal-select w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
                <option value="">-- Pilih Kapal --</option>
                @foreach($pelindoManifestVoyages->pluck('nama_kapal')->unique() as $namaKapal)
                    <option value="{{ $namaKapal }}" @selected(($section['kapal'] ?? '') === $namaKapal)>{{ $namaKapal }}</option>
                @endforeach
            </select>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.kapal') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
        <div>
            <label class="mb-2 block text-sm font-medium text-gray-700">Voyage <span class="text-red-500">*</span></label>
            <select name="pelindo_sections[{{ $index }}][voyage]" data-old-value="{{ $section['voyage'] ?? '' }}" class="pelindo-voyage-select w-full rounded-lg border border-gray-300 px-4 py-2 focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
                <option value="">-- Pilih Kapal Terlebih Dahulu --</option>
            </select>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.voyage') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
    </div>
    <div class="pelindo-tagihans mt-4 space-y-4">
        @foreach(($section['tagihans'] ?? []) ?: [[]] as $tagihanIndex => $tagihan)
            @include('biaya-kapal.create._pelindo-tagihan', ['index' => $index, 'tagihanIndex' => $tagihanIndex, 'tagihan' => $tagihan, 'isTemplate' => $isTemplate])
        @endforeach
    </div>
    @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
    <button type="button" class="pelindo-add-tagihan mt-3 inline-flex items-center gap-2 rounded-lg border border-blue-300 bg-white px-3 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-100">
        <i class="fas fa-plus" aria-hidden="true"></i> Tambah Jenis Tagihan
    </button>
    <button type="button" class="pelindo-add-penumpukan mt-3 inline-flex items-center gap-2 rounded-lg bg-blue-500 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-600">
        <i class="fas fa-boxes-stacked" aria-hidden="true"></i> Tambah Tagihan Penumpukan
    </button>
    <input type="hidden" class="pelindo-penumpukan-enabled" name="pelindo_sections[{{ $index }}][penumpukan]" value="{{ !empty($section['penumpukan']) ? '1' : '0' }}" disabled>
    <button type="button" class="pelindo-add-rc mt-3 inline-flex items-center gap-2 rounded-lg bg-blue-500 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-600">
        <i class="fas fa-plus" aria-hidden="true"></i> Tambah Tagihan RC
    </button>
    <div class="pelindo-rc-panel mt-4 hidden rounded-lg border border-blue-200 bg-white p-3" data-old-days='@json($section["rc_hari"] ?? [])' data-old-activities='@json($section["rc_kegiatan"] ?? [])' data-old-rc='@json($section["rc"] ?? [])'>
        <div class="flex items-center justify-between gap-3">
            <h5 class="text-sm font-semibold text-gray-800">Tagihan RC</h5>
            <button type="button" class="pelindo-remove-rc text-sm text-red-600 hover:text-red-800">Hapus Tagihan RC</button>
        </div>
        <p class="mt-2 text-xs text-gray-500">Pilih kontainer sesuai kapal dan voyage. Biaya RC memakai tarif masa 1b Jakarta atau masa 1 Tanjung Pinang sesuai lokasi, satu kali per kontainer.</p>
        <p class="pelindo-rc-status mt-2 text-xs text-gray-600" role="status"></p>
        <label class="sr-only">Status pemuatan RC<select class="pelindo-rc-guard" disabled><option value="1">Siap</option></select></label>
        <div class="pelindo-rc-rows mt-3 space-y-2"></div>
        <button type="button" class="pelindo-add-rc-row mt-2 rounded-lg bg-blue-500 px-3 py-1.5 text-xs text-white hover:bg-blue-600"><i class="fas fa-plus mr-1" aria-hidden="true"></i> Tambah Kontainer RC</button>
        <p class="pelindo-rc-total mt-2 text-right text-sm font-semibold text-gray-800"></p>
    </div>
    @unless($isTemplate)
        @error('pelindo_sections.'.$index.'.rc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        @error('pelindo_sections.'.$index.'.rc.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    @endunless
    @unless($isTemplate) @error('pelindo_sections.'.$index.'.penumpukan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
    <div class="pelindo-penumpukan-panel mt-4 hidden rounded-lg border border-blue-200 bg-white p-3">
        <div class="flex items-center justify-between gap-3">
            <h5 class="pelindo-penumpukan-title text-sm font-semibold text-gray-800">Penumpukan</h5>
            <button type="button" class="pelindo-remove-penumpukan text-sm text-red-600 hover:text-red-800">Hapus Penumpukan</button>
        </div>
        <p class="pelindo-penumpukan-status mt-2 text-xs text-gray-600" role="status"></p>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-blue-50 text-xs text-gray-600">
                    <tr><th class="p-2">No</th><th class="p-2">Kontainer</th><th class="p-2">Ukuran</th><th class="p-2">Status</th><th class="pelindo-penumpukan-label-masuk p-2">Masuk CY SUNKEL</th><th class="pelindo-penumpukan-label-selesai p-2">Naik Kapal</th><th class="p-2">Hari</th><th class="pelindo-penumpukan-label-masa p-2">Masa 1b</th><th class="p-2">Masa 2</th><th class="p-2 text-right">Biaya</th></tr>
                </thead>
                <tbody class="pelindo-penumpukan-rows divide-y divide-gray-100"></tbody>
            </table>
        </div>
        <p class="pelindo-penumpukan-rule mt-3 text-xs text-gray-500">Hari 1&ndash;5: masa pertama. Mulai hari ke-6: masa 2. Tanpa hari gratis; tanggal masuk dan selesai dihitung.</p>
        <p class="pelindo-penumpukan-total mt-2 text-right text-sm font-semibold text-gray-800"></p>
    </div>
</div>
