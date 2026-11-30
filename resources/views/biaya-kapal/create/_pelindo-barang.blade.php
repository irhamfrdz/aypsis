<div class="pelindo-barang-row flex items-end gap-2 mb-2">
        <div class="min-w-0 flex-1">
            <label class="sr-only">Barang <span class="text-red-500">*</span></label>
            <select name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][barang]" data-old-value="{{ $barang['barang'] ?? '' }}" aria-label="Barang" class="pelindo-barang-select w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
                <option value="">-- Pilih Jenis Tagihan Terlebih Dahulu --</option>
            </select>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.barang') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.biaya') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
        <div class="w-24 flex-shrink-0">
            <label class="sr-only">Jumlah <span class="text-red-500">*</span></label>
            <input type="number" name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][jumlah]" value="{{ $barang['jumlah'] ?? '' }}" min="0.001" step="1" placeholder="0" aria-label="Jumlah" class="pelindo-jumlah-input w-full rounded border border-gray-300 px-2 py-1.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500" disabled>
            <p class="pelindo-jumlah-hint sr-only" aria-live="polite">Terisi otomatis dari manifest kapal dan voyage; dapat disesuaikan.</p>
            @unless($isTemplate) @error('pelindo_sections.'.$index.'.tagihans.'.$tagihanIndex.'.barangs.'.$barangIndex.'.jumlah') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror @endunless
        </div>
        <input type="hidden" name="pelindo_sections[{{ $index }}][tagihans][{{ $tagihanIndex }}][barangs][{{ $barangIndex }}][biaya]" value="{{ $barang['biaya'] ?? '' }}" class="pelindo-biaya-input" disabled>
        <span class="pelindo-biaya-hint sr-only"></span>
    <button type="button" class="pelindo-remove-barang hidden flex-shrink-0 rounded bg-red-500 px-2 py-1.5 text-sm text-white transition hover:bg-red-600" title="Hapus barang" aria-label="Hapus barang">
        <i class="fas fa-trash text-xs" aria-hidden="true"></i>
    </button>
</div>
