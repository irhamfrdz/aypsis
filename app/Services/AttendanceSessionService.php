<?php

namespace App\Services;

use App\Helpers\AttendanceEventType;
use App\Models\Absensi;
use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceSessionService
{
    public function __construct(private WorkingHoursService $workingHours) {}

    /** Interpret scans using department schedules, preserving actual timestamps and source metadata. */
    public function classify(string $nik, string $time, string $originalType, ?int $employeeId = null, bool $machineScan = false): array
    {
        $at = Carbon::parse($time);
        $type = $machineScan ? 'Masuk' : (AttendanceEventType::normalize($originalType) ?? $originalType);
        $date = $at->toDateString();
        $employee = $employeeId ? Karyawan::find($employeeId) : null;
        $employee ??= Karyawan::where('nik', $nik)->first();
        if (! $employee) {
            return $this->result($type, $date, 'Karyawan atau departemen belum terdaftar.');
        }

        $schedule = $this->workingHours->scheduleFor($employee, $date);
        $logs = Absensi::where(function ($query) use ($nik, $employee) {
            $query->where('nik', $nik)->orWhere('karyawan_id', $employee->id);
        })->where('waktu', '>=', $at->copy()->subHours(24))
            ->where('waktu', '<', $at)->orderBy('waktu')->orderBy('id')->get();
        if ($machineScan || $type === 'Pulang') {
            // An approved departure is a fallback, not evidence that the actual scan already occurred.
            $logs = $logs->reject(fn ($log) => $log->device === 'Persetujuan Izin');
        }

        $openOvertime = $this->openSession($logs, 'lembur_masuk', ['lembur_pulang', 'Masuk']);
        $regularStart = $this->openSession($logs, 'Masuk', ['Pulang']);
        $todayIn = $logs->first(fn ($log) => $this->type($log) === 'Masuk' && $this->date($log) === $date);

        if ($machineScan) {
            $type = $this->machineType($at, $employee, $schedule, $logs, $regularStart, $openOvertime, $todayIn);
        }

        // An explicit checkout closes the open overtime, including the next morning.
        if (in_array($type, ['Pulang', 'lembur_pulang'], true) && $openOvertime) {
            $workDate = $this->date($openOvertime);
            $otSchedule = $this->workingHours->scheduleFor($employee, $workDate);
            $reason = ! $otSchedule['configured'] ? 'Jadwal departemen belum tersedia.' : null;
            if ($otSchedule['overtime_end'] && $at->gt($otSchedule['overtime_end'])) {
                $reason = 'Pulang lembur melewati jam yang dijadwalkan.';
            }

            return $this->result('lembur_pulang', $workDate, $reason);
        }

        if ($type === 'lembur_pulang') {
            return $this->result($type, $date, 'Tidak ada sesi mulai lembur yang terbuka.');
        }

        // The employee must already have a regular check-in: a late first scan is never overtime.
        $atOvertime = $schedule['overtime_start'] && $at->gte($schedule['overtime_start'])
            && ($schedule['overtime_until_finished'] || ! $schedule['overtime_end'] || $at->lte($schedule['overtime_end']));
        if ($type === 'lembur_masuk' || ($type === 'Masuk' && $todayIn && $atOvertime)) {
            $reason = null;
            if (! $schedule['configured'] || ! $schedule['overtime_start']) {
                $reason = 'Jadwal lembur departemen belum tersedia.';
            } elseif (! $atOvertime) {
                $reason = 'Mulai lembur di luar jadwal lembur.';
            }
            if (! $todayIn) {
                $reason = 'Mulai lembur tanpa absen masuk reguler.';
            } elseif ($regularStart && $this->date($regularStart) === $date) {
                $reason = 'Absen pulang reguler belum lengkap.';
            }

            return $this->result('lembur_masuk', $date, $reason);
        }

        if ($type === 'Masuk') {
            $reason = ! $schedule['configured'] ? 'Jadwal departemen belum tersedia.' : null;
            if (! $schedule['flexible'] && $at->lt($schedule['earliest_checkin'])) {
                $reason = 'Absen masuk sebelum batas awal yang diizinkan.';
            }
            if ($todayIn) {
                $reason = 'Scan masuk berulang; belum sesuai jadwal mulai lembur.';
            }
            if ($openOvertime) {
                $reason = 'Sesi lembur sebelumnya belum memiliki absen pulang.';
            }

            return $this->result('Masuk', $date, $reason);
        }

        if ($type === 'Pulang') {
            $workDate = $regularStart ? $this->date($regularStart) : $date;
            $regularSchedule = $this->workingHours->scheduleFor($employee, $workDate);
            $reason = ! $regularSchedule['configured'] ? 'Jadwal departemen belum tersedia.' : null;
            if (! $regularStart) {
                $reason = 'Tidak ada sesi masuk reguler yang terbuka.';
            } elseif (! $regularSchedule['flexible'] && $at->gt($regularSchedule['latest_checkout'])) {
                $reason = 'Absen pulang melewati batas pulang reguler; bukan otomatis lembur.';
            }

            return $this->result('Pulang', $workDate, $reason);
        }

        return $this->result($type, $regularStart ? $this->date($regularStart) : $date,
            $schedule['configured'] ? null : 'Jadwal departemen belum tersedia.');
    }

    /** Machine status codes are evidence only; schedule and prior scans determine the session. */
    private function machineType(Carbon $at, Karyawan $employee, array $schedule, Collection $logs,
        ?Absensi $regularStart, ?Absensi $openOvertime, ?Absensi $todayIn): string
    {
        if (! $schedule['configured']) {
            return 'Masuk';
        }

        $date = $at->toDateString();
        if ($openOvertime) {
            $overtimeSchedule = $this->workingHours->scheduleFor($employee, $this->date($openOvertime));
            // A new workday must not be consumed by an unclosed overtime session.
            $newWorkday = $this->date($openOvertime) !== $date
                && $at->gte($schedule['earliest_checkin'])
                && ($overtimeSchedule['overtime_end']
                    ? $at->gt($overtimeSchedule['overtime_end'])
                    : $at->lte($schedule['start']));
            if (! $newWorkday) {
                return 'lembur_pulang';
            }
        }

        // A night shift can finish on the following calendar date.
        if ($regularStart && $this->date($regularStart) !== $date) {
            $previous = $this->workingHours->scheduleFor($employee, $this->date($regularStart));
            if ($at->gte($previous['start']) && $at->lte($previous['latest_checkout'])) {
                return 'Pulang';
            }
        }

        $atOvertime = $schedule['overtime_start'] && $at->gte($schedule['overtime_start'])
            && ($schedule['overtime_until_finished'] || ! $schedule['overtime_end'] || $at->lte($schedule['overtime_end']));
        if ($todayIn && $atOvertime) {
            // When checkout and overtime windows overlap, close regular work first.
            if ($regularStart && $this->date($regularStart) === $date && $at->lte($schedule['latest_checkout'])) {
                return 'Pulang';
            }

            $last = $logs->last();
            if ($last && $this->date($last) === $date && $this->type($last) === 'lembur_pulang') {
                return 'lembur_pulang';
            }

            return 'lembur_masuk';
        }

        if ($at->gte($schedule['end'])) {
            return 'Pulang';
        }

        // An afternoon scan after an existing check-in is an early checkout,
        // while a first late scan is still a regular check-in.
        $midpoint = $schedule['start']->copy()->addSeconds((int) ($schedule['start']->diffInSeconds($schedule['end']) / 2));
        if ($todayIn && $at->gte($midpoint)) {
            return 'Pulang';
        }

        return 'Masuk';
    }

    public function isMachineScan(Absensi $log): bool
    {
        return $log->mesin_id !== null
            || str_starts_with((string) $log->keterangan, 'ADMS Push')
            || in_array($log->keterangan, ['Import Manual attlog.dat', 'Import File Log (.dat)'], true);
    }

    /** Reconcile delayed/offline uploads against subsequent scans with preserved source types. */
    public function reconcileFollowing(Absensi $inserted): void
    {
        $later = Absensi::where('nik', $inserted->nik)
            ->where('waktu', '>', $inserted->waktu)
            ->where('waktu', '<=', $inserted->waktu->copy()->addHours(24))
            ->whereNotNull('tipe_asal')->orderBy('waktu')->orderBy('id')->get();
        foreach ($later as $log) {
            if ($log->status === 'Manual' || in_array($log->device, ['Manual Approval', 'Persetujuan Izin'], true)) {
                continue;
            }
            $decision = $this->classify($log->nik, $log->waktu->format('Y-m-d H:i:s'), $log->tipe_asal, $log->karyawan_id, $this->isMachineScan($log));
            DB::table('absensis')->where('id', $log->id)->update($decision);
            app(OvertimePlanApprovalService::class)->sync($log->refresh());
        }
    }

    private function openSession(Collection $logs, string $startType, array $closingTypes): ?Absensi
    {
        $open = null;
        foreach ($logs as $log) {
            $type = $this->type($log);
            if ($type === $startType) {
                $open = $log;
            } elseif (in_array($type, $closingTypes, true)) {
                $open = null;
            }
        }

        return $open;
    }

    private function type(Absensi $log): string
    {
        return AttendanceEventType::normalize($log->tipe) ?? $log->tipe;
    }

    private function date(Absensi $log): string
    {
        return $log->tanggal_kerja_manual ?? Carbon::parse($log->waktu)->toDateString();
    }

    private function result(string $type, string $date, ?string $reason = null): array
    {
        return ['tipe' => $type, 'tanggal_kerja_manual' => $date, 'session_review_reason' => $reason];
    }
}
