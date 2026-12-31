<?php

namespace App\Http\Controllers;

use App\Helpers\UangMakanHelper;
use App\Models\HariLibur;
use Illuminate\Http\Request;

class PayrollController extends Controller
{
    public function index()
    {
        return view('payroll.index');
    }

    public function uangMakan(Request $request)
    {
        $startDate = $request->start_date ? \Carbon\Carbon::parse($request->start_date) : now()->startOfWeek();
        $endDate = $request->end_date ? \Carbon\Carbon::parse($request->end_date) : now()->endOfWeek();
        $penempatan = $request->penempatan;
        $group = $request->group;
        $subGroup = $request->sub_group;
        $cabang = $request->cabang;
        $tipeKaryawan = $request->tipe_karyawan ?? 'all';

        $payrolls = [];
        $summaryEmployeeCount = 0;
        $summaryActiveCount = 0;
        $isGenerated = $request->has('generate');

        if ($isGenerated) {
            $hariLiburDates = HariLibur::whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
                ->pluck('tanggal')->mapWithKeys(fn ($tanggal) => [\Carbon\Carbon::parse($tanggal)->toDateString() => true])->all();

            $allKaryawans = collect();

            if ($tipeKaryawan === 'all' || $tipeKaryawan === 'Karyawan') {
                $query = \App\Models\Karyawan::where('status', 'active');
                if (! empty($penempatan)) {
                    $query->where('penempatan', $penempatan);
                }
                if (! empty($group)) {
                    $query->where(function ($q) use ($group) {
                        $q->where('grup', 'LIKE', '%"'.$group.':%')
                            ->orWhere('grup', 'LIKE', '%"'.$group.'"%');
                    });
                }
                if (! empty($subGroup)) {
                    $query->where('grup', 'LIKE', '%:'.$subGroup.'"%');
                }
                if (! empty($cabang)) {
                    $query->where('cabang', $cabang);
                }
                $karyawans = $query->with(['absensi' => function ($q) use ($startDate, $endDate) {
                    $q->where('waktu', '>=', $startDate->copy()->startOfDay()->addHours(6))
                        ->where('waktu', '<', $endDate->copy()->startOfDay()->addDay()->addHours(6))
                        ->whereIn('tipe', ['Masuk', 'Pulang']);
                }, 'uangMakanTerbaru'])->orderBy('nama_lengkap', 'asc')->get();
                $allKaryawans = $allKaryawans->merge($karyawans);
            }

            if ($tipeKaryawan === 'all' || $tipeKaryawan === 'KaryawanTidakTetap') {
                $queryNon = \App\Models\KaryawanTidakTetap::query();
                if (! empty($penempatan)) {
                    $queryNon->where('penempatan', $penempatan);
                }
                if (! empty($group)) {
                    $queryNon->where(function ($q) use ($group) {
                        $q->where('group', 'LIKE', '%"'.$group.':%')
                            ->orWhere('group', 'LIKE', '%"'.$group.'"%');
                    });
                }
                if (! empty($subGroup)) {
                    $queryNon->where('group', 'LIKE', '%:'.$subGroup.'"%');
                }
                if (! empty($cabang)) {
                    $queryNon->where('cabang', $cabang);
                }
                $nonKaryawans = $queryNon->with(['absensi' => function ($q) use ($startDate, $endDate) {
                    $q->where('waktu', '>=', $startDate->copy()->startOfDay()->addHours(6))
                        ->where('waktu', '<', $endDate->copy()->startOfDay()->addDay()->addHours(6))
                        ->whereIn('tipe', ['Masuk', 'Pulang']);
                }, 'uangMakanTerbaru'])->orderBy('nama_lengkap', 'asc')->get();
                $allKaryawans = $allKaryawans->merge($nonKaryawans);
            }

            // Ringkasan memakai kandidat sesuai filter, termasuk yang belum memiliki absensi.
            $summaryEmployeeCount = $allKaryawans->count();
            $summaryActiveCount = $allKaryawans->filter(fn ($employee) => $employee->status === 'active')->count();

            foreach ($allKaryawans as $k) {
                $isNominalTetap = UangMakanHelper::isNominalTetap($k);
                $isSatpam = UangMakanHelper::includesSundayAttendance($k);
                $isSatpamPelabuhan = false;
                if ($k instanceof \App\Models\Karyawan) {
                    $kGrup = is_string($k->grup) ? json_decode($k->grup, true) : (array) $k->grup;
                } else {
                    $kGrup = is_string($k->group) ? json_decode($k->group, true) : (array) $k->group;
                }
                if (is_array($kGrup)) {
                    foreach ($kGrup as $g) {
                        if (stripos($g, 'SATPAM GARASI') !== false) {
                            $isSatpam = true;
                        }
                        if (stripos($g, 'SATPAM PELABUHAN') !== false) {
                            $isSatpam = true;
                            $isSatpamPelabuhan = true;
                        }
                    }
                }

                // Match the attendance page: each workday runs from 06:00 until 06:00 the next day.
                $uniqueDaysDates = $k->absensi->filter(function ($abs) use ($isSatpam, $hariLiburDates) {
                    if ($isSatpam) {
                        return true;
                    }

                    $workDate = \Carbon\Carbon::parse($abs->waktu)->subHours(6);

                    return ! $workDate->isSunday() && ! isset($hariLiburDates[$workDate->toDateString()]);
                })->map(function ($abs) {
                    return \Carbon\Carbon::parse($abs->waktu)->subHours(6)->format('Y-m-d');
                })->unique()->values();
                $uniqueDays = $uniqueDaysDates->count();

                if ($uniqueDays > 0) {
                    // Determine multiplier based on penempatan
                    $multiplier = 1;
                    if (! $isNominalTetap && (strcasecmp(trim($k->penempatan ?? ''), 'Pelabuhan 1') === 0 || $k->penempatan == '1')) {
                        $multiplier = 2;
                    }

                    $karyawanNominalDasar = $k->uangMakanTerbaru ? $k->uangMakanTerbaru->nominal : ($k->nominal_uang_makan ?? 0);

                    if ($isNominalTetap) {
                        $totalPayout = $karyawanNominalDasar;
                    } elseif ($isSatpamPelabuhan) {
                        $totalPayout = $multiplier * $karyawanNominalDasar;
                    } else {
                        $totalPayout = $uniqueDays * $multiplier * $karyawanNominalDasar;
                    }

                    $payrolls[] = [
                        'karyawan' => $k,
                        'total_kehadiran' => $uniqueDays,
                        'dates_kehadiran' => $uniqueDaysDates->toArray(),
                        'multiplier' => $multiplier,
                        'nominal_per_hari' => $karyawanNominalDasar,
                        'total_payout' => $totalPayout,
                        'is_satpam_pelabuhan' => $isSatpamPelabuhan,
                        'is_nominal_tetap' => $isNominalTetap,
                    ];
                }
            }
        }

        // Group options follow employee assignments; Sub Group options follow Master Departemen.
        $allKaryawans = \App\Models\Karyawan::where('status', 'active')->get(['grup']);
        $allGroups = [];
        foreach ($allKaryawans as $k) {
            $kGrup = is_string($k->grup) ? json_decode($k->grup, true) : (array) $k->grup;
            if (is_array($kGrup)) {
                foreach ($kGrup as $g) {
                    $parts = explode(':', $g, 2);
                    if ($parts[0] !== '' && ! in_array($parts[0], $allGroups)) {
                        $allGroups[] = $parts[0];
                    }
                }
            }
        }
        sort($allGroups);
        $allSubGroups = \App\Models\Departemen::where('is_active', true)
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen');

        $allCabang = \App\Models\Karyawan::where('status', 'active')->whereNotNull('cabang')->where('cabang', '!=', '')->distinct()->pluck('cabang')->sort()->values();

        // Sertakan pranota submitted meskipun sudah terhubung ke PUML (50 data terbaru).
        $riwayatPranota = \App\Models\PranotaUangMakan::with(['details.karyawan'])
            ->withCount('details')
            ->where(fn ($query) => $query->whereNull('pranota_puml_id')->orWhere('status', 'submitted'))
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        // Suggested nomor pranota berikutnya
        $prefix = 'PUM-'.now()->format('y').'-'.now()->format('m').'-';
        $lastPranota = \App\Models\PranotaUangMakan::where('nomor_pranota', 'like', $prefix.'%')
            ->orderBy('nomor_pranota', 'desc')
            ->first();
        if ($lastPranota) {
            $parts = explode('-', $lastPranota->nomor_pranota);
            $lastNum = isset($parts[3]) ? (int) $parts[3] : 0;
            $nextNum = str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
            $suggestedNomorPranota = $prefix.$nextNum;
        } else {
            $suggestedNomorPranota = $prefix.'001';
        }

        return view('payroll.uang-makan', compact(
            'startDate',
            'endDate',
            'penempatan',
            'group',
            'subGroup',
            'cabang',
            'allGroups',
            'allSubGroups',
            'allCabang',
            'payrolls',
            'summaryEmployeeCount',
            'summaryActiveCount',
            'isGenerated',
            'riwayatPranota',
            'suggestedNomorPranota'
        ));
    }

