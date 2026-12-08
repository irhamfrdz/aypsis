<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TunjanganUmkmController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $request->validate(['search' => 'nullable|string|max:255']);
        $search = trim((string) $request->input('search', ''));
        $showKaryawan = $request->boolean('hitung');
        $karyawans = $showKaryawan
            ? Karyawan::query()
                ->whereRaw('UPPER(TRIM(pekerjaan)) IN (?, ?)', ['SUPIR TRUCK', 'SUPIR TRAILER'])
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('nama_lengkap', 'like', '%'.$search.'%')
                            ->orWhere('nik', 'like', '%'.$search.'%');
                    });
                })
                ->orderBy('nama_lengkap')->orderBy('id')
                ->paginate(25, ['id', 'nik', 'nama_lengkap', 'pekerjaan', 'cabang', 'departemen'])
                ->appends(['hitung' => 1, 'search' => $search])
            : null;

        if ($request->ajax() && $showKaryawan) {
            return response()->json([
                'html' => view('tunjangan-umkm._karyawan', compact('karyawans'))->render(),
                'total' => number_format($karyawans->total(), 0, ',', '.'),
            ]);
        }

        return view('tunjangan-umkm.index', compact('showKaryawan', 'karyawans', 'search'));
    }
}
