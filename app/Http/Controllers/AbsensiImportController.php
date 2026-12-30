<?php

namespace App\Http\Controllers;

use App\Helpers\AttendanceNik;
use App\Imports\AbsensiImport;
use App\Models\Absensi;
use App\Models\Karyawan;
use App\Services\AbsensiDeletionGuard;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class AbsensiImportController extends Controller
{
    /**
     * Menangani proses import file absensi
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_absensi' => 'required|file|mimes:xls,xlsx,csv,txt,dat|max:10240', // max 10MB
        ], [
            'file_absensi.required' => 'Pilih file absensi yang akan diimport.',
            'file_absensi.mimes' => 'Format file tidak didukung. Harap gunakan format Excel (.xls, .xlsx) atau Teks (.dat, .txt, .csv).',
            'file_absensi.max' => 'Ukuran file maksimal adalah 10MB.',
        ]);

        $file = $request->file('file_absensi');
        $extension = strtolower($file->getClientOriginalExtension());
        $importedCount = 0;

        try {
            if (in_array($extension, ['dat', 'txt', 'csv'])) {
                // Parsing file .dat/.txt (ATTLOG raw format ZKTeco)
                $importedCount = $this->parseDatFile($file->getPathname());
            } else {
                // Parsing file .xls/.xlsx menggunakan Laravel Excel
                $import = new AbsensiImport;
                Excel::import($import, $file);
                $importedCount = $import->importedCount;
            }

            if ($importedCount > 0) {
                return redirect()->route('absensi.index')->with('success', "Berhasil mengimport {$importedCount} data absensi baru.");
            } else {
                return redirect()->route('absensi.index')->with('error', 'Tidak ada data absensi baru yang ditambahkan (data kosong, format tidak dikenali, atau semua data sudah ada di database).');
            }

        } catch (\Exception $e) {
            Log::error('Error import absensi: '.$e->getMessage());

            return redirect()->route('absensi.index')->with('error', 'Terjadi kesalahan saat memproses file: '.$e->getMessage());
        }
    }

    /**
     * Parse raw ZKTeco .dat or .txt files (Tab-separated)
     */
    private function parseDatFile($filePath)
    {
        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $importedCount = 0;

        // Cache existing logs based on NIK and Exact Time
        $existingLogs = Absensi::select('nik', 'waktu')
            ->get()
            ->mapWithKeys(function ($item) {
                $timeStr = $item->waktu instanceof Carbon
                    ? $item->waktu->format('Y-m-d H:i:s')
                    : Carbon::parse($item->waktu)->format('Y-m-d H:i:s');

                return [$item->nik.'_'.$timeStr => true];
            })
            ->toArray();
        $existingLogs += AbsensiDeletionGuard::deletedTimestampKeys();

        // Cache employees
        $employees = Karyawan::select('id', 'nik')
            ->whereNotNull('nik')
            ->get()
            ->pluck('id', 'nik')
            ->toArray();

        usort($lines, function ($a, $b) {
            $left = preg_split('/[\t,]+| {2,}/', trim($a));
            $right = preg_split('/[\t,]+| {2,}/', trim($b));
            return strcmp($left[1] ?? '', $right[1] ?? '');
        });

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            // ZKTeco ATTLOG format: NIK \t Waktu \t State \t VerifyMethod
            // Contoh: 1593    2026-07-22 09:01:21    0    1
            // Kadang dipisah koma jika CSV
            $separator = strpos($line, "\t") !== false ? "\t" : (strpos($line, ',') !== false ? ',' : ' ');

            // Regex untuk memecah berdasarkan separator tab atau multiple spaces
            $parts = preg_split("/[\t,]+| {2,}/", $line);

            if (count($parts) >= 2) {
                $nikRaw = trim($parts[0]);
                $nik = AttendanceNik::resolve($nikRaw, $employees);

                $datetimeStr = trim($parts[1]);

                try {
                    $parsedTime = Carbon::parse($datetimeStr);

                    $waktu = $parsedTime->format('Y-m-d H:i:s');
                } catch (\Exception $e) {
                    continue; // Skip invalid date
                }

                // Standard six-column ATTLOG (including our export):
                // PIN, datetime, terminal, attendance state, verification method, work code.
                // Older four-column files use PIN, datetime, state, verification method.
                $standardAttlog = count($parts) >= 6;
                $stateIndex = $standardAttlog ? 3 : 2;
                $verifyIndex = $standardAttlog ? 4 : 3;
                $state = isset($parts[$stateIndex]) ? trim($parts[$stateIndex]) : '0';

                $type = \App\Helpers\AttendanceEventType::fromMachineCode($state) ?? 'Pulang';

                $verifyMethodRaw = isset($parts[$verifyIndex]) ? (int) trim($parts[$verifyIndex]) : null;
                $verifyMode = null;
                if ($verifyMethodRaw !== null) {
                    if ($verifyMethodRaw === 1) {
                        $verifyMode = 'Fingerprint';
                    } elseif ($verifyMethodRaw === 15 || $verifyMethodRaw === 14) {
                        $verifyMode = 'Face';
                    } elseif ($verifyMethodRaw === 0) {
                        $verifyMode = 'Password';
                    } elseif ($verifyMethodRaw === 2) {
                        $verifyMode = 'Card';
                    }
                }

                $key = $nik.'_'.$waktu;
                if (! isset($existingLogs[$key])) {
                    Absensi::create([
                        'nik' => $nik,
                        'waktu' => $waktu,
                        'tipe' => $type,
                        'karyawan_id' => $employees[$nik] ?? null,
                        'keterangan' => 'Import File Log (.dat)',
                        'verify_mode' => $verifyMode,
                    ]);

                    $existingLogs[$key] = true;
                    $importedCount++;
                }
            }
        }

        return $importedCount;
    }

    /**
     * Download Template Koreksi Absensi (Berdasarkan Tipe)
     */
    public function downloadTemplate(Request $request)
    {
        $tipe = $request->query('tipe', 'Reguler');

        $headersList = ['NIK', 'NAMA', 'TANGGAL (YYYY-MM-DD)'];
        if ($tipe === 'Lembur') {
            $headersList[] = 'LEMBUR MASUK';
            $headersList[] = 'LEMBUR PULANG';
        } else {
            $headersList[] = 'JAM MASUK';
            $headersList[] = 'JAM PULANG';
        }

        $filename = 'Template_Koreksi_Absensi_'.str_replace(' ', '_', $tipe).'.xlsx';

        return Excel::download(new \App\Exports\TemplateKoreksiAbsensiExport($headersList), $filename);
    }

    /**
     * Handle Import Koreksi Excel
     */
    public function importKoreksi(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xls,xlsx,csv|max:10240',
            'tipe_absen' => 'required|string',
            'tanggal_absensi' => 'required|date',
        ]);

        try {
            $import = new \App\Imports\AbsensiKoreksiImport(
                $request->tipe_absen,
                $request->tanggal_absensi
            );

            Excel::import($import, $request->file('file_excel'));

            return redirect()->route('absensi.index')->with('success', "Berhasil mengupdate {$import->importedCount} data koreksi absensi.");
        } catch (\Exception $e) {
            Log::error('Error import koreksi absensi: '.$e->getMessage());

            return redirect()->route('absensi.index')->with('error', 'Terjadi kesalahan saat memproses file: '.$e->getMessage());
        }
    }
}
