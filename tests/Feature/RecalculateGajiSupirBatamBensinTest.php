<?php

namespace Tests\Feature;

use App\Models\GajiSupirBatam;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecalculateGajiSupirBatamBensinTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
        });
        Schema::create('gaji_supir_batams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            foreach (['gaji_pokok', 'uang_malam_libur', 'biaya_bensin', 'nominal_potongan_5_persen', 'total_gaji'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
            $table->boolean('is_potongan_5_persen')->default(false);
            $table->string('status_pembayaran')->default('PENDING');
            $table->timestamps();
        });
        Schema::create('pranota_gaji_supir_batam_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gaji_supir_batam_id');
        });
        Schema::create('biaya_bensin', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->date('tanggal');
            $table->decimal('liter', 12, 2);
        });
        DB::table('karyawans')->insert(['id' => 287, 'nama_lengkap' => 'HADI PRAMONO']);
        DB::table('gaji_supir_batams')->insert([
            'id' => 61, 'karyawan_id' => 287, 'tanggal_mulai' => '2026-11-11', 'tanggal_selesai' => '2026-11-25',
            'gaji_pokok' => 10276000, 'uang_malam_libur' => 50000, 'biaya_bensin' => 4331820, 'total_gaji' => 5994180,
        ]);
        foreach ([['2026-11-12', 89.69], ['2026-11-17', 67.26], ['2026-11-20', 112.11], ['2026-11-23', 44.84], ['2026-11-25', 89.69], ['2026-11-26', 100]] as [$date, $liter]) {
            DB::table('biaya_bensin')->insert(['karyawan_id' => 287, 'tanggal' => $date, 'liter' => $liter]);
        }
        DB::table('biaya_bensin')->insert(['karyawan_id' => 999, 'tanggal' => '2026-11-25', 'liter' => 100]);
    }

    public function test_preview_does_not_write_and_apply_recalculates_without_double_deduction(): void
    {
        $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61])->assertSuccessful();
        $this->assertSame('4331820.00', GajiSupirBatam::find(61)->biaya_bensin);
        GajiSupirBatam::withoutEvents(function () {
            $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61, '--apply' => true])->assertSuccessful();
            $this->assertSame('5569542.00', GajiSupirBatam::find(61)->biaya_bensin);
            $this->assertSame('4756458.00', GajiSupirBatam::find(61)->total_gaji);
            $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61, '--apply' => true])->assertSuccessful();
            $this->assertSame('4756458.00', GajiSupirBatam::find(61)->total_gaji);
        });
    }

    public function test_five_percent_deduction_is_recalculated(): void
    {
        DB::table('gaji_supir_batams')->where('id', 61)->update(['is_potongan_5_persen' => true]);
        GajiSupirBatam::withoutEvents(function () {
            $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61, '--apply' => true])->assertSuccessful();
        });
        $this->assertSame('237822.90', GajiSupirBatam::find(61)->nominal_potongan_5_persen);
        $this->assertSame('4518635.10', GajiSupirBatam::find(61)->total_gaji);
    }

    public function test_paid_or_pranota_salary_is_not_modified(): void
    {
        DB::table('gaji_supir_batams')->where('id', 61)->update(['status_pembayaran' => 'PAID']);
        $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61, '--apply' => true])->assertFailed();
        DB::table('gaji_supir_batams')->where('id', 61)->update(['status_pembayaran' => 'PENDING']);
        DB::table('pranota_gaji_supir_batam_items')->insert(['gaji_supir_batam_id' => 61]);
        $this->artisan('gaji-supir-batam:recalculate-bensin', ['gaji_id' => 61, '--apply' => true])->assertFailed();
        $this->assertSame('4331820.00', GajiSupirBatam::find(61)->biaya_bensin);
    }
}
