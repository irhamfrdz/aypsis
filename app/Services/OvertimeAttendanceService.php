<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OvertimeAttendanceService
{
    public static function payableMinutes(Carbon $start, Carbon $end): float
    {
        $roundedStart = $start->copy()->startOfHour();
        if ($start->minute > 30) {
            $roundedStart->addHour();
        }

        return max(0, $roundedStart->diffInMinutes($end, false));
    }

    private const START_TYPES = ['lembur masuk', 'mulai lembur', 'lembur'];

    private const END_TYPES = ['lembur pulang', 'selesai lembur', 'lembur keluar'];

    /** Return overtime start/end pairs grouped by employee and work date. */
    public function dailyForEmployees(Collection $employees, Carbon $startDate, Carbon $endDate): Collection
    {
        $ids = $employees->pluck('id')->filter()->unique()->values()->all();
        if ($ids === []) {
            return collect();
        }

        $niks = $employees->pluck('nik')->filter()->unique()->values()->all();
        $idsSet = array_fill_keys($ids, true);
        $idsByNik = [];
        foreach ($employees as $employee) {
            if ($employee->nik) {
                $idsByNik[$employee->nik][] = $employee->id;
            }
        }

        $windowStart = $startDate->copy()->subDay()->startOfDay();
        $windowEnd = $endDate->copy()->addDays(2)->startOfDay();
        $typeSql = "LOWER(REPLACE(tipe, '_', ' ')) IN ('lembur masuk', 'mulai lembur', 'lembur', 'lembur pulang', 'selesai lembur', 'lembur keluar')";

        $events = DB::table('absensis')
            ->select('id', 'karyawan_id', 'nik', 'waktu', 'tipe', 'tanggal_kerja_manual')
            ->where('waktu', '>=', $windowStart)
            ->where('waktu', '<', $windowEnd)
            ->whereRaw($typeSql)
            ->where(function ($query) use ($ids, $niks) {
                $query->whereIn('karyawan_id', $ids);
                if ($niks !== []) {
                    $query->orWhereIn('nik', $niks);
                }
            })
            ->orderBy('waktu')
            ->orderBy('id')
            ->get();

        // Machine imports may only contain NIK. Resolve a unique employee before
        // building payable sessions, just as we do when selecting the logs.
        $events = $events->map(function ($event) use ($idsSet, $idsByNik) {
            if ($event->karyawan_id === null && count($idsByNik[$event->nik] ?? []) === 1) {
                $event->karyawan_id = $idsByNik[$event->nik][0];
            }

            return $event;
        });

        $firstDate = $startDate->toDateString();
        $lastDate = $endDate->toDateString();
        $outerStart = $startDate->copy()->startOfDay()->toDateTimeString();
        $lastStart = [];
        $lastEnd = [];
        $daily = [];
        $sessions = [];

        // End events at the same timestamp cannot cancel one another's start.
        foreach ($events->groupBy('waktu') as $timestamp => $sameTimeEvents) {
            $ends = [];
            $starts = [];

            foreach ($sameTimeEvents as $event) {
                $type = strtolower(str_replace('_', ' ', $event->tipe));
                $targets = [];
                if ($event->karyawan_id !== null && isset($idsSet[$event->karyawan_id])) {
                    $targets[$event->karyawan_id] = true;
                }
                foreach ($idsByNik[$event->nik] ?? [] as $id) {
                    $targets[$id] = true;
                }

                if (in_array($type, self::END_TYPES, true)) {
                    $ends[] = [$event, array_keys($targets)];
                } elseif (in_array($type, self::START_TYPES, true)) {
                    $starts[] = [$event, array_keys($targets)];
                }
            }

            foreach ($ends as [$event, $targets]) {
                $employeeId = $event->karyawan_id;
                if ($employeeId !== null && isset($idsSet[$employeeId]) && $event->waktu >= $outerStart) {
                    $start = $lastStart[$employeeId] ?? null;
                    $hasMatchedStart = $start !== null
                        && $start < $event->waktu
                        && (! isset($lastEnd[$employeeId]) || $lastEnd[$employeeId] <= $start)
                        && Carbon::parse($start)->gte(Carbon::parse($event->waktu)->subDay());
                    $date = $event->tanggal_kerja_manual ?? substr($hasMatchedStart ? $start : $event->waktu, 0, 10);

                    if ($date >= $firstDate && $date <= $lastDate) {
                        $sessionStart = $hasMatchedStart ? $start : null;
                        if ($event->tanggal_kerja_manual !== null
                            && substr($sessionStart ?? '', 0, 10) !== $date) {
                            $sessionStart = $daily[$employeeId][$date]->waktu_lembur_masuk ?? null;
                        }
                        if (($daily[$employeeId][$date]->waktu_lembur_masuk ?? null) !== null
                            && $sessionStart !== null && $sessionStart < $event->waktu
                            && Carbon::parse($sessionStart)->gte(Carbon::parse($event->waktu)->subDay())) {
                            $sessions[$employeeId][$date][$sessionStart] ??= [
                                'start' => $sessionStart, 'end' => $event->waktu,
                            ];
                        }
                        $daily[$employeeId][$date] ??= (object) [
                            'karyawan_id' => $employeeId,
                            'tanggal' => $date,
                            'waktu_lembur_masuk' => null,
                            'waktu_lembur_pulang' => null,
                            'durasi_menit' => 0,
                        ];
                        if ($daily[$employeeId][$date]->waktu_lembur_pulang === null
                            || $event->waktu > $daily[$employeeId][$date]->waktu_lembur_pulang) {
                            $daily[$employeeId][$date]->waktu_lembur_pulang = $event->waktu;
                        }
                    }
                }
            }

            foreach ($ends as [$event, $targets]) {
                foreach ($targets as $id) {
                    // A manually assigned end must not close another work date's start.
                    if ($event->tanggal_kerja_manual !== null && isset($lastStart[$id])
                        && substr($lastStart[$id], 0, 10) !== $event->tanggal_kerja_manual) {
                        continue;
                    }
                    unset($lastStart[$id]);
                    $lastEnd[$id] = $timestamp;
                }
            }

            foreach ($starts as [$event, $targets]) {
                foreach ($targets as $id) {
                    // Repeated check-ins in an open session keep its earliest start.
                    // A new work date or a check-in coinciding with the previous
                    // checkout must still allow a fresh session to start.
                    if (! isset($lastStart[$id])
                        || substr($lastStart[$id], 0, 10) !== substr($event->waktu, 0, 10)
                        || ($lastEnd[$id] ?? null) === $lastStart[$id]) {
                        $lastStart[$id] = $event->waktu;
                    }
                }

                $employeeId = $event->karyawan_id;
                if ($employeeId !== null && isset($idsSet[$employeeId]) && $event->waktu >= $outerStart) {
                    $date = substr($event->waktu, 0, 10);
                    if ($date >= $firstDate && $date <= $lastDate) {
                        $daily[$employeeId][$date] ??= (object) [
                            'karyawan_id' => $employeeId,
                            'tanggal' => $date,
                            'waktu_lembur_masuk' => null,
                            'waktu_lembur_pulang' => null,
                            'durasi_menit' => 0,
                        ];
                        if ($daily[$employeeId][$date]->waktu_lembur_masuk === null
                            || $event->waktu < $daily[$employeeId][$date]->waktu_lembur_masuk) {
                            $daily[$employeeId][$date]->waktu_lembur_masuk = $event->waktu;
                        }
                    }
                }
            }
        }

        foreach ($sessions as $employeeId => $dates) {
            foreach ($dates as $date => $pairs) {
                $day = $daily[$employeeId][$date];
                $day->waktu_lembur_masuk = min(array_column($pairs, 'start'));
                $day->waktu_lembur_pulang = max(array_column($pairs, 'end'));
                $day->durasi_menit = array_sum(array_map(
                    fn ($pair) => self::payableMinutes(Carbon::parse($pair['start']), Carbon::parse($pair['end'])),
                    array_values($pairs)
                ));
            }
        }

        return collect($daily)->map(fn ($days) => collect(array_values($days)));
    }
}
