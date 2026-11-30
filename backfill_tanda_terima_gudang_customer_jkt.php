<?php

/**
 * Preview: php backfill_tanda_terima_gudang_customer_jkt.php
 * Apply:   php backfill_tanda_terima_gudang_customer_jkt.php --execute
 * Optional: --from=2026-11-02 --to=2026-11-30
 * Rollback preview: php backfill_tanda_terima_gudang_customer_jkt.php --rollback="path/to/backup.json"
 * Rollback apply:   php backfill_tanda_terima_gudang_customer_jkt.php --rollback="path/to/backup.json" --execute
 * Uses tanda_terimas.tanggal, includes both endpoints, excludes deleted records.
 * Existing arrival dates are preserved; missing dates use the receipt date.
 */

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\Kontainer;
use App\Models\StockKontainer;
use App\Models\TandaTerima;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Normalize PDO integer/string differences without losing NULL vs empty string.
function jktRepairFingerprint(array $rows): string
{
    usort($rows, fn ($a, $b) => (int) $a['id'] <=> (int) $b['id']);
    foreach ($rows as &$row) {
        ksort($row);
        foreach ($row as &$value) {
            $value = $value === null ? null : (string) $value;
        }
        unset($value);
    }
    unset($row);

    return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
}

function jktRepairScopeRows(array $scope): array
{
    return DB::table($scope['table'])->whereIn($scope['key'], $scope['values'])
        ->orderBy('id')->lockForUpdate()->get()->map(fn ($row) => (array) $row)->all();
}

function jktRepairDatabaseIdentity(): array
{
    $connection = DB::connection();

    return [
        'driver' => $connection->getDriverName(),
        'database' => $connection->getDatabaseName(),
        'host' => $connection->getConfig('host'),
        'port' => $connection->getConfig('port'),
    ];
}

function jktRepairWriteBackup(string $path, array $backup): void
{
    $temporary = $path.'.tmp';
    $json = json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    if (file_put_contents($temporary, $json, LOCK_EX) === false || ! rename($temporary, $path)) {
        throw new RuntimeException('Gagal menyimpan backup; transaksi dibatalkan.');
    }
}

function jktRepairRollback(string $path, bool $execute): void
{
    if (! is_file($path) || ! is_readable($path)) {
        throw new RuntimeException('File backup tidak ditemukan atau tidak dapat dibaca: '.$path);
    }
    $backup = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    if (($backup['format_version'] ?? null) !== 2
        || ($backup['operation'] ?? '') !== 'tt-gudang-customer-jkt'
        || ($backup['state'] ?? '') !== 'ready_to_commit') {
        throw new RuntimeException('Backup bukan jurnal rollback versi 2 yang lengkap. Backup lama perlu pemulihan manual.');
    }
    if (($backup['database_identity'] ?? null) !== jktRepairDatabaseIdentity()) {
        throw new RuntimeException('Database/server berbeda dari backup. Rollback dibatalkan.');
    }
    $allowed = [
        (new TandaTerima)->getTable() => 'id',
        (new HistoryKontainer)->getTable() => 'nomor_kontainer',
        (new Kontainer)->getTable() => 'nomor_seri_gabungan',
        (new StockKontainer)->getTable() => 'nomor_seri_gabungan',
    ];
    $scopes = $backup['scopes'] ?? [];
    if (count($scopes) !== count($allowed)) {
        throw new RuntimeException('Cakupan backup tidak lengkap.');
    }
    foreach ($scopes as $scope) {
        $table = $scope['table'] ?? '';
        if (! isset($allowed[$table]) || ($scope['key'] ?? '') !== $allowed[$table]
            || ! is_array($scope['values'] ?? null) || ! is_array($scope['before'] ?? null)
            || ! is_array($scope['after'] ?? null)) {
            throw new RuntimeException('Struktur cakupan backup tidak valid.');
        }
        unset($allowed[$table]);
    }

    DB::transaction(function () use ($scopes, $execute): void {
        $allBefore = true;
        $allAfter = true;
        foreach ($scopes as $scope) {
            $current = jktRepairFingerprint(jktRepairScopeRows($scope));
            $allBefore = $allBefore && $current === jktRepairFingerprint($scope['before']);
            $allAfter = $allAfter && $current === jktRepairFingerprint($scope['after']);
        }
        if ($allBefore) {
            echo "Data sudah sama dengan kondisi sebelum backfill. Tidak ada perubahan.\n";

            return;
        }
        if (! $allAfter) {
            throw new RuntimeException('Data tanda terima, master kontainer, atau history berubah setelah backfill. Rollback dihentikan agar transaksi/perubahan baru tidak tertimpa.');
        }
        $updates = [];
        $deletes = [];
        foreach ($scopes as $scope) {
            $before = array_column($scope['before'], null, 'id');
            $after = array_column($scope['after'], null, 'id');
            if (array_diff_key($before, $after)) {
                throw new RuntimeException('Backup memuat penghapusan yang tidak didukung.');
            }
            foreach ($after as $id => $row) {
                if (! isset($before[$id])) {
                    if ($scope['table'] !== (new HistoryKontainer)->getTable()) {
                        throw new RuntimeException('Insert selain history tidak didukung oleh rollback ini.');
                    }
                    $deletes[] = ['table' => $scope['table'], 'id' => $id];

                    continue;
                }
                $restore = [];
                foreach ($before[$id] as $column => $value) {
                    if (! array_key_exists($column, $row)) {
                        throw new RuntimeException('Kolom backup sebelum/sesudah tidak sesuai.');
                    }
                    if (($value === null ? null : (string) $value) !== ($row[$column] === null ? null : (string) $row[$column])) {
                        $restore[$column] = $value;
                    }
                }
                if ($restore) {
                    $updates[] = ['table' => $scope['table'], 'id' => $id, 'restore' => $restore];
                }
            }
        }
        echo 'History backfill akan dihapus: '.count($deletes).PHP_EOL;
        echo 'Baris tanda terima/master akan dikembalikan: '.count($updates).PHP_EOL;
        if (! $execute) {
            echo "PREVIEW ROLLBACK: database tidak diubah. Tambahkan --execute untuk mengembalikan data.\n";

            return;
        }
        foreach ($deletes as $plan) {
            DB::table($plan['table'])->where('id', $plan['id'])->delete();
        }
        foreach ($updates as $plan) {
            DB::table($plan['table'])->where('id', $plan['id'])->update($plan['restore']);
        }
        foreach ($scopes as $scope) {
            if (jktRepairFingerprint(jktRepairScopeRows($scope)) !== jktRepairFingerprint($scope['before'])) {
                throw new RuntimeException('Verifikasi hasil rollback gagal; seluruh transaksi dibatalkan.');
            }
        }
        echo "Rollback berhasil. Data kembali ke kondisi sebelum backfill.\n";
    });
}

