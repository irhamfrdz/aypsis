<?php

use App\Models\Karyawan;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit('CLI only.');
}

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Jalankan tanpa opsi untuk preview, atau tambahkan --apply untuk menyimpan.\n");
    exit(1);
}
$apply = $argc === 2;

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $result = DB::transaction(function () use ($apply) {
        $employees = DB::table('karyawans')->orderBy('id');
        $rows = ($apply ? $employees->lockForUpdate() : $employees)->get(['id', 'nik']);
        $used = $rows->keyBy(fn ($row) => strtoupper((string) $row->nik));
        $changes = [];
        $skipped = [];
        foreach ($rows as $row) {
            $nik = (string) $row->nik;
            if (preg_match(Karyawan::NIK_PATTERN, $nik)) {
                continue;
            }
            if (! preg_match('/\A[0-9]{4}\z/', $nik)) {
                $skipped[] = "ID {$row->id}: ".($nik === '' ? '(kosong)' : $nik);
                continue;
            }
            if ($used->has('A'.$nik)) {
                throw new RuntimeException("NIK {$nik} bentrok dengan A{$nik}.");
            }
            $changes[$row->id] = $nik;
        }

        $references = [
            'karyawans' => 'nik_supervisor',
            'absensis' => 'nik',
            'absensi_deletion_marks' => 'nik',
            'permohonan_izins' => 'nik',
        ];
        $legacyNiks = array_values($changes);
        $targetNiks = array_map(fn ($nik) => 'A'.$nik, $legacyNiks);
        if (DB::table('karyawan_tidak_tetaps')->whereIn('nik', array_merge($legacyNiks, $targetNiks))->exists()) {
            throw new RuntimeException('Ada NIK yang juga digunakan oleh karyawan tidak tetap.');
        }
        foreach (['absensis', 'permohonan_izins'] as $table) {
            $conflict = DB::table($table.' as reference')
                ->join('karyawans as employee', 'employee.nik', '=', 'reference.nik')
                ->whereIn('employee.nik', $legacyNiks)
                ->whereColumn('reference.karyawan_id', '!=', 'employee.id')
                ->exists();
            if ($conflict) {
                throw new RuntimeException("NIK dan ID karyawan tidak cocok pada tabel {$table}.");
            }
        }

        $summary = [($apply ? 'NIK karyawan disinkronkan: ' : 'NIK karyawan siap dikonversi: ').count($changes)];
        $totals = array_fill_keys(array_keys($references), 0);
        if (! $apply) {
            foreach ($references as $table => $column) {
                $totals[$table] = DB::table($table)->whereIn($column, $legacyNiks)->count();
            }
        }
        foreach ($skipped as $row) {
            $summary[] = "Perlu penetapan NIK baru: {$row}";
        }

        if ($apply) {
            foreach ($changes as $id => $nik) {
                DB::table('karyawans')->where('id', $id)->update(['nik' => 'A'.$nik, 'updated_at' => now()]);
                foreach ($references as $table => $column) {
                    $totals[$table] += DB::table($table)->where($column, $nik)->update([$column => 'A'.$nik]);
                }
            }
        }

        foreach ($references as $table => $column) {
            $summary[] = $table.'.'.$column.': '.$totals[$table];
        }

        return implode(PHP_EOL, $summary);
    }, 3);

    echo $result.PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, 'Konversi dihentikan. '.$exception->getMessage().PHP_EOL);
    exit(1);
}
