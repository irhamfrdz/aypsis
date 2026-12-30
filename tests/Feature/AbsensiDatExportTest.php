<?php

namespace Tests\Feature;

use App\Http\Controllers\AbsensiController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AbsensiDatExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['karyawans', 'karyawan_tidak_tetaps'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('nik');
                $table->string('nama_lengkap');
                $table->string('nama_panggilan')->nullable();
            });
        }
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik')->nullable();
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
            $table->string('tipe');
            $table->unsignedBigInteger('mesin_id')->nullable();
        });
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '00123', 'nama_lengkap' => 'Budi']);
        DB::table('karyawan_tidak_tetaps')->insert(['nik' => '00456', 'nama_lengkap' => 'Andi']);
        foreach (['00123', '00456', '00789'] as $nik) {
            foreach (['08:00:00' => 'Masuk', '17:00:00' => 'Pulang'] as $time => $tipe) {
                DB::table('absensis')->insert(['nik' => $nik, 'waktu' => '2026-12-18 '.$time, 'tipe' => $tipe]);
            }
        }
    }

    private function download(array $filters = [])
    {
        return (new AbsensiController)->exportDat(Request::create('/absensi/export-dat', 'GET', $filters + [
            'start_date' => '2026-12-18', 'end_date' => '2026-12-18',
        ]));
    }

    public function test_download_by_employee_name_includes_machine_logs_without_employee_id(): void
    {
        $response = $this->download(['search' => 'Budi']);
        $this->assertSame('attachment; filename="1_attlog.dat"', $response->headers->get('Content-Disposition'));
        $this->assertSame("      123\t2026-12-18 08:00:00\t1\t0\t15\t0\r\n      123\t2026-12-18 17:00:00\t1\t1\t15\t0\r\n", $response->getContent());
    }

    public function test_download_supports_non_employee_name_nik_and_all_employees(): void
    {
        $this->assertSame(2, substr_count($this->download(['search' => 'Andi'])->getContent(), "\r\n"));
        $this->assertSame(2, substr_count($this->download(['search' => '00789'])->getContent(), "\r\n"));
        $this->assertSame(6, substr_count($this->download()->getContent(), "\r\n"));
    }
    public function test_prefixed_nik_exports_numeric_pin_and_finds_legacy_logs(): void
    {
        DB::table('karyawans')->where('id', 1)->update(['nik' => 'A0123']);
        DB::table('absensis')->where('nik', '00123')->update(['nik' => '0123']);
        DB::table('absensis')->insert([
            'nik' => 'A0123', 'waktu' => '2026-12-18 12:00:00', 'tipe' => 'Masuk',
        ]);

        foreach (['A0123', '0123', 'Budi'] as $search) {
            $content = $this->download(['search' => $search])->getContent();
            $this->assertSame(3, substr_count($content, "\r\n"));
            $this->assertStringNotContainsString('A0123', $content);
            foreach (explode("\r\n", trim($content)) as $line) {
                $this->assertSame('123', trim(explode("\t", $line)[0]));
            }
        }
    }

    public function test_download_excludes_all_letters_from_the_exported_nik(): void
    {
        foreach (['A1593', 'AB01593', '15B93c'] as $nik) {
            DB::table('absensis')->delete();
            DB::table('absensis')->insert([
                'nik' => $nik, 'waktu' => '2026-12-18 08:00:00', 'tipe' => 'Masuk',
            ]);
            $content = $this->download()->getContent();
            $this->assertSame("     1593\t2026-12-18 08:00:00\t1\t0\t15\t0\r\n", $content);
            $this->assertSame($nik, DB::table('absensis')->value('nik'));
        }
    }

    public function test_exported_checkins_and_checkouts_keep_their_types_when_imported(): void
    {
        DB::table('karyawans')->where('id', 1)->update(['nik' => '0123']);
        DB::table('absensis')->where('nik', '00123')->update(['nik' => '0123']);
        $content = $this->download(['search' => 'Budi'])->getContent();
        DB::table('absensis')->delete();
        $this->importDatContent($content);

        $this->assertDatabaseHas('absensis', ['nik' => '0123', 'waktu' => '2026-12-18 08:00:00', 'tipe' => 'Masuk', 'verify_mode' => 'Face']);
        $this->assertDatabaseHas('absensis', ['nik' => '0123', 'waktu' => '2026-12-18 17:00:00', 'tipe' => 'Pulang', 'verify_mode' => 'Face']);
        $this->assertDatabaseCount('absensis', 2);
    }

    public function test_legacy_four_column_import_still_reads_state_and_verification(): void
    {
        DB::table('absensis')->delete();
        $this->importDatContent("123\t2026-12-18 08:00:00\t0\t1\n123\t2026-12-18 17:00:00\t1\t1\n");

        $this->assertDatabaseHas('absensis', ['waktu' => '2026-12-18 08:00:00', 'tipe' => 'Masuk', 'verify_mode' => 'Fingerprint']);
        $this->assertDatabaseHas('absensis', ['waktu' => '2026-12-18 17:00:00', 'tipe' => 'Pulang', 'verify_mode' => 'Fingerprint']);
    }

    private function importDatContent(string $content): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->text('keterangan')->nullable();
            $table->string('verify_mode')->nullable();
            $table->timestamps();
        });
        Schema::create('absensi_deletion_marks', function (Blueprint $table) {
            $table->string('nik');
            $table->dateTime('waktu');
        });
        $path = tempnam(sys_get_temp_dir(), 'aypsis-dat-roundtrip-');
        try {
            file_put_contents($path, $content);
            $controller = app(\App\Http\Controllers\AbsensiImportController::class);
            $method = new \ReflectionMethod($controller, 'parseDatFile');
            // Exercise the file parser independently of notifications and session scheduling.
            $count = \App\Models\Absensi::withoutEvents(fn () => $method->invoke($controller, $path));
            $this->assertSame(2, $count);
        } finally {
            unlink($path);
        }
    }

}
