<?php

namespace App\Services;

use App\Helpers\AttendanceEventType;
use App\Models\Absensi;
use App\Models\ApprovalLemburHrd;
use App\Models\PerencanaanLembur;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OvertimePlanApprovalService
{
    public function available(): bool
    {
        return Schema::hasColumn('absensis', 'lembur_requires_review');
    }

    public function isOvertime(string $type): bool
    {
        return in_array(AttendanceEventType::normalize($type), ['lembur_masuk', 'lembur_pulang'], true);
    }

    public function syncRelated(Absensi $log): void
    {
        if (! $this->available()) {
            return;
        }
        $oldTime = Carbon::parse($log->getRawOriginal('waktu') ?? $log->waktu);
        $from = $log->waktu->copy()->min($oldTime)->subDay();
        $to = $log->waktu->copy()->max($oldTime)->addDay();
        Absensi::where('lembur_requires_review', true)->where('id', '!=', $log->id)
            ->whereBetween('waktu', [$from, $to])
            ->where(function ($query) use ($log) {
                $query->whereIn('nik', array_filter([$log->nik, $log->getRawOriginal('nik')]))
                    ->orWhereIn('karyawan_id', array_filter([$log->karyawan_id, $log->getRawOriginal('karyawan_id')]));
            })->orderBy('waktu')->get()->each(fn ($related) => $this->sync($related));
    }

    /** Called after classification so a next-morning checkout uses its actual work date. */
    public function sync(Absensi $log): void
    {
        if (! $this->available()) {
            return;
        }
        if (! $this->isOvertime((string) $log->tipe)) {
            // Preserve any previous decision in the audit log when a scan is corrected.
            ApprovalLemburHrd::where('absensi_id', $log->id)->get()->each->delete();

            return;
        }
        DB::table('absensis')->where('id', $log->id)->update(['lembur_requires_review' => true]);
        $date = Absensi::whereKey($log->id)->selectRaw('('.Absensi::workDateSql().') as work_date')->value('work_date');
        $values = [
            'karyawan_id' => $log->karyawan_id, 'nik' => $log->nik,
            'tanggal_kerja' => $date, 'waktu' => $log->waktu->format('Y-m-d H:i:s'), 'tipe' => $log->tipe,
        ];
        DB::transaction(function () use ($log, $date, $values) {
            $review = ApprovalLemburHrd::where('absensi_id', $log->id)->lockForUpdate()->first();
            if ($review) {
                $review->fill($values);
                // A human decision remains valid only for the exact same attendance data.
                if (! $review->isDirty(array_keys($values))) {
                    return;
                }
                $review->revision++;
            } else {
                $review = new ApprovalLemburHrd(['absensi_id' => $log->id] + $values);
            }
            $employeeId = $log->karyawan_id;
            if (! $employeeId) {
                $employees = \App\Models\Karyawan::where('nik', $log->nik)->pluck('id');
                $employeeId = $employees->count() === 1 ? $employees->first() : null;
            }
            $plans = PerencanaanLembur::with('creator:id,username')->whereDate('tanggal', $date)
                ->where(function ($query) use ($log, $employeeId) {
                    if ($employeeId) {
                        $query->where('karyawan_id', $employeeId);
                    } else {
                        $query->where('nik', $log->nik)->whereNotNull('nik');
                    }
                })->get();
            $sessionStart = null;
            if (AttendanceEventType::normalize($log->tipe) === 'lembur_pulang') {
                $sessionStart = Absensi::where(function ($query) use ($log) {
                    $log->karyawan_id ? $query->where('karyawan_id', $log->karyawan_id)->orWhere('nik', $log->nik) : $query->where('nik', $log->nik);
                })->whereRaw("LOWER(REPLACE(tipe, '_', ' ')) IN ('lembur masuk', 'mulai lembur', 'lembur')")
                    ->where('waktu', '<', $log->waktu)->where('waktu', '>=', $log->waktu->copy()->subDay())
                    ->orderByDesc('waktu')->first()?->waktu;
            }
            $plan = $plans->first(function ($plan) use ($log, $date, $sessionStart) {
                if (! $plan->jam_mulai) {
                    return false;
                }
                $start = Carbon::parse($date.' '.$plan->jam_mulai);
                $end = $plan->jam_selesai ? Carbon::parse($date.' '.$plan->jam_selesai) : $start->copy()->addDay();
                if ($end->lte($start)) {
                    $end->addDay();
                }

                return $log->waktu->betweenIncluded($start, $end)
                    && (! $sessionStart || $sessionStart->betweenIncluded($start, $end));
            });
            $review->fill([
                'status' => $plan ? 'matched' : 'pending',
                'alasan' => $plan ? 'Sesuai perencanaan PIC.' : ($plans->isEmpty() ? 'Karyawan tidak terdaftar dalam perencanaan lembur PIC.' : 'Jam absensi di luar rentang perencanaan lembur PIC.'),
                'perencanaan_lembur_id' => $plan?->id,
                'rencana_snapshot' => $plans->map(fn ($item) => [
                    'id' => $item->id, 'pic' => $item->creator?->username, 'jam_mulai' => $item->jam_mulai,
                    'jam_selesai' => $item->jam_selesai, 'keterangan' => $item->keterangan,
                ])->all(),
                'catatan_hrd' => null, 'decided_by' => null, 'decided_at' => null,
            ])->save();
        });
    }
}
