<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RenameManifestBlVoyage extends Command
{
    protected $signature = 'voyage:rename-manifest-bl
        {--apply : Simpan perubahan; tanpa opsi ini hanya pratinjau}';

    protected $description = 'Ubah voyage SA22JB26 menjadi SA01JB27 pada manifest, BL, naik kapal, dan pergerakan kapal';

    public function handle(): int
    {
        $from = 'SA22JB26';
        $to = 'SA01JB27';
        $apply = (bool) $this->option('apply');

        $rows = DB::transaction(function () use ($from, $to, $apply) {
            $rows = [];

            foreach ([
                'manifests' => 'no_voyage',
                'bls' => 'no_voyage',
                'naik_kapal' => 'no_voyage',
                'pergerakan_kapal' => 'voyage',
            ] as $table => $column) {
                $query = DB::table($table)->where($column, $from);
                $count = $apply
                    ? $query->update([$column => $to, 'updated_at' => now()])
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
