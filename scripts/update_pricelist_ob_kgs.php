<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}
if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Gunakan tanpa opsi untuk preview, atau --apply untuk menyimpan.\n");
    exit(1);
}
$apply = $argc === 2;

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    DB::transaction(function () use ($apply) {
        $depots = DB::table('gudangs')->whereRaw('LOWER(TRIM(nama_gudang)) IN (?, ?)', ['depo kgs', 'kgs'])->get();
        if ($depots->count() !== 1) {
            throw new RuntimeException('Harus ditemukan tepat satu gudang KGS. Periksa database tujuan.');
        }
        $depot = $depots->first();
        $query = DB::table('master_pricelist_ob_antar_gudang')->where('gudang_tujuan_id', $depot->id);
        $rows = ($apply ? (clone $query)->lockForUpdate() : clone $query)->get();
        if ($rows->isEmpty()) {
            throw new RuntimeException('Pricelist KGS belum tersedia; tidak ada status yang bisa dijadikan acuan.');
        }

        echo ($apply ? 'APPLY' : 'PREVIEW').' | '.$depot->nama_gudang.PHP_EOL;
        foreach ($rows->groupBy(fn ($row) => json_encode([$row->status_service, $row->status_kontainer])) as $group) {
            $reference = $group->first();
            foreach (['20ft' => 200000, '40ft' => 400000] as $size => $price) {
                $matches = $group->where('size_kontainer', $size);
                if ($matches->count() > 1) {
                    throw new RuntimeException('Pricelist KGS duplikat untuk ukuran/status yang sama.');
                }
                $existing = $matches->first();
                echo sprintf("%s | %s | %s | %s -> Rp %s\n", $size, $reference->status_service, $reference->status_kontainer ?? '-', $existing ? 'Rp '.number_format($existing->biaya, 0, ',', '.') : 'BARU', number_format($price, 0, ',', '.'));
                if (! $apply) {
                    continue;
                }
                if ($existing) {
                    if ((float) $existing->biaya !== (float) $price) {
                        DB::table('master_pricelist_ob_antar_gudang')->where('id', $existing->id)
                            ->update(['biaya' => $price, 'updated_at' => now()]);
                    }
                } else {
                    DB::table('master_pricelist_ob_antar_gudang')->insert([
                        'gudang_tujuan_id' => $depot->id,
                        'size_kontainer' => $size,
                        'status_service' => $reference->status_service,
                        'status_kontainer' => $reference->status_kontainer,
                        'biaya' => $price,
                        'keterangan' => 'Tarif Depo KGS '.$size,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    });
    echo $apply ? "Pricelist KGS berhasil disimpan.\n" : "Belum ada perubahan. Tambahkan --apply untuk menyimpan.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, 'Dihentikan: '.$exception->getMessage().PHP_EOL);
    exit(1);
}
