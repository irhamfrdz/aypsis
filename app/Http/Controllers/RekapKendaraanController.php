<?php

namespace App\Http\Controllers;

use App\Models\Mobil;
use Illuminate\Http\Request;

class RekapKendaraanController extends Controller
{
    public function bbm(Request $request, Mobil $mobil)
    {
        abort_unless(strtoupper(trim($mobil->jenis)) === 'TRACTOR HEAD' && $mobil->lokasi === 'BTM', 404);
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
        ]);
        $query = $mobil->biayaBensin();
        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->input('end_date'));
        }
        $summary = (clone $query)->selectRaw('COALESCE(SUM(liter), 0) as total_liter, COALESCE(SUM(biaya), 0) as total_biaya')->first();
        $items = $query->with('supir')->orderByDesc('tanggal')->orderByDesc('id')->paginate(20)->withQueryString();

        return view('rekap.kendaraan-bbm', compact('mobil', 'items', 'summary'));
    }

    public function index(Request $request)
    {
        $request->validate([
            'lokasi' => 'nullable|in:BTM,JKT',
            'search' => 'nullable|string|max:100',
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
        ]);
        $query = Mobil::with('karyawan')
            ->withCount(['biayaBensin as total_transaksi_bbm' => function ($query) use ($request) {
                $query->where('mobils.lokasi', 'BTM');
                if ($request->filled('start_date')) {
                    $query->whereDate('tanggal', '>=', $request->input('start_date'));
                }
                if ($request->filled('end_date')) {
                    $query->whereDate('tanggal', '<=', $request->input('end_date'));
                }
            }])
            ->whereRaw('UPPER(TRIM(jenis)) = ?', ['TRACTOR HEAD']);

        if ($request->user()?->karyawan?->cabang === 'BTM') {
            $query->where('lokasi', 'BTM');
        }

        if ($request->filled('lokasi')) {
            $query->where('lokasi', $request->input('lokasi'));
        }

        if ($request->filled('search')) {
            $query->where('nomor_polisi', 'like', '%'.trim($request->input('search')).'%');
        }

        $mobils = $query->orderBy('nomor_polisi')->orderBy('id')->paginate(25)->withQueryString();

        return view('rekap.kendaraan', compact('mobils'));
    }
}
