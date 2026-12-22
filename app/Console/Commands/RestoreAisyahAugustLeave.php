<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class RestoreAisyahAugustLeave extends Command
{
    protected $signature = 'cuti:restore-aisyah-agustus-2026 {--apply : Pulihkan pengajuan asli 21-27 Agustus 2026}';

    protected $description = 'Pulihkan cuti AISYAH A1410 dari salinan data asli; tanpa --apply hanya pratinjau';

    public function handle(): int
    {
        $this->line('Database: '.DB::connection()->getDatabaseName());
        $this->line('AISYAH (A1410): 21-27 Agustus 2026, Tahunan, APPROVED.');
        $this->line('Alasan: Pulang kampung Kakak Menikah');

        try {
            $result = DB::transaction(function () {
                $people = DB::table('karyawans')->where('nik', 'A1410')->lockForUpdate()->get();
                if ($people->count() !== 1 || mb_strtoupper(trim($people->first()->nama_lengkap)) !== 'AISYAH') {
                    throw new RuntimeException('Identitas AISYAH dengan NIK A1410 tidak cocok atau tidak unik.');
                }
                $person = $people->first();
                $overlaps = DB::table('cutis')->where('karyawan_id', $person->id)
                    ->where('tanggal_mulai', '<=', '2026-08-27')->where('tanggal_selesai', '>=', '2026-08-21')
                    ->lockForUpdate()->get();
                $permissionExists = DB::table('permohonan_izins')->where('karyawan_id', $person->id)
                    ->where('jenis_izin', 'like', '%cuti%')
                    ->where('tanggal_mulai', '<=', '2026-08-27')->where('tanggal_selesai', '>=', '2026-08-21')
                    ->lockForUpdate()->get()->isNotEmpty();
                if (! $permissionExists && $overlaps->count() === 1) {
                    $existing = $overlaps->first();
                    if ($existing->tanggal_mulai === '2026-08-21' && $existing->tanggal_selesai === '2026-08-27'
                        && $existing->jenis_cuti === 'Tahunan' && $existing->keterangan === 'Pulang kampung Kakak Menikah'
                        && strtoupper($existing->status) === 'APPROVED') {
                        return 'Data asli sudah ada. Tidak ada data ditambahkan.';
                    }
                }
                if ($overlaps->isNotEmpty() || $permissionExists) {
                    throw new RuntimeException('Sudah ada cuti pada rentang tersebut. Pemulihan dibatalkan agar tidak menduplikasi atau menimpa data.');
                }
                if (! $this->option('apply')) {
                    return 'Pratinjau: data dapat dipulihkan. Tambahkan --apply untuk menyimpan.';
                }

                // Snapshot read from the original local record, not reconstructed dates.
                $snapshot = [
                    'karyawan_id' => $person->id,
                    'tanggal_mulai' => '2026-08-21', 'tanggal_selesai' => '2026-08-27',
                    'jenis_cuti' => 'Tahunan', 'keterangan' => 'Pulang kampung Kakak Menikah',
                    'admin_lampiran' => null, 'status' => 'APPROVED', 'approved_by' => null,
                    'approved_by_spv' => null, 'approved_by_hrd' => null,
                    'created_at' => '2026-08-20 09:08:00', 'updated_at' => '2026-08-20 10:36:35',
                ];
                $snapshot = array_intersect_key($snapshot, array_flip(Schema::getColumnListing('cutis')));
                $id = DB::table('cutis')->insertGetId($snapshot);

                return 'Berhasil memulihkan cuti AISYAH 21-27 Agustus 2026. ID pengajuan: '.$id.'.';
            });
            $this->info($result);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
