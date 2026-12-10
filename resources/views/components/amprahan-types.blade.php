@if(request()->filled('amprahan_category'))
    <section class="mt-5" aria-label="Master/Type Barang">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h4 class="text-sm font-semibold text-gray-900">Master/Type Barang - {{ ($amprahanCategories ?? config('amprahan_categories'))[request('amprahan_category')]['label'] ?? 'Kelompok Dipilih' }}</h4>
                <p class="mt-1 text-xs text-gray-500">Pilih master/type untuk melihat rincian pemakaiannya pada periode ini.</p>
            </div>
            <a href="{{ route($amprahanRoute, array_merge($amprahanRouteParameters, ['tab' => 'amprahan'], request()->only(['amprahan_category', 'amprahan_start_date', 'amprahan_end_date']))) }}" class="text-xs font-semibold text-blue-700">Semua Master/Type dalam Grup</a>
        </div>
        @include('components.amprahan-slider-controls', ['sliderId' => 'amprahan-type-slider', 'sliderLabel' => 'master/type barang'])
        <div id="amprahan-type-slider" class="amprahan-category-grid" tabindex="0" role="region" aria-label="Master/Type barang Amprahan, geser ke samping">
            @forelse($amprahanTypes as $type)
                <a href="{{ route($amprahanRoute, array_merge($amprahanRouteParameters, ['tab' => 'amprahan', 'amprahan_type' => $type->id], request()->only(['amprahan_category', 'amprahan_start_date', 'amprahan_end_date']))) }}" class="amprahan-category-card {{ request()->filled('amprahan_type') && (string) request('amprahan_type') === (string) $type->id ? 'is-selected' : '' }}" @if(request()->filled('amprahan_type') && (string) request('amprahan_type') === (string) $type->id) aria-current="true" @endif>
                    <div class="amprahan-category-label"><i class="fas fa-tags" aria-hidden="true"></i><span>{{ $type->nama_master }}</span></div>
                    <p class="amprahan-category-cost">Rp {{ number_format($type->total_biaya, 0, ',', '.') }}</p>
                    <p class="amprahan-category-count">{{ number_format($type->total_transaksi, 0, ',', '.') }} catatan pemakaian <i class="fas fa-arrow-right" aria-hidden="true"></i></p>
                </a>
            @empty
                <p class="text-sm text-gray-500">Belum ada pemakaian Master/Type dalam grup ini pada periode yang dipilih.</p>
            @endforelse
        </div>
    </section>
@endif
