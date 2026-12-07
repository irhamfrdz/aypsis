<?php

// Preview: php scripts/fill_operator_lolo_habima.php --year=2026
// Apply:   php scripts/fill_operator_lolo_habima.php --year=2026 --apply

use App\Models\Karyawan;
use App\Models\LangsirBatam;
use App\Models\SuratJalanBongkaranBatam;
use App\Models\TagihanLoloBatamItem;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$options = getopt('', ['year:', 'apply']);
$year = $options['year'] ?? '';
if (! is_string($year) || ! preg_match('/^20\d{2}$/', $year)) {
    fwrite(STDERR, "Tentukan tahun: --year=2026 (opsional --apply).\n");
    exit(1);
}
$apply = array_key_exists('apply', $options);
$start = "$year-10-25";
$end = "$year-11-26";
$blank = static fn ($value) => trim((string) $value) === '';

try {
    DB::transaction(function () use ($apply, $start, $end, $blank) {
        // Fail on missing/ambiguous names instead of guessing an employee ID.
        $matches = Karyawan::whereRaw('LOWER(nama_lengkap) LIKE ?', ['%habima%'])
            ->get(['id', 'nama_lengkap']);
        foreach ($matches as $match) {
            echo "Karyawan: {$match->id} | {$match->nama_lengkap}\n";
        }
        $exact = $matches->filter(fn ($row) => strtolower(preg_replace('/\s+/', ' ', trim($row->nama_lengkap))) === 'muhammad habima');
        if ($exact->count() !== 1) {
            throw new RuntimeException('Harus ada tepat satu karyawan bernama Muhammad Habima. Periksa hasil pencarian di atas.');
        }
        $employee = $exact->first();
        echo ($apply ? 'APPLY' : 'PREVIEW')." | $start s/d $end (inklusif)\n";

        foreach ([
            [SuratJalanBongkaranBatam::class, 'tanggal_surat_jalan', 'operator_lolo_karyawan_id', 'surat_jalan_bongkaran_id'],
            [LangsirBatam::class, 'tanggal', 'operator_lolo_1_id', 'langsir_batam_id'],
        ] as [$model, $dateColumn, $operatorColumn, $sourceColumn]) {
            $query = $model::where('menggunakan_lolo', 1)
                ->whereDate($dateColumn, '>=', $start)->whereDate($dateColumn, '<=', $end);
            if ($apply) {
                $query->lockForUpdate();
            }
            $sourceCount = $itemCount = 0;
            foreach ($query->get() as $source) {
                if ($blank($source->$operatorColumn)
                    && $blank($source->operator_lolo_vendor)
                    && $blank($source->operator_lolo_2_id)) {
                    echo "Sumber {$source->getTable()} #{$source->id}: isi operator\n";
                    if ($apply) {
                        $source->update(['tipe_operator_lolo' => 'AYP', $operatorColumn => $employee->id]);
                    }
                    $sourceCount++;
                }

                // Existing pranota can override the source operator in the LOLO list.
                $itemsQuery = TagihanLoloBatamItem::where($sourceColumn, $source->id);
                if ($apply) {
                    $itemsQuery->lockForUpdate();
                }
                foreach ($itemsQuery->get() as $item) {
                    $parent = $item->tagihanLoloBatam;
                    if (! $parent || ! $blank($item->operator_karyawan_id) || ! $blank($item->operator)
                        || ! $blank($parent->operator_karyawan_id) || ! $blank($parent->operator)
                        || (($item->tipe_operator ?: $parent->tipe_operator) === 'VENDOR' && ! $blank($parent->vendor))) {
                        continue;
                    }
                    echo "Item pranota #{$item->id}: isi operator\n";
                    if ($apply) {
                        $item->update([
                            'tipe_operator' => 'AYP',
                            'operator_karyawan_id' => $employee->id,
                            'operator' => $employee->nama_lengkap,
                        ]);
                    }
                    $itemCount++;
                }
            }
            echo "$sourceColumn: $sourceCount sumber, $itemCount item pranota.\n";
        }
        echo $apply ? "Selesai.\n" : "Pratinjau selesai; belum ada data diubah. Gunakan --apply untuk menyimpan.\n";
    });
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal (perubahan dibatalkan): '.$e->getMessage()."\n");
    exit(1);
}
