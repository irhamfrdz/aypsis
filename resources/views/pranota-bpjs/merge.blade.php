@extends('layouts.app')
@section('title', 'Gabungkan Pranota BPJS')
@section('page_title', 'Gabungkan Pranota BPJS')

@section('content')
<div class="bpjs-merge px-4 sm:px-6 lg:px-8 py-8 max-w-7xl mx-auto">
    <div class="merge-heading">
        <div><span class="merge-eyebrow"><i class="fas fa-file-excel" aria-hidden="true"></i> EXPORT BPJS</span>
    <h1 class="text-2xl font-bold text-gray-800 mb-2">Excel Gabungan Pranota</h1>
    <p class="merge-description">Pilih pranota dan unduh seluruh rinciannya dalam satu file Excel.</p>
        </div>
        <a href="{{ route('pranota-bpjs.index') }}" class="merge-back"><i class="fas fa-arrow-left" aria-hidden="true"></i> Kembali ke Riwayat</a>
    </div>
    <div class="merge-notice"><i class="fas fa-circle-info" aria-hidden="true"></i><span>Semua status dan periode dapat dipilih. Pranota asal tetap tersimpan; rincian karyawan dari setiap pranota akan disertakan.</span></div>
    @if(isset($errors) && $errors->any())
        <div role="alert" class="rounded-lg bg-red-50 text-red-700 p-4 mb-4">{{ $errors->first() }}</div>
    @endif
    <form id="bpjs-merge-form" method="POST" action="{{ route('pranota-bpjs.merge') }}">
        @csrf
        <div class="merge-filters">
            <div class="merge-search-field">
                <label for="merge-search" class="block text-sm font-medium mb-1">Cari nomor atau keterangan</label>
                <input id="merge-search" type="search" class="merge-input" placeholder="Ketik nomor pranota atau keterangan...">
            </div>
            <div>
                <label for="merge-period" class="block text-sm font-medium mb-1">Periode</label>
                <select id="merge-period" class="merge-input">
                    <option value="">Semua periode</option>
                    @foreach($pranotas->map(fn ($p) => str_pad($p->periode_bulan, 2, '0', STR_PAD_LEFT).'/'.$p->periode_tahun)->unique() as $period)
                        <option value="{{ $period }}">{{ $period }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="merge-table-card">
            <div class="merge-table-heading"><div><strong>Daftar Pranota</strong><span>{{ $pranotas->count() }} pranota tersedia</span></div><span class="merge-table-hint">Centang minimal 2 pranota</span></div>
            <div class="merge-table-scroll">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="p-3 text-left">Pilih</th><th class="p-3 text-left">Nomor / Keterangan</th><th class="p-3 text-left">Tanggal</th><th class="p-3 text-left">Periode</th><th class="p-3 text-right">Karyawan</th><th class="p-3 text-right">Total</th><th class="p-3 text-left">Status</th></tr></thead>
                <tbody>
                @foreach($pranotas as $pranota)
                    @php($period = str_pad($pranota->periode_bulan, 2, '0', STR_PAD_LEFT).'/'.$pranota->periode_tahun)
                    <tr data-merge-row data-period="{{ $period }}" class="merge-row border-t border-gray-100">
                        <td class="p-3"><input type="checkbox" name="pranota_ids[]" value="{{ $pranota->id }}" aria-label="Pilih {{ $pranota->nomor_pranota }}" @checked(in_array($pranota->id, old('pranota_ids', [])))></td>
                        <td class="p-3 merge-document"><label class="cursor-pointer" data-merge-label>{{ $pranota->nomor_pranota }}</label><p class="text-xs text-gray-500">{{ $pranota->keterangan }}</p></td>
                        <td class="p-3 whitespace-nowrap">{{ $pranota->tanggal_pranota->format('d/m/Y') }}</td>
                        <td class="p-3"><span class="merge-period-badge">{{ $period }}</span></td>
                        <td class="p-3 text-right">{{ $pranota->total_karyawan }}</td>
                        <td class="p-3 text-right whitespace-nowrap">Rp {{ number_format($pranota->grand_total, 2, ',', '.') }}</td>
                        <td class="p-3"><span class="merge-status {{ match($pranota->status) { 'paid' => 'is-paid', 'approved' => 'is-approved', 'unpaid' => 'is-unpaid', default => 'is-draft' } }}"><span aria-hidden="true">?</span> {{ ucfirst($pranota->status) }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <p id="merge-empty" class="p-6 text-center text-gray-500" @if($pranotas->isNotEmpty()) hidden @endif>Tidak ada pranota berisi rincian yang sesuai dengan pencarian.</p>
        </div>
        <div class="merge-actions">
            <div class="merge-selection"><span class="merge-selection-icon"><i class="fas fa-layer-group" aria-hidden="true"></i></span><div><p id="merge-summary" aria-live="polite"></p><p class="merge-selection-help">Pilih 2?100 pranota untuk mengunduh Excel.</p><p id="merge-warning" role="alert"></p></div></div>
            <div class="merge-buttons">
                <button id="merge-clear" type="button" class="merge-reset">Batalkan Pilihan</button>
                <button id="merge-submit" type="submit" disabled class="merge-download"><i class="fas fa-file-arrow-down" aria-hidden="true"></i> Download Excel Gabungan</button>
            </div>
        </div>
    </form>
</div>
<script src="{{ asset('js/pranota-bpjs-merge.js') }}?v={{ filemtime(public_path('js/pranota-bpjs-merge.js')) }}" defer></script>
<style>
.bpjs-merge { color: #334155; }
.bpjs-merge .merge-heading { display:flex; justify-content:space-between; align-items:center; gap:24px; margin-bottom:24px; }
.bpjs-merge .merge-eyebrow { display:inline-flex; align-items:center; gap:8px; color:#0f766e; font-size:11px; font-weight:700; letter-spacing:.12em; margin-bottom:10px; }
.bpjs-merge h1 { color:#0f172a; font-size:28px; line-height:1.3; letter-spacing:-.025em; margin-bottom:8px; }
.bpjs-merge .merge-description { color:#64748b; font-size:14px; line-height:1.6; }
.bpjs-merge .merge-back { display:inline-flex; align-items:center; gap:10px; white-space:nowrap; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; background:#fff; font-size:13px; font-weight:600; }
.bpjs-merge .merge-notice { display:flex; align-items:flex-start; gap:12px; padding:16px 20px; border:1px solid #ccfbf1; border-radius:14px; background:#f0fdfa; color:#115e59; font-size:13px; line-height:1.7; margin-bottom:24px; }
.bpjs-merge .merge-notice i { margin-top:4px; }
.bpjs-merge .merge-filters { display:flex; gap:20px; padding:24px; background:#fff; border:1px solid #e2e8f0; border-radius:16px; margin-bottom:20px; }
.bpjs-merge .merge-search-field { flex:1; }
.bpjs-merge .merge-filters label { color:#475569; font-size:12px; font-weight:600; margin-bottom:8px; display:block; }
.bpjs-merge .merge-input { width:100%; min-width:190px; height:44px; padding:10px 14px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:10px; font-size:14px; color:#334155; }
.bpjs-merge .merge-input:focus { outline:2px solid #99f6e4; outline-offset:2px; border-color:#0d9488; }
.bpjs-merge .merge-table-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden; box-shadow:0 2px 6px #0f172a04; }
.bpjs-merge .merge-table-heading { padding:20px 24px; display:flex; align-items:center; justify-content:space-between; gap:16px; border-bottom:1px solid #e2e8f0; }
.bpjs-merge .merge-table-heading strong { color:#0f172a; font-size:15px; }
.bpjs-merge .merge-table-heading span { font-size:12px; color:#64748b; margin-left:12px; }
.bpjs-merge .merge-table-scroll { overflow:auto; max-height:600px; }
.bpjs-merge table { width:100%; min-width:850px; border-collapse:separate; border-spacing:0; }
.bpjs-merge thead { position:sticky; top:0; z-index:1; }
.bpjs-merge th { background:#f8fafc; color:#64748b; font-size:11px; text-transform:uppercase; letter-spacing:.045em; padding:14px 18px; border-bottom:1px solid #e2e8f0; white-space:nowrap; }
.bpjs-merge td { padding:18px; border-bottom:1px solid #f1f5f9; font-size:13px; font-variant-numeric:tabular-nums; }
.bpjs-merge .merge-row { transition:background .15s; }
.bpjs-merge .merge-row:hover { background:#f8fafc; }
.bpjs-merge .merge-row.is-selected { background:#f0fdfa; }
.bpjs-merge input[type=checkbox] { width:17px; height:17px; accent-color:#0d9488; cursor:pointer; vertical-align:middle; }
.bpjs-merge input[type=checkbox]:focus-visible { outline:2px solid #0d9488; outline-offset:3px; }
.bpjs-merge .merge-document label { color:#0f172a; font-weight:600; }
.bpjs-merge .merge-document p { max-width:280px; margin-top:5px; white-space:normal; overflow-wrap:anywhere; line-height:1.5; }
.bpjs-merge .merge-period-badge { display:inline-block; padding:4px 9px; border-radius:6px; background:#f1f5f9; font-size:12px; color:#475569; white-space:nowrap; }
.bpjs-merge .merge-status { display:inline-flex; gap:6px; align-items:center; border-radius:20px; padding:5px 10px; font-size:11px; font-weight:600; white-space:nowrap; }
.bpjs-merge .is-paid { background:#dcfce7; color:#15803d; }
.bpjs-merge .is-approved { background:#dbeafe; color:#1d4ed8; }
.bpjs-merge .is-unpaid { background:#fef3c7; color:#92400e; }
.bpjs-merge .is-draft { background:#f1f5f9; color:#64748b; }
.bpjs-merge .merge-actions { position:sticky; bottom:16px; z-index:2; display:flex; align-items:center; justify-content:space-between; gap:24px; background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:20px 24px; margin-top:20px; box-shadow:0 8px 30px #0f172a0d; }
.bpjs-merge .merge-selection { display:flex; gap:12px; align-items:center; min-width:0; }
.bpjs-merge .merge-selection-icon { display:grid; place-items:center; flex-shrink:0; width:42px; height:42px; border-radius:12px; background:#f0fdfa; color:#0d9488; }
.bpjs-merge #merge-summary { font-size:13px; font-weight:600; color:#0f172a; overflow-wrap:anywhere; }
.bpjs-merge .merge-selection-help { font-size:12px; color:#64748b; margin-top:4px; }
.bpjs-merge #merge-warning { color:#b91c1c; font-size:12px; margin-top:4px; }
.bpjs-merge .merge-buttons { display:flex; gap:10px; flex-shrink:0; }
.bpjs-merge .merge-buttons button { padding:12px 16px; border-radius:10px; font-size:13px; font-weight:600; transition:background .15s; }
.bpjs-merge .merge-reset { border:1px solid #e2e8f0; color:#64748b; background:#fff; }
.bpjs-merge .merge-reset:hover,.bpjs-merge .merge-back:hover { background:#f8fafc; }
.bpjs-merge .merge-download { display:inline-flex; align-items:center; justify-content:center; gap:8px; background:#0d9488; color:#fff; }
.bpjs-merge .merge-download:hover:enabled { background:#0f766e; }
.bpjs-merge .merge-download:disabled { background:#cbd5e1; color:#475569; cursor:not-allowed; }
@media(max-width:768px) {
.bpjs-merge .merge-heading,.bpjs-merge .merge-filters,.bpjs-merge .merge-actions { flex-direction:column; align-items:stretch; }
.bpjs-merge h1 { font-size:24px; }
.bpjs-merge .merge-back { align-self:flex-start; }
.bpjs-merge .merge-table-hint { display:none; }
.bpjs-merge .merge-buttons { flex-wrap:wrap; }
.bpjs-merge .merge-download { flex:1; }
.bpjs-merge .merge-actions { bottom:8px; padding:16px; gap:16px; }
}
</style>
@endsection
