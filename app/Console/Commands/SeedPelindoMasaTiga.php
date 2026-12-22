<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedPelindoMasaTiga extends Command
{
    protected $signature = 'pelindo:seed-masa-3';

    protected $description = 'Tambah/perbarui tarif masa 3 RC Tanjung Pinang menjadi Rp20.000 per hari (20/40 full/empty)';

    public function handle(): int
    {
        DB::transaction(function () {
            foreach (['20', '40'] as $size) {
                foreach (['full', 'empty'] as $status) {
                    $query = DB::table('pricelist_pelindos')
                        ->where('lokasi', 'Tanjung Pinang')
                        ->whereRaw('LOWER(TRIM(kegiatan)) = ?', ['masa 3'])
                        ->whereRaw('LOWER(TRIM(status_kontainer)) = ?', [$status])
                        ->whereIn('ukuran', [$size, $size.'ft', $size.'FT', $size.' ft', $size.' FT']);
                    $values = [
                        'kegiatan' => 'masa 3', 'lokasi' => 'Tanjung Pinang',
                        'ukuran' => $size, 'status_kontainer' => $status,
                        'tarif' => 20000, 'status' => 'aktif', 'updated_at' => now(),
                    ];
                    if ((clone $query)->count() > 1) {
                        throw new \RuntimeException("Pricelist masa 3 Tanjung Pinang $size/$status duplikat. Rapikan duplikat sebelum menjalankan ulang.");
                    }
                    if ($query->exists()) {
                        $query->update($values);
                    } else {
                        DB::table('pricelist_pelindos')->insert($values + [
                            'keterangan' => 'Tarif RC masa 3 per hari per kontainer.',
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        });

        $this->info('Pricelist masa 3 Tanjung Pinang: 20/40 full/empty, Rp20.000 per hari. Selesai.');

        return self::SUCCESS;
    }
}