    public function storeUangMakan(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $startDate = \Carbon\Carbon::parse($request->start_date);
        $endDate = \Carbon\Carbon::parse($request->end_date);
        $penempatan = $request->penempatan;
        $group = $request->group;
        $subGroup = $request->sub_group;
        $cabang = $request->cabang;
        $tipeKaryawan = $request->tipe_karyawan ?? 'all';

        $allKaryawans = collect();

        if ($tipeKaryawan === 'all' || $tipeKaryawan === 'Karyawan') {
            $query = \App\Models\Karyawan::where('status', 'active');
            if (! empty($penempatan)) {
                $query->where('penempatan', $penempatan);
            }
            if (! empty($group)) {
                $query->where(function ($q) use ($group) {
                    $q->where('grup', 'LIKE', '%"'.$group.':%')
                        ->orWhere('grup', 'LIKE', '%"'.$group.'"%');
                });
            }
            if (! empty($subGroup)) {
                $query->where('grup', 'LIKE', '%:'.$subGroup.'"%');
            }
            if (! empty($cabang)) {
                $query->where('cabang', $cabang);
            }
            $karyawans = $query->with(['absensi' => function ($q) use ($startDate, $endDate) {
                $q->where('waktu', '>=', $startDate->copy()->startOfDay()->addHours(6))
                        ->where('waktu', '<', $endDate->copy()->startOfDay()->addDay()->addHours(6))
                    ->whereIn('tipe', ['Masuk', 'Pulang']);
            }, 'uangMakanTerbaru'])->orderBy('nama_lengkap', 'asc')->get();
            $allKaryawans = $allKaryawans->merge($karyawans);
        }

        if ($tipeKaryawan === 'all' || $tipeKaryawan === 'KaryawanTidakTetap') {
            $queryNon = \App\Models\KaryawanTidakTetap::query();
            if (! empty($penempatan)) {
                $queryNon->where('penempatan', $penempatan);
            }
            if (! empty($group)) {
                $queryNon->where(function ($q) use ($group) {
                    $q->where('group', 'LIKE', '%"'.$group.':%')
                        ->orWhere('group', 'LIKE', '%"'.$group.'"%');
                });
            }
            if (! empty($subGroup)) {
                $queryNon->where('group', 'LIKE', '%:'.$subGroup.'"%');
            }
            if (! empty($cabang)) {
                $queryNon->where('cabang', $cabang);
            }
            $nonKaryawans = $queryNon->with(['absensi' => function ($q) use ($startDate, $endDate) {
                $q->where('waktu', '>=', $startDate->copy()->startOfDay()->addHours(6))
                        ->where('waktu', '<', $endDate->copy()->startOfDay()->addDay()->addHours(6))
                    ->whereIn('tipe', ['Masuk', 'Pulang']);
            }, 'uangMakanTerbaru'])->orderBy('nama_lengkap', 'asc')->get();
            $allKaryawans = $allKaryawans->merge($nonKaryawans);
        }

        $submittedPayrolls = $request->input('payrolls', []);
        $hariLiburDates = HariLibur::whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('tanggal')->mapWithKeys(fn ($tanggal) => [\Carbon\Carbon::parse($tanggal)->toDateString() => true])->all();

        $count = 0;
        foreach ($allKaryawans as $k) {
            $isNominalTetap = UangMakanHelper::isNominalTetap($k);
            $isSatpam = UangMakanHelper::includesSundayAttendance($k);
            $isSatpamPelabuhan = false;
            $kGrup = is_string($k->grup) ? json_decode($k->grup, true) : (array) $k->grup;
            if (is_array($kGrup)) {
                foreach ($kGrup as $g) {
                    if (stripos($g, 'SATPAM GARASI') !== false) {
                        $isSatpam = true;
                    }
                    if (stripos($g, 'SATPAM PELABUHAN') !== false) {
                        $isSatpam = true;
                        $isSatpamPelabuhan = true;
                    }
                }
            }

            $uniqueDaysDates = $k->absensi->filter(function ($abs) use ($isSatpam, $hariLiburDates) {
                if ($isSatpam) {
                    return true;
                }

                $workDate = \Carbon\Carbon::parse($abs->waktu)->subHours(6);

                return ! $workDate->isSunday() && ! isset($hariLiburDates[$workDate->toDateString()]);
            })->map(function ($abs) {
                return \Carbon\Carbon::parse($abs->waktu)->subHours(6)->format('Y-m-d');
            })->unique()->values();
            $uniqueDays = $uniqueDaysDates->count();

            if ($uniqueDays > 0) {
                $multiplier = 1;
                if (! $isNominalTetap && (strcasecmp(trim($k->penempatan ?? ''), 'Pelabuhan 1') === 0 || $k->penempatan == '1')) {
                    $multiplier = 2;
                }

                // Identifikasi tipe dan id unik untuk mengambil data manual dari form
                $formKey = class_basename($k).'_'.$k->id;

                // Prioritaskan nilai dari form input manual, jika tidak ada gunakan data Uang Makan terbaru
                $karyawanNominalDasar = $submittedPayrolls[$formKey]['nominal_per_hari'] ?? ($k->uangMakanTerbaru ? $k->uangMakanTerbaru->nominal : ($k->nominal_uang_makan ?? 0));

                if ($isNominalTetap) {
                    $totalPayout = $karyawanNominalDasar;
                } elseif ($isSatpamPelabuhan) {
                    $totalPayout = $multiplier * $karyawanNominalDasar;
                } else {
                    $totalPayout = $uniqueDays * $multiplier * $karyawanNominalDasar;
                }

                \App\Models\PayrollUangMakan::updateOrCreate(
                    [
                        'tipe_karyawan' => get_class($k),
                        'karyawan_id' => $k->id,
                        'periode_start' => $startDate->format('Y-m-d'),
                        'periode_end' => $endDate->format('Y-m-d'),
                    ],
                    [
                        'total_kehadiran' => $uniqueDays,
                        'multiplier' => $multiplier,
                        'nominal_per_hari' => $karyawanNominalDasar,
                        'total_payout' => $totalPayout,
                        'status' => 'draft',
                    ]
                );
                $count++;
            }
        }

        $formattedStartDate = $startDate->format('Y-m-d');
        $formattedEndDate = $endDate->format('Y-m-d');
        $fileName = 'payroll_uang_makan_'.$formattedStartDate.'_sd_'.$formattedEndDate.'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\PayrollUangMakanExport($formattedStartDate, $formattedEndDate, $penempatan),
            $fileName
        );
    }
}