try {
    $execute = false;
    $rollbackPath = null;
    $hasDateArguments = false;
    $from = '2026-11-02';
    $to = now()->toDateString();
    foreach (array_slice($argv, 1) as $argument) {
        if ($argument === '--execute') {
            $execute = true;
        } elseif (str_starts_with($argument, '--from=')) {
            $hasDateArguments = true;
            $from = substr($argument, 7);
        } elseif (str_starts_with($argument, '--to=')) {
            $hasDateArguments = true;
            $to = substr($argument, 5);
        } elseif (str_starts_with($argument, '--rollback=')) {
            $rollbackPath = substr($argument, 11);
        } else {
            throw new RuntimeException('Argumen tidak dikenal: '.$argument);
        }
    }
    if ($rollbackPath !== null) {
        if ($hasDateArguments) {
            throw new RuntimeException('Rollback memakai rentang dari backup; jangan gabungkan dengan --from/--to.');
        }
        jktRepairRollback($rollbackPath, $execute);
        exit(0);
    }
    foreach ([$from, $to] as $date) {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || CarbonImmutable::parse($date)->toDateString() !== $date) {
            throw new RuntimeException('Tanggal harus valid dengan format YYYY-MM-DD.');
        }
    }
    if ($from > $to) {
        throw new RuntimeException('Tanggal mulai harus sebelum atau sama dengan tanggal akhir.');
    }

    DB::transaction(function () use ($execute, $from, $to): void {
        $warehouse = Gudang::where('nama_gudang', 'GUDANG CUSTOMER JKT')->lockForUpdate()->sole();
        $receipts = TandaTerima::whereNull('deleted_at')->whereBetween('tanggal', [$from, $to])
            ->orderBy('tanggal')->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
        echo "Mode: ".($execute ? 'EXECUTE' : 'PREVIEW')."\nTanggal tanda terima: $from s/d $to\n";
        echo "Gudang: {$warehouse->nama_gudang} (ID {$warehouse->id})\nTanda terima: {$receipts->count()}\n";

        $receiptPlans = [];
        $events = [];
        $skipped = [];
        foreach ($receipts as $receipt) {
            $date = $receipt->tanggal_gudang_tujuan?->toDateString() ?: $receipt->tanggal->toDateString();
            if ((int) $receipt->gudang_tujuan_id !== (int) $warehouse->id || ! $receipt->tanggal_gudang_tujuan) {
                $receiptPlans[] = ['id' => $receipt->id, 'gudang_tujuan_id' => $warehouse->id, 'tanggal_gudang_tujuan' => $date];
            }
            $numbers = [];
            foreach (explode(',', (string) $receipt->no_kontainer) as $number) {
                $numbers[] = strtoupper(trim($number));
            }
            $detailNumbers = array_values(array_unique(array_filter(array_map(
                fn ($detail) => strtoupper(trim((string) ($detail['nomor_kontainer'] ?? ''))),
                $receipt->kontainer_details ?? []
            ))));
            if (! array_filter($numbers)) {
                $numbers = $detailNumbers;
            } elseif (array_diff($detailNumbers, $numbers)) {
                $skipped[] = "TT #{$receipt->id}: detail kontainer berbeda; gunakan no_kontainer utama seperti alur approval";
            }
            $numbers = array_values(array_unique(array_filter($numbers)));
            if ($numbers === []) {
                $skipped[] = "TT #{$receipt->id}: nomor kontainer kosong";
            }
            foreach ($numbers as $number) {
                if (in_array($number, ['CARGO', 'LCL', '-'], true)) {
                    $skipped[] = "TT #{$receipt->id}: $number bukan nomor kontainer fisik";

                    continue;
                }
                if (! preg_match('/^[A-Z]{4}\d{7}$/', $number)) {
                    throw new RuntimeException("Nomor kontainer tidak valid pada TT #{$receipt->id}: $number");
                }
                $events[] = [
                    'nomor_kontainer' => $number,
                    'tipe_kontainer' => $receipt->tipe_kontainer ?: 'fcl',
                    'jenis_kegiatan' => 'Masuk',
                    'tanggal_kegiatan' => $date,
                    'gudang_id' => $warehouse->id,
                    // Separate from approval/port arrival movements; stable on repeated runs.
                    'keterangan' => "Masuk Gudang Tujuan via Tanda Terima: {$receipt->no_surat_jalan} [TT:{$receipt->id}]",
                    'created_by' => $receipt->created_by,
                    'created_at' => $receipt->getRawOriginal('created_at') ?: $date.' 00:00:00',
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                    '_standard_description' => 'Masuk via Tanda Terima: '.$receipt->no_surat_jalan,
                ];
            }
        }

        $numbers = array_values(array_unique(array_column($events, 'nomor_kontainer')));
        $masters = Kontainer::whereIn('nomor_seri_gabungan', $numbers)->lockForUpdate()->get();
        $stocks = StockKontainer::whereIn('nomor_seri_gabungan', $numbers)->lockForUpdate()->get();
        $histories = HistoryKontainer::whereIn('nomor_kontainer', $numbers)->lockForUpdate()->get();
        $timeline = $histories->map(fn ($h) => $h->getAttributes())->groupBy('nomor_kontainer')->all();
        foreach ($timeline as $number => $entries) {
            $timeline[$number] = $entries->all();
        }
        usort($events, fn ($a, $b) => [$a['tanggal_kegiatan'], $a['created_at'], $a['keterangan']]
            <=> [$b['tanggal_kegiatan'], $b['created_at'], $b['keterangan']]);
        $historyPlans = [];
        foreach ($events as $event) {
            $number = $event['nomor_kontainer'];
            $existing = $timeline[$number] ?? [];
            $matches = array_filter($existing, fn ($h) => $h['keterangan'] === $event['keterangan']);
            if (count($matches) > 1) {
                throw new RuntimeException('History ganda untuk '.$event['keterangan']);
            }
            if ($matches) {
                $match = reset($matches);
                if ((int) $match['gudang_id'] !== (int) $event['gudang_id'] || $match['tanggal_kegiatan'] !== $event['tanggal_kegiatan']) {
                    throw new RuntimeException('History hasil backfill berubah; periksa manual: '.$event['keterangan']);
                }

                continue;
            }
            // Reuse a matching real arrival instead of duplicating it.
            if (array_filter($existing, fn ($h) => $h['keterangan'] === $event['_standard_description']
                && $h['jenis_kegiatan'] === 'Masuk' && (int) $h['gudang_id'] === (int) $warehouse->id
                && $h['tanggal_kegiatan'] === $event['tanggal_kegiatan'])) {
                continue;
            }
            $previous = array_filter($existing, fn ($h) => [$h['tanggal_kegiatan'], $h['created_at'] ?? '']
                <= [$event['tanggal_kegiatan'], $event['created_at']]);
            usort($previous, fn ($a, $b) => [$b['tanggal_kegiatan'], $b['created_at'] ?? '', $b['id'] ?? 0]
                <=> [$a['tanggal_kegiatan'], $a['created_at'] ?? '', $a['id'] ?? 0]);
            // Never infer a historical origin from today's master location.
            $event['asal_gudang_id'] = $previous[0]['gudang_id'] ?? null;
            $event['tipe_kontainer'] = $masters->firstWhere('nomor_seri_gabungan', $number)?->tipe_kontainer
                ?: $stocks->firstWhere('nomor_seri_gabungan', $number)?->tipe_kontainer ?: $event['tipe_kontainer'];
            unset($event['_standard_description']);
            $historyPlans[] = $event;
            $timeline[$number][] = $event;
        }

        echo 'Tanda terima akan diperbarui: '.count($receiptPlans).PHP_EOL;
        echo 'History baru: '.count($historyPlans).PHP_EOL;
        echo 'History sudah ada: '.(count($events) - count($historyPlans)).PHP_EOL;
        foreach ($skipped as $message) {
            echo 'Lewati history: '.$message.PHP_EOL;
        }
        foreach (array_slice($historyPlans, 0, 10) as $event) {
            echo "  {$event['tanggal_kegiatan']} | {$event['nomor_kontainer']} | {$event['keterangan']}\n";
        }
        if (! $execute || ($receiptPlans === [] && $historyPlans === [])) {
            echo $execute ? "Data sudah sesuai; tidak ada perubahan.\n" : "PREVIEW: database tidak diubah. Tambahkan --execute untuk menyimpan.\n";

            return;
        }

        $directory = storage_path('app/private/data-repairs');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori backup.');
        }
        $path = $directory.'/tt-gudang-customer-jkt-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
        $backup = [
            'format_version' => 2,
            'operation' => 'tt-gudang-customer-jkt',
            'state' => 'preparing',
            'database_identity' => jktRepairDatabaseIdentity(),
            'from' => $from, 'to' => $to, 'database' => DB::connection()->getDatabaseName(),
            'tanda_terimas' => $receipts->map(fn ($r) => $r->getAttributes())->all(),
            'kontainers' => $masters->map(fn ($r) => $r->getAttributes())->all(),
            'stock_kontainers' => $stocks->map(fn ($r) => $r->getAttributes())->all(),
            'existing_history_ids' => $histories->pluck('id')->all(),
            'planned_histories' => $historyPlans,
        ];
        // Snapshot full scopes to reject rollback if any later edit/movement occurs.
        // Only changed columns and newly inserted history IDs are restored/deleted.
        $scopes = [
            ['table' => (new TandaTerima)->getTable(), 'key' => 'id', 'values' => $receipts->pluck('id')->all()],
            ['table' => (new HistoryKontainer)->getTable(), 'key' => 'nomor_kontainer', 'values' => $numbers],
            ['table' => (new Kontainer)->getTable(), 'key' => 'nomor_seri_gabungan', 'values' => $numbers],
            ['table' => (new StockKontainer)->getTable(), 'key' => 'nomor_seri_gabungan', 'values' => $numbers],
        ];
        foreach ($scopes as &$scope) {
            $scope['before'] = jktRepairScopeRows($scope);
        }
        unset($scope);
        $backup['scopes'] = $scopes;
        jktRepairWriteBackup($path, $backup);
        foreach ($receiptPlans as $plan) {
            $id = $plan['id'];
            unset($plan['id']);
            DB::table((new TandaTerima)->getTable())->where('id', $id)->update($plan);
        }
        // Insert backdated history without the model hook that orders same-day events by ID.
        // Synchronize using date/created_at/id, matching the history page's chronology.
        foreach ($historyPlans as $event) {
            DB::table((new HistoryKontainer)->getTable())->insert($event);
        }
        foreach (array_unique(array_column($historyPlans, 'nomor_kontainer')) as $number) {
            $latest = HistoryKontainer::where('nomor_kontainer', $number)
                ->orderByDesc('tanggal_kegiatan')->orderByDesc('created_at')->orderByDesc('id')->firstOrFail();
            foreach ([$masters, $stocks] as $collection) {
                foreach ($collection->where('nomor_seri_gabungan', $number) as $master) {
                    DB::table($master->getTable())->where('id', $master->id)->update(['gudangs_id' => $latest->gudang_id]);
                }
            }
        }
        foreach ($backup['scopes'] as &$scope) {
            $scope['after'] = jktRepairScopeRows($scope);
        }
        unset($scope);
        // Persist exact inserted IDs and post-change images BEFORE committing.
        // If this write fails, DB::transaction rolls back all mutations.
        $backup['state'] = 'ready_to_commit';
        jktRepairWriteBackup($path, $backup);
        echo "Backup: $path\n";
        echo 'Preview rollback: php '.basename(__FILE__).' --rollback="'.$path.'"'.PHP_EOL;
    });
    echo "Selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Dibatalkan; perubahan database di-rollback: '.$e->getMessage().PHP_EOL);
    exit(1);
}
