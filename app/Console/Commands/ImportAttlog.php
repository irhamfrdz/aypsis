<?php

namespace App\Console\Commands;

use App\Helpers\AttendanceEventType;
use App\Helpers\AttendanceNik;
use App\Models\Absensi;
use App\Models\Karyawan;
use App\Services\AbsensiDeletionGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportAttlog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:attlog {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import data absensi dari file attlog.dat (USB ZKTeco)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $file = $this->argument('file');

        if (! file_exists($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return;
        }

        $this->info("Membaca file {$file}...");

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        usort($lines, function ($a, $b) {
            $a = preg_split('/\s+/', trim($a));
            $b = preg_split('/\s+/', trim($b));

            return strcmp(($a[1] ?? '').' '.($a[2] ?? ''), ($b[1] ?? '').' '.($b[2] ?? ''));
        });
        $total = count($lines);
        $this->info("Total data ditemukan: {$total} baris.");

        // Load semua karyawan ke memory untuk mempercepat pencarian ID
        $karyawans = Karyawan::pluck('id', 'nik')->toArray();
        $deletedLogs = AbsensiDeletionGuard::deletedTimestampKeys();

        $inserted = 0;
        $skipped = 0;

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $chunk = [];
        $chunkSize = 500;

        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', trim($line));

            // Pastikan format memenuhi standar minimal: NIK, Date, Time, dll.
            if (count($parts) < 4) {
                $skipped++;
                $bar->advance();

                continue;
            }

            $nik = AttendanceNik::resolve($parts[0], $karyawans);
            $logTime = $parts[1].' '.$parts[2];

            // Validasi waktu
            if (! strtotime($logTime)) {
                $skipped++;
                $bar->advance();

                continue;
            }

            if (isset($deletedLogs[$nik.'_'.date('Y-m-d H:i:s', strtotime($logTime))])) {
                $skipped++;
                $bar->advance();

                continue;
            }

            // Di file attlog.dat USB, biasanya state ada di index ke-4
            $state = isset($parts[4]) ? (int) $parts[4] : 0;

            // Preserve the machine event; the shared session service handles its work date.
            $type = AttendanceEventType::fromMachineCode($state) ?? 'Masuk';

            $karyawan_id = $karyawans[$nik] ?? null;

            $logTime = \App\Helpers\AttendanceTime::normalize($logTime, $type)->format('Y-m-d H:i:s');

            if (isset($deletedLogs[$nik.'_'.$logTime])) {
                $skipped++;
                $bar->advance();

                continue;
            }

            $chunk[] = [
                'nik' => $nik,
                'waktu' => $logTime,
                'tipe' => $type,
                'karyawan_id' => $karyawan_id,
                'mesin_id' => null,
                'keterangan' => 'Import Manual attlog.dat',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if (count($chunk) >= $chunkSize) {
                $inserted += $this->persistChunk($chunk);
                $chunk = [];
            }

            $bar->advance();
        }

        // Insert sisa data yang kurang dari chunkSize
        if (count($chunk) > 0) {
            $inserted += $this->persistChunk($chunk);
        }

        $bar->finish();
        $this->newLine();
        $this->info("Import Selesai! Berhasil diproses: {$inserted} | Dilewati (format salah): {$skipped}");
    }

    private function persistChunk(array $rows): int
    {
        return DB::transaction(function () use ($rows) {
            $count = 0;
            foreach ($rows as $row) {
                if (Absensi::where('nik', $row['nik'])->where('waktu', $row['waktu'])->exists()) {
                    continue;
                }
                Absensi::create($row);
                $count++;
            }

            return $count;
        });
    }
}
