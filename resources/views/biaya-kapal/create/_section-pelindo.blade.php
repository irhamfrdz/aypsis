<div id="pelindo_wrapper" class="md:col-span-2 hidden">
    <div class="mb-4 flex items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-semibold text-gray-800">Detail Tagihan Pelindo <span class="text-red-500">*</span></h3>
            <p class="text-sm text-gray-600">Pilih kapal dan voyage yang tercatat pada manifest.</p>
        </div>
        <button type="button" class="pelindo-add-kapal inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            <i class="fas fa-plus" aria-hidden="true"></i> Tambah Kapal
        </button>
    </div>
    <div id="pelindo_sections_container" class="space-y-4">
        @foreach(old('pelindo_sections', $pelindoSections ?? []) ?: [[]] as $index => $section)
            @include('biaya-kapal.create._pelindo-card', ['index' => $index, 'section' => $section, 'isTemplate' => false])
        @endforeach
    </div>
    <button type="button" class="pelindo-add-kapal mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg border-2 border-dashed border-blue-300 py-2 font-medium text-blue-700 hover:bg-blue-50">
        <i class="fas fa-plus-circle" aria-hidden="true"></i> Tambah Kapal Lainnya
    </button>
    <div class="mt-4 grid grid-cols-1 gap-4 rounded-lg border border-blue-200 bg-blue-50 p-4 md:grid-cols-2 xl:grid-cols-4">
        <div>
            <label for="pelindo_biaya_admin_nota" class="mb-2 block text-sm font-medium text-gray-700">Biaya Admin Nota</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_biaya_admin_nota" name="pelindo_biaya_admin_nota" inputmode="numeric" value="{{ old('pelindo_biaya_admin_nota', number_format((float) ($biayaKapal->pelindo_biaya_admin_nota ?? 10000), 0, ',', '.')) }}" class="pelindo-extra-fee-input w-full rounded-lg border border-gray-300 bg-white py-2 pl-12 pr-4">
            </div>
            @error('pelindo_biaya_admin_nota') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pelindo_jumlah_palka" class="mb-2 block text-sm font-medium text-gray-700">Jumlah Palka</label>
            <input type="number" id="pelindo_jumlah_palka" name="pelindo_jumlah_palka" min="0" step="1" value="{{ old('pelindo_jumlah_palka', isset($biayaKapal) ? $biayaKapal->pelindo_jumlah_palka : '') }}" placeholder="0" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2">
            <p id="pelindo_palka_hint" class="mt-1 text-xs text-gray-500">Masukkan jumlah palka; biaya dihitung dari tarif Pricelist Pelindo.</p>
            @error('pelindo_jumlah_palka') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pelindo_biaya_palka" class="mb-2 block text-sm font-medium text-gray-700">Biaya Palka</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_biaya_palka" readonly value="" placeholder="Otomatis dihitung" class="pelindo-extra-fee-input w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-12 pr-4">
            </div>
        </div>
        <div>
            <label for="pelindo_biaya_kebersihan" class="mb-2 block text-sm font-medium text-gray-700">Biaya Kebersihan</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_biaya_kebersihan" name="pelindo_biaya_kebersihan" value="" readonly placeholder="Pilih lokasi tagihan" class="pelindo-extra-fee-input w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-12 pr-4">
            </div>
            <p id="pelindo_kebersihan_hint" class="mt-1 text-xs text-gray-500">Terisi otomatis dari Pricelist Pelindo sesuai lokasi tagihan.</p>
            @error('pelindo_biaya_kebersihan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="mt-4 grid grid-cols-1 gap-4 rounded-lg border border-blue-200 bg-white p-4 md:grid-cols-2 xl:grid-cols-4">
        <div>
            <label for="pelindo_subtotal" class="mb-2 block text-sm font-medium text-gray-700">Subtotal</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_subtotal" readonly class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-12 pr-4">
            </div>
        </div>
        <div>
            <div class="mb-2 flex items-center justify-between gap-2">
                <label for="pelindo_ppn" class="text-sm font-medium text-gray-700">PPN 11%</label>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="pelindo_ppn_active" value="0">
                    <input type="checkbox" id="pelindo_ppn_active" name="pelindo_ppn_active" value="1" @checked(old('pelindo_ppn_active', isset($biayaKapal) && (float) $biayaKapal->ppn > 0)) class="rounded border-gray-300 text-blue-600"> Aktif
                </label>
            </div>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_ppn" readonly class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-12 pr-4">
            </div>
            <p class="mt-1 text-xs text-gray-500">11% dari subtotal saat aktif.</p>
        </div>
        <div>
            <label for="pelindo_biaya_materai" class="mb-2 block text-sm font-medium text-gray-700">Biaya Materai</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_biaya_materai" readonly value="0" class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2 pl-12 pr-4">
            </div>
            <p class="mt-1 text-xs text-gray-500">Rp10.000 per tagihan RC di atas Rp5.000.000.</p>
        </div>
        <div>
            <label for="pelindo_adjustment" class="mb-2 block text-sm font-medium text-gray-700">Adjustment</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" inputmode="numeric" id="pelindo_adjustment" name="pelindo_adjustment" value="{{ old('pelindo_adjustment', $pelindoAdjustment ?? '0') }}" disabled class="w-full rounded-lg border border-gray-300 bg-white py-2 pl-12 pr-4 focus:border-blue-500 focus:ring-2 focus:ring-blue-500">
            </div>
            <p class="mt-1 text-xs text-gray-500">Gunakan tanda minus untuk pengurangan.</p>
            @error('pelindo_adjustment') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="pelindo_grand_total" class="mb-2 block text-sm font-semibold text-gray-800">Grand Total</label>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">Rp</span>
                <input type="text" id="pelindo_grand_total" readonly class="w-full rounded-lg border border-green-300 bg-green-50 py-2 pl-12 pr-4 font-semibold text-gray-900">
            </div>
        </div>
    </div>
    <template id="pelindo_card_template">
        @include('biaya-kapal.create._pelindo-card', ['index' => '__INDEX__', 'section' => [], 'isTemplate' => true])
    </template>
    <template id="pelindo_tagihan_template">
        @include('biaya-kapal.create._pelindo-tagihan', ['index' => '__SECTION__', 'tagihanIndex' => '__TAGIHAN__', 'tagihan' => [], 'isTemplate' => true])
    </template>
    <template id="pelindo_barang_template">
        @include('biaya-kapal.create._pelindo-barang', ['index' => '__SECTION__', 'tagihanIndex' => '__TAGIHAN__', 'barangIndex' => '__BARANG__', 'barang' => [], 'isTemplate' => true])
    </template>
</div>
