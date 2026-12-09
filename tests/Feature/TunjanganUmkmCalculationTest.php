<?php

namespace Tests\Feature;

use App\Http\Controllers\TunjanganUmkmController;
use App\Services\RitSuratJalanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TunjanganUmkmCalculationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->mock(\App\Services\ReportOngkosTrukService::class)->shouldReceive('rows')->andReturn(collect());
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'nama_panggilan', 'pekerjaan'] as $column) $table->string($column)->nullable();
        });
        foreach (['surat_jalans', 'surat_jalan_bongkarans'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                foreach (['supir', 'supir2', 'rit', 'status', 'kegiatan', 'tanggal_checkpoint', 'tanggal_surat_jalan', 'tanggal_tanda_terima', 'status_pembayaran_uang_rit'] as $column) $table->string($column)->nullable();
            });
        }
        Schema::create('tanda_terimas', function (Blueprint $table) {
            $table->id(); $table->integer('surat_jalan_id'); $table->date('tanggal');
        });
        Schema::create('tanda_terima_bongkarans', function (Blueprint $table) {
            $table->id(); $table->integer('surat_jalan_bongkaran_id'); $table->date('tanggal_tanda_terima');
        });
        Schema::create('pranota_obs', function (Blueprint $table) {
            $table->id(); $table->dateTime('tanggal_ob');
        });
        Schema::create('pranota_ob_items', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('pranota_ob_id');
            $table->string('supir'); $table->decimal('biaya', 15, 2)->nullable();
        });
        DB::table('karyawans')->insert([
            ['id' => 1, 'nik' => '001', 'nama_lengkap' => 'Budi Santoso', 'nama_panggilan' => 'Budi', 'pekerjaan' => 'SUPIR TRUCK'],
            ['id' => 2, 'nik' => '002', 'nama_lengkap' => 'Andi', 'nama_panggilan' => 'Andi', 'pekerjaan' => 'SUPIR TRAILER'],
            ['id' => 3, 'nik' => '003', 'nama_lengkap' => 'Admin', 'nama_panggilan' => 'Admin', 'pekerjaan' => 'ADMIN'],
        ]);
    }

    private function calculate(array $overrides = []): array
    {
        return app(TunjanganUmkmController::class)->calculate(Request::create('/', 'GET', array_replace([
            'start_date' => '2026-12-01', 'end_date' => '2026-12-09', 'karyawan_ids' => [1, 2],
        ], $overrides)), app(RitSuratJalanService::class))->getData(true);
    }

    public function test_counts_report_rit_sources_once_and_multiplies_by_85000(): void
    {
        DB::table('surat_jalans')->insert([
            ['supir' => 'Budi', 'supir2' => 'Budi Santoso', 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-01', 'status_pembayaran_uang_rit' => 'lunas'],
            ['supir' => 'Budi Santoso', 'supir2' => null, 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-09 23:59:59', 'status_pembayaran_uang_rit' => null],
            ['supir' => 'Budi', 'supir2' => null, 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-10', 'status_pembayaran_uang_rit' => null],
            ['supir' => 'Budi', 'supir2' => null, 'rit' => 'tidak_menggunakan_rit', 'tanggal_checkpoint' => '2026-12-04', 'status_pembayaran_uang_rit' => null],
            ['supir' => 'Budi Lain', 'supir2' => null, 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-04', 'status_pembayaran_uang_rit' => null],
        ]);
        $id = DB::table('surat_jalan_bongkarans')->insertGetId(['supir' => ' BUDI ', 'rit' => null]);
        DB::table('tanda_terima_bongkarans')->insert(['surat_jalan_bongkaran_id' => $id, 'tanggal_tanda_terima' => '2026-12-09']);
        $result = $this->calculate();
        $this->assertSame(3, $result['rows'][0]['nama'] === 'Budi Santoso' ? $result['rows'][0]['jumlah_rit'] : $result['rows'][1]['jumlah_rit']);
        $this->assertSame(3, $result['total_rit']);
        $this->assertEquals(255000, $result['total_tunjangan']);
        $this->assertStringContainsString('Rp255.000', $result['html']);
        $this->assertSame(0, $result['rows'][0]['jumlah_rit']);
    }

    public function test_invalid_date_range_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->calculate(['end_date' => '2026-11-30']);
    }

    public function test_non_driver_cannot_be_calculated(): void
    {
        $this->expectException(ValidationException::class);
        $this->calculate(['karyawan_ids' => [3]]);
    }

    public function test_selection_is_required(): void
    {
        $this->expectException(ValidationException::class);
        $this->calculate(['karyawan_ids' => []]);
    }
    public function test_sums_all_ob_items_by_driver_and_ob_date_then_adds_rit(): void
    {
        DB::table('surat_jalans')->insert(['supir' => 'Budi', 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-01']);
        DB::table('pranota_obs')->insert([
            ['id' => 1, 'tanggal_ob' => '2026-12-01 00:00:00'],
            ['id' => 2, 'tanggal_ob' => '2026-12-09 23:59:59'],
            ['id' => 3, 'tanggal_ob' => '2026-12-10 00:00:00'],
            ['id' => 4, 'tanggal_ob' => '2026-11-30 23:59:59'],
        ]);
        DB::table('pranota_ob_items')->insert([
            ['pranota_ob_id' => 1, 'supir' => 'Budi', 'biaya' => 100000],
            ['pranota_ob_id' => 1, 'supir' => 'Budi Santoso', 'biaya' => 100000],
            ['pranota_ob_id' => 2, 'supir' => ' budi ', 'biaya' => 25000.50],
            ['pranota_ob_id' => 3, 'supir' => 'Budi', 'biaya' => 900000],
            ['pranota_ob_id' => 4, 'supir' => 'Budi', 'biaya' => 900000],
            ['pranota_ob_id' => 1, 'supir' => 'Budi Lain', 'biaya' => 900000],
            ['pranota_ob_id' => 1, 'supir' => 'Andi', 'biaya' => 50000],
        ]);
        $result = $this->calculate();
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $andi = collect($result['rows'])->firstWhere('id', 2);
        $this->assertEquals(225000.50, $budi['total_ob']);
        $this->assertEquals(85000, $budi['total_rit']);
        $this->assertEquals(310000.50, $budi['total']);
        $this->assertEquals(50000, $andi['total']);
        $this->assertEquals(275000.50, $result['total_ob']);
        $this->assertEquals(360000.50, $result['total_tunjangan']);
        $this->assertStringContainsString('Rp310.000,50', $result['html']);
    }

    public function test_adds_ongkos_truk_report_uang_jalan_to_rit_and_ob_per_driver(): void
    {
        $service = \Mockery::mock(\App\Services\ReportOngkosTrukService::class);
        $service->shouldReceive('rows')->once()->withArgs(fn ($start, $end) =>
            $start->format('Y-m-d H:i:s') === '2026-12-01 00:00:00'
            && $end->format('Y-m-d H:i:s') === '2026-12-09 23:59:59'
        )->andReturn(collect([
            ['supir' => ' BUDI ', 'uang_jalan' => 300000],
            ['supir' => 'Budi Santoso', 'uang_jalan' => -50000],
            ['supir' => 'Andi', 'uang_jalan' => 200000],
            ['supir' => 'Budi Lain', 'uang_jalan' => 900000],
        ]));
        $this->app->instance(\App\Services\ReportOngkosTrukService::class, $service);
        DB::table('surat_jalans')->insert(['supir' => 'Budi', 'rit' => 'menggunakan_rit', 'tanggal_checkpoint' => '2026-12-01']);
        DB::table('pranota_obs')->insert(['id' => 1, 'tanggal_ob' => '2026-12-04']);
        DB::table('pranota_ob_items')->insert(['pranota_ob_id' => 1, 'supir' => 'Budi', 'biaya' => 100000]);
        $result = $this->calculate();
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $this->assertEquals(250000, $budi['total_uang_jalan']);
        $this->assertEquals(435000, $budi['total']);
        $this->assertEquals(450000, $result['total_uang_jalan']);
        $this->assertEquals(635000, $result['total_tunjangan']);
        $this->assertStringContainsString('Report Ongkos Truk', $result['html']);
        $this->assertStringContainsString('Rp435.000,00', $result['html']);
    }

}
