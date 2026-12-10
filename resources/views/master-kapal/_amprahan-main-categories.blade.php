@if(request('amprahan_category') === 'PEMBELIAN BARANG')
    <section class="mt-5" aria-label="Kategori Utama Pembelian Barang">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-semibold text-gray-900">Kategori Utama - PEMBELIAN BARANG</h4>
                <p class="mt-1 text-xs text-gray-500">Pilih kategori utama untuk melihat rincian pemakaian dari transaksi pembelian barang saja.</p>
            </div>
            <a href="{{ route('master-kapal.show', array_merge(['master_kapal' => $masterKapal->id, 'tab' => 'amprahan', 'amprahan_category' => 'PEMBELIAN BARANG'], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="text-xs font-semibold text-blue-700">Semua Kategori Utama</a>
        </div>
        @include('components.amprahan-slider-controls', ['sliderId' => 'amprahan-main-category-slider', 'sliderLabel' => 'kategori utama'])
        <div id="amprahan-main-category-slider" class="amprahan-category-grid" tabindex="0" role="region" aria-label="Kategori utama pembelian barang Amprahan">
            @forelse($amprahanMainCategories as $category)
                <a href="{{ route('master-kapal.show', array_merge(['master_kapal' => $masterKapal->id, 'tab' => 'amprahan', 'amprahan_category' => 'PEMBELIAN BARANG', 'amprahan_main_category' => $category->kategori_utama], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="amprahan-category-card {{ request('amprahan_main_category') === $category->kategori_utama ? 'is-selected' : '' }}" @if(request('amprahan_main_category') === $category->kategori_utama) aria-current="true" @endif>
                    <div class="amprahan-category-label"><i class="fas fa-tags" aria-hidden="true"></i><span>{{ $category->kategori_utama }}</span></div>
                    <p class="amprahan-category-cost">Rp {{ number_format($category->total_biaya, 0, ',', '.') }}</p>
                    <p class="amprahan-category-count">{{ number_format($category->total_transaksi, 0, ',', '.') }} catatan pemakaian <i class="fas fa-arrow-right" aria-hidden="true"></i></p>
                </a>
            @empty
                <p class="text-sm text-gray-500">Belum ada pemakaian pembelian barang pada periode yang dipilih.</p>
            @endforelse
        </div>
    </section>
@endif
