<?php

// Run from the project root. Without --apply this script only previews the change.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui terminal.');
}

use App\Models\HistoryKontainer;
use Illuminate\Support\Facades\DB;

$options = array_slice($argv, 1);
$allowed = ['--apply', '--help', '--scope=antar-gudang', '--scope=pindahan-gudang'];
if (array_diff($options, $allowed)) {
    fwrite(STDERR, "Opsi tidak dikenal. Gunakan --help.\n");
    exit(1);
}
if (in_array('--help', $options, true)) {
    echo "Pemeriksaan: php scripts/fix_history_antar_gudang_irham_ke_andi.php\n";
    echo "Perbaikan:   php scripts/fix_history_antar_gudang_irham_ke_andi.php --apply\n";
    echo "Default: jenis Pindahan Gudang dengan keterangan OB Antar Gudang:.\n";
    echo "Tambahkan --scope=pindahan-gudang untuk SEMUA jenis Pindahan Gudang, termasuk OB Muat Temas dan koreksi gudang.\n";
    exit(0);
}
if (in_array('--scope=antar-gudang', $options, true)
    && in_array('--scope=pindahan-gudang', $options, true)) {
    fwrite(STDERR, "Pilih satu scope saja.\n");
    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apply = in_array('--apply', $options, true);
$allTransfers = in_array('--scope=pindahan-gudang', $options, true);
$scope = $allTransfers ? 'pindahan-gudang' : 'antar-gudang';

try {
    echo 'Database: '.DB::connection()->getDatabaseName().PHP_EOL;
    echo 'Mode: '.($apply ? 'APPLY' : 'PEMERIKSAAN (tanpa perubahan)').PHP_EOL;
    echo 'Cakupan: '.$scope.PHP_EOL;

    DB::transaction(function () use ($apply, $allTransfers, $scope) {
        // Resolve identities on the database being used; IDs can differ on another server.
        $resolveUser = function (string $username, string $name) use ($apply) {
            $query = DB::table('users as u')
                ->join('karyawans as k', 'k.id', '=', 'u.karyawan_id')
                ->whereRaw('LOWER(TRIM(u.username)) = ?', [$username])
                ->whereRaw('UPPER(TRIM(k.nama_lengkap)) = ?', [$name]);
            if ($apply) {
                $query->lockForUpdate();
            }
            $users = $query->get(['u.id', 'u.username', 'k.nama_lengkap']);
            if ($users->count() !== 1) {
                throw new RuntimeException('Diharapkan tepat satu user '.$username.' / '.$name
                    .', ditemukan '.$users->count().'. Tidak ada perubahan.');
            }

            return $users->first();
        };

        $from = $resolveUser('kiky', 'IRHAM FARIDZ RIZKY');
        $to = $resolveUser('andi', 'ANDI FAUZI');
        if ((int) $from->id === (int) $to->id) {
            throw new RuntimeException('User sumber dan tujuan sama.');
        }
        echo 'Dari: '.$from->nama_lengkap.' ('.$from->username.', ID '.$from->id.')'.PHP_EOL;
        echo 'Ke:   '.$to->nama_lengkap.' ('.$to->username.', ID '.$to->id.')'.PHP_EOL;

        $query = DB::table('history_kontainers')
            ->where('created_by', $from->id)
            ->where('jenis_kegiatan', 'Pindahan Gudang');
        if (! $allTransfers) {
            $query->where('keterangan', 'like', 'OB Antar Gudang:%');
        }
        if ($apply) {
            $query->lockForUpdate();
        }
        $rows = $query->orderBy('id')->get();
        echo 'Riwayat cocok: '.$rows->count().PHP_EOL;
        echo 'Kontainer: '.$rows->pluck('nomor_kontainer')->unique()->count().PHP_EOL;
        foreach ($rows->take(5) as $row) {
            echo '#'.$row->id.' | '.$row->nomor_kontainer.' | '.$row->tanggal_kegiatan
                .' | '.$row->keterangan.PHP_EOL;
        }

        if ($rows->isEmpty()) {
            echo "Tidak ada data yang perlu diubah.\n";

            return;
        }
        if (! $apply) {
            echo "Belum ada perubahan. Tambahkan --apply untuk menyimpan cakupan ini.\n";

            return;
        }

        // Preserve the original rows before changing their attribution.
        $directory = storage_path('app/backups/history-kontainer');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori backup.');
        }
        $backup = $directory.'/irham-ke-andi-'.now()->format('Ymd_His').'-'.bin2hex(random_bytes(4)).'.json';
        $json = json_encode([
            'database' => DB::connection()->getDatabaseName(),
            'created_at' => now()->toIso8601String(),
            'scope' => $scope,
            'source_user' => $from,
            'target_user' => $to,
            'rows_before_update' => $rows->all(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($backup, $json, LOCK_EX) !== strlen($json)) {
            throw new RuntimeException('Gagal menyimpan backup. Tidak ada perubahan database.');
        }
        echo 'Backup sebelum perubahan: '.$backup.PHP_EOL;

        $changed = 0;
        $timestamp = now()->toDateTimeString();
        foreach ($rows->chunk(200) as $chunk) {
            // Query Builder updates attribution only, without running location-sync model hooks.
            $changed += DB::table('history_kontainers')->whereIn('id', $chunk->pluck('id'))
                ->where('created_by', $from->id)->update(['created_by' => $to->id]);

            $audit = [];
            foreach ($chunk as $row) {
                $audit[] = [
                    'user_id' => null,
                    'user_name' => 'System (CLI correction)',
                    'auditable_type' => HistoryKontainer::class,
                    'auditable_id' => $row->id,
                    'action' => 'updated',
                    'module' => 'history-kontainer',
                    'description' => 'Koreksi atribusi input '.$row->nomor_kontainer
                        .': '.$from->nama_lengkap.' -> '.$to->nama_lengkap.'. Scope: '.$scope,
                    'old_values' => json_encode(['created_by' => (int) $from->id], JSON_THROW_ON_ERROR),
                    'new_values' => json_encode(['created_by' => (int) $to->id], JSON_THROW_ON_ERROR),
                    'url' => 'cli:scripts/fix_history_antar_gudang_irham_ke_andi.php',
                    'created_at' => $timestamp,
                ];
            }
            DB::table('audit_logs')->insert($audit);
        }
        if ($changed !== $rows->count()) {
            throw new RuntimeException('Jumlah perubahan tidak cocok. Transaksi dibatalkan.');
        }
        echo 'Riwayat diproses: '.$changed.'. Menyelesaikan transaksi...'.PHP_EOL;
    });

    if ($apply) {
        echo "Transaksi selesai. Tanggal, gudang, dan detail pergerakan tetap. Koreksi dicatat di audit log.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: '.$e->getMessage().PHP_EOL);
    exit(1);
}
