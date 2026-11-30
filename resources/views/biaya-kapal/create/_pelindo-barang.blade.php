<div class="pelindo-barang-row grid grid-cols-1 items-start gap-2 sm:grid-cols-[minmax(0,1fr)_6rem_10rem_2rem]">
        <div>
            <label class="sr-only">Barang <span class="text-red-500">*</span></label>
            <select name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][barang]" data-old-value="{{ $barang['barang'] ?? '' }}" aria-label="Barang" class="pelindo-barang-select w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
                <option value="">-- Pilih Jenis Tagihan Terlebih Dahulu --</option>
            </select>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.barang') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
        <div>
            <label class="sr-only">Jumlah <span class="text-red-500">*</span></label>
            <input type="number" name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][jumlah]" value="{{ $barang['jumlah'] ?? '' }}" min="0.001" step="1" aria-label="Jumlah" class="pelindo-jumlah-input w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
            <p class="pelindo-jumlah-hint sr-only" aria-live="polite">Terisi otomatis dari manifest kapal dan voyage; dapat disesuaikan.</p>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.jumlah') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
        <div>
            <label class="sr-only">Biaya <span class="text-red-500">*</span></label>
            <div class="relative">
                <span class="absolute left-2 top-1/2 -translate-y-1/2 text-gray-500 text-sm">Rp</span>
                <input type="text" name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][biaya]" value="{{ $barang['biaya'] ?? '' }}" readonly aria-label="Biaya" class="pelindo-biaya-input w-full rounded border border-gray-300 bg-gray-50 py-1.5 pl-8 pr-2 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
            </div>
            <p class="pelindo-biaya-hint sr-only">Tarif Pricelist Pelindo × Jumlah.</p>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.biaya') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
    <button type="button" class="pelindo-remove-barang hidden rounded bg-red-500 px-2 py-1.5 text-sm text-white transition hover:bg-red-600" title="Hapus barang" aria-label="Hapus barang">
        <i class="fas fa-trash text-xs" aria-hidden="true"></i>
    </button>
</div>
