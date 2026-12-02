<?php

namespace App\Http\Controllers;

use App\Models\Asset;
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
            ->orderBy('tanggal_perolehan')->orderBy('id')->paginate(25)->withQueryString();

        return view('report.asset-kapal.index', compact('assets', 'filters'));
    }
}
