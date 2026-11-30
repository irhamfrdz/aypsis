<?php

// Run: php tests/manual/test_backfill_tanda_terima_gudang_customer_jkt.php
// Runs the real CLI against an isolated, temporary SQLite database.

$root = dirname(__DIR__, 2);
$path = $root.'/storage/app/tt-jkt-test-'.bin2hex(random_bytes(8)).'.sqlite';
$script = $root.'/backfill_tanda_terima_gudang_customer_jkt.php';
$backupDirectory = $root.'/storage/app/private/data-repairs';
$backupsBefore = glob($backupDirectory.'/tt-gudang-customer-jkt-*.json') ?: [];
$cleanup = [];
$env = getenv();
foreach (array_keys($env) as $key) {
    if (in_array(strtoupper($key), ['DB_CONNECTION', 'DB_DATABASE', 'DB_URL', 'DATABASE_URL', 'APP_ENV', 'APP_CONFIG_CACHE'], true)) {
        unset($env[$key]);
    }
}
$env['DB_CONNECTION'] = 'sqlite';
$env['DB_DATABASE'] = $path;
$env['APP_ENV'] = 'testing';
$env['APP_CONFIG_CACHE'] = $root.'/storage/app/nonexistent-config-'.bin2hex(random_bytes(8)).'.php';
$run = static function (array $arguments) use ($root, $script, $env): array {
    $process = proc_open(array_merge([PHP_BINARY, $script], $arguments), [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes, $root, $env);
    if (! is_resource($process)) {
        throw new RuntimeException('Failed to launch CLI.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    return [proc_close($process), $output, $error];
};
$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS '.$message.PHP_EOL;
};

$db = null;
try {
    file_put_contents($path, '');
    $db = new PDO('sqlite:'.$path);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec(<<<'SQL'
CREATE TABLE gudangs (id INTEGER PRIMARY KEY, nama_gudang TEXT);
CREATE TABLE tanda_terimas (id INTEGER PRIMARY KEY, tanggal TEXT, tanggal_gudang_tujuan TEXT, gudang_tujuan_id INTEGER, no_kontainer TEXT, kontainer_details TEXT, tipe_kontainer TEXT, no_surat_jalan TEXT, created_by INTEGER, created_at TEXT, deleted_at TEXT);
CREATE TABLE kontainers (id INTEGER PRIMARY KEY, nomor_seri_gabungan TEXT, gudangs_id INTEGER, tipe_kontainer TEXT);
CREATE TABLE stock_kontainers (id INTEGER PRIMARY KEY, nomor_seri_gabungan TEXT, gudangs_id INTEGER, tipe_kontainer TEXT);
CREATE TABLE history_kontainers (id INTEGER PRIMARY KEY AUTOINCREMENT, nomor_kontainer TEXT, tipe_kontainer TEXT, jenis_kegiatan TEXT, tanggal_kegiatan TEXT, asal_gudang_id INTEGER, gudang_id INTEGER, keterangan TEXT, created_by INTEGER, created_at TEXT, updated_at TEXT);
INSERT INTO gudangs VALUES (1,'GUDANG CUSTOMER JKT');
INSERT INTO tanda_terimas VALUES (1,'2026-11-02',NULL,4,'AYPU1234567',NULL,'fcl','TEST',NULL,'2026-11-02 08:00:00',NULL);
INSERT INTO tanda_terimas VALUES (2,'2026-11-01',NULL,NULL,'AYPU9999999',NULL,'fcl','OUTSIDE',NULL,'2026-11-01 08:00:00',NULL);
INSERT INTO tanda_terimas VALUES (3,'2026-11-02',NULL,NULL,'AYPU8888888',NULL,'fcl','DELETED',NULL,'2026-11-02 08:00:00','2026-11-03 08:00:00');
INSERT INTO tanda_terimas VALUES (4,'2026-11-03','2026-11-04',1,'AYPU7654321',NULL,'fcl','ALREADY',NULL,'2026-11-03 08:00:00',NULL);
INSERT INTO kontainers VALUES (1,'AYPU1234567',10,'Dry Container');
INSERT INTO stock_kontainers VALUES (1,'AYPU1234567',10,'Dry Container');
INSERT INTO history_kontainers (nomor_kontainer,jenis_kegiatan,tanggal_kegiatan,gudang_id,keterangan,created_at) VALUES ('AYPU1234567','Masuk','2026-11-01',10,'Previous','2026-11-01 08:00:00');
INSERT INTO history_kontainers (nomor_kontainer,jenis_kegiatan,tanggal_kegiatan,gudang_id,keterangan,created_at) VALUES ('AYPU1234567','Masuk','2026-11-02',4,'Later port arrival','2026-11-02 16:00:00');
INSERT INTO history_kontainers (nomor_kontainer,jenis_kegiatan,tanggal_kegiatan,gudang_id,keterangan,created_at) VALUES ('AYPU7654321','Masuk','2026-11-04',1,'Masuk via Tanda Terima: ALREADY','2026-11-04 08:00:00');
SQL);
    $dump = static function () use ($db): array {
        $result = [];
        foreach (['tanda_terimas', 'kontainers', 'stock_kontainers', 'history_kontainers'] as $table) {
            $result[$table] = $db->query('SELECT * FROM '.$table.' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        }

        return $result;
    };
    $original = $dump();
    [$code, $out, $err] = $run(['--to=2026-11-30']);
    $assert($code === 0 && $dump() === $original, 'Backfill preview makes no changes: '.$err);
    [$code, $out, $err] = $run(['--to=2026-11-30', '--execute']);
    $assert($code === 0, 'Backfill executes: '.$err);
    if (! preg_match('/^Backup: (.+)$/m', $out, $match)) {
        throw new RuntimeException('No backup path returned.');
    }
    $backup = trim($match[1]);
    $cleanup[] = $backup;
    $journal = json_decode(file_get_contents($backup), true, 512, JSON_THROW_ON_ERROR);
    $assert($journal['state'] === 'ready_to_commit' && count($journal['scopes']) === 4, 'Complete rollback journal saved');
    $applied = $dump();
    $assert((int) $applied['tanda_terimas'][0]['gudang_tujuan_id'] === 1
        && $applied['tanda_terimas'][0]['tanggal_gudang_tujuan'] === '2026-11-02', 'Receipt destination and missing date filled');
    $assert($applied['tanda_terimas'][3]['tanggal_gudang_tujuan'] === '2026-11-04', 'Existing arrival date preserved');
    $assert(count($applied['history_kontainers']) === 4, 'Only missing movement inserted');
    $assert((int) $applied['history_kontainers'][3]['asal_gudang_id'] === 10, 'Origin uses historical movement');
    $assert((int) $applied['kontainers'][0]['gudangs_id'] === 4
        && (int) $applied['stock_kontainers'][0]['gudangs_id'] === 4, 'Later same-day history determines current location');
    $assert($applied['tanda_terimas'][1] === $original['tanda_terimas'][1]
        && $applied['tanda_terimas'][2] === $original['tanda_terimas'][2], 'Earlier and deleted receipts excluded');
    [$code] = $run(['--to=2026-11-30', '--execute']);
    $assert($code === 0 && $dump() === $applied, 'Repeat backfill is idempotent');
    [$code, $out, $err] = $run(['--rollback='.$backup]);
    $assert($code === 0 && $dump() === $applied, 'Rollback preview makes no changes: '.$err);

    foreach ([
        ["UPDATE tanda_terimas SET no_surat_jalan='EDITED' WHERE id=1", "UPDATE tanda_terimas SET no_surat_jalan='TEST' WHERE id=1", 'receipt edit'],
        ["UPDATE kontainers SET gudangs_id=99 WHERE id=1", "UPDATE kontainers SET gudangs_id=4 WHERE id=1", 'master location edit'],
        ["UPDATE history_kontainers SET keterangan='EDITED' WHERE id=4", "UPDATE history_kontainers SET keterangan='Masuk Gudang Tujuan via Tanda Terima: TEST [TT:1]' WHERE id=4", 'inserted history edit'],
        ["INSERT INTO history_kontainers(id,nomor_kontainer,jenis_kegiatan,tanggal_kegiatan,gudang_id) VALUES(99,'AYPU1234567','Masuk','2026-11-30',20)", 'DELETE FROM history_kontainers WHERE id=99', 'new movement'],
    ] as [$change, $restore, $label]) {
        $db->exec($change);
        $changed = $dump();
        [$code] = $run(['--rollback='.$backup, '--execute']);
        $assert($code !== 0 && $dump() === $changed, 'Rollback rejects '.$label.' without partial changes');
        $db->exec($restore);
    }
    $invalid = $backup.'.wrong-database.json';
    $cleanup[] = $invalid;
    $wrong = $journal;
    $wrong['database_identity']['database'] = 'wrong-database';
    file_put_contents($invalid, json_encode($wrong, JSON_THROW_ON_ERROR));
    [$code] = $run(['--rollback='.$invalid, '--execute']);
    $assert($code !== 0 && $dump() === $applied, 'Rollback rejects wrong database');
    [$code] = $run(['--rollback='.$backup, '--from=2026-11-02', '--execute']);
    $assert($code !== 0 && $dump() === $applied, 'Rollback rejects ambiguous date arguments');

    $db->exec("CREATE TRIGGER reject_rollback_update BEFORE UPDATE ON stock_kontainers BEGIN SELECT RAISE(ABORT, 'test rollback failure'); END");
    [$code] = $run(['--rollback='.$backup, '--execute']);
    $assert($code !== 0 && $dump() === $applied, 'Failed rollback restores deleted histories and earlier updates atomically');
    $db->exec('DROP TRIGGER reject_rollback_update');

    // Changes outside the run's scope must survive rollback.
    $db->exec('UPDATE tanda_terimas SET gudang_tujuan_id=7 WHERE id=2');
    $original['tanda_terimas'][1]['gudang_tujuan_id'] = 7;
    [$code, $out, $err] = $run(['--rollback='.$backup, '--execute']);
    $assert($code === 0 && $dump() === $original, 'Rollback restores original values and preserves unrelated edits: '.$err);
    [$code] = $run(['--rollback='.$backup, '--execute']);
    $assert($code === 0 && $dump() === $original, 'Repeat rollback is idempotent');

    // Force a late mutation failure after the receipt/history writes.
    $db->exec("CREATE TRIGGER reject_master_update BEFORE UPDATE ON stock_kontainers BEGIN SELECT RAISE(ABORT, 'test failure'); END");
    [$code] = $run(['--to=2026-11-30', '--execute']);
    $assert($code !== 0 && $dump() === $original, 'Failed backfill rolls back all earlier writes');
    $newBackups = array_diff(glob($backupDirectory.'/tt-gudang-customer-jkt-*.json') ?: [], $backupsBefore);
    foreach ($newBackups as $candidate) {
        $candidateData = json_decode(file_get_contents($candidate), true);
        if (($candidateData['database_identity']['database'] ?? '') === $path) {
            $cleanup[] = $candidate;
            if (($candidateData['state'] ?? '') === 'preparing') {
                [$code] = $run(['--rollback='.$candidate, '--execute']);
                $assert($code !== 0 && $dump() === $original, 'Incomplete journal cannot be rolled back');
            }
        }
    }
    echo "All isolated database checks passed.\n";
} finally {
    unset($dump);
    $db = null;
    if (is_file($path)) {
        unlink($path);
    }
    $directory = realpath($backupDirectory);
    foreach (array_unique($cleanup) as $file) {
        $resolved = realpath($file);
        if ($resolved && $directory && str_starts_with($resolved, $directory.DIRECTORY_SEPARATOR)) {
            unlink($resolved);
        }
    }
}
