<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaUangMakanController;
use App\Models\KaryawanTidakTetap;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PranotaUangMakanAttendanceTest extends TestCase
{
    public function test_added_non_permanent_employee_uses_selected_period_and_meal_rate(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('pranota_uang_makans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pranota');
        });
        Schema::create('pranota_uang_makan_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_uang_makan_id');
        });
        Schema::create('karyawan_tidak_tetaps', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('nama_lengkap');
        });
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->dateTime('waktu');
            $table->string('tipe');
        });
        Schema::create('uang_makans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
            $table->date('tanggal');
            $table->integer('nominal');
        });

        DB::table('pranota_uang_makans')->insert(['id' => 1, 'tanggal_pranota' => '2026-12-04']);
        DB::table('karyawan_tidak_tetaps')->insert(['id' => 3, 'nik' => 'P0023', 'nama_lengkap' => 'MUHAMMAD SUHARMIN']);
        DB::table('uang_makans')->insert([
            'karyawan_id' => 3, 'tipe_karyawan' => KaryawanTidakTetap::class,
            'tanggal' => '2026-11-01', 'nominal' => 25000,
        ]);
        foreach (['2026-11-28', '2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'] as $date) {
            DB::table('absensis')->insert(['nik' => 'P0023', 'waktu' => $date.' 08:00:00', 'tipe' => 'Masuk']);
        }
        $request = Request::create('/', 'POST', [
            'start_date' => '2026-11-28', 'end_date' => '2026-12-04',
            'row_items' => [['key' => 'KaryawanTidakTetap_3', 'kehadiran' => '', 'nominal_awal' => 0]],
        ]);
        $result = (new PranotaUangMakanController)->refreshAbsensi($request, 1)->getData(true);

        $this->assertSame('6 Hari', $result['data']['KaryawanTidakTetap_3']['kehadiran']);
        $this->assertEquals(150000, $result['data']['KaryawanTidakTetap_3']['nominal_awal']);
        $this->assertSame('2026-11-28', $result['periode']['start']);
        $this->assertSame('2026-12-04', $result['periode']['end']);
    }
}
