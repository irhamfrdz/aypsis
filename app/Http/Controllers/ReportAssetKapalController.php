<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\StockAmprahanUsage;
use App\Models\StockBan;
use App\Models\PembayaranAktivitasLain;
use Illuminate\Http\Request;

class ReportAssetKapalController extends Controller
{
    public function index()
    {
        return view('report.asset-kapal.select-date');
    }

    public function view(Request $request)
    {
        $filters = $request->validate([
            'tanggal_dari' => ['required', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ]);
        $assets = Asset::with('kapal')->where('lokasi', 'Di kapal')
            ->whereDate('tanggal_perolehan', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal_perolehan', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal_perolehan')->orderBy('id')->paginate(25, ['*'], 'asset_page')->withQueryString();

        $amprahans = StockAmprahanUsage::with(['stockAmprahan', 'kapal'])
            ->whereNotNull('kapal_id')
            ->whereDate('tanggal_pengambilan', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal_pengambilan', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal_pengambilan')->orderBy('id')
            ->paginate(25, ['*'], 'amprahan_page')->withQueryString();

        $bans = StockBan::with(['kapal', 'namaStockBan'])
            ->whereNotNull('kapal_id')
            ->whereDate('tanggal_kirim', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal_kirim', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal_kirim')->orderBy('id')
            ->paginate(25, ['*'], 'ban_page')->withQueryString();

        $pembayarans = PembayaranAktivitasLain::query()
            ->whereNotNull('nomor_voyage')->whereRaw("TRIM(nomor_voyage) <> ''")
            ->whereDate('tanggal', '>=', $filters['tanggal_dari'])
            ->whereDate('tanggal', '<=', $filters['tanggal_sampai'])
            ->orderBy('tanggal')->orderBy('id')
            ->paginate(25, ['*'], 'pembayaran_page')->withQueryString();

        return view('report.asset-kapal.index', compact('assets', 'filters', 'amprahans', 'bans', 'pembayarans'));
    }
}
