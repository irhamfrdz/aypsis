<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Karyawan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Validation\ValidationException;

class EarlyLeaveAttendanceService
{
    /** Called inside the permission approval transaction. Never replace actual checkout scans. */
    public function record(object $permission): void
    {
        $time = trim((string) ($permission->waktu ?? ''));
        if (! preg_match('/^(?:[01]?\d|2[0-3])[:.][0-5]\d(?::[0-5]\d)?$/', $time)) {
            throw ValidationException::withMessages([
                'waktu' => 'Isi jam pulang cepat yang valid sebelum menyetujui izin (contoh 15:00).',
            ]);
        }

        $employee = ! empty($permission->karyawan_id)
            ? Karyawan::find($permission->karyawan_id)
            : Karyawan::where('nik', $permission->nik ?? '')->first();
        if (! $employee || ! $employee->nik) {
            throw ValidationException::withMessages(['karyawan_id' => 'Karyawan atau NIK untuk izin pulang cepat tidak ditemukan.']);
        }

        $start = Carbon::parse($permission->tanggal_mulai)->startOfDay();
        $end = Carbon::parse($permission->tanggal_selesai)->startOfDay();
        if ($end->lt($start)) {
            throw ValidationException::withMessages(['tanggal_selesai' => 'Tanggal selesai izin tidak boleh sebelum tanggal mulai.']);
        }

        foreach (CarbonPeriod::create($start, $end) as $date) {
            $existingCheckout = Absensi::where('nik', $employee->nik)
                ->whereDate('waktu', $date->toDateString())
                ->whereRaw("LOWER(REPLACE(tipe, '_', ' ')) IN ('pulang', 'keluar', 'check out', 'out')")
                ->exists();
            if ($existingCheckout) {
                continue;
            }

            Absensi::create([
                'karyawan_id' => $employee->id,
                'nik' => $employee->nik,
                'waktu' => $date->copy()->setTimeFromTimeString(str_replace('.', ':', $time)),
                'tanggal_kerja_manual' => $date->toDateString(),
                'tipe' => 'Pulang',
                'status' => 'HADIR',
                'device' => 'Persetujuan Izin',
                'keterangan' => 'Persetujuan izin pulang cepat #'.$permission->id.': '.($permission->alasan ?? ''),
            ]);
        }
    }
}
