<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Karyawan;
use App\Models\Mesin;
use App\Services\AbsensiDeletionGuard;
use App\Services\WorkingHoursService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    /**
     * Build the actual timestamp for a manually entered attendance event.
     * Overtime checkout belongs to the next calendar day when its clock time
     * is earlier than the matching overtime check-in for the work date.
     */
    private function manualAttendanceDateTime(string $nik, string $tanggal, string $tipe, string $time, ?string $submittedOvertimeStart = null): Carbon
    {
        $waktu = Carbon::parse($tanggal.' '.$time);

        if ($tipe === 'Lembur_Pulang') {
            $overtimeStart = $submittedOvertimeStart;

            if (empty($overtimeStart)) {
                $existingStart = Absensi::where('nik', $nik)
                    ->whereIn(\DB::raw('LOWER(tipe)'), ['lembur_masuk', 'lembur masuk', 'mulai lembur', 'lembur'])
                    ->workDates($tanggal)
                    ->orderBy('waktu', 'desc')
                    ->first();

                $overtimeStart = $existingStart
                    ? Carbon::parse($existingStart->waktu)->format('H:i')
                    : null;
            }

            if (! empty($overtimeStart) && $time < $overtimeStart) {
                $waktu->addDay();
            }

            return $waktu;
        }

        if (in_array($tipe, ['Pulang', 'Istirahat_Keluar', 'Istirahat_Masuk']) && $time < '06:00') {
            $waktu->addDay();
        }

        return $waktu;
    }

    /**
     * Download User Data from fingerprint machine (MDB)
     */
    public function exportMachineUsers()
    {
        $mdbPath = env('MDB_PATH', 'C:\\Program Files (x86)\\Solution\\att2000.mdb');

        try {
            if (! function_exists('odbc_connect')) {
                throw new \Exception('Ekstensi ODBC tidak aktif di PHP web server.');
            }

            $conn = odbc_connect("Driver={Microsoft Access Driver (*.mdb, *.accdb)};Dbq=$mdbPath;Uid=;Pwd=;", '', '');

            if (! $conn) {
                throw new \Exception(odbc_errormsg());
            }

            $query = 'SELECT u.Badgenumber, u.Name, u.USERID FROM USERINFO u ORDER BY u.USERID ASC';
            $result = odbc_exec($conn, $query);

            $mdbUsers = [];
            while ($row = odbc_fetch_array($result)) {
                $mdbUsers[] = $row;
            }
            odbc_close($conn);

            $filename = 'data_user_mesin_finger_'.date('Y-m-d_H-i-s').'.csv';

            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => "attachment; filename=\"$filename\"",
                'Pragma' => 'no-cache',
                'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
                'Expires' => '0',
            ];

            $callback = function () use ($mdbUsers) {
                $file = fopen('php://output', 'w');
                // CSV Header
                fputcsv($file, ['No', 'USERID', 'Badgenumber (NIK)', 'Name']);

                $no = 1;
                foreach ($mdbUsers as $user) {
                    fputcsv($file, [
                        $no++,
                        $user['USERID'],
                        $user['Badgenumber'],
                        $user['Name'],
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal membaca database mesin finger: '.$e->getMessage());
        }
    }

    /**
     * Display a listing of attendance logs.
     */
    /**
     * Parse date safely from multiple possible formats.
     */
    private function parseDateSafe($dateStr, $default)
    {
        if (empty($dateStr)) {
            return Carbon::parse($default);
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $dateStr);
        } catch (\Exception $e) {
            try {
                return Carbon::createFromFormat('d/m/Y', $dateStr);
            } catch (\Exception $e2) {
                try {
                    return Carbon::parse($dateStr);
                } catch (\Exception $e3) {
                    return Carbon::parse($default);
                }
            }
        }
    }

    private function applyAttendanceTimeFilter(Builder $query, Request $request): void
    {
        $request->validate([
            'time_field' => 'nullable|in:waktu_masuk,waktu_pulang,waktu_istirahat_keluar,waktu_istirahat_masuk,waktu_lembur_masuk,waktu_lembur_pulang',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i',
        ]);

        if (! $request->filled('start_time') && ! $request->filled('end_time')) {
            return;
        }

        // Filter the aggregated time shown in the table, keeping the other scans intact.
        $column = $request->input('time_field') ?: 'waktu_masuk';
        $start = $request->filled('start_time') ? $request->input('start_time').':00' : null;
        $end = $request->filled('end_time') ? $request->input('end_time').':59' : null;

        if ($start !== null && $end !== null && $start > $end) {
            $query->havingRaw("(TIME($column) >= ? OR TIME($column) <= ?)", [$start, $end]);
        } else {
            if ($start !== null) {
                $query->havingRaw("TIME($column) >= ?", [$start]);
            }
            if ($end !== null) {
                $query->havingRaw("TIME($column) <= ?", [$end]);
            }
        }
    }

    public function index(Request $request)
    {
        $query = Absensi::with(['karyawan', 'karyawanByNik', 'karyawanTidakTetapByNik']);

        // Filter by Date (Single Date)
        $defaultDate = Carbon::now()->toDateString();

        $startDateObj = $this->parseDateSafe($request->input('start_date'), $defaultDate);

        // If end_date is provided (via URL or other forms), use it. Otherwise, match start_date.
        $endDateObj = $request->filled('end_date')
            ? $this->parseDateSafe($request->input('end_date'), $startDateObj->toDateString())
            : $startDateObj->copy();

        $startDate = $startDateObj->toDateString();
        $endDate = $endDateObj->toDateString();

        $query->workDates($startDateObj, $endDateObj);

        // Filter by Search (Employee Name, NIK)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhereHas('karyawan', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    })
                    ->orWhereHas('karyawanByNik', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    })
                    ->orWhereHas('karyawanTidakTetapByNik', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Pekerjaan
        if ($request->filled('pekerjaan')) {
            $pekerjaan = $request->pekerjaan;
            $query->whereHas('karyawan', function ($kQ) use ($pekerjaan) {
                $kQ->where('pekerjaan', $pekerjaan);
            });
        }

        // Filter by Departemen
        if ($request->filled('departemen')) {
            $departemen = $request->departemen;
            $query->whereHas('karyawan', function ($kQ) use ($departemen) {
                $kQ->where('departemen', $departemen);
            });
        }

        // Filter by Divisi
        if ($request->filled('divisi')) {
            $divisi = $request->divisi;
            $query->whereHas('karyawan', function ($kQ) use ($divisi) {
                $kQ->where('divisi', $divisi);
            });
        }

        // Filter by Cabang
        if ($request->filled('cabang')) {
            $cabang = $request->cabang;
            $query->whereHas('karyawan', function ($kQ) use ($cabang) {
                $kQ->where('cabang', $cabang);
            });
        }

        // Machine logs can have no employee ID while manual logs have one.
        // NIK and work date identify the row; keep those logs together.
        $query->selectRaw('
            MAX(karyawan_id) as karyawan_id,
            nik,
            '.Absensi::workDateSql().' as tanggal,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN waktu ELSE NULL END) as waktu_masuk,
            '.Absensi::checkoutTimeSql().' as waktu_pulang,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_keluar", "istirahat keluar") THEN waktu ELSE NULL END) as waktu_istirahat_keluar,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_masuk", "istirahat masuk") THEN waktu ELSE NULL END) as waktu_istirahat_masuk,
            MIN(CASE WHEN LOWER(tipe) IN ("lembur_masuk", "lembur masuk", "mulai lembur", "lembur") THEN waktu ELSE NULL END) as waktu_lembur_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("lembur_pulang", "lembur pulang", "selesai lembur", "lembur keluar") THEN waktu ELSE NULL END) as waktu_lembur_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN mesin_id ELSE NULL END) as mesin_id_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN mesin_id ELSE NULL END) as mesin_id_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN device ELSE NULL END) as device_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN device ELSE NULL END) as device_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN latitude ELSE NULL END) as latitude_masuk,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN longitude ELSE NULL END) as longitude_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN latitude ELSE NULL END) as latitude_pulang,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN longitude ELSE NULL END) as longitude_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN detail_lokasi ELSE NULL END) as lokasi_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN detail_lokasi ELSE NULL END) as lokasi_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN foto ELSE NULL END) as foto_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN foto ELSE NULL END) as foto_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN status ELSE NULL END) as status_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN status ELSE NULL END) as status_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN keterangan ELSE NULL END) as keterangan_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN keterangan ELSE NULL END) as keterangan_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN verify_mode ELSE NULL END) as verify_mode_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN verify_mode ELSE NULL END) as verify_mode_pulang
        ')
            ->groupBy('nik', 'tanggal');

        if (Absensi::sessionMetadataAvailable()) {
            $query->selectRaw('GROUP_CONCAT(DISTINCT session_review_reason) as session_review_reason');
        }

        $this->applyAttendanceTimeFilter($query, $request);
        $absensis = $query->orderBy('tanggal', 'desc')->paginate(25)->withQueryString();
        $pekerjaans = Karyawan::whereNotNull('pekerjaan')->where('pekerjaan', '!=', '')->distinct()->pluck('pekerjaan');
        $divisis = Karyawan::whereNotNull('divisi')->where('divisi', '!=', '')->distinct()->pluck('divisi');
        $departemens = Karyawan::whereNull('tanggal_berhenti')->whereNotNull('departemen')->where('departemen', '!=', '')->distinct()->orderBy('departemen')->pluck('departemen');
        $cabangs = Karyawan::whereNotNull('cabang')->where('cabang', '!=', '')->distinct()->pluck('cabang');
        $mesins = Mesin::all()->keyBy('id');
        $karyawanList = Karyawan::whereNull('tanggal_berhenti')->orderBy('nama_lengkap')->get(['nik', 'nama_lengkap']);
        $nonKaryawanList = \App\Models\KaryawanTidakTetap::orderBy('nama_lengkap')->get(['nik', 'nama_lengkap']);

        return view('absensi.index', compact('absensis', 'pekerjaans', 'divisis', 'departemens', 'cabangs', 'startDate', 'endDate', 'mesins', 'karyawanList', 'nonKaryawanList'));
    }

    /**
     * Tampilkan detail absensi untuk seorang karyawan pada tanggal tertentu.
     */
    public function show($nik, $tanggal)
    {
        // Cari karyawan
        $nik = \App\Helpers\AttendanceNik::resolve($nik);
        $karyawan = Karyawan::where('nik', $nik)->first();
        if (! $karyawan) {
            $karyawan = \App\Models\KaryawanTidakTetap::where('nik', $nik)->first();
        }

        // Ambil semua log absensi karyawan tersebut pada tanggal yang dipilih
        // Gunakan tanggal sesi yang sama dengan daftar absensi.
        $absensis = Absensi::where('nik', $nik)
            ->workDates($tanggal)
            ->orderBy('waktu', 'asc')
            ->get();

        $mesins = Mesin::all()->keyBy('id');

        return view('absensi.show', compact('karyawan', 'tanggal', 'absensis', 'mesins', 'nik'));
    }

    public function exportExcel(Request $request)
    {
        $query = Absensi::with(['karyawan']);

        // Filter by Date Range safely
        $defaultStart = Carbon::now()->startOfMonth()->toDateString();
        $defaultEnd = Carbon::now()->endOfMonth()->toDateString();

        $startDateObj = $this->parseDateSafe($request->input('start_date'), $defaultStart);
        $endDateObj = $this->parseDateSafe($request->input('end_date'), $defaultEnd);

        $query->workDates($startDateObj, $endDateObj);

        // Filter by Search (Employee Name, NIK)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhereHas('karyawan', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Pekerjaan
        if ($request->filled('pekerjaan')) {
            $pekerjaan = $request->pekerjaan;
            $query->whereHas('karyawan', function ($kQ) use ($pekerjaan) {
                $kQ->where('pekerjaan', $pekerjaan);
            });
        }

        // Filter by Departemen
        if ($request->filled('departemen')) {
            $departemen = $request->departemen;
            $query->whereHas('karyawan', function ($kQ) use ($departemen) {
                $kQ->where('departemen', $departemen);
            });
        }

        // Filter by Divisi
        if ($request->filled('divisi')) {
            $divisi = $request->divisi;
            $query->whereHas('karyawan', function ($kQ) use ($divisi) {
                $kQ->where('divisi', $divisi);
            });
        }

        // Filter by Cabang
        if ($request->filled('cabang')) {
            $cabang = $request->cabang;
            $query->whereHas('karyawan', function ($kQ) use ($cabang) {
                $kQ->where('cabang', $cabang);
            });
        }

        // Use the same daily grouping as the attendance list.
        $query->selectRaw('
            MAX(karyawan_id) as karyawan_id,
            nik,
            '.Absensi::workDateSql().' as tanggal,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN waktu ELSE NULL END) as waktu_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN waktu ELSE NULL END) as waktu_pulang,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_keluar", "istirahat keluar") THEN waktu ELSE NULL END) as waktu_istirahat_keluar,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_masuk", "istirahat masuk") THEN waktu ELSE NULL END) as waktu_istirahat_masuk,
            MIN(CASE WHEN LOWER(tipe) IN ("lembur_masuk", "lembur masuk", "mulai lembur", "lembur") THEN waktu ELSE NULL END) as waktu_lembur_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("lembur_pulang", "lembur pulang", "selesai lembur", "lembur keluar") THEN waktu ELSE NULL END) as waktu_lembur_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN status ELSE NULL END) as status_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN status ELSE NULL END) as status_pulang
        ')
            ->groupBy('nik', 'tanggal');

        $this->applyAttendanceTimeFilter($query, $request);
        $absensis = $query->orderBy('tanggal', 'desc')->get();

        $filters = [
            'start_date' => $startDateObj->format('d-m-Y'),
            'end_date' => $endDateObj->format('d-m-Y'),
            'search' => $request->input('search'),
            'pekerjaan' => $request->input('pekerjaan'),
            'departemen' => $request->input('departemen'),
            'divisi' => $request->input('divisi'),
            'cabang' => $request->input('cabang'),
        ];

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\AbsensiExport($absensis, $filters), 'Laporan_Absensi_Karyawan_'.date('Ymd_His').'.xlsx');
    }

    /**
     * Store manual attendance.
     */
    public function exportPdf(Request $request)
    {
        $query = Absensi::with(['karyawan']);

        // Filter by Date Range safely
        $defaultStart = Carbon::now()->startOfMonth()->toDateString();
        $defaultEnd = Carbon::now()->endOfMonth()->toDateString();

        $startDateObj = $this->parseDateSafe($request->input('start_date'), $defaultStart);
        $endDateObj = $this->parseDateSafe($request->input('end_date'), $defaultEnd);

        $query->workDates($startDateObj, $endDateObj);

        // Filter by Search (Employee Name, NIK)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhereHas('karyawan', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Pekerjaan
        if ($request->filled('pekerjaan')) {
            $pekerjaan = $request->pekerjaan;
            $query->whereHas('karyawan', function ($kQ) use ($pekerjaan) {
                $kQ->where('pekerjaan', $pekerjaan);
            });
        }

        // Filter by Departemen
        if ($request->filled('departemen')) {
            $departemen = $request->departemen;
            $query->whereHas('karyawan', function ($kQ) use ($departemen) {
                $kQ->where('departemen', $departemen);
            });
        }

        // Filter by Divisi
        if ($request->filled('divisi')) {
            $divisi = $request->divisi;
            $query->whereHas('karyawan', function ($kQ) use ($divisi) {
                $kQ->where('divisi', $divisi);
            });
        }

        // Filter by Cabang
        if ($request->filled('cabang')) {
            $cabang = $request->cabang;
            $query->whereHas('karyawan', function ($kQ) use ($cabang) {
                $kQ->where('cabang', $cabang);
            });
        }

        // Use the same daily grouping as the attendance list.
        $query->selectRaw('
            MAX(karyawan_id) as karyawan_id,
            nik,
            '.Absensi::workDateSql().' as tanggal,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN waktu ELSE NULL END) as waktu_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN waktu ELSE NULL END) as waktu_pulang,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_keluar", "istirahat keluar") THEN waktu ELSE NULL END) as waktu_istirahat_keluar,
            MAX(CASE WHEN LOWER(tipe) IN ("istirahat_masuk", "istirahat masuk") THEN waktu ELSE NULL END) as waktu_istirahat_masuk,
            MIN(CASE WHEN LOWER(tipe) IN ("lembur_masuk", "lembur masuk", "mulai lembur", "lembur") THEN waktu ELSE NULL END) as waktu_lembur_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("lembur_pulang", "lembur pulang", "selesai lembur", "lembur keluar") THEN waktu ELSE NULL END) as waktu_lembur_pulang,
            MIN(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN status ELSE NULL END) as status_masuk,
            MAX(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN status ELSE NULL END) as status_pulang
        ')
            ->groupBy('nik', 'tanggal');

        $this->applyAttendanceTimeFilter($query, $request);
        $absensis = $query->orderBy('tanggal', 'asc')->get();

        $hariIndo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $pdfData = [];
        $grouped = $absensis->groupBy('karyawan_id');

        foreach ($grouped as $karyawanId => $logs) {
            $karyawan = $logs->first()->karyawan;
            if (! $karyawan) {
                continue;
            }

            $dayLogs = [];
            foreach ($logs as $log) {
                $date = \Carbon\Carbon::parse($log->tanggal);
                $dayStr = $date->format('m/d').' '.$hariIndo[$date->dayOfWeek];

                $masuk = $log->waktu_masuk ? \Carbon\Carbon::parse($log->waktu_masuk)->format('H.i') : '';
                $pulang = $log->waktu_pulang ? \Carbon\Carbon::parse($log->waktu_pulang)->format('H.i') : '';

                $scanStr = '-';
                if ($masuk || $pulang) {
                    $scanStr = ($masuk ?: '').'-'.($pulang ?: '');
                }

                $dayLogs[] = [
                    'date_label' => $dayStr,
                    'scan' => $scanStr,
                ];
            }

            $pdfData[] = [
                'karyawan' => $karyawan,
                'logs' => $dayLogs,
            ];
        }

        $titleParts = [];
        if ($request->filled('departemen')) {
            $titleParts[] = strtoupper($request->departemen);
        }
        if ($request->filled('pekerjaan')) {
            $titleParts[] = strtoupper($request->pekerjaan);
        }
        if ($request->filled('divisi')) {
            $titleParts[] = strtoupper($request->divisi);
        }
        if ($request->filled('cabang')) {
            $titleParts[] = strtoupper($request->cabang);
        }
        $filterTitle = ! empty($titleParts) ? implode(', ', $titleParts) : 'Semua Karyawan';

        $filename = 'Laporan_Absensi_Karyawan_'.date('Ymd_His').'.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('absensi.pdf', [
            'startDate' => $startDateObj,
            'endDate' => $endDateObj,
            'pdfData' => $pdfData,
            'filterTitle' => $filterTitle,
        ])->setPaper('A4', 'portrait');

        return $pdf->download($filename);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'tanggal' => 'required|array',
            'tanggal.*' => 'required|date',
        ]);

        $nik = \App\Helpers\AttendanceNik::resolve($request->nik);

        $karyawan = Karyawan::where('nik', $nik)->first();
        $karyawan_id = $karyawan ? $karyawan->id : null;

        foreach ($request->tanggal as $index => $tglInput) {
            $tanggal = Carbon::parse($tglInput)->toDateString();

            $times = [
                'Masuk' => $request->waktu_masuk[$index] ?? null,
                'Istirahat_Keluar' => $request->waktu_istirahat_keluar[$index] ?? null,
                'Istirahat_Masuk' => $request->waktu_istirahat_masuk[$index] ?? null,
                'Pulang' => $request->waktu_pulang[$index] ?? null,
                'Lembur_Masuk' => $request->waktu_lembur_masuk[$index] ?? null,
                'Lembur_Pulang' => $request->waktu_lembur_pulang[$index] ?? null,
            ];

            foreach ($times as $tipe => $time) {
                if (empty($time)) {
                    continue;
                }

                $existingLog = Absensi::where('nik', $nik)
                    ->where('tipe', $tipe)
                    ->workDates($tanggal)
                    ->first();

                // Jika sudah ada data, jangan diubah atau dihapus (dikunci)
                if ($existingLog) {
                    continue;
                }

                // Cek juga berdasarkan karyawan_id + tipe + waktu (sesuai unique constraint DB)
                if ($karyawan_id) {
                    $existingById = Absensi::where('karyawan_id', $karyawan_id)
                        ->where('tipe', $tipe)
                        ->workDates($tanggal)
                        ->exists();
                    if ($existingById) {
                        continue;
                    }
                }

                $waktu = $this->manualAttendanceDateTime($nik, $tanggal, $tipe, $time, $times['Lembur_Masuk']);

                try {
                    Absensi::create([
                        'karyawan_id' => $karyawan_id,
                        'nik' => $nik,
                        'waktu' => $waktu,
                        'tipe' => $tipe,
                        'tanggal_kerja_manual' => $tipe === 'Lembur_Pulang' ? $tanggal : null,
                        'status' => 'Manual',
                        'keterangan' => $request->keterangan ?? 'Ditambahkan secara manual',
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    // Abaikan jika duplikat (1062) — data sudah ada, tidak perlu insert ulang
                    if ($e->errorInfo[1] !== 1062) {
                        throw $e;
                    }
                }
            }
        }

        return back()->with('success', 'Data absensi manual berhasil disimpan.');
    }

    /**
     * Update an attendance day record.
     */
    public function update(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'tanggal' => 'required|date',
        ]);

        $nik = \App\Helpers\AttendanceNik::resolve($request->nik);
        $tanggal = Carbon::parse($request->tanggal)->toDateString();

        // Find existing employee
        $karyawan = Karyawan::where('nik', $nik)->first();
        $karyawan_id = $karyawan ? $karyawan->id : null;

        $times = [
            'Masuk' => $request->waktu_masuk,
            'Istirahat_Keluar' => $request->waktu_istirahat_keluar,
            'Istirahat_Masuk' => $request->waktu_istirahat_masuk,
            'Pulang' => $request->waktu_pulang,
            'Lembur_Masuk' => $request->waktu_lembur_masuk,
            'Lembur_Pulang' => $request->waktu_lembur_pulang,
        ];

        // Process each type
        foreach ($times as $tipe => $time) {
            // Find existing log for this date and type
            // Note: The index groups by DATE(waktu - 6 hours), so we search in that range
            $tipeLower = strtolower($tipe);

            $existingLogQuery = Absensi::where('nik', $nik)
                ->where(function ($q) use ($tipeLower) {
                    if ($tipeLower === 'masuk') {
                        $q->whereRaw('LOWER(tipe) = ?', ['masuk']);
                    } elseif (in_array($tipeLower, ['pulang', 'keluar'])) {
                        $q->whereIn(\DB::raw('LOWER(tipe)'), ['pulang', 'keluar']);
                    } elseif (in_array($tipeLower, ['istirahat_keluar', 'istirahat keluar'])) {
                        $q->whereIn(\DB::raw('LOWER(tipe)'), ['istirahat_keluar', 'istirahat keluar']);
                    } elseif (in_array($tipeLower, ['istirahat_masuk', 'istirahat masuk'])) {
                        $q->whereIn(\DB::raw('LOWER(tipe)'), ['istirahat_masuk', 'istirahat masuk']);
                    } elseif (in_array($tipeLower, ['lembur_masuk', 'lembur masuk', 'mulai lembur', 'lembur'])) {
                        $q->whereIn(\DB::raw('LOWER(tipe)'), ['lembur_masuk', 'lembur masuk', 'mulai lembur', 'lembur']);
                    } elseif (in_array($tipeLower, ['lembur_pulang', 'lembur pulang', 'selesai lembur', 'lembur keluar'])) {
                        $q->whereIn(\DB::raw('LOWER(tipe)'), ['lembur_pulang', 'lembur pulang', 'selesai lembur', 'lembur keluar']);
                    } else {
                        $q->whereRaw('LOWER(tipe) = ?', [$tipeLower]);
                    }
                })
                ->workDates($tanggal);

            if (in_array($tipeLower, ['pulang', 'keluar', 'istirahat_masuk', 'istirahat masuk', 'lembur_pulang', 'lembur pulang', 'selesai lembur', 'lembur keluar'])) {
                $existingLog = $existingLogQuery->orderBy('waktu', 'desc')->first();
            } else {
                $existingLog = $existingLogQuery->orderBy('waktu', 'asc')->first();
            }

            // An existing checkout may currently be grouped under another start
            // after midnight. Reuse that timestamp instead of creating a duplicate.
            if (! $existingLog && $tipe === 'Lembur_Pulang' && ! empty($time)) {
                $waktu = $this->manualAttendanceDateTime($nik, $tanggal, $tipe, $time, $times['Lembur_Masuk']);
                $existingLog = Absensi::where('nik', $nik)
                    ->whereIn(DB::raw("LOWER(REPLACE(tipe, '_', ' '))"), ['lembur pulang', 'selesai lembur', 'lembur keluar'])
                    ->where('waktu', $waktu)
                    ->first();
            }

            // Update data jika sudah ada, atau hapus jika kosong
            if ($existingLog) {
                if (! empty($time)) {
                    $waktu = $this->manualAttendanceDateTime($nik, $tanggal, $tipe, $time, $times['Lembur_Masuk']);

                    try {
                        $existingLog->update([
                            'waktu' => $waktu,
                            'tanggal_kerja_manual' => $tipe === 'Lembur_Pulang' ? $tanggal : null,
                        ]);
                    } catch (\Illuminate\Database\QueryException $e) {
                        if ($e->errorInfo[1] == 1062) {
                            $conflictLog = Absensi::where('nik', $nik)
                                ->where('tipe', $existingLog->tipe)
                                ->where('waktu', $waktu)
                                ->where('id', '!=', $existingLog->id)
                                ->first();

                            if ($conflictLog) {
                                $conflictLog->update([
                                    'tanggal_kerja_manual' => $tipe === 'Lembur_Pulang' ? $tanggal : null,
                                ]);
                                $existingLog->delete();
                            }
                        } else {
                            throw $e;
                        }
                    }
                } else {
                    // Jika di-kosongkan dari form, hapus data jam tersebut
                    $existingLog->delete();
                }

                continue;
            }

            // Jika belum ada dan form diisi
            if (! empty($time)) {
                $waktu = $this->manualAttendanceDateTime($nik, $tanggal, $tipe, $time, $times['Lembur_Masuk']);

                try {
                    Absensi::create([
                        'karyawan_id' => $karyawan_id,
                        'nik' => $nik,
                        'waktu' => $waktu,
                        'tipe' => $tipe,
                        'status' => 'Manual',
                        'keterangan' => 'Ditambahkan dari edit manual',
                        'tanggal_kerja_manual' => $tipe === 'Lembur_Pulang' ? $tanggal : null,
                    ]);
                } catch (\Illuminate\Database\QueryException $e) {
                    if ($e->errorInfo[1] == 1062) {
                        Absensi::where('nik', $nik)
                            ->where('tipe', $tipe)
                            ->where('waktu', $waktu)
                            ->update([
                                'tanggal_kerja_manual' => $tipe === 'Lembur_Pulang' ? $tanggal : null,
                            ]);
                    } else {
                        throw $e;
                    }
                }
            }
        }

        return back()->with('success', 'Data absensi berhasil diperbarui.');
    }

    /**
     * Delete all attendance logs for a specific employee on a specific date.
     */
    public function destroyDay(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'tanggal' => 'required|date',
        ]);

        $nik = \App\Helpers\AttendanceNik::resolve($request->nik);
        $tanggal = Carbon::parse($request->tanggal)->toDateString();

        $deletedCount = $this->deleteLogsAndRemember(
            Absensi::where('nik', $nik)->workDates($tanggal)
        );

        if ($deletedCount === 0) {
            return back()->with('error', 'Data absensi karyawan pada tanggal tersebut tidak ditemukan di database.');
        }

        return back()->with('success', "{$deletedCount} log absensi karyawan pada tanggal tersebut berhasil dihapus dari database.");
    }

    /**
     * Get attendance data for a specific employee and date (for AJAX).
     */
    public function getData(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'tanggal' => 'required|date',
        ]);

        $nik = \App\Helpers\AttendanceNik::resolve($request->nik);
        $tanggal = Carbon::parse($request->tanggal)->toDateString();

        $absensis = Absensi::where('nik', $nik)
            ->workDates($tanggal)
            ->get();

        $data = [
            'waktu_masuk' => '',
            'waktu_pulang' => '',
            'waktu_istirahat_keluar' => '',
            'waktu_istirahat_masuk' => '',
            'waktu_lembur_masuk' => '',
            'waktu_lembur_pulang' => '',
        ];

        foreach ($absensis as $absensi) {
            $time = Carbon::parse($absensi->waktu)->format('H:i');
            $tipeLower = strtolower($absensi->tipe);

            if ($tipeLower === 'masuk') {
                $data['waktu_masuk'] = $time;
            } elseif (in_array($tipeLower, ['pulang', 'keluar'])) {
                $data['waktu_pulang'] = $time;
            } elseif (in_array($tipeLower, ['istirahat_keluar', 'istirahat keluar'])) {
                $data['waktu_istirahat_keluar'] = $time;
            } elseif (in_array($tipeLower, ['istirahat_masuk', 'istirahat masuk'])) {
                $data['waktu_istirahat_masuk'] = $time;
            } elseif (in_array($tipeLower, ['lembur_masuk', 'lembur masuk', 'mulai lembur', 'lembur'])) {
                $data['waktu_lembur_masuk'] = $time;
            } elseif (in_array($tipeLower, ['lembur_pulang', 'lembur pulang', 'selesai lembur', 'lembur keluar'])) {
                $data['waktu_lembur_pulang'] = $time;
            }
        }

        return response()->json($data);
    }

    /**
     * Delete an attendance log by NIK, Date, and Type.
     */
    public function deleteLog(Request $request)
    {
        $request->validate([
            'nik' => 'required',
            'tanggal' => 'required|date',
            'tipe' => 'required|in:Masuk,Pulang,istirahat_keluar,istirahat_masuk,lembur_masuk,lembur_pulang',
        ]);

        $types = match (strtolower($request->tipe)) {
            'masuk' => ['masuk', 'check in'],
            'pulang' => ['pulang', 'keluar'],
            'lembur_masuk' => ['lembur masuk', 'mulai lembur', 'lembur'],
            'lembur_pulang' => ['lembur pulang', 'selesai lembur', 'lembur keluar'],
            default => [str_replace('_', ' ', $request->tipe)],
        };
        $deletedCount = $this->deleteLogsAndRemember(
            Absensi::where('nik', \App\Helpers\AttendanceNik::resolve($request->nik))
                ->workDates($request->tanggal)
                ->whereIn(DB::raw("LOWER(REPLACE(tipe, '_', ' '))"), $types)
        );

        if ($deletedCount === 0) {
            return back()->with('error', 'Log absensi yang dipilih tidak ditemukan di database.');
        }

        return back()->with('success', "{$deletedCount} log jam {$request->tipe} berhasil dihapus dari database.");
    }

    /** Delete only the selected timeline entry, including duplicate types. */
    public function destroyLog(Absensi $absensi)
    {
        $deletedCount = $this->deleteLogsAndRemember(Absensi::whereKey($absensi->id));

        if ($deletedCount === 0) {
            return back()->with('error', 'Log absensi yang dipilih tidak ditemukan di database.');
        }

        return back()->with('success', 'Log absensi '.$absensi->tipe.' pada '.$absensi->waktu->format('d/m/Y H:i:s').' berhasil dihapus.');
    }

    /** Hard-delete attendance rows while remembering scans that must not be re-synced. */
    private function deleteLogsAndRemember(Builder $query): int
    {
        return DB::transaction(function () use ($query) {
            $logs = $query->get(['id', 'nik', 'waktu', 'tipe']);
            if ($logs->isEmpty()) {
                return 0;
            }

            $now = now();
            DB::table('absensi_deletion_marks')->insertOrIgnore($logs->map(fn ($log) => [
                'nik' => $log->nik,
                'waktu' => $log->waktu->format('Y-m-d H:i:s'),
                'tipe' => AbsensiDeletionGuard::normalizeType($log->tipe),
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());

            return Absensi::whereIn('id', $logs->pluck('id'))->delete();
        });
    }

    /**
     * Display rekapitulasi of attendance logs.
     */
    public function rekap(Request $request)
    {
        $exportSummary = $request->input('export') === 'ringkasan_excel';
        if ($exportSummary) {
            $request->validate([
                'start_date' => ['nullable', 'date_format:Y-m-d'],
                'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
                'selected_karyawan' => ['nullable', 'array'],
                'selected_karyawan.*' => ['integer'],
            ]);
        }
        if ($request->has('export') && ! $exportSummary) {
            if ($request->export === 'pdf') {
                return $this->exportRekapPdf($request);
            }
            if ($request->export === 'izin_excel' || $request->export === 'laporan_izin') {
                return $this->exportLaporanIzin($request);
            }
            if ($request->export === 'terlambat_excel' || $request->export === 'terlambat') {
                return $this->exportTerlambat($request);
            }

            return $this->exportRekap($request);
        }

        // Handle Date Range
        $defaultStartDate = Carbon::now()->startOfMonth();
        $defaultEndDate = Carbon::now()->endOfMonth();

        $startDateStr = $request->input('start_date', $defaultStartDate->toDateString());
        $endDateStr = $request->input('end_date', $defaultEndDate->toDateString());

        $startDate = Carbon::parse($startDateStr)->startOfDay();
        $endDate = Carbon::parse($endDateStr)->endOfDay();

        // Include non-employees using a read-only projection with distinct row IDs.
        $statusKaryawan = $request->input('status_karyawan', 'aktif');
        $karyawansQuery = \App\Services\AttendanceRecapEmployees::query();
        if ($statusKaryawan === 'aktif') {
            $karyawansQuery->whereNull('tanggal_berhenti');
        } elseif ($statusKaryawan === 'berhenti') {
            $karyawansQuery->whereNotNull('tanggal_berhenti');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $karyawansQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_panggilan', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        if ($request->filled('penempatan')) {
            $karyawansQuery->where('penempatan', $request->penempatan);
        }

        if ($request->filled('cabang')) {
            $karyawansQuery->where('cabang', $request->cabang);
        }

        if ($request->filled('pekerjaan')) {
            $karyawansQuery->where('pekerjaan', $request->pekerjaan);
        }

        if ($request->filled('divisi')) {
            $karyawansQuery->where('divisi', $request->divisi);
        }

        if ($request->filled('kehadiran')) {
            $kehadiran = $request->kehadiran;
            $startObj = $startDate->copy()->startOfDay();
            $endObj = $endDate->copy()->endOfDay();
            $driver = \DB::connection()->getDriverName();
            $dateExpr = Absensi::workDateSql();

            if ($kehadiran === 'tidak_absen_masuk') {
                $karyawansQuery->whereExists(function ($q) use ($startObj, $endObj, $dateExpr) {
                    $q->from('absensis')->whereColumn('absensis.nik', 'karyawans.nik')->select(\DB::raw($dateExpr))
                        ->where('waktu', '>=', $startObj)->where('waktu', '<', $endObj->copy()->startOfDay()->addDays(2))
                        ->whereRaw('('.$dateExpr.') BETWEEN ? AND ?', [$startObj->toDateString(), $endObj->toDateString()])
                        ->groupBy(\DB::raw($dateExpr))
                        ->havingRaw('SUM(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN 1 ELSE 0 END) = 0');
                });
            } elseif ($kehadiran === 'tidak_absen_pulang') {
                $karyawansQuery->whereExists(function ($q) use ($startObj, $endObj, $dateExpr) {
                    $q->from('absensis')->whereColumn('absensis.nik', 'karyawans.nik')->select(\DB::raw($dateExpr))
                        ->where('waktu', '>=', $startObj)->where('waktu', '<', $endObj->copy()->startOfDay()->addDays(2))
                        ->whereRaw('('.$dateExpr.') BETWEEN ? AND ?', [$startObj->toDateString(), $endObj->toDateString()])
                        ->groupBy(\DB::raw($dateExpr))
                        ->havingRaw('SUM(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN 1 ELSE 0 END) = 0');
                });
            } elseif ($kehadiran === 'tidak_absen_istirahat') {
                $karyawansQuery->whereExists(function ($q) use ($startObj, $endObj, $dateExpr) {
                    $q->from('absensis')->whereColumn('absensis.nik', 'karyawans.nik')->select(\DB::raw($dateExpr))
                        ->where('waktu', '>=', $startObj)->where('waktu', '<', $endObj->copy()->startOfDay()->addDays(2))
                        ->whereRaw('('.$dateExpr.') BETWEEN ? AND ?', [$startObj->toDateString(), $endObj->toDateString()])
                        ->groupBy(\DB::raw($dateExpr))
                        ->havingRaw('SUM(CASE WHEN LOWER(tipe) LIKE "%istirahat%" THEN 1 ELSE 0 END) = 0');
                });
            } elseif ($kehadiran === 'tidak_lengkap') {
                $karyawansQuery->whereExists(function ($q) use ($startObj, $endObj, $dateExpr) {
                    $q->from('absensis')->whereColumn('absensis.nik', 'karyawans.nik')->select(\DB::raw($dateExpr))
                        ->where('waktu', '>=', $startObj)->where('waktu', '<', $endObj->copy()->startOfDay()->addDays(2))
                        ->whereRaw('('.$dateExpr.') BETWEEN ? AND ?', [$startObj->toDateString(), $endObj->toDateString()])
                        ->groupBy(\DB::raw($dateExpr))
                        ->havingRaw('(SUM(CASE WHEN LOWER(tipe) IN ("masuk", "check in") THEN 1 ELSE 0 END) = 0) OR (SUM(CASE WHEN LOWER(tipe) IN ("pulang", "keluar") THEN 1 ELSE 0 END) = 0)');
                });
            } elseif ($kehadiran === 'terlambat') {
                $karyawansQuery->whereExists(function ($q) use ($startObj, $endObj, $dateExpr) {
                    $q->from('absensis')->whereColumn('absensis.nik', 'karyawans.nik')->select(\DB::raw($dateExpr))
                        ->where('waktu', '>=', $startObj)->where('waktu', '<', $endObj->copy()->startOfDay()->addDays(2))
                        ->whereRaw('('.$dateExpr.') BETWEEN ? AND ?', [$startObj->toDateString(), $endObj->toDateString()])
                        ->groupBy(\DB::raw($dateExpr))
                        ->havingRaw("SUM(CASE WHEN LOWER(REPLACE(tipe, '_', ' ')) IN ('masuk', 'check in', 'in') THEN 1 ELSE 0 END) > 0");
                });
            }
        }

        if ($request->filled('grup')) {
            $grupReq = $request->grup;
            if ($request->filled('sub_grup')) {
                $subGrupReq = $request->sub_grup;
                $searchStr = $grupReq.':'.$subGrupReq;
                $karyawansQuery->where(function ($q) use ($searchStr, $grupReq, $subGrupReq) {
                    $q->where('grup', 'LIKE', '%"'.$searchStr.'"%')
                        ->orWhere(function ($non) use ($grupReq, $subGrupReq) {
                            $non->where('id', '<', 0)->where('grup', 'LIKE', '%"'.$grupReq.'"%')
                                ->where('recap_sub_group', 'LIKE', '%"'.$subGrupReq.'"%');
                        });
                });
            } else {
                $karyawansQuery->where(function ($q) use ($grupReq) {
                    $q->where('grup', 'LIKE', '%"'.$grupReq.':%')
                        ->orWhere('grup', 'LIKE', '%"'.$grupReq.'"%');
                });
            }
        } elseif ($request->filled('sub_grup')) {
            $subGrupReq = $request->sub_grup;
            $karyawansQuery->where(function ($q) use ($subGrupReq) {
                $q->where('grup', 'LIKE', '%:'.$subGrupReq.'"%')
                    ->orWhere(function ($non) use ($subGrupReq) {
                        $non->where('id', '<', 0)->where('recap_sub_group', 'LIKE', '%"'.$subGrupReq.'"%');
                    });
            });
        }

        if ($request->filled('grup_bpjs')) {
            $grupBpjsReq = $request->grup_bpjs;
            if ($request->filled('sub_grup_bpjs')) {
                $subGrupBpjsReq = $request->sub_grup_bpjs;
                $searchStr = $grupBpjsReq.':'.$subGrupBpjsReq;
                $karyawansQuery->where('grup_bpjs', 'LIKE', '%"'.$searchStr.'"%');
            } else {
                $karyawansQuery->where(function ($q) use ($grupBpjsReq) {
                    $q->where('grup_bpjs', 'LIKE', '%"'.$grupBpjsReq.':%')
                        ->orWhere('grup_bpjs', 'LIKE', '%"'.$grupBpjsReq.'"%');
                });
            }
        } elseif ($request->filled('sub_grup_bpjs')) {
            $subGrupBpjsReq = $request->sub_grup_bpjs;
            $karyawansQuery->where('grup_bpjs', 'LIKE', '%:'.$subGrupBpjsReq.'"%');
        }

        if ($exportSummary && $request->filled('selected_karyawan')) {
            $karyawansQuery->whereIn('id', $request->input('selected_karyawan'));
        }
        $showAll = $exportSummary || $request->query('per_page') === 'all';
        // Lateness is calculated below; evaluate all candidates before paginating matches.
        $filterLate = $request->input('kehadiran') === 'terlambat';
        $perPage = ($showAll || $filterLate) ? max(1, (clone $karyawansQuery)->count()) : 15;
        $karyawans = $karyawansQuery->orderBy('nama_lengkap')
            ->paginate($perPage, ['*'], 'page', ($showAll || $filterLate) ? 1 : null)
            ->withQueryString();
        $allKaryawans = Karyawan::where('status', 'active')->orderBy('nama_lengkap')->get();

        $pekerjaans = Karyawan::whereNotNull('pekerjaan')->where('pekerjaan', '!=', '')->distinct()->pluck('pekerjaan');
        $divisis = Karyawan::whereNotNull('divisi')->where('divisi', '!=', '')->distinct()->pluck('divisi');
        $cabangs = \App\Services\AttendanceRecapEmployees::query()->whereNotNull('cabang')->where('cabang', '!=', '')->distinct()->pluck('cabang');
        $penempatans = \App\Services\AttendanceRecapEmployees::query()->whereNotNull('penempatan')->where('penempatan', '!=', '')->distinct()->pluck('penempatan');

        $grupMap = [
            'GAJI' => ['TUNAI', 'TRANSFER', 'ABK', 'MAGANG', 'HARIAN'],
            'UANG MAKAN' => ['KANTOR JAKARTA', 'PELABUHAN', 'PELABUHAN 1', 'GARASI', 'KANTOR BATAM', 'PELABUHAN BATAM'],
            'TRANSPORTASI' => ['KANTOR JAKARTA', 'PELABUHAN', 'PELABUHAN 1', 'GARASI', 'KANTOR BATAM', 'PELABUHAN BATAM'],
            'LEMBUR' => ['KANTOR JAKARTA', 'PELABUHAN', 'PELABUHAN 1', 'GARASI', 'KANTOR BATAM', 'PELABUHAN BATAM'],
            'CUTI' => [],
        ];
        $karyawansGrups = \App\Services\AttendanceRecapEmployees::query()->whereNull('tanggal_berhenti')->whereNotNull('grup')->pluck('grup');
        foreach ($karyawansGrups as $grupArray) {
            if (is_string($grupArray)) {
                $grupArray = json_decode($grupArray, true);
            }
            if (is_array($grupArray)) {
                foreach ($grupArray as $g) {
                    $parts = explode(':', $g, 2);
                    $main = $parts[0];
                    $sub = $parts[1] ?? '';
                    if ($main !== '') {
                        if (! isset($grupMap[$main])) {
                            $grupMap[$main] = [];
                        }
                        if ($sub !== '' && ! in_array($sub, $grupMap[$main])) {
                            $grupMap[$main][] = $sub;
                        }
                    }
                }
            }
        }
        ksort($grupMap);
        foreach ($grupMap as &$subs) {
            sort($subs);
        }
        $grupsList = array_keys($grupMap);
        $departemens = \App\Models\Departemen::where('is_active', true)
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen');

        $grupBpjsMap = [
            'BPJS-TK' => ['BPU HL JAKSEL', 'BPU SUPIR JKT PLUIT', 'BPU ALEXINDO PLUIT', 'BPU CILANDAK HL', 'PPU JKT', 'PPU BTM'],
            'BPJS-JKN' => ['BPU REIMBURSMENT'],
        ];
        $karyawansGrupsBpjs = Karyawan::whereNull('tanggal_berhenti')->whereNotNull('grup_bpjs')->pluck('grup_bpjs');
        foreach ($karyawansGrupsBpjs as $grupBpjsArray) {
            if (is_string($grupBpjsArray)) {
                $grupBpjsArray = json_decode($grupBpjsArray, true);
            }
            if (is_array($grupBpjsArray)) {
                foreach ($grupBpjsArray as $g) {
                    $parts = explode(':', $g, 2);
                    $main = $parts[0];
                    $sub = $parts[1] ?? '';
                    if ($main !== '') {
                        if (! isset($grupBpjsMap[$main])) {
                            $grupBpjsMap[$main] = [];
                        }
                        if ($sub !== '' && ! in_array($sub, $grupBpjsMap[$main])) {
                            $grupBpjsMap[$main][] = $sub;
                        }
                    }
                }
            }
        }
        ksort($grupBpjsMap);
        foreach ($grupBpjsMap as &$subs) {
            sort($subs);
        }
        $grupsBpjsList = array_keys($grupBpjsMap);

        // Calculate normal workdays in the selected range (excluding weekends)
        $normalWorkdays = 0;
        $tempDate = $startDate->copy();
        while ($tempDate->lte($endDate)) {
            if (! $tempDate->isSunday()) {
                $normalWorkdays++;
            }
            $tempDate->addDay();
        }

        // Fetch all attendance records for this month to group in PHP (avoiding N+1 queries).
        // Performance optimisation: avoid the heavy correlated subquery in workDates() by
        // fetching with a simple waktu range (+/-1 day buffer for overnight / lembur sessions)
        // and resolving the tanggal_kerja in PHP.
        $fetchStart = $startDate->copy()->subDay()->setTime(6, 0, 0);
        $fetchEnd = $endDate->copy()->addDay()->endOfDay();

        $rawLogs = Absensi::select('id', 'karyawan_id', 'nik', 'tipe', 'waktu', 'tanggal_kerja_manual')
            ->addSelect(\Illuminate\Support\Facades\Schema::hasColumn('absensis', 'device') ? 'device' : DB::raw('NULL as device'))
            ->whereBetween('waktu', [$fetchStart, $fetchEnd])
            ->orderBy('karyawan_id')
            ->orderBy('waktu')
            ->get();

        // Pre-group lembur-start logs by employee for fast lookup (used to pin lembur-end dates)
        $lemburStarts = ['lembur masuk', 'mulai lembur', 'lembur'];
        $lemburEnds = ['lembur pulang', 'selesai lembur', 'lembur keluar'];

        $lemburStartByEmp = $rawLogs->filter(function ($r) use ($lemburStarts) {
            return in_array(strtolower(str_replace('_', ' ', $r->tipe)), $lemburStarts);
        })->groupBy('nik');

        $attendance = $rawLogs->map(function ($r) use ($lemburStarts, $lemburEnds, $lemburStartByEmp) {
            $tipe = strtolower(str_replace('_', ' ', $r->tipe));
            if ($r->tanggal_kerja_manual !== null) {
                $tanggal_kerja = $r->tanggal_kerja_manual;
            } elseif (in_array($tipe, $lemburStarts)) {
                $tanggal_kerja = Carbon::parse($r->waktu)->toDateString();
            } elseif (in_array($tipe, $lemburEnds)) {
                // Find the nearest preceding lembur-start for this employee
                $empStarts = $lemburStartByEmp->get($r->nik, collect());
                $window = Carbon::parse($r->waktu)->subHours(24);
                $matched = $empStarts->filter(function ($s) use ($r, $window) {
                    return $s->waktu <= $r->waktu && $s->waktu >= $window;
                })->sortByDesc('waktu')->first();
                $tanggal_kerja = $matched
                    ? Carbon::parse($matched->waktu)->toDateString()
                    : Carbon::parse($r->waktu)->subHours(6)->toDateString();
            } else {
                $tanggal_kerja = Carbon::parse($r->waktu)->subHours(6)->toDateString();
            }
            $r->tanggal_kerja = $tanggal_kerja;

            return $r;
        })
        // Filter to only records whose resolved work-date falls within the requested range
            ->filter(function ($r) use ($startDate, $endDate) {
                return $r->tanggal_kerja >= $startDate->toDateString()
                    && $r->tanggal_kerja <= $endDate->toDateString();
            })
            ->groupBy('nik');

        // Fetch all approved permissions/leaves in the selected month
        $cutis = \Illuminate\Support\Facades\DB::table('cutis')
            ->where('status', 'APPROVED')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_mulai', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->where('tanggal_mulai', '<=', $startDate->toDateString())
                            ->where('tanggal_selesai', '>=', $endDate->toDateString());
                    });
            })
            ->select('id', 'karyawan_id', 'tanggal_mulai', 'tanggal_selesai', \Illuminate\Support\Facades\DB::raw("CONCAT('Cuti ', jenis_cuti) as jenis_izin"), 'keterangan as alasan', DB::raw("'cuti' as sumber"), DB::raw('NULL as waktu'));

        $permissions = \Illuminate\Support\Facades\DB::table('permohonan_izins')
            ->where('status', 'APPROVED')
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_mulai', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->where('tanggal_mulai', '<=', $startDate->toDateString())
                            ->where('tanggal_selesai', '>=', $endDate->toDateString());
                    });
            })
            ->select('id', 'karyawan_id', 'tanggal_mulai', 'tanggal_selesai', 'jenis_izin', 'alasan', DB::raw("'izin' as sumber"), \Illuminate\Support\Facades\Schema::hasColumn('permohonan_izins', 'waktu') ? 'waktu' : DB::raw('NULL as waktu'))
            ->union($cutis)
            ->get()
            ->groupBy('karyawan_id');

        $hariLiburs = \App\Models\HariLibur::whereBetween('tanggal', [$startDate->toDateString(), $endDate->toDateString()])
            ->pluck('tanggal')
            ->toArray();

        // Calculate rekap statistics for each employee
        $workingHours = new WorkingHoursService;
        $canDeleteCuti = \Illuminate\Support\Facades\Gate::allows('data-cuti-delete');
        $rekapData = [];
        foreach ($karyawans as $karyawan) {
            $logs = $attendance->get($karyawan->nik, collect())->sortBy('waktu');
            $karyawanPermissions = $permissions->get($karyawan->id, collect());

            // Group logs by Date to get unique check-in dates
            $logsByDate = $logs->groupBy(function ($log) {
                return $log->tanggal_kerja;
            });
            $presentDates = $logsByDate->keys()->toArray();

            $hadir = 0;
            $detail_hadir = [];
            $detail_lembur = [];
            $detail_terlambat = [];
            $detail_pulang_cepat = [];
            $sakit = 0;
            $detail_sakit = [];
            $izin = 0;
            $detail_izin = [];
            $cuti = 0;
            $detail_cuti = [];
            $alpha = 0;
            $detail_alpha = [];
            $terlambatKali = 0;
            $terlambatMenit = 0;
            $pulangCepatKali = 0;
            $pulangCepatMenit = 0;
            $lemburJam = 0;
            $lemburKali = 0;

            $tidakAbsenMasukKali = 0;
            $tidakAbsenPulangKali = 0;
            $tidakAbsenIstirahatKali = 0;
            $detail_tidak_absen_masuk = [];
            $detail_tidak_absen_pulang = [];
            $detail_tidak_absen_istirahat = [];

            $tempDate = $startDate->copy();
            while ($tempDate->lte($endDate)) {
                $dateStr = $tempDate->toDateString();

                // Check if they had an approved permission on this day FIRST
                $matchedPerm = $karyawanPermissions->first(function ($perm) use ($dateStr) {
                    return $dateStr >= $perm->tanggal_mulai && $dateStr <= $perm->tanggal_selesai;
                });

                $isFullDayPerm = false;
                if ($matchedPerm) {
                    $jenis = strtolower($matchedPerm->jenis_izin);
                    if (! str_contains($jenis, 'datang_terlambat') && ! str_contains($jenis, 'pulang_cepat') && ! str_contains($jenis, 'dinas_luar')) {
                        $isFullDayPerm = true;
                    }
                }

                if ($isFullDayPerm) {
                    $jenis = strtolower($matchedPerm->jenis_izin);
                    $alasan = $matchedPerm->alasan ?: '-';
                    $tanggal = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y');

                    if (str_contains($jenis, 'sakit')) {
                        $sakit++;
                        $detail_sakit[] = ['tanggal' => $tanggal, 'jenis' => $matchedPerm->jenis_izin, 'alasan' => $alasan];
                    } elseif (str_contains($jenis, 'cuti')) {
                        $cuti++;
                        $detail_cuti[] = [
                            'tanggal' => $tanggal, 'jenis' => $matchedPerm->jenis_izin, 'alasan' => $alasan,
                            'tanggal_hapus' => $dateStr,
                            'tanggal_mulai' => $matchedPerm->tanggal_mulai,
                            'tanggal_selesai' => $matchedPerm->tanggal_selesai,
                            'delete_url' => $canDeleteCuti && $karyawan->id > 0
                                ? route('absensi.rekap.cuti.destroy', ['karyawan' => $karyawan->id, 'sumber' => $matchedPerm->sumber, 'id' => $matchedPerm->id])
                                : null,
                        ];
                    } else {
                        $izin++;
                        $detail_izin[] = ['tanggal' => $tanggal, 'jenis' => $matchedPerm->jenis_izin, 'alasan' => $alasan];
                    }
                } elseif (in_array($dateStr, $presentDates)) {
                    $dayLogs = $logsByDate->get($dateStr);
                    $jadwalKerja = $workingHours->scheduleFor($karyawan, $dateStr);

                    // Normalisasi scan Masuk (mencakup 'Masuk', 'Check In', 'in')
                    $masukLog = $dayLogs->first(function ($val) {
                        $t = strtolower(trim(str_replace('_', ' ', $val->tipe ?? '')));

                        return in_array($t, ['masuk', 'check in', 'in']);
                    });

                    // Normalisasi scan Pulang (mencakup 'Pulang', 'keluar', 'check out', 'out')
                    $pulangLog = $dayLogs->reverse()->first(function ($val) {
                        $t = strtolower(trim(str_replace('_', ' ', $val->tipe ?? '')));

                        return in_array($t, ['pulang', 'keluar', 'check out', 'out']);
                    });

                    $actualCheckout = $dayLogs->reverse()->first(function ($log) {
                        return $log->device !== 'Persetujuan Izin'
                            && in_array(strtolower(str_replace('_', ' ', $log->tipe)), ['pulang', 'keluar', 'check out', 'out']);
                    });
                    $pulangLog = $actualCheckout ?? $pulangLog;

                    // Sunday scans remain recorded but do not add to regular attendance.
                    // Overtime and break scans alone must not count as present.
                    if (! $tempDate->isSunday() && ($masukLog || $pulangLog)) {
                        $hadir++;
                        $detail_hadir[] = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y');
                    }

                    // Normalisasi scan Istirahat (Keluar & Masuk)
                    $istirahatKeluar = $dayLogs->first(function ($val) {
                        $t = strtolower(trim(str_replace('_', ' ', $val->tipe ?? '')));

                        return str_contains($t, 'istirahat') && (str_contains($t, 'keluar') || str_contains($t, 'mulai'));
                    });
                    $istirahatMasuk = $dayLogs->first(function ($val) {
                        $t = strtolower(trim(str_replace('_', ' ', $val->tipe ?? '')));

                        return str_contains($t, 'istirahat') && (str_contains($t, 'masuk') || str_contains($t, 'selesai'));
                    });
                    $istirahatLog = $istirahatKeluar || $istirahatMasuk || $dayLogs->first(function ($val) {
                        return str_contains(strtolower($val->tipe ?? ''), 'istirahat');
                    });

                    $jamIstirahatStr = null;
                    if ($istirahatLog) {
                        $ik = $istirahatKeluar ? Carbon::parse($istirahatKeluar->waktu)->format('H:i') : null;
                        $im = $istirahatMasuk ? Carbon::parse($istirahatMasuk->waktu)->format('H:i') : null;
                        if ($ik && $im) {
                            $jamIstirahatStr = $ik.' - '.$im;
                        } elseif ($ik) {
                            $jamIstirahatStr = 'Keluar: '.$ik;
                        } elseif ($im) {
                            $jamIstirahatStr = 'Masuk: '.$im;
                        } else {
                            $jamIstirahatStr = Carbon::parse($istirahatLog->waktu)->format('H:i');
                        }
                    }

                    // Lateness
                    if ($masukLog) {
                        $waktuMasuk = Carbon::parse($masukLog->waktu);
                        $jamMasukNormal = $jadwalKerja['start'];
                        $batasToleransi = $jamMasukNormal->copy()->addMinutes($jadwalKerja['grace_minutes']);

                        if (! $jadwalKerja['flexible'] && $waktuMasuk->gt($batasToleransi)) {
                            // Cek apakah penempatan kebal terlambat (Jakarta Pelabuhan, Garasi Jakarta, Jakarta Pelabuhan 1, dll)
                            $isExempt = $karyawan->isExemptFromTerlambat();

                            // Check for approved datang_terlambat permission
                            $hasLatePermission = $karyawanPermissions->contains(function ($perm) use ($dateStr) {
                                return strtolower($perm->jenis_izin) === 'datang_terlambat' &&
                                       $dateStr >= $perm->tanggal_mulai && $dateStr <= $perm->tanggal_selesai;
                            });

                            if (! $hasLatePermission && ! $isExempt) {
                                $menit = $workingHours->lateMinutes($karyawan, $dateStr, $waktuMasuk);
                                $terlambatKali++;
                                $terlambatMenit += $menit;
                                $detail_terlambat[] = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y').' ('.$menit.' mnt)';
                            }
                        }
                    } else {
                        $tidakAbsenMasukKali++;
                        $detail_tidak_absen_masuk[] = [
                            'tanggal' => \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y'),
                            'hari' => \Carbon\Carbon::parse($dateStr)->isoFormat('dddd'),
                            'date_raw' => $dateStr,
                            'karyawan_id' => $karyawan->id,
                            'nama' => $karyawan->nama_lengkap,
                            'jam_masuk' => null,
                            'jam_pulang' => $pulangLog ? Carbon::parse($pulangLog->waktu)->format('H:i') : null,
                            'jam_istirahat' => $jamIstirahatStr,
                        ];
                    }

                    // Early leave
                    if ($pulangLog) {
                        $waktuPulang = Carbon::parse($pulangLog->waktu);
                        $jamPulangNormal = $jadwalKerja['end'];
                        // if clock out is next day (e.g. 02:00 AM), it's not early leave.
                        // But if it's the same workday and before the scheduled end time.
                        if (! $jadwalKerja['flexible'] && $waktuPulang->lt($jamPulangNormal) && $waktuPulang->format('Y-m-d') == $dateStr) {
                            // Check for approved pulang_cepat permission
                            $earlyPermission = $karyawanPermissions->first(function ($perm) use ($dateStr) {
                                return strtolower(str_replace(' ', '_', $perm->jenis_izin)) === 'pulang_cepat'
                                    && $dateStr >= $perm->tanggal_mulai && $dateStr <= $perm->tanggal_selesai;
                            });
                            $menitPulang = $workingHours->earlyLeaveMinutes($karyawan, $dateStr, $waktuPulang, $earlyPermission->waktu ?? null);
                            if ($menitPulang > 0) {
                                $pulangCepatKali++;
                                $pulangCepatMenit += $menitPulang;
                                $detail_pulang_cepat[] = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y').' ('.$menitPulang.' mnt)';
                            }
                        }
                    } else {
                        $tidakAbsenPulangKali++;
                        $detail_tidak_absen_pulang[] = [
                            'tanggal' => \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y'),
                            'hari' => \Carbon\Carbon::parse($dateStr)->isoFormat('dddd'),
                            'date_raw' => $dateStr,
                            'karyawan_id' => $karyawan->id,
                            'nama' => $karyawan->nama_lengkap,
                            'jam_masuk' => $masukLog ? Carbon::parse($masukLog->waktu)->format('H:i') : null,
                            'jam_pulang' => null,
                            'jam_istirahat' => $jamIstirahatStr,
                        ];
                    }

                    // Istirahat
                    $isSundayOrHoliday = $tempDate->isSunday() || in_array($dateStr, $hariLiburs);
                    if (! $istirahatLog && ! $isSundayOrHoliday) {
                        $tidakAbsenIstirahatKali++;
                        $detail_tidak_absen_istirahat[] = [
                            'tanggal' => \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y'),
                            'hari' => \Carbon\Carbon::parse($dateStr)->isoFormat('dddd'),
                            'date_raw' => $dateStr,
                            'karyawan_id' => $karyawan->id,
                            'nama' => $karyawan->nama_lengkap,
                            'jam_masuk' => $masukLog ? Carbon::parse($masukLog->waktu)->format('H:i') : null,
                            'jam_pulang' => $pulangLog ? Carbon::parse($pulangLog->waktu)->format('H:i') : null,
                            'jam_istirahat' => null,
                        ];
                    }

                    // Overtime (Lembur)
                    $lemburMasuk = $dayLogs->first(function ($val) {
                        return in_array(strtolower(str_replace('_', ' ', $val->tipe)), ['lembur masuk', 'mulai lembur', 'lembur']);
                    });
                    $lemburPulang = $dayLogs->first(function ($val) {
                        return in_array(strtolower(str_replace('_', ' ', $val->tipe)), ['lembur pulang', 'selesai lembur', 'lembur keluar']);
                    });
                    if ($lemburMasuk || $lemburPulang) {
                        $lemburKali++;
                        $jam = 0;
                        if ($lemburMasuk && $lemburPulang) {
                            $lm = Carbon::parse($lemburMasuk->waktu);
                            $lp = Carbon::parse($lemburPulang->waktu);
                            $jam = $lm->diffInMinutes($lp) / 60;
                            $lemburJam += $jam;
                        }
                        $detail_lembur[] = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y').($jam > 0 ? ' ('.round($jam, 1).' Jam)' : '');
                    }

                } else {
                    // No permission, no scan -> Alpha
                    // Jangan hitung alpha jika tanggalnya belum terjadi (future dates), atau jika hari libur (Minggu & Nasional)
                    if ($dateStr <= \Carbon\Carbon::today()->toDateString() && ! $tempDate->isSunday() && ! in_array($dateStr, $hariLiburs)) {
                        $alpha++;
                        $detail_alpha[] = \Carbon\Carbon::parse($dateStr)->translatedFormat('d M Y');
                    }
                }

                $tempDate->addDay();
            }

            $rekapData[$karyawan->id] = [
                'total_masuk' => $hadir,
                'detail_hadir' => $detail_hadir,
                'sakit' => $sakit,
                'izin' => $izin,
                'cuti' => $cuti,
                'alpha' => $alpha,
                'detail_alpha' => $detail_alpha,
                'terlambat_kali' => $terlambatKali,
                'terlambat_menit' => $terlambatMenit,
                'pulang_cepat_kali' => $pulangCepatKali,
                'pulang_cepat_menit' => $pulangCepatMenit,
                'lembur_jam' => round($lemburJam, 1),
                'lembur_kali' => $lemburKali,
                'tidak_absen_masuk_kali' => $tidakAbsenMasukKali,
                'tidak_absen_pulang_kali' => $tidakAbsenPulangKali,
                'detail_tidak_absen_pulang' => $detail_tidak_absen_pulang,
                'tidak_absen_istirahat_kali' => $tidakAbsenIstirahatKali,
                'detail_tidak_absen_istirahat' => $detail_tidak_absen_istirahat,
                'detail_sakit' => $detail_sakit,
                'detail_izin' => $detail_izin,
                'detail_cuti' => $detail_cuti,
                'detail_hadir' => $detail_hadir,
                'detail_lembur' => $detail_lembur,
                'detail_terlambat' => $detail_terlambat,
                'detail_pulang_cepat' => $detail_pulang_cepat,
                'detail_tidak_absen_masuk' => $detail_tidak_absen_masuk,
            ];
        }

        if ($filterLate) {
            $matches = $karyawans->getCollection()
                ->filter(fn ($karyawan) => ($rekapData[$karyawan->id]['terlambat_kali'] ?? 0) > 0)
                ->values();
            $page = $showAll ? 1 : \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
            $pageSize = $showAll ? max(1, $matches->count()) : 15;
            $karyawans = new \Illuminate\Pagination\LengthAwarePaginator(
                $matches->forPage($page, $pageSize)->values(),
                $matches->count(),
                $pageSize,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $rekapData = array_intersect_key($rekapData, array_flip($karyawans->pluck('id')->all()));
        }

        if ($exportSummary) {
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\AbsensiRingkasanExport($karyawans, $rekapData),
                'ringkasan-absensi-'.$startDateStr.'-sd-'.$endDateStr.'.xlsx'
            );
        }

        $allHariLiburs = \App\Models\HariLibur::orderBy('tanggal', 'desc')->get();

        return view('absensi.rekap', compact('karyawans', 'allKaryawans', 'rekapData', 'pekerjaans', 'divisis', 'cabangs', 'penempatans', 'startDateStr', 'endDateStr', 'normalWorkdays', 'grupsList', 'grupMap', 'departemens', 'grupsBpjsList', 'grupBpjsMap', 'allHariLiburs'));
    }

    public function destroyRekapCuti(Request $request, int $karyawan, string $sumber, int $id)
    {
        \Illuminate\Support\Facades\Gate::authorize('absensi-rekap');
        \Illuminate\Support\Facades\Gate::authorize('data-cuti-delete');
        abort_unless(in_array($sumber, ['cuti', 'izin'], true), 404);
        $validated = $request->validate(['tanggal' => ['required', 'date_format:Y-m-d']]);
        DB::transaction(function () use ($karyawan, $sumber, $id, $validated) {
            $table = $sumber === 'cuti' ? 'cutis' : 'permohonan_izins';
            $record = DB::table($table)->where('id', $id)->where('karyawan_id', $karyawan)->lockForUpdate()->first();
            abort_unless($record && strtoupper((string) $record->status) === 'APPROVED', 404);
            abort_if($sumber === 'izin' && ! str_contains(strtolower((string) $record->jenis_izin), 'cuti'), 422, 'Data yang dipilih bukan pengajuan cuti.');
            $tanggal = $validated['tanggal'];
            $mulai = Carbon::parse($record->tanggal_mulai)->toDateString();
            $selesai = Carbon::parse($record->tanggal_selesai)->toDateString();
            abort_if($tanggal < $mulai || $tanggal > $selesai, 422, 'Tanggal yang dipilih tidak termasuk dalam pengajuan cuti ini. Muat ulang rekap.');

            if ($mulai === $selesai) {
                DB::table($table)->where('id', $record->id)->delete();
            } else {
                $updates = [];
                if ($tanggal === $mulai) {
                    $updates['tanggal_mulai'] = Carbon::parse($tanggal)->addDay()->toDateString();
                } else {
                    $updates['tanggal_selesai'] = Carbon::parse($tanggal)->subDay()->toDateString();
                }
                if (property_exists($record, 'updated_at')) {
                    $updates['updated_at'] = now();
                }

                // Removing a middle day leaves two ranges with the same approval and metadata.
                if ($tanggal > $mulai && $tanggal < $selesai) {
                    $remaining = (array) $record;
                    unset($remaining['id']);
                    $remaining['tanggal_mulai'] = Carbon::parse($tanggal)->addDay()->toDateString();
                    if (array_key_exists('updated_at', $remaining)) {
                        $remaining['updated_at'] = now();
                    }
                    DB::table($table)->insert($remaining);
                }

                DB::table($table)->where('id', $record->id)->update($updates);
            }
        });

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Cuti pada tanggal yang dipilih berhasil dihapus.']);
        }

        return back()->with('success', 'Cuti pada tanggal yang dipilih berhasil dihapus.');
    }

    /**
     * Store manual izin from rekap page.
     */
    public function storeIzin(Request $request)
    {
        $request->validate([
            'karyawan_id' => 'required|exists:karyawans,id',
            'jenis_izin' => 'required|string',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'jam_mulai' => 'nullable|string',
            'jam_selesai' => 'nullable|string',
            'waktu' => 'nullable|string',
            'alasan' => 'required|string',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $karyawan = Karyawan::findOrFail($request->karyawan_id);

        $lampiranPath = null;
        if ($request->hasFile('lampiran')) {
            $lampiranPath = $request->file('lampiran')->store('izin-lampiran', 'public');
        }

        $waktu = $request->waktu;
        if (empty($waktu)) {
            if ($request->filled('jam_mulai') && $request->filled('jam_selesai')) {
                $waktu = $request->jam_mulai.' - '.$request->jam_selesai;
            } elseif ($request->filled('jam_mulai')) {
                $waktu = $request->jam_mulai;
            } elseif ($request->filled('jam_selesai')) {
                $waktu = $request->jam_selesai;
            }
        }

        DB::transaction(function () use ($request, $karyawan, $waktu, $lampiranPath) {
            $id = DB::table('permohonan_izins')->insertGetId([
                'karyawan_id' => $karyawan->id,
                'nik' => $karyawan->nik,
                'nama' => $karyawan->nama_lengkap,
                'divisi' => $karyawan->divisi ?? '-',
                'jenis_izin' => $request->jenis_izin,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'waktu' => $waktu,
                'alasan' => $request->alasan,
                'lampiran' => $lampiranPath,
                'status' => 'APPROVED',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (strtolower(str_replace(' ', '_', trim($request->jenis_izin))) === 'pulang_cepat') {
                app(\App\Services\EarlyLeaveAttendanceService::class)->record(
                    DB::table('permohonan_izins')->where('id', $id)->first()
                );
            }
        });

        return redirect()->back()->with('success', 'Izin karyawan berhasil ditambahkan.');
    }

    /**
     * Export Laporan Ijin Karyawan to Excel based on custom template.
     */
    public function exportLaporanIzin(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $search = $request->input('search');
        $pekerjaan = $request->input('pekerjaan');
        $divisi = $request->input('divisi');
        $penempatan = $request->input('tempat') ?? $request->input('penempatan');
        $statusKaryawan = $request->input('status_karyawan', 'aktif');

        $fileName = 'laporan-ijin-karyawan-'.$startDate.'-sd-'.$endDate.'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\LaporanIjinKaryawanExport($startDate, $endDate, $search, $pekerjaan, $divisi, $penempatan, $statusKaryawan),
            $fileName
        );
    }

    /**
     * Export laporan keterlambatan karyawan to Excel.
     */
    public function exportTerlambat(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $search = $request->input('search');
        $pekerjaan = $request->input('pekerjaan');
        $divisi = $request->input('divisi');
        $cabang = $request->input('cabang');
        $penempatan = $request->input('penempatan') ?: $request->input('tempat');
        $grup = $request->input('grup');
        $subGrup = $request->input('sub_grup');
        $grupBpjs = $request->input('grup_bpjs');
        $subGrupBpjs = $request->input('sub_grup_bpjs');
        $statusKaryawan = $request->input('status_karyawan', 'aktif');
        $selectedKaryawan = $request->input('selected_karyawan', []);

        $cabangSlug = $cabang ? \Illuminate\Support\Str::slug($cabang).'-' : '';
        $tempatSlug = $penempatan ? \Illuminate\Support\Str::slug($penempatan).'-' : '';
        $fileName = 'laporan-terlambat-'.$cabangSlug.$tempatSlug.$startDate.'-sd-'.$endDate.'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\LaporanTerlambatExport(
                $startDate,
                $endDate,
                $search,
                $pekerjaan,
                $divisi,
                $cabang,
                $penempatan,
                $grup,
                $subGrup,
                $grupBpjs,
                $subGrupBpjs,
                $statusKaryawan,
                $selectedKaryawan
            ),
            $fileName
        );
    }

    /**
     * Export rekapitulasi of attendance logs to Excel.
     */
    public function exportRekap(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $search = $request->input('search');
        $pekerjaan = $request->input('pekerjaan');
        $divisi = $request->input('divisi');
        $cabang = $request->input('cabang');
        // 'penempatan' is what the filter form sends; also accept legacy 'tempat' param
        $tempat = $request->input('penempatan') ?: $request->input('tempat');
        $grup = $request->input('grup');
        $subGrup = $request->input('sub_grup');
        $statusKaryawan = $request->input('status_karyawan', 'aktif');
        $kehadiran = $request->input('kehadiran');

        $tempatSlug = $tempat ? \Illuminate\Support\Str::slug($tempat).'-' : '';
        $fileName = 'rekap-absensi-'.$tempatSlug.$startDate.'-sd-'.$endDate.'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\AbsensiRekapExport($startDate, $endDate, $search, $pekerjaan, $divisi, $cabang, $tempat, $grup, $subGrup, $statusKaryawan, $kehadiran),
            $fileName
        );
    }

    public function exportDat(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'mesin_id' => 'nullable|array',
            'mesin_id.*' => 'integer',
        ]);

        $defaultStart = Carbon::now()->startOfMonth()->toDateString();
        $defaultEnd = Carbon::now()->endOfMonth()->toDateString();

        $startDateObj = $this->parseDateSafe($request->input('start_date'), $defaultStart);
        $endDateObj = $this->parseDateSafe($request->input('end_date'), $defaultEnd);

        $query = Absensi::with(['karyawan']);

        $query->workDates($startDateObj, $endDateObj);

        if ($request->filled('search')) {
            $search = trim($request->search);
            // Include logs stored before the employee NIK gained its A prefix.
            $employeeNiks = Karyawan::where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_panggilan', 'like', "%{$search}%")
                    ->orWhereIn('nik', Karyawan::nikAliases($search));
            })->pluck('nik');
            $aliases = collect(Karyawan::nikAliases($search))
                ->merge($employeeNiks->flatMap(fn ($nik) => Karyawan::nikAliases($nik)))
                ->unique()->values()->all();
            $query->where(function ($q) use ($search, $aliases) {
                $q->where('nik', 'like', "%{$search}%")
                    ->orWhereIn('nik', $aliases)
                    ->orWhereHas('karyawan', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    })
                    ->orWhereHas('karyawanByNik', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nama_panggilan', 'like', "%{$search}%");
                    })
                    ->orWhereHas('karyawanTidakTetapByNik', function ($kQ) use ($search) {
                        $kQ->where('nama_lengkap', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('pekerjaan')) {
            $pekerjaan = $request->pekerjaan;
            $query->whereHas('karyawan', function ($kQ) use ($pekerjaan) {
                $kQ->where('pekerjaan', $pekerjaan);
            });
        }

        if ($request->filled('divisi')) {
            $divisi = $request->divisi;
            $query->whereHas('karyawan', function ($kQ) use ($divisi) {
                $kQ->where('divisi', $divisi);
            });
        }

        foreach (['departemen', 'cabang'] as $field) {
            if ($request->filled($field)) {
                $query->whereHas('karyawan', fn ($q) => $q->where($field, $request->input($field)));
            }
        }

        if ($request->filled('mesin_id')) {
            $query->whereIn('mesin_id', (array) $request->mesin_id);
        }

        $absensis = $query->orderBy('waktu', 'asc')->get();

        $content = '';
        foreach ($absensis as $absensi) {
            $pin = $absensi->nik ?: ($absensi->karyawan?->nik ?: '0');
            $pin = \App\Helpers\AttendanceNik::machinePin((string) $pin);
            $paddedPin = str_pad($pin, 9, ' ', STR_PAD_LEFT);
            $waktu = Carbon::parse($absensi->waktu)->format('Y-m-d H:i:s');

            $status = '255';
            $tipeLower = strtolower($absensi->tipe);
            if (str_contains($tipeLower, 'masuk')) {
                $status = '0';
            } elseif (str_contains($tipeLower, 'pulang') || str_contains($tipeLower, 'keluar')) {
                $status = '1';
            }

            $content .= "{$paddedPin}\t{$waktu}\t1\t{$status}\t15\t0\r\n";
        }

        $fileName = '1_attlog.dat';

        return response($content)
            ->header('Content-Type', 'text/plain')
            ->header('Content-Disposition', 'attachment; filename="'.$fileName.'"');
    }

    public function exportRekapPdf(Request $request)
    {
        $startDateStr = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDateStr = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        $startDate = Carbon::parse($startDateStr)->startOfDay();
        $endDate = Carbon::parse($endDateStr)->endOfDay();

        $statusKaryawan = $request->input('status_karyawan', 'aktif');
        $karyawansQuery = Karyawan::query()->orderBy('nik', 'asc');
        if ($statusKaryawan === 'aktif') {
            $karyawansQuery->whereNull('tanggal_berhenti');
        } elseif ($statusKaryawan === 'berhenti') {
            $karyawansQuery->whereNotNull('tanggal_berhenti');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $karyawansQuery->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_panggilan', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
            });
        }
        if ($request->filled('penempatan')) {
            $karyawansQuery->where('penempatan', $request->penempatan);
        }
        if ($request->filled('pekerjaan')) {
            $karyawansQuery->where('pekerjaan', $request->pekerjaan);
        }
        if ($request->filled('divisi')) {
            $karyawansQuery->where('divisi', $request->divisi);
        }
        if ($request->filled('grup')) {
            $grupReq = $request->grup;
            if ($request->filled('sub_grup')) {
                $subGrupReq = $request->sub_grup;
                $searchStr = $grupReq.':'.$subGrupReq;
                $karyawansQuery->where('grup', 'LIKE', '%"'.$searchStr.'"%');
            } else {
                $karyawansQuery->where(function ($q) use ($grupReq) {
                    $q->where('grup', 'LIKE', '%"'.$grupReq.':%')
                        ->orWhere('grup', 'LIKE', '%"'.$grupReq.'"%');
                });
            }
        } elseif ($request->filled('sub_grup')) {
            $subGrupReq = $request->sub_grup;
            $karyawansQuery->where('grup', 'LIKE', '%:'.$subGrupReq.'"%');
        }

        if ($request->filled('selected_karyawan') && is_array($request->selected_karyawan)) {
            $karyawansQuery->whereIn('id', $request->selected_karyawan);
        }

        $karyawans = $karyawansQuery->get();

        $attendance = Absensi::workDates($startDate, $endDate)
            ->select('absensis.*')->selectRaw(Absensi::workDateSql().' as tanggal_kerja')
            ->orderBy('waktu', 'asc')
            ->get()
            ->groupBy('karyawan_id');

        $periodDates = [];
        $tempDate = $startDate->copy();
        while ($tempDate->lte($endDate)) {
            $periodDates[] = $tempDate->copy();
            $tempDate->addDay();
        }

        $pdfData = [];
        $hariIndo = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

        foreach ($karyawans as $karyawan) {
            $logs = $attendance->get($karyawan->id, collect());
            $dayLogs = [];

            foreach ($periodDates as $date) {
                $todayLogs = $logs->where('tanggal_kerja', $date->toDateString());

                $masuk = null;
                $pulang = null;

                if ($todayLogs->count() > 0) {
                    $masuk = Carbon::parse($todayLogs->first()->waktu)->format('H.i');
                    if ($todayLogs->count() > 1) {
                        $pulang = Carbon::parse($todayLogs->last()->waktu)->format('H.i');
                    }
                }

                $dayStr = $date->format('m/d').' '.$hariIndo[$date->dayOfWeek];
                $scanStr = $masuk ? ($pulang ? "$masuk-$pulang" : "$masuk-") : '-';

                $dayLogs[] = [
                    'date_label' => $dayStr,
                    'scan' => $scanStr,
                ];
            }

            $pdfData[] = [
                'karyawan' => $karyawan,
                'logs' => $dayLogs,
            ];
        }

        $titleParts = [];
        if ($request->filled('penempatan')) {
            $titleParts[] = strtoupper($request->penempatan);
        }
        if ($request->filled('pekerjaan')) {
            $titleParts[] = strtoupper($request->pekerjaan);
        }
        if ($request->filled('divisi')) {
            $titleParts[] = strtoupper($request->divisi);
        }
        if ($request->filled('grup')) {
            $grupText = strtoupper($request->grup);
            if ($request->filled('sub_grup')) {
                $grupText .= ' - '.strtoupper($request->sub_grup);
            }
            $titleParts[] = $grupText;
        } elseif ($request->filled('sub_grup')) {
            $titleParts[] = strtoupper($request->sub_grup);
        }
        if ($request->filled('grup_bpjs')) {
            $grupBpjsText = strtoupper($request->grup_bpjs);
            if ($request->filled('sub_grup_bpjs')) {
                $grupBpjsText .= ' - '.strtoupper($request->sub_grup_bpjs);
            }
            $titleParts[] = $grupBpjsText;
        } elseif ($request->filled('sub_grup_bpjs')) {
            $titleParts[] = strtoupper($request->sub_grup_bpjs);
        }

        $filterTitle = ! empty($titleParts) ? implode(', ', $titleParts) : 'Semua Karyawan';
        $filename = 'Data_Scan_Karyawan'.(! empty($titleParts) ? '_'.\Illuminate\Support\Str::slug(implode('_', $titleParts)) : '').'.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('absensi.rekap-pdf', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'pdfData' => $pdfData,
            'cabangTitle' => $filterTitle,
        ])->setPaper('A4', 'portrait');

        return $pdf->download($filename);
    }

    /**
     * Store new Hari Libur from rekap page.
     */
    public function storeHariLibur(\Illuminate\Http\Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required_without:tanggals|date_format:Y-m-d|unique:hari_liburs,tanggal',
            'tanggals' => 'required_without:tanggal|array|min:1|max:366',
            'tanggals.*' => 'required|date_format:Y-m-d|distinct',
            'keterangan' => 'required|string|max:255',
        ]);

        $dates = $validated['tanggals'] ?? [$validated['tanggal']];
        \Illuminate\Support\Facades\DB::transaction(function () use ($dates, $validated) {
            foreach ($dates as $date) {
                \App\Models\HariLibur::updateOrCreate(
                    ['tanggal' => $date],
                    ['keterangan' => $validated['keterangan']]
                );
            }
        });

        return redirect()->back()->with('success', count($dates).' tanggal hari libur berhasil disimpan.');
    }

    /**
     * Destroy Hari Libur from rekap page.
     */
    public function destroyHariLibur($id)
    {
        $libur = \App\Models\HariLibur::findOrFail($id);
        $libur->delete();

        return redirect()->back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
