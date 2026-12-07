<div>
    <label for="kategori" class="mb-1 block text-sm font-medium text-gray-700">Kelompok Barang</label>
    <select id="kategori" name="kategori" class="w-full rounded-lg border border-gray-300 px-4 py-2 text-sm">
        <option value="">Belum Dikelompokkan</option>
        @foreach(config('amprahan_categories') as $key => $category)
            @if($key !== 'belum-dikelompokkan')
                <option value="{{ $key }}" @selected(old('kategori', $barangAmprahan->kategori ?? '') === $key)>{{ $category['label'] }}</option>
            @endif
        @endforeach
    </select>
    <p class="mt-1 text-xs text-gray-500">Dipakai untuk pengelompokan biaya Amprahan pada Detail Mobil.</p>
    @error('kategori')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
