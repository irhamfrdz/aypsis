<?php

namespace App\Console\Commands;

use App\Models\Absensi;
use App\Services\AttendanceSessionService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReclassifyAttendanceSessions extends Command
{
    protected $signature = 'attendance:reclassify {--from= : Tanggal awal YYYY-MM-DD} {--to= : Tanggal akhir YYYY-MM-DD} {--nik= : Batasi satu NIK} {--apply : Simpan hasil; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Periksa ulang sesi absen secara kronologis menggunakan jadwal departemen; status mesin hanya sebagai riwayat';

    public function handle(AttendanceSessionService $sessions): int
    {
        if (! Absensi::sessionMetadataAvailable()) {
            $this->error('Jalankan php artisan migrate terlebih dahulu.');

            return self::FAILURE;
        }
        foreach (['from', 'to'] as $option) {
            if ($this->option($option) && ! validator([$option => $this->option($option)], [$option => 'date_format:Y-m-d'])->passes()) {
                $this->error('Tanggal harus berformat YYYY-MM-DD.');

                return self::FAILURE;
            }
        }
        if ($this->option('from') && $this->option('to') && $this->option('from') > $this->option('to')) {
            $this->error('Tanggal akhir harus sesudah tanggal awal.');

            return self::FAILURE;
        }

        // Run preview in a rolled-back transaction so subsequent scans see the simulated history.
        DB::beginTransaction();
        try {
            $query = Absensi::query()
                ->when($this->option('from'), fn ($q, $date) => $q->where('waktu', '>=', Carbon::parse($date)->startOfDay()))
                ->when($this->option('to'), fn ($q, $date) => $q->where('waktu', '<=', Carbon::parse($date)->endOfDay()))
                ->when($this->option('nik'), fn ($q, $nik) => $q->where('nik', $nik))
                ->orderBy('waktu')->orderBy('id');
            $changed = 0;
            foreach ($query->lazy(500) as $log) {
                if ($log->status === 'Manual' || in_array($log->device, ['Persetujuan Izin', 'Manual Approval'], true)) {
                    continue;
                }
                // Preserve explicit work dates on old manual entries that have no source metadata.
                if (! $log->tipe_asal && $log->tanggal_kerja_manual) {
                    continue;
                }
                $decision = $sessions->classify($log->nik, $log->waktu->format('Y-m-d H:i:s'), $log->tipe_asal ?? $log->tipe, $log->karyawan_id, $sessions->isMachineScan($log));
                $values = $decision + ['tipe_asal' => $log->tipe_asal ?? $log->tipe, 'waktu_asal' => $log->waktu_asal ?? $log->waktu];
                if ($log->fill($values)->isDirty()) {
                    DB::table('absensis')->where('id', $log->id)->update($values);
                    app(\App\Services\OvertimePlanApprovalService::class)->sync($log->refresh());
                    $changed++;
                }
            }
            $this->option('apply') ? DB::commit() : DB::rollBack();
            $this->info(($this->option('apply') ? 'Disimpan: ' : 'Pratinjau, belum disimpan: ').$changed.' log. Waktu aktual tidak diubah.');
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return self::SUCCESS;
    }
}
