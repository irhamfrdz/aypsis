@extends('layouts.app')
@section('title', 'Tagihan LOLO Batam Ver2')
@section('page_title', 'Tagihan LOLO Batam Ver2')
@section('content')
<style>
    .lolo-v2 { max-width: 1280px; margin: 0 auto; padding: 24px; color: #1f2937; }
    .lolo-v2 .lv-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 1px 3px rgb(15 23 42 / 4%); }
    .lolo-v2 .lv-header { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding: 24px; margin-bottom: 20px; }
    .lolo-v2 .lv-heading { display: flex; align-items: center; gap: 16px; min-width: 0; }
    .lolo-v2 .lv-icon { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 48px; height: 48px; border-radius: 14px; background: #eef2ff; color: #4f46e5; font-size: 20px; }
    .lolo-v2 .lv-eyebrow { margin-bottom: 4px; color: #6366f1; font-size: 10px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
    .lolo-v2 h1 { margin: 0; color: #0f172a; font-size: 22px; font-weight: 700; line-height: 1.35; }
    .lolo-v2 .lv-description { margin-top: 6px; color: #64748b; font-size: 13px; line-height: 1.6; }
    .lolo-v2 .lv-button { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 42px; padding: 10px 16px; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; color: #475569; font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background-color .15s, border-color .15s; }
    .lolo-v2 .lv-button:hover { background: #f8fafc; border-color: #cbd5e1; }
    .lolo-v2 .lv-primary { background: #4f46e5; border-color: #4f46e5; color: #fff; }
    .lolo-v2 .lv-primary:hover { background: #4338ca; border-color: #4338ca; }
    .lolo-v2 .lv-button:focus-visible { outline: 3px solid #c7d2fe; outline-offset: 2px; }
    .lolo-v2 .lv-alert { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 20px; padding: 14px 16px; border: 1px solid; border-radius: 12px; font-size: 13px; line-height: 1.6; }
    .lolo-v2 .lv-success { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
    .lolo-v2 .lv-error { background: #fff1f2; border-color: #fecdd3; color: #be123c; }
    .lolo-v2 .lv-filter { padding: 22px 24px; margin-bottom: 20px; }
    .lolo-v2 .lv-section-title { margin: 0; color: #0f172a; font-size: 14px; font-weight: 700; }
    .lolo-v2 .lv-filter-grid { display: grid; grid-template-columns: minmax(240px, 2fr) repeat(2, minmax(160px, 1fr)); gap: 16px; margin-top: 18px; }
    .lolo-v2 .lv-field { min-width: 0; }
    .lolo-v2 .lv-label { display: block; margin-bottom: 7px; font-size: 12px; font-weight: 600; color: #475569; }
    .lolo-v2 .lv-input { display: block; width: 100%; min-width: 0; min-height: 42px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; color: #334155; font-size: 13px; }
    .lolo-v2 .lv-input::placeholder { color: #94a3b8; }
    .lolo-v2 .lv-input:focus { outline: 3px solid #e0e7ff; border-color: #818cf8; }
    .lolo-v2 .lv-filter-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 16px; border-top: 1px solid #f1f5f9; }
    .lolo-v2 .lv-table-card { overflow: hidden; }
    .lolo-v2 .lv-table-heading { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 20px 24px; border-bottom: 1px solid #e2e8f0; }
    .lolo-v2 .lv-count { padding: 5px 10px; border: 1px solid #e0e7ff; border-radius: 20px; background: #eef2ff; color: #4338ca; font-size: 11px; font-weight: 600; white-space: nowrap; }
    .lolo-v2 .lv-table-scroll { overflow-x: auto; }
    .lolo-v2 table { width: 100%; min-width: 860px; border-collapse: collapse; font-size: 13px; }
    .lolo-v2 th { padding: 13px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #64748b; font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; text-align: left; white-space: nowrap; }
    .lolo-v2 td { padding: 18px 20px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .lolo-v2 tbody tr:last-child td { border-bottom: 0; }
    .lolo-v2 tbody tr:hover { background: #fafbff; }
    .lolo-v2 .lv-number { color: #4338ca; font-weight: 700; overflow-wrap: anywhere; }
    .lolo-v2 .lv-number:hover { text-decoration: underline; }
    .lolo-v2 .lv-vendor { max-width: 240px; font-weight: 500; overflow-wrap: anywhere; }
    .lolo-v2 .lv-voyage { margin-top: 4px; color: #64748b; font-size: 12px; }
    .lolo-v2 .lv-amount { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .lolo-v2 .lv-center { text-align: center; }
    .lolo-v2 .lv-detail { display: inline-flex; align-items: center; gap: 7px; padding: 7px 12px; border: 1px solid #e0e7ff; border-radius: 8px; color: #4f46e5; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .lolo-v2 .lv-detail:hover { background: #eef2ff; }
    .lolo-v2 .lv-empty { padding: 56px 24px; text-align: center; }
    .lolo-v2 .lv-empty-icon { display: inline-flex; align-items: center; justify-content: center; width: 60px; height: 60px; margin-bottom: 16px; border-radius: 18px; background: #f1f5f9; color: #94a3b8; font-size: 24px; }
    .lolo-v2 .lv-pagination { padding: 18px 24px; border-top: 1px solid #e2e8f0; background: #fafbfc; }
    @media (max-width: 900px) {
        .lolo-v2 .lv-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .lolo-v2 .lv-search { grid-column: 1 / -1; }
    }
    @media (max-width: 639px) {
        .lolo-v2 { padding: 16px 12px; }
        .lolo-v2 .lv-header { align-items: stretch; flex-direction: column; gap: 18px; padding: 20px; }
        .lolo-v2 .lv-heading { align-items: flex-start; gap: 12px; }
        .lolo-v2 h1 { font-size: 19px; }
        .lolo-v2 .lv-icon { width: 40px; height: 40px; font-size: 18px; }
        .lolo-v2 .lv-filter, .lolo-v2 .lv-table-heading, .lolo-v2 .lv-pagination { padding: 18px; }
        .lolo-v2 .lv-filter-grid { grid-template-columns: minmax(0, 1fr); }
        .lolo-v2 .lv-filter-actions > * { flex: 1; }
    }
</style>
<div class="lolo-v2">
    <div class="lv-card lv-header">
        <div class="lv-heading">
            <div class="lv-icon"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i></div>
            <div>
                <p class="lv-eyebrow">Operasional Batam</p>
                <h1>Tagihan LOLO Batam Ver2</h1>
                <p class="lv-description">Kelola pencatatan dan rincian tagihan LOLO secara manual.</p>
            </div>
        </div>
        @can('tagihan-lolo-batam-v2-create')
            <a href="{{ route('tagihan-lolo-batam-v2.create') }}" class="lv-button lv-primary"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Tagihan</a>
        @endcan
    </div>
    @if(session('success'))
        <div class="lv-alert lv-success" role="status"><i class="fas fa-check-circle" aria-hidden="true"></i><span>{{ session('success') }}</span></div>
    @endif
    @if($errors->any())
        <div class="lv-alert lv-error" role="alert"><i class="fas fa-exclamation-circle" aria-hidden="true"></i><span>{{ $errors->first() }}</span></div>
    @endif
    <form method="GET" action="{{ route('tagihan-lolo-batam-v2.index') }}" class="lv-card lv-filter">
        <h2 class="lv-section-title">Cari &amp; Filter Tagihan</h2>
        <p class="lv-description">Temukan tagihan berdasarkan kata kunci dan tanggal tagihan.</p>
        <div class="lv-filter-grid">
            <div class="lv-field lv-search">
                <label for="lolo-search" class="lv-label">Pencarian</label>
                <input id="lolo-search" name="search" value="{{ request('search') }}" placeholder="Nomor tagihan, vendor, kapal, atau voyage" class="lv-input">
            </div>
            <div class="lv-field">
                <label for="lolo-date-from" class="lv-label">Dari Tanggal</label>
                <input id="lolo-date-from" type="date" name="tanggal_dari" value="{{ request('tanggal_dari') }}" class="lv-input">
            </div>
            <div class="lv-field">
                <label for="lolo-date-to" class="lv-label">Sampai Tanggal</label>
                <input id="lolo-date-to" type="date" name="tanggal_sampai" value="{{ request('tanggal_sampai') }}" class="lv-input">
            </div>
        </div>
        <div class="lv-filter-actions">
            <a href="{{ route('tagihan-lolo-batam-v2.index') }}" class="lv-button"><i class="fas fa-rotate-left" aria-hidden="true"></i> Reset</a>
            <button type="submit" class="lv-button lv-primary"><i class="fas fa-search" aria-hidden="true"></i> Cari Tagihan</button>
        </div>
    </form>
    <div class="lv-card lv-table-card">
        <div class="lv-table-heading">
            <h2 class="lv-section-title">Daftar Tagihan</h2>
            <span class="lv-count">{{ number_format($tagihans->total(), 0, ',', '.') }} tagihan</span>
        </div>
        @if($tagihans->isNotEmpty())
            <div class="lv-table-scroll" tabindex="0" role="region" aria-label="Daftar tagihan LOLO Batam Ver2">
                <table>
                    <thead>
                        <tr><th scope="col">Nomor Tagihan</th><th scope="col">Tanggal</th><th scope="col">Vendor / Penerima</th><th scope="col">Kapal / Voyage</th><th scope="col" class="lv-amount">Total Tagihan</th><th scope="col" class="lv-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($tagihans as $tagihan)
                            <tr>
                                <td><a class="lv-number" href="{{ route('tagihan-lolo-batam-v2.show', $tagihan) }}">{{ $tagihan->nomor_tagihan }}</a></td>
                                <td style="white-space: nowrap; color: #64748b;">{{ $tagihan->tanggal_tagihan->format('d/m/Y') }}</td>
                                <td class="lv-vendor">{{ $tagihan->vendor }}</td>
                                <td><div>{{ $tagihan->kapal ?: '-' }}</div><div class="lv-voyage">Voyage: {{ $tagihan->voyage ?: '-' }}</div></td>
                                <td class="lv-amount">Rp {{ number_format($tagihan->total_tagihan, 2, ',', '.') }}</td>
                                <td class="lv-center"><a class="lv-detail" href="{{ route('tagihan-lolo-batam-v2.show', $tagihan) }}" aria-label="Detail tagihan {{ $tagihan->nomor_tagihan }}">Detail <i class="fas fa-arrow-right" aria-hidden="true"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="lv-pagination">
                @if($tagihans->hasPages())
                    {{ $tagihans->links() }}
                @else
                    <p class="lv-description" style="margin: 0;">Menampilkan {{ $tagihans->firstItem() }}&ndash;{{ $tagihans->lastItem() }} dari {{ number_format($tagihans->total(), 0, ',', '.') }} tagihan.</p>
                @endif
            </div>
        @else
            <div class="lv-empty">
                <div class="lv-empty-icon"><i class="fas fa-file-invoice" aria-hidden="true"></i></div>
                <h3 class="lv-section-title">{{ request()->filled('search') || request()->filled('tanggal_dari') || request()->filled('tanggal_sampai') ? 'Tidak ada tagihan yang sesuai' : 'Belum ada tagihan' }}</h3>
                <p class="lv-description">{{ request()->filled('search') || request()->filled('tanggal_dari') || request()->filled('tanggal_sampai') ? 'Coba ubah kata kunci atau rentang tanggal pencarian.' : 'Gunakan tombol Tambah Tagihan untuk mulai mencatat tagihan LOLO.' }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
