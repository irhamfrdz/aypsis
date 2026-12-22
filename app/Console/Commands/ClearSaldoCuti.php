<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ClearSaldoCuti extends Command
{
    protected $signature = 'saldo-cuti:clear {--apply : Cadangkan lalu hapus seluruh saldo cuti semua karyawan dan tahun}';

    protected $description = 'Kosongkan Informasi Cuti dengan cadangan JSON; tanpa --apply hanya pratinjau';

    public function handle(): int
    {
        $this->line('Database: '.DB::connection()->getDatabaseName());

        if (! $this->option('apply')) {
            $counts = DB::table('saldo_cutis')->selectRaw('tahun, COUNT(*) as jumlah')
                ->groupBy('tahun')->orderBy('tahun')->get();
            $this->table(['Tahun', 'Jumlah saldo cuti'], $counts->map(fn ($row) => [$row->tahun, $row->jumlah])->all());
            $this->info('Pratinjau: '.$counts->sum('jumlah').' data. Jalankan dengan --apply untuk mencadangkan dan menghapus.');

            return self::SUCCESS;
        }

        try {
            $result = DB::transaction(function () {
                $rows = DB::table('saldo_cutis')->orderBy('id')->lockForUpdate()->get();
                if ($rows->isEmpty()) {
                    return null;
                }

                $disk = Storage::disk('local');
                $path = 'backups/saldo-cutis-before-delete-'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
                $json = json_encode([
                    'table' => 'saldo_cutis',
                    'database' => DB::connection()->getDatabaseName(),
                    'created_at' => now()->toIso8601String(),
                    'rows' => $rows->all(),
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

                if (! $disk->put($path, $json) || $disk->get($path) !== $json) {
                    throw new RuntimeException('Cadangan gagal disimpan atau diverifikasi.');
                }

                $deleted = DB::table('saldo_cutis')->whereIn('id', $rows->pluck('id'))->delete();
                if ($deleted !== $rows->count() || DB::table('saldo_cutis')->exists()) {
                    throw new RuntimeException('Jumlah penghapusan tidak sesuai atau masih ada saldo cuti.');
                }

                return ['deleted' => $deleted, 'backup' => $disk->path($path)];
            });
        } catch (Throwable $exception) {
            $this->error('Penghapusan dibatalkan: '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($result === null) {
            $this->info('Informasi Cuti sudah kosong. Tidak ada data dihapus.');
        } else {
            $this->info('Berhasil menghapus '.$result['deleted'].' data saldo cuti. Sisa: 0.');
            $this->line('Cadangan: '.$result['backup']);
        }

        return self::SUCCESS;
    }
}
