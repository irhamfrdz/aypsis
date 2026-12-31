<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RenameManifestBlVoyage extends Command
{
    protected $signature = 'voyage:rename-manifest-bl
        {--apply : Simpan perubahan; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Ubah voyage SA22JB26 menjadi SA01JB27 pada manifest dan BL';

    public function handle(): int
    {
        $from = 'SA22JB26';
        $to = 'SA01JB27';
        $apply = (bool) $this->option('apply');

        $rows = DB::transaction(function () use ($from, $to, $apply) {
            $rows = [];

            foreach (['manifests', 'bls'] as $table) {
                $query = DB::table($table)->where('no_voyage', $from);
                $count = $apply
                    ? $query->update(['no_voyage' => $to, 'updated_at' => now()])
                    : $query->count();

                $rows[] = [$table, $from, $to, $count];
            }

            return $rows;
        });

        $this->table(['Tabel', 'Voyage lama', 'Voyage baru', 'Jumlah baris'], $rows);
        $this->info($apply
            ? 'Perubahan voyage berhasil disimpan.'
            : 'Pratinjau selesai. Jalankan dengan --apply untuk menyimpan perubahan.');

        return self::SUCCESS;
    }
}
