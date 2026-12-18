<?php

use App\Models\PranotaStock;
use App\Models\StockAmprahan;
use App\Models\StockAmprahanUsage;
use Illuminate\Support\Facades\DB;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$execute = in_array('--execute', $argv, true);

try {
    DB::transaction(function () use ($execute) {
        $user = DB::table('users')->whereRaw('LOWER(username) = ?', ['aisyah'])->sole(['id', 'username']);

        $stocks = StockAmprahan::query()
            ->where(function ($query) {
                $query->whereRaw('LOWER(nama_barang) LIKE ?', ['%plat%'])
                    ->orWhereRaw('LOWER(type_barang) LIKE ?', ['%plat%'])
                    ->orWhereHas('masterNamaBarangAmprahan', function ($query) {
                        $query->whereRaw('LOWER(nama_barang) LIKE ?', ['%plat%']);
                    });
            })
            ->where(function ($query) use ($user) {
                $query->where('created_by', $user->id)
                    ->orWhereHas('usages', fn ($query) => $query->where('created_by', $user->id));
            })
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $stocksToDelete = $stocks->where('created_by', $user->id);
        $usages = StockAmprahanUsage::whereIn('stock_amprahan_id', $stocks->keys())
            ->where('created_by', $user->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        echo 'Database: '.DB::connection()->getDatabaseName().PHP_EOL;
        echo "User: {$user->username} (ID {$user->id})".PHP_EOL;
        echo 'Stok yang akan dihapus: '.$stocksToDelete->count().PHP_EOL;
        foreach ($stocksToDelete as $stock) {
            echo "  #{$stock->id} {$stock->nama_barang} | {$stock->jumlah} {$stock->satuan} | {$stock->nomor_bukti}".PHP_EOL;
        }

        echo 'Pemakaian aktif yang akan dihapus: '.$usages->count().PHP_EOL;
        foreach ($usages->groupBy(fn ($usage) => $stocks[$usage->stock_amprahan_id]->nama_barang.' | '.$stocks[$usage->stock_amprahan_id]->satuan) as $name => $group) {
            echo "  {$name}: {$group->count()} transaksi, {$group->sum('jumlah')}".PHP_EOL;
        }

        // Menghapus stok secara permanen juga menghapus riwayat pemakaiannya melalui foreign key.
        $otherUsages = StockAmprahanUsage::withTrashed()
            ->whereIn('stock_amprahan_id', $stocksToDelete->keys())
            ->where(fn ($query) => $query->where('created_by', '!=', $user->id)->orWhereNull('created_by'))
            ->exists();

        $linkedStocks = $stocksToDelete->filter(fn ($stock) => $stock->purchase_order_item_id || $stock->status_pranota === 'Sudah');
        $linkedPranotas = PranotaStock::query()->get(['id', 'nomor_pranota', 'items'])
            ->filter(fn ($pranota) => collect($pranota->items)->contains(fn ($item) => $stocksToDelete->has($item['id'] ?? 0)));

        if ($otherUsages || $linkedStocks->isNotEmpty() || $linkedPranotas->isNotEmpty()) {
            throw new RuntimeException('Ada stok yang terkait pemakaian user lain, PO, atau pranota. Penghapusan dibatalkan untuk menjaga data terkait.');
        }

        if (! $execute) {
            echo PHP_EOL.'Simulasi selesai. Jalankan dengan --execute untuk menghapus data.'.PHP_EOL;

            return;
        }

        foreach ($usages as $usage) {
            $stock = $stocks[$usage->stock_amprahan_id];

            // Ikuti alur destroyUsage: kembalikan jumlah stok sebelum soft delete.
            if (! $stocksToDelete->has($stock->id)) {
                $stock->increment('jumlah', $usage->jumlah);
            }

            $usage->delete();
        }

        foreach ($stocksToDelete as $stock) {
            $stock->delete();
        }
    });

    if ($execute) {
        echo PHP_EOL.'Penghapusan berhasil.'.PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Proses dibatalkan: '.$e->getMessage().PHP_EOL);
    exit(1);
}
