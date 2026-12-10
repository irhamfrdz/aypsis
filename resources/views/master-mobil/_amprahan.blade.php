<div class="mobil-fuel">
    <div class="mobil-fuel-heading">
        <div class="mobil-fuel-symbol"><i class="fas fa-box" aria-hidden="true"></i></div>
        <div><p class="mobil-fuel-eyebrow">PEMAKAIAN STOCK AMPRAHAN</p><h3 class="text-xl font-bold text-gray-900">{{ $mobil->nomor_polisi }}</h3><p class="mt-1 text-xs text-gray-500">Pemakaian sebagai kendaraan, truck, atau buntut.</p></div>
    </div>
    @if($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="mobil-fuel-filter-box">
        <div class="mobil-fuel-filter-heading"><span>Periode Pemakaian</span><span>Kosongkan tanggal untuk seluruh periode</span></div>
        <form action="{{ route('master.mobil.show', $mobil->id) }}" method="GET" class="mobil-fuel-filters">
            <input type="hidden" name="tab" value="amprahan">
            @if(request('amprahan_category') === 'PEMBELIAN BARANG' && request()->filled('amprahan_main_category'))<input type="hidden" name="amprahan_main_category" value="{{ request('amprahan_main_category') }}">@endif
            @if(request('amprahan_category'))<input type="hidden" name="amprahan_category" value="{{ request('amprahan_category') }}">@endif
            <div><label for="amprahan-start" class="mb-1 block text-xs text-gray-600">Tanggal Mulai</label><input type="date" id="amprahan-start" name="amprahan_start_date" value="{{ request('amprahan_start_date') }}" class="rounded-lg px-3 py-2"></div>
            <div><label for="amprahan-end" class="mb-1 block text-xs text-gray-600">Tanggal Akhir</label><input type="date" id="amprahan-end" name="amprahan_end_date" value="{{ request('amprahan_end_date') }}" class="rounded-lg px-3 py-2"></div>
            <button type="submit" class="mobil-fuel-apply">Terapkan Filter</button>
            <a href="{{ route('master.mobil.show', ['mobil' => $mobil->id, 'tab' => 'amprahan']) }}" class="mobil-fuel-reset">Reset</a>
        </form>
    </div>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <div><h4 class="text-sm font-semibold text-gray-900">Kelompok Pemakaian</h4><p class="mt-1 text-xs text-gray-500">Dikelompokkan berdasarkan Jenis Transaksi Stock Amprahan. Klik kelompok untuk melihat rincian sesuai periode.</p></div>
        <a href="{{ route('master.mobil.show', array_merge(['mobil' => $mobil->id, 'tab' => 'amprahan'], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="text-xs font-semibold text-blue-700">Tampilkan Semua Kelompok</a>
    </div>
    @include('components.amprahan-slider-controls', ['sliderId' => 'amprahan-group-slider', 'sliderLabel' => 'grup barang'])
    <div id="amprahan-group-slider" class="amprahan-category-grid" tabindex="0" role="region" aria-label="Grup barang Amprahan, geser ke samping">
        @foreach($amprahanCategories as $key => $category)
            @php($group = $amprahanGroups->get($key))
            <a href="{{ route('master.mobil.show', array_merge(['mobil' => $mobil->id, 'tab' => 'amprahan', 'amprahan_category' => $key], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="amprahan-category-card {{ request('amprahan_category') === $key ? 'is-selected' : '' }}" @if(request('amprahan_category') === $key) aria-current="true" @endif>
                <div class="amprahan-category-label"><i class="fas {{ $category['icon'] }}" aria-hidden="true"></i><span>{{ $category['label'] }}</span></div>
                <p class="amprahan-category-cost">Rp {{ number_format($group->total_biaya ?? 0, 0, ',', '.') }}</p>
                <p class="amprahan-category-count">{{ number_format($group->total_transaksi ?? 0, 0, ',', '.') }} catatan pemakaian <i class="fas fa-arrow-right" aria-hidden="true"></i></p>
            </a>
        @endforeach
    </div>
    @include('master-mobil._amprahan-main-categories')
    <dl class="mobil-fuel-summary">
        <div class="mobil-fuel-stat"><dt>Catatan Pemakaian</dt><dd>{{ number_format($amprahanSummary->total_transaksi, 0, ',', '.') }}</dd><p>Jumlah baris pemakaian sesuai periode</p></div>
        <div class="mobil-fuel-stat mobil-fuel-stat-cost"><dt>Total Biaya Pemakaian</dt><dd>Rp {{ number_format($amprahanSummary->total_biaya, 0, ',', '.') }}</dd><p>Jumlah pakai × harga satuan stok yang tersedia</p></div>
    </dl>
    <div class="mobil-fuel-ledger">
        <div class="mobil-fuel-ledger-heading"><div><h4>Rincian Pemakaian — {{ $amprahanCategories[request('amprahan_category')]['label'] ?? 'Semua Kelompok' }}</h4><p>Terbaru lebih dahulu · Harga mengacu pada data Stock Amprahan saat ini</p></div></div>
        <div class="overflow-x-auto"><table class="min-w-full text-left text-sm">
            <thead><tr>@foreach(['No.', 'Tanggal Pakai', 'No. Bukti', 'Barang', 'Posisi', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Keterangan'] as $label)<th scope="col" class="whitespace-nowrap">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($amprahanItems as $item)
                    <tr class="border-t border-gray-100 hover:bg-gray-50">
                        <td>{{ $amprahanItems->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap">{{ $item->tanggal_pengambilan ? \Carbon\Carbon::parse($item->tanggal_pengambilan)->format('d/m/Y') : '-' }}</td>
                        <td class="font-semibold text-blue-700">{{ $item->nomor_bukti ?: '-' }}</td>
                        <td>{{ $item->nama_barang ?: '-' }}<p class="mt-1 text-xs font-semibold text-gray-600">Kategori Utama: {{ $item->kategori_utama ?: 'Tanpa Kategori Utama' }}</p><p class="mt-1 text-xs text-gray-500">{{ $amprahanCategories[$item->kategori]['label'] ?? 'Jenis Transaksi Belum Diisi' }}</p></td>
                        <td>{{ collect(['Kendaraan' => $item->kendaraan_id, 'Truck' => $item->truck_id, 'Buntut' => $item->buntut_id])->filter(fn ($id) => (string) $id === (string) $mobil->id)->keys()->implode(' / ') }}</td>
                        <td class="whitespace-nowrap">{{ number_format($item->jumlah, 2, ',', '.') }} {{ $item->satuan }}</td>
                        <td class="whitespace-nowrap text-right">{{ $item->harga_satuan !== null ? 'Rp '.number_format($item->harga_satuan, 0, ',', '.') : '—' }}</td>
                        <td class="whitespace-nowrap text-right font-semibold">{{ $item->harga_satuan !== null ? 'Rp '.number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') : '—' }}</td>
                        <td style="min-width:180px;overflow-wrap:anywhere;">{{ $item->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-gray-500">Tidak ada pemakaian Amprahan untuk kendaraan ini pada periode yang dipilih.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </div>
    <div class="mt-4">{{ $amprahanItems->links() }}</div>
</div>
@push('styles')
<style>
    .amprahan-category-grid { display: flex; gap: 12px; margin: 12px 0 16px; padding: 3px 3px 12px; overflow-x: auto; scroll-snap-type: x proximity; scroll-padding-inline: 3px; scrollbar-width: thin; scrollbar-color: #94a3b8 #e2e8f0; }
    .amprahan-category-grid > .amprahan-category-card { flex: 0 0 240px; scroll-snap-align: start; }
    .amprahan-category-grid:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
    .amprahan-category-card { display: block; min-width: 0; padding: 18px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; transition: border-color .15s,box-shadow .15s; }
    .amprahan-category-card:hover, .amprahan-category-card.is-selected { border-color: #2563eb; box-shadow: 0 0 0 1px #2563eb; background: #eff6ff; }
    .amprahan-category-card:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
    .amprahan-category-label { display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: #475569; }
    .amprahan-category-label i { color: #2563eb; }
    .amprahan-category-cost { margin-top: 16px; font-size: 18px; font-weight: 700; color: #0f172a; overflow-wrap: anywhere; }
    .amprahan-category-count { display: flex; align-items: center; justify-content: space-between; gap: 6px; margin-top: 8px; font-size: 10px; color: #64748b; }
    @media(max-width:480px) { .amprahan-category-grid > .amprahan-category-card { flex-basis: 82%; } }
</style>
@endpush
