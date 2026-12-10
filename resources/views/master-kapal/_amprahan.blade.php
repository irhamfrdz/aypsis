<div class="kapal-fuel">
    <div class="kapal-fuel-heading">
        <div class="kapal-fuel-symbol"><i class="fas fa-box" aria-hidden="true"></i></div>
        <div><p class="kapal-fuel-eyebrow">PEMAKAIAN STOCK AMPRAHAN</p><h3 class="text-xl font-bold text-gray-900">{{ $masterKapal->nama_kapal }}</h3><p class="mt-1 text-xs text-gray-500">Riwayat pengeluaran dan pemakaian stok untuk kapal ini.</p></div>
    </div>
    @if($errors->any())<div role="alert" class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <div class="kapal-fuel-filter-box">
        <div class="kapal-fuel-filter-heading"><span>Periode Pemakaian</span><span>Kosongkan tanggal untuk seluruh periode</span></div>
        <form action="{{ route('master-kapal.show', $masterKapal->id) }}" method="GET" class="kapal-fuel-filters">
            <input type="hidden" name="tab" value="amprahan">
            @if(request('amprahan_category') === 'PEMBELIAN BARANG' && request()->filled('amprahan_main_category'))<input type="hidden" name="amprahan_main_category" value="{{ request('amprahan_main_category') }}">@endif
            @if(request('amprahan_category'))<input type="hidden" name="amprahan_category" value="{{ request('amprahan_category') }}">@endif
            <div><label for="amprahan-start" class="mb-1 block text-xs text-gray-600">Tanggal Mulai</label><input type="date" id="amprahan-start" name="amprahan_start_date" value="{{ request('amprahan_start_date') }}" class="rounded-lg px-3 py-2"></div>
            <div><label for="amprahan-end" class="mb-1 block text-xs text-gray-600">Tanggal Akhir</label><input type="date" id="amprahan-end" name="amprahan_end_date" value="{{ request('amprahan_end_date') }}" class="rounded-lg px-3 py-2"></div>
            <button type="submit" class="kapal-fuel-apply">Terapkan Filter</button>
            <a href="{{ route('master-kapal.show', ['master_kapal' => $masterKapal->id, 'tab' => 'amprahan']) }}" class="kapal-fuel-reset">Reset</a>
        </form>
    </div>
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <div><h4 class="text-sm font-semibold text-gray-900">Kelompok Pemakaian</h4><p class="mt-1 text-xs text-gray-500">Dikelompokkan berdasarkan Jenis Transaksi Stock Amprahan. Klik kelompok untuk melihat rincian sesuai periode.</p></div>
        <a href="{{ route('master-kapal.show', array_merge(['master_kapal' => $masterKapal->id, 'tab' => 'amprahan'], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="text-xs font-semibold text-blue-700">Tampilkan Semua Kelompok</a>
    </div>
    @include('components.amprahan-slider-controls', ['sliderId' => 'amprahan-group-slider', 'sliderLabel' => 'grup barang'])
    <div id="amprahan-group-slider" class="amprahan-category-grid" tabindex="0" role="region" aria-label="Grup barang Amprahan, geser ke samping">
        @foreach($amprahanCategories as $key => $category)
            @php($group = $amprahanGroups->get($key))
            <a href="{{ route('master-kapal.show', array_merge(['master_kapal' => $masterKapal->id, 'tab' => 'amprahan', 'amprahan_category' => $key], request()->only(['amprahan_start_date', 'amprahan_end_date']))) }}" class="amprahan-category-card {{ request('amprahan_category') === $key ? 'is-selected' : '' }}" @if(request('amprahan_category') === $key) aria-current="true" @endif>
                <div class="amprahan-category-label"><i class="fas {{ $category['icon'] }}" aria-hidden="true"></i><span>{{ $category['label'] }}</span></div>
                <p class="amprahan-category-cost">Rp {{ number_format($group->total_biaya ?? 0, 0, ',', '.') }}</p>
                <p class="amprahan-category-count">{{ number_format($group->total_transaksi ?? 0, 0, ',', '.') }} catatan pemakaian <i class="fas fa-arrow-right" aria-hidden="true"></i></p>
            </a>
        @endforeach
    </div>
    @include('master-kapal._amprahan-main-categories')
    <dl class="kapal-fuel-summary">
        <div class="kapal-fuel-stat"><dt>Catatan Pemakaian</dt><dd>{{ number_format($amprahanSummary->total_transaksi, 0, ',', '.') }}</dd><p>Jumlah baris pemakaian sesuai periode</p></div>
        <div class="kapal-fuel-stat kapal-fuel-stat-cost"><dt>Total Biaya Pemakaian</dt><dd>Rp {{ number_format($amprahanSummary->total_biaya, 0, ',', '.') }}</dd><p>Jumlah pakai × harga satuan stok yang tersedia</p></div>
    </dl>
    <div class="kapal-fuel-ledger">
        <div class="kapal-fuel-ledger-heading"><div><h4>Rincian Pemakaian — {{ $amprahanCategories[request('amprahan_category')]['label'] ?? 'Semua Kelompok' }}</h4><p>Terbaru lebih dahulu · Harga mengacu pada data Stock Amprahan saat ini</p></div></div>
        <div class="overflow-x-auto"><table class="min-w-full text-left text-sm">
            <thead><tr>@foreach(['No.', 'Tanggal Pakai', 'No. Bukti', 'Barang', 'Voyage', 'Jumlah', 'Harga Satuan', 'Subtotal', 'Keterangan'] as $label)<th scope="col" class="whitespace-nowrap">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($amprahanItems as $item)
                    <tr class="border-t border-gray-100 hover:bg-gray-50">
                        <td>{{ $amprahanItems->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap">{{ $item->tanggal_pengambilan ? \Carbon\Carbon::parse($item->tanggal_pengambilan)->format('d/m/Y') : '-' }}</td>
                        <td class="font-semibold text-blue-700">{{ $item->nomor_bukti ?: '-' }}</td>
                        <td>{{ $item->nama_barang ?: '-' }}<p class="mt-1 text-xs font-semibold text-gray-600">Kategori Utama: {{ $item->kategori_utama ?: 'Tanpa Kategori Utama' }}</p><p class="mt-1 text-xs text-gray-500">{{ $amprahanCategories[$item->kategori]['label'] ?? 'Belum Dikelompokkan' }}</p></td>
                        <td>{{ $item->nomor_voyage ?: '-' }}</td>
                        <td class="whitespace-nowrap">{{ number_format($item->jumlah, 2, ',', '.') }} {{ $item->satuan }}</td>
                        <td class="whitespace-nowrap text-right">{{ $item->harga_satuan !== null ? 'Rp '.number_format($item->harga_satuan, 0, ',', '.') : '—' }}</td>
                        <td class="whitespace-nowrap text-right font-semibold">{{ $item->harga_satuan !== null ? 'Rp '.number_format($item->jumlah * $item->harga_satuan, 0, ',', '.') : '—' }}</td>
                        <td style="min-width:180px;overflow-wrap:anywhere;">{{ $item->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-gray-500">Tidak ada pemakaian Amprahan untuk kapal ini pada periode yang dipilih.</td></tr>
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

@push('styles')
<style>
    .kapal-fuel { padding: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; }
    .kapal-fuel-heading { display: flex; align-items: center; gap: 14px; margin-bottom: 24px; }
    .kapal-fuel-symbol { display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; flex-shrink: 0; border-radius: 14px; background: #dbeafe; color: #2563eb; font-size: 23px; }
    .kapal-fuel-eyebrow { font-size: 9px; font-weight: 700; letter-spacing: .12em; color: #64748b; margin-bottom: 4px; }
    .kapal-fuel-location { display: inline-flex; align-items: center; gap: 7px; margin-left: auto; padding: 7px 12px; border-radius: 8px; background: #f0fdfa; border: 1px solid #ccfbf1; color: #0f766e; font-size: 11px; font-weight: 600; }
    .kapal-fuel-filter-box { padding: 18px 20px; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .kapal-fuel-filter-heading { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 16px; font-size: 12px; font-weight: 600; color: #334155; }
    .kapal-fuel-filter-heading > span:last-child { color: #94a3b8; font-size: 11px; font-weight: 400; }
    .kapal-fuel-filter-heading i { margin-right: 6px; color: #2563eb; }
    .kapal-fuel-filters { display: grid; grid-template-columns: minmax(0,1fr) minmax(0,1fr) auto auto; gap: 12px; align-items: end; }
    .kapal-fuel-filters input[type=date] { width: 100%; min-width: 0; height: 40px; border: 1px solid #e2e8f0; background: #f8fafc; font-size: 12px; }
    .kapal-fuel-filters input:focus { outline: 2px solid #bfdbfe; outline-offset: 2px; }
    .kapal-fuel-apply, .kapal-fuel-reset { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 16px; height: 40px; border-radius: 8px; font-size: 12px; font-weight: 600; }
    .kapal-fuel-apply { color: #fff; background: #2563eb; } .kapal-fuel-apply:hover { background: #1d4ed8; }
    .kapal-fuel-reset { background: #f1f5f9; color: #475569; } .kapal-fuel-reset:hover { background: #e2e8f0; }
    .kapal-fuel-summary { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 16px; margin: 20px 0; }
    .kapal-fuel-stat { padding: 20px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 2px 3px rgba(15,23,42,.02); }
    .kapal-fuel-stat dt { font-size: 12px; font-weight: 500; color: #64748b; } .kapal-fuel-stat dt i { margin-right: 6px; }
    .kapal-fuel-stat dd { margin-top: 12px; font-size: 24px; font-weight: 700; color: #0f172a; letter-spacing: -.5px; overflow-wrap: anywhere; font-variant-numeric: tabular-nums; }
    .kapal-fuel-stat p { margin-top: 6px; font-size: 10px; color: #94a3b8; }
    .kapal-fuel-stat-cost { background: #eff6ff; border-color: #bfdbfe; } .kapal-fuel-stat-cost dd { color: #1d4ed8; }
    .kapal-fuel-ledger { overflow: hidden; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
    .kapal-fuel-ledger-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 18px 20px; }
    .kapal-fuel-ledger-heading h4 { font-size: 13px; font-weight: 600; color: #0f172a; } .kapal-fuel-ledger-heading p { margin-top: 4px; font-size: 10px; color: #94a3b8; } .kapal-fuel-ledger-heading > span { font-size: 10px; color: #64748b; }
    .kapal-fuel-ledger th { font-size: 10px; text-transform: uppercase; letter-spacing: .05em; background: #f1f5f9; padding: 13px 16px; }
    .kapal-fuel-ledger td { font-size: 12px; padding: 16px; vertical-align: top; font-variant-numeric: tabular-nums; }
    .kapal-fuel-status { display: inline-flex; align-items: center; gap: 6px; border-radius: 20px; padding: 5px 9px; font-size: 10px; font-weight: 600; background: #f1f5f9; color: #475569; }
    .kapal-fuel-status::before { content: ''; width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
    .kapal-fuel-status.fuel-approved { background: #ecfdf5; color: #047857; } .kapal-fuel-status.fuel-pending { background: #fffbeb; color: #b45309; } .kapal-fuel-status.fuel-rejected { background: #fff1f2; color: #be123c; }
    @media(max-width:768px) { .kapal-fuel { padding: 16px; } .kapal-fuel-filters { grid-template-columns: repeat(2,minmax(0,1fr)); } .kapal-fuel-summary { grid-template-columns: 1fr; gap: 10px; } .kapal-fuel-stat dd { font-size: 22px; } }
    @media(max-width:480px) { .kapal-fuel-filters { grid-template-columns: 1fr; } .kapal-fuel-heading { flex-wrap: wrap; } .kapal-fuel-location { margin-left: 0; } }
</style>
@endpush
