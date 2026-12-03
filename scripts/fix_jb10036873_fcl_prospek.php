<?php

// Preview: php scripts/fix_jb10036873_fcl_prospek.php
// Apply:   php scripts/fix_jb10036873_fcl_prospek.php --apply

use App\Models\Prospek;
use App\Models\SuratJalan;
use App\Models\TandaTerima;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

$apply = in_array('--apply', $argv, true);

try {
    $result = DB::transaction(function () use ($apply) {
        $sj = SuratJalan::where('no_surat_jalan', 'JB10036873')->lockForUpdate()->sole();
        $tt = TandaTerima::where('surat_jalan_id', $sj->id)->lockForUpdate()->sole();
        $uangJalan = DB::table('uang_jalans')->where('surat_jalan_id', $sj->id)
            ->whereNull('deleted_at')->where('status', 'lunas')->first();

        if (! $uangJalan || (int) $sj->jumlah_kontainer !== 1) {
            throw new RuntimeException('Expected one container and a paid uang jalan. No changes made.');
        }

        $matches = Prospek::where(function ($query) use ($sj) {
            $query->where('surat_jalan_id', $sj->id)
                ->orWhere('no_surat_jalan', $sj->no_surat_jalan)
                ->orWhere('no_surat_jalan', 'like', $sj->no_surat_jalan.'-%');
        })->lockForUpdate()->get();

        if ($matches->count() > 1) {
            throw new RuntimeException('Multiple matching prospeks found; review manually.');
        }

        $prospek = $matches->first();
        if ($prospek && $prospek->surat_jalan_id && (int) $prospek->surat_jalan_id !== (int) $sj->id) {
            throw new RuntimeException('Matching prospek belongs to another surat jalan.');
        }

        $before = [
            'surat_jalan_tipe' => $sj->tipe_kontainer,
            'tanda_terima_tipe' => $tt->tipe_kontainer,
            'prospek_id' => $prospek?->id,
        ];

        if ($apply) {
            // Eloquent keeps the existing audit trail for these changes.
            $sj->update(['tipe_kontainer' => 'FCL']);
            $tt->update(['tipe_kontainer' => 'FCL']);

            if ($prospek) {
                // Keep shipment status and other existing operational data intact on reruns.
                $prospek->update([
                    'tipe' => 'FCL',
                    'surat_jalan_id' => $sj->id,
                    'tanda_terima_id' => $tt->id,
                ]);
            } else {
                $prospek = Prospek::create([
                    'tanggal' => now()->toDateString(),
                    'nama_supir' => $tt->supir ?: $sj->supir,
                    'barang' => $tt->jenis_barang ?: $sj->jenis_barang,
                    'pt_pengirim' => $tt->pengirim ?: $sj->pengirim,
                    'ukuran' => $tt->size ?: $sj->size,
                    'tipe' => 'FCL',
                    'no_surat_jalan' => $sj->no_surat_jalan,
                    'surat_jalan_id' => $sj->id,
                    'tanda_terima_id' => $tt->id,
                    'nomor_kontainer' => $tt->no_kontainer ?: $sj->no_kontainer,
                    'no_seal' => $tt->no_seal ?: $sj->no_seal,
                    'tujuan_pengiriman' => $tt->tujuan_pengiriman ?: $sj->tujuan_pengiriman,
                    'total_ton' => $tt->tonase,
                    'total_volume' => $tt->meter_kubik,
                    'kuantitas' => $tt->jumlah,
                    'status' => Prospek::STATUS_AKTIF,
                    'keterangan' => 'Koreksi LCL menjadi FCL untuk JB10036873; uang jalan '.$uangJalan->nomor_uang_jalan.' sudah lunas; tanda terima ID '.$tt->id.'.',
                    'created_by' => $tt->created_by,
                    'updated_by' => $tt->created_by,
                ]);
            }
        }

        return [
            'mode' => $apply ? 'applied' : 'preview',
            'no_surat_jalan' => $sj->no_surat_jalan,
            'surat_jalan_id' => $sj->id,
            'tanda_terima_id' => $tt->id,
            'before' => $before,
            'target_tipe' => 'FCL',
            'prospek_action' => $matches->isEmpty() ? 'create' : 'update_existing',
            'prospek_id' => $prospek?->id,
            'prospek_status' => $prospek?->status,
        ];
    });

    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE).PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed (transaction rolled back): '.$e->getMessage().PHP_EOL);
    exit(1);
}
