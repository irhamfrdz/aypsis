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
$newPrice = 256000;

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $result = DB::transaction(function () use ($apply, $newPrice) {
        // Match the Ban Dalam category used by the stock index. Include archived
        // stock too, because historical usage reports still read its purchase price.
        $masterIds = DB::table('nama_stock_bans')
            ->whereRaw('LOWER(nama) LIKE ?', ['%ban dalam%'])->pluck('id');
        $query = DB::table('stock_ban_dalams')
            ->whereIn('nama_stock_ban_id', $masterIds)->where('harga_beli', 0);
        $stocks = ($apply ? (clone $query)->lockForUpdate() : clone $query)
            ->orderBy('id')->get(['id', 'nomor_bukti', 'harga_beli', 'deleted_at']);

        if ($stocks->isEmpty()) {
            return 'Tidak ada stok BAN DALAM dengan harga beli Rp 0. Tidak ada perubahan.';
        }

        $lines = [($apply ? 'APPLY' : 'PREVIEW').' | Semua stok BAN DALAM dengan harga Rp 0 -> Rp 256.000'];
        foreach ($stocks as $stock) {
            $lines[] = '#'.$stock->id.' | '.($stock->nomor_bukti ?: '-')
                .($stock->deleted_at ? ' | arsip' : '').' | Rp 0 -> Rp 256.000';
        }

        if (! $apply) {
            $lines[] = 'Total: '.$stocks->count().' stok. Belum ada perubahan. Tambahkan --apply untuk menyimpan.';

            return implode(PHP_EOL, $lines);
        }

        $updated = (clone $query)->whereIn('id', $stocks->pluck('id'))
            ->update(['harga_beli' => $newPrice, 'updated_at' => now()]);
        if ($updated !== $stocks->count()) {
            throw new RuntimeException('Jumlah stok yang diperbarui tidak sesuai preview transaksi. Semua perubahan dibatalkan.');
        }

        $lines[] = 'Berhasil memperbarui '.$updated.' stok BAN DALAM.';

        return implode(PHP_EOL, $lines);
    });

    echo $result.PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Dihentikan: '.$exception->getMessage().PHP_EOL);
    exit(1);
}
