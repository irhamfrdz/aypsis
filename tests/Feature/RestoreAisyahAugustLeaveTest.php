<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RestoreAisyahAugustLeaveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('nama_lengkap');
        });
        Schema::create('cutis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('jenis_cuti');
            $table->text('keterangan')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('permohonan_izins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->string('jenis_izin');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });
        DB::table('karyawans')->insert(['id' => 99, 'nik' => 'A1410', 'nama_lengkap' => 'AISYAH']);
    }

    public function test_preview_then_apply_restores_the_original_data_once_using_server_employee_id(): void
    {
        $this->artisan('cuti:restore-aisyah-agustus-2026')->assertSuccessful();
        $this->assertDatabaseCount('cutis', 0);
        $this->artisan('cuti:restore-aisyah-agustus-2026 --apply')->assertSuccessful();
        $this->assertDatabaseHas('cutis', [
            'karyawan_id' => 99, 'tanggal_mulai' => '2026-08-21', 'tanggal_selesai' => '2026-08-27',
            'jenis_cuti' => 'Tahunan', 'keterangan' => 'Pulang kampung Kakak Menikah',
            'status' => 'APPROVED', 'created_at' => '2026-08-20 09:08:00',
        ]);
        $this->artisan('cuti:restore-aisyah-agustus-2026 --apply')->assertSuccessful();
        $this->assertDatabaseCount('cutis', 1);
    }

    public function test_conflicting_identity_or_existing_leave_prevents_restore(): void
    {
        DB::table('karyawans')->where('id', 99)->update(['nama_lengkap' => 'Orang lain']);
        $this->artisan('cuti:restore-aisyah-agustus-2026 --apply')->assertFailed();
        $this->assertDatabaseCount('cutis', 0);
        DB::table('karyawans')->where('id', 99)->update(['nama_lengkap' => 'AISYAH']);
        DB::table('permohonan_izins')->insert(['karyawan_id' => 99, 'jenis_izin' => 'Cuti', 'tanggal_mulai' => '2026-08-21', 'tanggal_selesai' => '2026-08-21']);
        $this->artisan('cuti:restore-aisyah-agustus-2026 --apply')->assertFailed();
        $this->assertDatabaseCount('cutis', 0);
        $this->assertDatabaseCount('permohonan_izins', 1);
    }
}
