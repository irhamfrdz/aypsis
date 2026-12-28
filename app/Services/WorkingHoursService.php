<?php

namespace App\Services;

use App\Models\Karyawan;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class WorkingHoursService
{
    private ?array $activeSchedules = null;

    /**
     * Return the configured start/end times and grace period for an employee's department.
     * Legacy defaults are retained when no schedule exists (or Saturday hours are unset).
     */
    public function scheduleFor(Karyawan $karyawan, CarbonInterface|string $date): array
    {
        $day = Carbon::parse($date);
        $isSaturday = $day->isSaturday();
        $schedule = $this->scheduleForDepartment($karyawan->departemen);

        $start = $isSaturday ? ($schedule->jam_masuk_sabtu ?? null) : ($schedule->jam_masuk ?? null);
        $end = $isSaturday ? ($schedule->jam_keluar_sabtu ?? null) : ($schedule->jam_keluar ?? null);
        $configured = $schedule !== null && $start && $end;
        $startAt = $day->copy()->setTimeFromTimeString($start ?: ($isSaturday ? '08:00' : '09:00'));
        $endAt = $day->copy()->setTimeFromTimeString($end ?: ($isSaturday ? '13:00' : '17:00'));
        if ($endAt->lte($startAt)) {
            $endAt->addDay();
        }
        $overtimeStart = ! empty($schedule->jam_lembur_mulai)
            ? $day->copy()->setTimeFromTimeString($schedule->jam_lembur_mulai) : null;
        if ($overtimeStart && $endAt->isAfter($day->copy()->endOfDay()) && $overtimeStart->lt($endAt)) {
            $overtimeStart->addDay();
        }
        $overtimeEnd = ! empty($schedule->jam_lembur_pulang) && ! ($schedule->lembur_sampai_selesai ?? false)
            ? $day->copy()->setTimeFromTimeString($schedule->jam_lembur_pulang) : null;
        if ($overtimeStart && $overtimeEnd && $overtimeEnd->lte($overtimeStart)) {
            $overtimeEnd->addDay();
        }

        return [
            'configured' => (bool) $configured,
            'flexible' => ($schedule->jenis_jadwal ?? 'tetap') === 'fleksibel',
            'start' => $startAt,
            'end' => $endAt,
            'grace_minutes' => $configured ? (int) ($isSaturday
                ? ($schedule->toleransi_keterlambatan_sabtu ?? 0)
                : ($schedule->toleransi_keterlambatan ?? 0)) : 5,
            'earliest_checkin' => $startAt->copy()->subMinutes((int) ($schedule->absen_masuk_lebih_awal_menit ?? 60)),
            'latest_checkout' => $endAt->copy()->addMinutes((int) ($schedule->absen_pulang_lebih_lambat_menit ?? 60)),
            'overtime_start' => $overtimeStart,
            'overtime_end' => $overtimeEnd,
            'overtime_until_finished' => (bool) ($schedule->lembur_sampai_selesai ?? false),
        ];
    }

    /** Return late minutes from scheduled start, or zero when within the allowed grace period. */
    public function lateMinutes(Karyawan $karyawan, CarbonInterface|string $date, CarbonInterface|string $clockIn): int
    {
        $schedule = $this->scheduleFor($karyawan, $date);
        $actual = $clockIn instanceof CarbonInterface
            ? Carbon::parse($clockIn)
            : Carbon::parse(Carbon::parse($date)->toDateString().' '.$clockIn);
        $threshold = $schedule['start']->copy()->addMinutes($schedule['grace_minutes']);

        if ($schedule['flexible'] || $actual->lte($threshold)) {
            return 0;
        }

        return (int) round($schedule['start']->diffInMinutes($actual));
    }

    public function earlyLeaveMinutes(Karyawan $employee, string $date, CarbonInterface $checkout, ?string $approvedTime = null): int
    {
        $schedule = $this->scheduleFor($employee, $date);
        if ($schedule['flexible']) {
            return 0;
        }
        $threshold = $schedule['end'];
        if ($approvedTime && preg_match('/^(?:[01]?\d|2[0-3])[:.][0-5]\d(?::[0-5]\d)?$/', trim($approvedTime))) {
            $approved = Carbon::parse($date)->setTimeFromTimeString(str_replace('.', ':', trim($approvedTime)));
            if ($approved->lt($threshold)) {
                $threshold = $approved;
            }
        }

        return max(0, (int) round($checkout->diffInMinutes($threshold, false)));
    }

    private function scheduleForDepartment(?string $department): ?object
    {
        if (! $department || ! \Illuminate\Support\Facades\Schema::hasTable('jam_kerjas')) {
            return null;
        }

        if ($this->activeSchedules === null) {
            $this->activeSchedules = DB::table('jam_kerjas')
                ->where('is_active', 1)
                ->orderBy('updated_at')
                ->orderBy('id')
                ->get()
                ->mapWithKeys(fn ($schedule) => [mb_strtolower(trim($schedule->departemen)) => $schedule])
                ->all();
        }

        return $this->activeSchedules[mb_strtolower(trim($department))] ?? null;
    }
}
