<?php

// Preview: php repair_pranota_ob_pob_11_26_000024.php
// Apply:   php repair_pranota_ob_pob_11_26_000024.php --execute

use App\Models\NaikKapal;
use App\Models\PranotaOb;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$execute = in_array('--execute', $argv, true);
$targets = [
    'AYPU3473243' => ['size' => '20ft', 'supir_id' => 152, 'biaya' => 40000],
    'AYPU3077834' => ['size' => '20ft', 'supir_id' => 153, 'biaya' => 40000],
    'AYPU2185691' => ['size' => '20ft', 'supir_id' => 153, 'biaya' => 40000],
    'AYPU8901040' => ['size' => '20ft', 'supir_id' => 1716, 'biaya' => 40000],
    'HJMU1939254' => ['size' => '40ft', 'supir_id' => 1716, 'biaya' => 60000],
];

try {
    DB::transaction(function () use ($execute, $targets): void {
        $p = PranotaOb::where('nomor_pranota', 'POB-11-26-000024')->lockForUpdate()->sole();
        $rows = $p->itemsPivot()->lockForUpdate()->get();
        $snapshots = $p->items;
        if ($rows->count() !== 68 || ! is_array($snapshots) || count($snapshots) !== 68) {
            throw new RuntimeException('Jumlah item berubah; periksa ulang sebelum memperbaiki.');
        }

        $plans = [];
        $backup = ['pranota' => $p->getAttributes(), 'pivot' => [], 'naik_kapal' => []];
        foreach ($targets as $number => $expected) {
            $r = $rows->where('nomor_kontainer', $number)->sole();
            $nk = NaikKapal::whereKey($r->item_id)->lockForUpdate()->sole();
            if ($r->item_type !== NaikKapal::class || $r->size !== $expected['size']
                || $nk->nomor_kontainer !== $number || (int) $nk->supir_id !== $expected['supir_id']
                || empty(trim($r->supir ?? '')) || $r->status !== 'full'
                || ($r->biaya !== null && (float) $r->biaya !== (float) $expected['biaya'])) {
                throw new RuntimeException('Data tidak sesuai hasil pemeriksaan: '.$number);
            }
            $indices = array_keys(array_filter($snapshots, fn ($s) => ($s['type'] ?? '') === 'naik_kapal'
                && (string) ($s['id'] ?? '') === (string) $r->item_id
                && ($s['nomor_kontainer'] ?? '') === $number));
            if (count($indices) !== 1) {
                throw new RuntimeException('Snapshot tidak unik: '.$number);
            }
            $index = $indices[0];
            if (($snapshots[$index]['biaya'] ?? null) !== null
                && (float) $snapshots[$index]['biaya'] !== (float) $expected['biaya']) {
                throw new RuntimeException('Biaya snapshot telah berubah: '.$number);
            }
            printf("%s | %s | %s | %s -> %d | TL -> non-TL\n", $number, $r->size, $r->supir, $r->biaya ?? 'NULL', $expected['biaya']);
            $backup['pivot'][] = $r->getAttributes();
            $backup['naik_kapal'][] = $nk->getAttributes();
            $snapshots[$index]['biaya'] = $expected['biaya'];
            $snapshots[$index]['is_tl'] = false;
            $plans[] = [$r, $nk, $expected['biaya']];
        }

        foreach (['TRLU3680188', 'AYPU1000727'] as $number) {
            $tl = $rows->where('nomor_kontainer', $number)->sole();
            if (! empty($tl->supir) || $tl->biaya !== null) {
                throw new RuntimeException('Data TL tanpa supir berubah: '.$number);
            }
        }

        $before = $rows->sum(fn ($r) => (float) $r->biaya);
        $after = $before;
        foreach ($plans as [$r, $nk, $amount]) {
            $after += $amount - (float) $r->biaya;
        }
        printf("Total pranota: Rp%s -> Rp%s\n", number_format($before, 0, ',', '.'), number_format($after, 0, ',', '.'));

        $payments = DB::table('pembayaran_pranota_obs')->get(['id', 'nomor_pembayaran', 'pranota_ob_ids'])
            ->filter(fn ($pay) => in_array((string) $p->id, array_map('strval', json_decode($pay->pranota_ob_ids ?? '[]', true) ?: []), true));
        foreach ($payments as $pay) {
            echo 'Pembayaran terkait perlu rekonsiliasi terpisah: '.$pay->nomor_pembayaran.PHP_EOL;
        }

        if (! $execute) {
            echo "PREVIEW: tidak ada data yang diubah. Gunakan --execute untuk menyimpan.\n";

            return;
        }

        $directory = storage_path('app/repair-backups');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Gagal membuat direktori backup.');
        }
        $path = $directory.'/pob-11-26-000024-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.json';
        if (file_put_contents($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('Gagal menyimpan backup; perbaikan dibatalkan.');
        }
        foreach ($plans as [$r, $nk, $amount]) {
            DB::table($r->getTable())->where('id', $r->id)->update(['biaya' => $amount]);
            DB::table($nk->getTable())->where('id', $nk->id)->update(['is_tl' => false]);
        }
        DB::table($p->getTable())->where('id', $p->id)->update(['items' => json_encode($snapshots, JSON_THROW_ON_ERROR)]);
        echo 'Backup: '.$path.PHP_EOL;
    });
    echo $execute ? "Perbaikan berhasil disimpan.\n" : "Preview selesai.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Perbaikan dibatalkan: '.$e->getMessage().PHP_EOL);
    exit(1);
}
