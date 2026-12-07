@extends('layouts.app')

@section('title', 'Rekap Kendaraan')
@section('page_title', 'Rekap Kendaraan')

@section('content')
<div id="vehicle-recap" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="vehicle-shell">
        <div class="vehicle-hero flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="vehicle-eyebrow"><i class="fas fa-truck" aria-hidden="true"></i> AKTIVA / ARMADA</p>
                <h1 class="mt-2 text-2xl font-bold text-gray-900">Rekap Kendaraan</h1>
                <p class="mt-2 text-sm text-gray-600">Pantau armada tractor head dan riwayat pengisian BBM dalam satu tempat.</p>
            </div>
            <a href="{{ route('rekap.index') }}" class="vehicle-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Rekap dan Laporan</a>
        </div>
        @if($errors->any())
            <div role="alert" class="mt-4 rounded-lg bg-red-50 p-4 text-sm text-red-700">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <div class="vehicle-filter-panel">
        <div class="vehicle-filter-title"><i class="fas fa-sliders" aria-hidden="true"></i> Filter kendaraan <span>Tanggal berlaku untuk transaksi BBM</span></div>
        <form action="{{ route('rekap-kendaraan.index') }}" method="GET" class="vehicle-filters">
            <div>
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Nomor Polisi</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" maxlength="100" placeholder="Cari nomor polisi..." class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div>
                <label for="lokasi" class="mb-1 block text-sm font-medium text-gray-700">Lokasi Kendaraan</label>
                <select id="lokasi" name="lokasi" class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Lokasi</option>
                    <option value="BTM" @selected(request('lokasi') === 'BTM')>Batam</option>
                    @if(auth()->user()?->karyawan?->cabang !== 'BTM')
                        <option value="JKT" @selected(request('lokasi') === 'JKT')>Jakarta</option>
                    @endif
                </select>
            </div>
            <div>
                <label for="start_date" class="mb-1 block text-sm font-medium text-gray-700">Tanggal Mulai BBM</label>
                <input type="date" id="start_date" name="start_date" value="{{ request('start_date') }}" class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div>
                <label for="end_date" class="mb-1 block text-sm font-medium text-gray-700">Tanggal Akhir BBM</label>
                <input type="date" id="end_date" name="end_date" value="{{ request('end_date') }}" class="rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500">
            </div>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('rekap-kendaraan.index') }}" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200">Reset</a>
        </form>
        </div>
        <div class="vehicle-results">
            <div><h2 class="text-base font-semibold text-gray-900">Daftar Armada <span class="vehicle-count">{{ number_format($mobils->total(), 0, ',', '.') }} kendaraan</span></h2>
                <p class="mt-1 text-xs text-gray-500">{{ $mobils->total() ? 'Menampilkan '.$mobils->firstItem().'–'.$mobils->lastItem().' dari '.$mobils->total().' kendaraan' : 'Belum ada kendaraan yang sesuai' }}</p>
            </div>
            <span class="vehicle-type-label">TRACTOR HEAD</span>
        </div>
        <div class="vehicle-grid">
            @forelse($mobils as $mobil)
                <article class="vehicle-card min-w-0 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="vehicle-card-head px-5 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="vehicle-icon"><i class="fas fa-truck-moving" aria-hidden="true"></i></div>
                                <p class="mt-3 text-xs font-medium uppercase tracking-wide text-gray-500">{{ $mobil->jenis ?: 'TRACTOR HEAD' }}</p>
                                <h2 class="mt-1 break-words text-xl font-bold text-gray-900">{{ $mobil->nomor_polisi ?: '-' }}</h2>
                                @if($mobil->nickname)<p class="mt-1 break-words text-sm text-gray-500">{{ $mobil->nickname }}</p>@endif
                            </div>
                            <span class="vehicle-location {{ $mobil->lokasi === 'BTM' ? 'vehicle-location-batam' : '' }}"><i class="fas fa-location-dot" aria-hidden="true"></i> {{ ['BTM' => 'Batam', 'JKT' => 'Jakarta'][$mobil->lokasi] ?? ($mobil->lokasi ?: '-') }}</span>
                        </div>
                    </div>
                    @if($mobil->lokasi === 'BTM')
                        <div class="vehicle-fuel mx-5 my-4 flex items-center justify-between gap-3 rounded-lg bg-blue-50 px-4 py-3">
                            <div>
                                <p class="text-sm font-medium text-blue-900"><i class="fas fa-gas-pump mr-2" aria-hidden="true"></i>Transaksi BBM</p>
                                <p class="mt-1 text-xs text-blue-700">
                                    @if(request('start_date') || request('end_date'))
                                        {{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal' }}
                                        s/d {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Seterusnya' }}
                                    @else
                                        Seluruh transaksi di Biaya Bensin
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 text-lg font-bold text-blue-900">{{ number_format($mobil->total_transaksi_bbm, 0, ',', '.') }} kali</span>
                        </div>
                        <button type="button" data-bbm-url="{{ route('rekap-kendaraan.bbm', array_merge(request()->only(['search', 'lokasi', 'start_date', 'end_date']), ['mobil' => $mobil->id])) }}" class="vehicle-detail-button">Lihat Detail Transaksi BBM <i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                    @endif
                    <div class="vehicle-driver border-t border-gray-100 px-5 py-4">
                        <p class="text-xs text-gray-500"><i class="fas fa-user mr-2" aria-hidden="true"></i>Pemakai</p>
                        <p class="mt-1 break-words text-sm font-semibold text-gray-900">{{ $mobil->karyawan->nama_lengkap ?? '-' }}</p>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-gray-300 bg-gray-50 px-6 py-12 text-center md:col-span-2 xl:col-span-3">
                    <i class="fas fa-truck text-3xl text-gray-400" aria-hidden="true"></i>
                    <p class="mt-3 text-sm text-gray-500">Tidak ada kendaraan jenis TRACTOR HEAD yang sesuai dengan pencarian atau filter.</p>
                </div>
            @endforelse
        </div>
        @if($mobils->hasPages())
            <div class="mt-4">{{ $mobils->links() }}</div>
        @endif
    </div>
</div>
<dialog id="bbm-dialog" aria-labelledby="bbm-dialog-title" class="w-full max-w-6xl rounded-xl bg-white p-0 shadow-xl" style="max-height: 90vh; width: calc(100% - 2rem);">
    <div class="flex items-center justify-between gap-4 border-b border-gray-200 px-6 py-4">
        <h2 id="bbm-dialog-title" class="text-lg font-bold text-gray-900">Detail Transaksi BBM</h2>
        <button type="button" id="bbm-close" class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200" autofocus>Tutup</button>
    </div>
    <div id="bbm-content" aria-live="polite" class="overflow-y-auto" style="max-height: 75vh;"></div>
</dialog>
@endsection

@push('styles')
<style>
    #vehicle-recap .vehicle-shell { padding: 0; }
    #vehicle-recap .vehicle-hero { padding: 8px 0 26px; }
    #vehicle-recap .vehicle-eyebrow { color: #2563eb; font-size: 10px; font-weight: 700; letter-spacing: .12em; display: flex; align-items: center; gap: 8px; }
    #vehicle-recap .vehicle-back { display: inline-flex; align-items: center; gap: 10px; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 9px; background: white; color: #475569; font-size: 12px; font-weight: 500; }
    #vehicle-recap .vehicle-back:hover { border-color: #93c5fd; color: #1d4ed8; }
    #vehicle-recap .vehicle-filter-panel { padding: 20px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; box-shadow: 0 2px 4px rgba(15,23,42,.02); }
    #vehicle-recap .vehicle-filter-title { display: flex; align-items: center; flex-wrap: wrap; gap: 9px; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 18px; }
    #vehicle-recap .vehicle-filter-title span { margin-left: auto; color: #94a3b8; font-size: 11px; font-weight: 400; }
    #vehicle-recap .vehicle-filters { display: grid; grid-template-columns: minmax(150px,1.4fr) minmax(120px,1fr) repeat(2,minmax(135px,1fr)) auto auto; gap: 12px; align-items: end; }
    #vehicle-recap .vehicle-filters label { font-size: 11px; color: #64748b; margin-bottom: 7px; }
    #vehicle-recap .vehicle-filters input, #vehicle-recap .vehicle-filters select { width: 100%; min-width: 0; height: 40px; padding: 8px 11px; border: 1px solid #e2e8f0; border-radius: 8px; background-color: #f8fafc; font-size: 12px; }
    #vehicle-recap .vehicle-filters input:focus, #vehicle-recap .vehicle-filters select:focus { outline: 2px solid #bfdbfe; outline-offset: 1px; background-color: #fff; }
    #vehicle-recap .vehicle-filters button, #vehicle-recap .vehicle-filters > a { height: 40px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; }
    #vehicle-recap .vehicle-results { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 28px 0 18px; }
    #vehicle-recap .vehicle-count { display: inline-block; margin-left: 8px; padding: 4px 9px; border-radius: 6px; background: #e2e8f0; color: #475569; font-size: 10px; font-weight: 600; vertical-align: middle; }
    #vehicle-recap .vehicle-type-label { font-size: 10px; letter-spacing: .08em; color: #94a3b8; }
    #vehicle-recap .vehicle-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 20px; align-items: stretch; }
    #vehicle-recap .vehicle-grid > div { grid-column: 1 / -1; }
    #vehicle-recap .vehicle-card { display: flex; flex-direction: column; border-color: #e2e8f0; transition: box-shadow .2s, border-color .2s; }
    #vehicle-recap .vehicle-card:hover { border-color: #93c5fd; box-shadow: 0 8px 24px rgba(15,23,42,.07); }
    #vehicle-recap .vehicle-card-head { background: linear-gradient(135deg,#fff,#f8fafc); }
    #vehicle-recap .vehicle-icon { width: 40px; height: 40px; border: 1px solid #dbeafe; background: #eff6ff; color: #2563eb; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
    #vehicle-recap .vehicle-location { display: inline-flex; align-items: center; gap: 6px; border-radius: 7px; padding: 6px 9px; color: #6d28d9; background: #f5f3ff; font-size: 10px; font-weight: 600; white-space: nowrap; }
    #vehicle-recap .vehicle-location-batam { color: #0f766e; background: #f0fdfa; }
    #vehicle-recap .vehicle-fuel { border: 1px solid #dbeafe; }
    #vehicle-recap .vehicle-detail-button { margin: 0 20px 20px; padding: 11px 12px; display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid #dbeafe; border-radius: 8px; background: #fff; color: #1d4ed8; font-size: 11px; font-weight: 600; text-align: left; }
    #vehicle-recap .vehicle-detail-button:hover { background: #2563eb; border-color: #2563eb; color: #fff; }
    #vehicle-recap .vehicle-detail-button:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
    #vehicle-recap .vehicle-driver { margin-top: auto; background: #fafbfc; }
    @media(max-width:1100px) { #vehicle-recap .vehicle-filters { grid-template-columns: repeat(2,minmax(0,1fr)); } #vehicle-recap .vehicle-grid { grid-template-columns: repeat(2,minmax(0,1fr)); } }
    @media(max-width:640px) { #vehicle-recap .vehicle-filters, #vehicle-recap .vehicle-grid { grid-template-columns: minmax(0,1fr); } #vehicle-recap .vehicle-filter-title span { margin-left: 0; width: 100%; } #vehicle-recap .vehicle-type-label { display: none; } #vehicle-recap .vehicle-filter-panel { padding: 16px; } }
    #bbm-dialog::backdrop { background: rgba(15, 23, 42, 0.55); }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dialog = document.getElementById('bbm-dialog');
    const content = document.getElementById('bbm-content');
    let controller;
    let trigger;
    let previousOverflow;

    async function loadTransactions(url) {
        if (controller) controller.abort();
        controller = new AbortController();
        const signal = controller.signal;
        content.setAttribute('aria-busy', 'true');
        content.innerHTML = '<p class="p-6 text-sm text-gray-500">Memuat transaksi BBM...</p>';
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal,
            });
            if (!response.ok || response.redirected) throw new Error('Gagal memuat transaksi');
            const html = await response.text();
            if (signal.aborted) return;
            content.innerHTML = html;
            content.scrollTop = 0;
        } catch (error) {
            if (error.name !== 'AbortError') {
                content.innerHTML = '<p role="alert" class="p-6 text-sm text-red-700">Transaksi BBM gagal dimuat. Tutup pop-up dan coba kembali.</p>';
            }
        } finally {
            if (!signal.aborted) content.removeAttribute('aria-busy');
        }
    }

    document.querySelectorAll('[data-bbm-url]').forEach(button => {
        button.addEventListener('click', () => {
            trigger = button;
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            dialog.showModal();
            loadTransactions(button.dataset.bbmUrl);
        });
    });
    document.getElementById('bbm-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        const bounds = dialog.getBoundingClientRect();
        if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
    });
    dialog.addEventListener('close', () => {
        if (controller) controller.abort();
        document.body.style.overflow = previousOverflow;
        if (trigger) trigger.focus();
    });
    content.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        event.preventDefault();
        loadTransactions(link.href);
    });
});
</script>
@endpush
