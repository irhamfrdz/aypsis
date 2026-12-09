<?php

// Run from the Laravel project: php scripts/fix_jp0014571_prospek_status.php [--apply]
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui terminal.');
}

$options = array_slice($argv, 1);
if (array_diff($options, ['--apply', '--help'])) {
    fwrite(STDERR, "Opsi tidak dikenal. Gunakan --help.\n");
    exit(1);
}
if (in_array('--help', $options, true)) {
    echo "Pemeriksaan: php scripts/fix_jp0014571_prospek_status.php\n";
    echo "Perbaikan:   php scripts/fix_jp0014571_prospek_status.php --apply\n";
    exit(0);
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AuditLog;
use App\Models\Prospek;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $options, true);

try {
    echo 'Environment: '.$app->environment().PHP_EOL;
    echo 'Database: '.DB::connection()->getDatabaseName().PHP_EOL;
    echo 'Mode: '.($apply ? 'APPLY' : 'PEMERIKSAAN (tanpa perubahan)').PHP_EOL;

    DB::transaction(function () use ($apply) {
        // Production IDs may differ from the local database; match both identifiers.
        $matches = DB::table('prospek')
            ->where('no_surat_jalan', 'JP0014571')
            ->where('nomor_kontainer', 'AYPU3147051')
            ->lockForUpdate()->get();

        if ($matches->count() !== 1) {
            throw new RuntimeException('Diharapkan tepat satu prospek, ditemukan '.$matches->count().'. Tidak ada perubahan.');
        }

        $prospek = $matches->first();
        echo 'Prospek ID: '.$prospek->id.' | Surat jalan: '.$prospek->no_surat_jalan
            .' | Kontainer: '.$prospek->nomor_kontainer.' | Status: '.$prospek->status.PHP_EOL;

        foreach (['naik_kapal', 'bls'] as $table) {
            $completed = DB::table($table)->where('prospek_id', $prospek->id)
                ->where('sudah_ob', true)->lockForUpdate()->get(['id']);
            echo 'OB selesai di '.$table.': '.$completed->count().PHP_EOL;
            if ($completed->isNotEmpty()) {
                throw new RuntimeException('Masih ada OB selesai. Perbaikan ditolak; tidak ada perubahan.');
            }
        }

        if ($prospek->status === 'aktif') {
            echo "Status sudah Aktif. Tidak ada perubahan.\n";

            return;
        }
        if ($prospek->status !== 'sudah_muat') {
            throw new RuntimeException('Status bukan sudah_muat. Periksa manual; tidak ada perubahan.');
        }
        if (! $apply) {
            echo "Dapat diperbaiki: sudah_muat -> aktif. Jalankan ulang dengan --apply untuk menyimpan.\n";

            return;
        }

        // Query Builder avoids unrelated model hooks; write an explicit audit in this transaction.
        $count = DB::table('prospek')->where('id', $prospek->id)->where('status', 'sudah_muat')
            ->update(['status' => 'aktif', 'updated_at' => now()]);
        if ($count !== 1) {
            throw new RuntimeException('Data berubah selama proses. Perubahan dibatalkan.');
        }

        AuditLog::create([
            'user_name' => 'System (CLI repair)',
            'auditable_type' => Prospek::class,
            'auditable_id' => $prospek->id,
            'action' => 'updated',
            'module' => 'prospek',
            'description' => 'Koreksi JP0014571 / AYPU3147051: Aktif setelah pembatalan OB; tidak ada OB selesai.',
            'old_values' => ['status' => $prospek->status, 'updated_at' => $prospek->updated_at],
            'new_values' => ['status' => 'aktif'],
            'url' => 'cli:scripts/fix_jp0014571_prospek_status.php',
        ]);
        echo "Berhasil: status menjadi Aktif dan audit tersimpan.\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: '.$e->getMessage().PHP_EOL);
    exit(1);
}
