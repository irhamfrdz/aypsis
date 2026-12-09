<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Services\RitSuratJalanService;
use App\Services\ReportOngkosTrukService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
    public function calculate(Request $request, RitSuratJalanService $ritService): JsonResponse
    {
        $data = $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'karyawan_ids' => 'required|array|min:1|max:100',
            'karyawan_ids.*' => ['required', 'integer', 'distinct', Rule::exists('karyawans', 'id')],
        ]);
        $employees = Karyawan::whereIn('id', $data['karyawan_ids'])
            ->whereRaw('UPPER(TRIM(pekerjaan)) IN (?, ?)', ['SUPIR TRUCK', 'SUPIR TRAILER'])
            ->orderBy('nama_lengkap')->get(['id', 'nik', 'nama_lengkap', 'nama_panggilan']);
        if ($employees->count() !== count($data['karyawan_ids'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'karyawan_ids' => 'Pilih karyawan SUPIR TRUCK atau SUPIR TRAILER.',
            ]);
        }
        $start = Carbon::createFromFormat('Y-m-d', $data['start_date'])->startOfDay();
        $end = Carbon::createFromFormat('Y-m-d', $data['end_date'])->endOfDay();
        // Reuse the report's rows, including its adjustment amounts and tanda terima period.
        $ongkosRows = app(ReportOngkosTrukService::class)->rows($start, $end);
        $rows = $employees->map(function ($employee) use ($ritService, $start, $end, $ongkosRows) {
            // Surat Jalan stores the driver's nickname or full name in supir/supir2.
            $names = collect([$employee->nama_panggilan, $employee->nama_lengkap])
                ->map(fn ($name) => mb_strtoupper(trim((string) $name)))
                ->filter()->unique()->values()->all();
            $count = 0;
            $totalOb = 0;
            $totalUangJalan = 0;
            if ($names) {
                foreach ([$ritService->regular($start, $end), $ritService->bongkaran($start, $end)] as $query) {
                    $count += $query->where(function ($query) use ($names) {
                        $query->whereIn(DB::raw('UPPER(TRIM(supir))'), $names)
                            ->orWhereIn(DB::raw('UPPER(TRIM(supir2))'), $names);
                    })->count();
                }
                // Match Report Pranota OB: sum item biaya by the parent tanggal_ob.
                $totalOb = round((float) DB::table('pranota_ob_items')
                    ->join('pranota_obs', 'pranota_obs.id', '=', 'pranota_ob_items.pranota_ob_id')
                    ->whereBetween('pranota_obs.tanggal_ob', [$start, $end])
                    ->whereIn(DB::raw('UPPER(TRIM(pranota_ob_items.supir))'), $names)
                    ->sum('pranota_ob_items.biaya'), 2);
                $totalUangJalan = round((float) $ongkosRows->filter(fn ($row) =>
                    in_array(mb_strtoupper(trim((string) ($row['supir'] ?? ''))), $names, true)
                )->sum('uang_jalan'), 2);
            }

            return ['id' => $employee->id, 'nik' => $employee->nik, 'nama' => $employee->nama_lengkap,
                'jumlah_rit' => $count, 'tarif' => 85000, 'total_rit' => $count * 85000,
                'total_ob' => $totalOb, 'total_uang_jalan' => $totalUangJalan,
                'total' => round(($count * 85000) + $totalOb + $totalUangJalan, 2)];
        });

        return response()->json([
            'html' => view('tunjangan-umkm._calculation', ['rows' => $rows, 'start' => $start, 'end' => $end])->render(),
            'rows' => $rows, 'total_rit' => $rows->sum('jumlah_rit'),
            'total_nominal_rit' => $rows->sum('total_rit'), 'total_ob' => $rows->sum('total_ob'), 'total_uang_jalan' => $rows->sum('total_uang_jalan'),
            'total_tunjangan' => $rows->sum('total'),
        ]);
    }

}
