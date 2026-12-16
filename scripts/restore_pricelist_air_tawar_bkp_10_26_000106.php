<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Jalankan tanpa opsi untuk preview, atau tambahkan --apply untuk menyimpan.\n");
    exit(1);
}
$apply = $argc === 2;

// Tarif master sebelum perubahan #438923, diverifikasi dengan invoice BKP-10-26-000106.
$pricelist = [
    'nama_agen' => 'HASWARPIN',
    'lokasi' => 'Batam',
    'keterangan' => 'AIR TAWAR (TANKI) @BATAM PORT',
    'harga' => '70000.00',
];

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $result = DB::transaction(function () use ($apply, $pricelist) {
        $table = DB::table('master_pricelist_air_tawar');

        if ($apply) {
            // Perubahan #438923 memakai ID 7. Kunci baris ini untuk menserialkan eksekusi skrip.
            if ((clone $table)->where('id', 7)->lockForUpdate()->first(['id']) === null) {
                throw new RuntimeException('Pricelist ID 7 tidak ditemukan. Periksa database tujuan.');
            }
        }

        $query = (clone $table)->where('nama_agen', $pricelist['nama_agen'])
            ->where('lokasi', $pricelist['lokasi'])
            ->whereRaw('UPPER(TRIM(keterangan)) = ?', [$pricelist['keterangan']]);
        $existing = ($apply ? $query->lockForUpdate() : $query)->get(['id', 'harga']);

        if ($existing->count() > 1) {
            throw new RuntimeException('Ada beberapa pricelist dengan agen, lokasi, dan keterangan yang sama.');
        }
        if ($existing->isNotEmpty()) {
            $row = $existing->first();
            if ((float) $row->harga !== (float) $pricelist['harga']) {
                throw new RuntimeException("Pricelist #{$row->id} sudah tersedia dengan harga {$row->harga}.");
            }

            return "Pricelist #{$row->id} sudah tersedia.";
        }

        if (! $apply) {
            return 'Preview: HASWARPIN | Batam | AIR TAWAR (TANKI) @BATAM PORT | Rp70.000'
                .PHP_EOL.'Tambahkan --apply untuk menyimpan dengan ID baru.';
        }

        $id = $table->insertGetId($pricelist + ['created_at' => now(), 'updated_at' => now()]);

        return "Pricelist #{$id} berhasil ditambahkan.";
    }, 3);

    echo $result.PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Pemulihan dihentikan. '.$exception->getMessage().PHP_EOL);
    exit(1);
}
