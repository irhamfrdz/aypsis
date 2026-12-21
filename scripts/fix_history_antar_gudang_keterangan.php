<?php

use App\Models\HistoryKontainer;
use Illuminate\Support\Facades\DB;

// Match descriptions to the chronological origin displayed by HistoryKontainerController.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui terminal.');
}

$apply = false;
$container = null;
foreach (array_slice($argv, 1) as $option) {
    if ($option === '--help') {
        echo "Pemeriksaan: php scripts/fix_history_antar_gudang_keterangan.php\n";
        echo "Perbaikan:   php scripts/fix_history_antar_gudang_keterangan.php --apply\n";
        echo "Opsional: --container=AYPU3545317 untuk satu kontainer.\n";
        exit(0);
    }
    if ($option === '--apply') {
        $apply = true;
    } elseif (str_starts_with($option, '--container=') && trim(substr($option, 12)) !== '') {
        $container = trim(substr($option, 12));
    } else {
        fwrite(STDERR, "Opsi tidak dikenal atau kosong. Gunakan --help.\n");
        exit(1);
    }
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    echo 'Database: '.DB::connection()->getDatabaseName().PHP_EOL;
    echo 'Mode: '.($apply ? 'APPLY' : 'PEMERIKSAAN (tanpa perubahan data)').PHP_EOL;

    DB::transaction(function () use ($apply, $container) {
        $query = DB::table('history_kontainers as h')
            ->leftJoin('gudangs as tujuan', 'tujuan.id', '=', 'h.gudang_id')
            ->leftJoin('gudangs as asal', 'asal.id', '=', 'h.asal_gudang_id')
            ->select('h.*', 'tujuan.nama_gudang as tujuan_nama')
            ->selectRaw('COALESCE(
                (SELECT gp.nama_gudang FROM history_kontainers hp
                 JOIN gudangs gp ON hp.gudang_id = gp.id
                 WHERE hp.nomor_kontainer = h.nomor_kontainer
                 AND (
                    hp.tanggal_kegiatan < h.tanggal_kegiatan
                    OR (hp.tanggal_kegiatan = h.tanggal_kegiatan AND hp.created_at < h.created_at)
                    OR (hp.tanggal_kegiatan = h.tanggal_kegiatan AND hp.created_at = h.created_at AND hp.id < h.id)
                 )
                 ORDER BY hp.tanggal_kegiatan DESC, hp.created_at DESC, hp.id DESC LIMIT 1),
                asal.nama_gudang
            ) as asal_tampil')
            ->where('h.keterangan', 'like', 'OB Antar Gudang:%')
            ->orderBy('h.id');
        if ($container !== null) {
            $query->where('h.nomor_kontainer', $container);
        }
        if ($apply) {
            $query->lockForUpdate();
        }
        $rows = $query->get();
        $names = DB::table('gudangs')->pluck('nama_gudang')
            ->mapWithKeys(fn ($name) => [mb_strtoupper(trim($name)) => true])->all();
        $changes = [];
        $skipped = [];

        foreach ($rows as $row) {
            // Skip custom descriptions instead of discarding any extra notes.
            if (! $row->asal_tampil || ! $row->tujuan_nama) {
                $skipped[] = ['id' => $row->id, 'reason' => 'Gudang asal/tujuan tidak ditemukan.'];
                continue;
            }
            if (! preg_match('/\AOB Antar Gudang:\s*(.+?)\s*->\s*(.+?)\s*\z/u', $row->keterangan, $match)
                || ! isset($names[mb_strtoupper(trim($match[1]))], $names[mb_strtoupper(trim($match[2]))])) {
                $skipped[] = ['id' => $row->id, 'reason' => 'Deskripsi khusus/nama gudang lama; periksa manual.'];
                continue;
            }
            $new = 'OB Antar Gudang: '.$row->asal_tampil.' -> '.$row->tujuan_nama;
            if ($new !== $row->keterangan) {
                $changes[] = ['before' => (array) $row, 'new_keterangan' => $new];
            }
        }

        echo 'Riwayat diperiksa: '.$rows->count().PHP_EOL;
        echo 'Perlu diperbaiki: '.count($changes).PHP_EOL;
        echo 'Perlu pemeriksaan manual: '.count($skipped).PHP_EOL;
        foreach (array_slice($changes, 0, 10) as $change) {
            $row = $change['before'];
            echo '#'.$row['id'].' | '.$row['nomor_kontainer'].' | '.$row['tanggal_kegiatan'].PHP_EOL;
            echo '  Lama: '.$row['keterangan'].PHP_EOL;
            echo '  Baru: '.$change['new_keterangan'].PHP_EOL;
        }

        $directory = storage_path('app/backups/history-kontainer');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori laporan/backup.');
        }
        $report = $directory.'/keterangan-'.($apply ? 'before-apply-' : 'preview-')
            .now()->format('Ymd_His').'-'.bin2hex(random_bytes(4)).'.json';
        $json = json_encode([
            'database' => DB::connection()->getDatabaseName(),
            'created_at' => now()->toIso8601String(),
            'mode' => $apply ? 'before-apply' : 'preview',
            'container_filter' => $container,
            'basis' => 'Dari/Ke sesuai perhitungan HistoryKontainerController, bukan verifikasi fisik perpindahan.',
            'checked' => $rows->count(),
            'changes' => $changes,
            'skipped' => $skipped,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($report, $json, LOCK_EX) !== strlen($json)) {
            throw new RuntimeException('Gagal menyimpan laporan/backup; perubahan dibatalkan.');
        }
        echo 'Laporan/backup: '.$report.PHP_EOL;
        if (! $apply) {
            echo "Data belum diubah. Tambahkan --apply untuk menyimpan.\n";
            return;
        }

        foreach ($changes as $change) {
            $row = $change['before'];
            // Avoid the model hook that synchronizes the current container location.
            $updated = DB::table('history_kontainers')->where('id', $row['id'])
                ->where('keterangan', $row['keterangan'])
                ->update(['keterangan' => $change['new_keterangan']]);
            if ($updated !== 1) {
                throw new RuntimeException('Data #'.$row['id'].' berubah selama proses. Transaksi dibatalkan.');
            }
            DB::table('audit_logs')->insert([
                'user_id' => null,
                'user_name' => 'System (CLI correction)',
                'auditable_type' => HistoryKontainer::class,
                'auditable_id' => $row['id'],
                'action' => 'updated',
                'module' => 'history-kontainer',
                'description' => 'Sesuaikan keterangan OB Antar Gudang dengan Dari/Ke di halaman riwayat: '.$row['nomor_kontainer'],
                'old_values' => json_encode(['keterangan' => $row['keterangan']], JSON_THROW_ON_ERROR),
                'new_values' => json_encode(['keterangan' => $change['new_keterangan']], JSON_THROW_ON_ERROR),
                'url' => 'cli:scripts/fix_history_antar_gudang_keterangan.php',
                'created_at' => now()->toDateTimeString(),
            ]);
        }
        echo 'Diproses: '.count($changes).' riwayat.'.PHP_EOL;
    });
    if ($apply) {
        echo "Transaksi selesai. Hanya keterangan yang dikoreksi; tanggal, penginput, dan ID gudang tetap.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: '.$e->getMessage().PHP_EOL);
    exit(1);
}
