<?php

namespace Tests\Feature;

use App\Http\Controllers\TunjanganUmkmController;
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
        Schema::create('pranota_bpjs_headers', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pranota');
            $table->softDeletes();
        });
        Schema::create('pranota_bpjs_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_bpjs_header_id');
            $table->string('tipe_karyawan');
            $table->unsignedBigInteger('karyawan_id');
            $table->json('rincian_bpjs')->nullable();
            foreach (['jht_biaya', 'jkk_tunjangan', 'jkm_tunjangan'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
        });
        Schema::create('tagihan_ob', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal_ob');
            $table->string('nama_supir');
            $table->decimal('biaya', 15, 2);
        });
        Schema::create('pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id();
        });
        Schema::create('pranota_ob_antar_gudang_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_ob_antar_gudang_id');
            $table->unsignedBigInteger('tagihan_ob_id');
        });
        $this->mock(\App\Services\ReportOngkosTrukService::class)->shouldReceive('rows')->andReturn(collect());
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'nama_panggilan', 'pekerjaan'] as $column) {
                $table->string($column)->nullable();
            }
        });
        foreach (['surat_jalans', 'surat_jalan_bongkarans'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                foreach (['supir', 'supir2', 'rit', 'status', 'kegiatan', 'tanggal_checkpoint', 'tanggal_surat_jalan', 'tanggal_tanda_terima', 'status_pembayaran_uang_rit'] as $column) {
                    $table->string($column)->nullable();
                }
            });
        }
        Schema::create('tanda_terimas', function (Blueprint $table) {
            $table->id();
            $table->integer('surat_jalan_id');
            $table->date('tanggal');
        });
        Schema::create('tanda_terima_bongkarans', function (Blueprint $table) {
            $table->id();
            $table->integer('surat_jalan_bongkaran_id');
            $table->date('tanggal_tanda_terima');
        });
        Schema::create('pranota_obs', function (Blueprint $table) {
            $table->id();
            $table->dateTime('tanggal_ob');
        });
        Schema::create('pranota_ob_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_ob_id');
            $table->string('supir');
            $table->decimal('biaya', 15, 2)->nullable();
            $table->string('item_type')->nullable();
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
            'ob_start_date' => '2026-12-01', 'ob_end_date' => '2026-12-09',
            'uang_jalan_start_date' => '2026-12-01', 'uang_jalan_end_date' => '2026-12-09',
            'bpjs_start_date' => '2026-11-01', 'bpjs_end_date' => '2026-11-30',
        ], $overrides)))->getData(true);
    }

    public function test_ob_choices_apply_independently_to_each_employee_and_activity_date(): void
    {
        DB::table('pranota_obs')->insert([['id' => 1, 'tanggal_ob' => '2026-12-04'], ['id' => 2, 'tanggal_ob' => '2026-12-05']]);
        foreach ([1, 2] as $id) {
            foreach (['Budi', 'Andi'] as $name) {
                foreach ([\App\Models\NaikKapal::class => 460000, \App\Models\Bl::class => 340000] as $type => $amount) {
                    DB::table('pranota_ob_items')->insert(['pranota_ob_id' => $id, 'supir' => $name, 'item_type' => $type, 'biaya' => $amount]);
                }
            }
        }
        $result = $this->calculate(['ob_choices' => ['1_2026-12-04' => 'bongkar', '1_2026-12-05' => 'muat']]);
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $this->assertEquals(800000, $budi['total_ob']);
        $this->assertEquals(2, $budi['jumlah_ob']);
        $this->assertEquals(340000, $budi['details']['ob'][0]['nominal']);
        $this->assertEquals(460000, $budi['details']['ob'][1]['nominal']);
        $this->assertEquals(1600000, collect($result['rows'])->firstWhere('id', 2)['total_ob']);
        $zero = $this->calculate(['ob_choices' => ['1_2026-12-04' => 'antar_gudang']]);
        $detail = collect($zero['rows'])->firstWhere('id', 1)['details']['ob'][0];
        $this->assertEquals(0, $detail['nominal']);
        $this->assertSame('antar_gudang', $detail['ob_choice']);
        $this->assertStringContainsString('data-choice-key="1_2026-12-04"', $zero['html']);
    }

    public function test_antar_gudang_counts_matching_bills_in_pranota_once_by_activity_date(): void
    {
        DB::table('pranota_ob_antar_gudangs')->insert(['id' => 1]);
        DB::table('tagihan_ob')->insert([
            ['id' => 1, 'nama_supir' => ' budi ', 'tanggal_ob' => '2026-12-04', 'biaya' => 35000],
            ['id' => 2, 'nama_supir' => 'Budi Santoso', 'tanggal_ob' => '2026-12-09 23:59:59', 'biaya' => 35000],
            ['id' => 3, 'nama_supir' => 'Budi', 'tanggal_ob' => '2026-12-10', 'biaya' => 35000],
            ['id' => 4, 'nama_supir' => 'Budi Lain', 'tanggal_ob' => '2026-12-04', 'biaya' => 35000],
            ['id' => 5, 'nama_supir' => 'Budi', 'tanggal_ob' => '2026-12-04', 'biaya' => 35000],
        ]);
        foreach ([1, 1, 2, 3, 4] as $id) {
            DB::table('pranota_ob_antar_gudang_items')->insert(['pranota_ob_antar_gudang_id' => 1, 'tagihan_ob_id' => $id]);
        }
        $result = $this->calculate();
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $this->assertEquals(70000, $budi['total_ob']);
        $this->assertEquals(2, $budi['jumlah_ob_antar_gudang']);
        $this->assertSame('2026-12-04', $budi['details']['ob'][0]['tanggal']);
        $this->assertSame('OB Antar Gudang', $budi['details']['ob'][0]['sumber']);
        $this->assertEquals(0, $this->calculate(['ob_type' => 'bongkar'])['total_ob']);
    }

    public function test_bpjs_uses_pranota_date_and_keeps_jht_separate_from_jkk_jkm_without_payment(): void
    {
        foreach ([1 => '2026-11-20', 2 => '2026-12-01', 3 => '2026-11-21'] as $id => $date) {
            DB::table('pranota_bpjs_headers')->insert(['id' => $id, 'tanggal_pranota' => $date, 'deleted_at' => $id === 3 ? '2026-12-01' : null]);
            DB::table('pranota_bpjs_details')->insert(['pranota_bpjs_header_id' => $id, 'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
                'rincian_bpjs' => json_encode(['noncrew_jht_biaya' => 19000, 'noncrew_jkk_tunjangan' => 22250,
                    'noncrew_jkm_tunjangan' => 3400, 'noncrew_jht_hutang' => 70000])]);
        }
        $result = $this->calculate();
        $this->assertEquals(19000, $result['total_bpjs']);
        $this->assertEquals(25650, $result['total_bpjs_biaya']);
        $this->assertEquals(44650, $result['total_tunjangan']);
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $this->assertSame('2026-11-20', $budi['details']['bpjs'][0]['tanggal']);
        $this->assertEquals($budi['total'], collect($budi['details']['total'])->sum('nominal'));
        $this->assertEquals(0, $this->calculate(['bpjs_start_date' => '2026-11-22'])['total_bpjs']);
    }

    public function test_every_component_requires_valid_dates_and_ob_choices(): void
    {
        foreach (['ob_start_date' => '', 'ob_end_date' => '2025-01-01', 'uang_jalan_start_date' => '', 'uang_jalan_end_date' => '2025-01-01',
            'bpjs_start_date' => '', 'bpjs_end_date' => '2025-01-01', 'ob_choices' => ['1_2026-12-04' => 'invalid']] as $key => $value) {
            try {
                $this->calculate([$key => $value]);
                $this->fail('Expected invalid range/choice to be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }

    public function test_each_component_date_can_be_excluded_and_restored_without_affecting_other_employees(): void
    {
        $entries = collect();
        foreach ([1, 2] as $id) {
            foreach (['2026-12-01', '2026-12-02'] as $date) {
                foreach (['rit' => 85000, 'ob' => 40000, 'uang_jalan' => 300000, 'bpjs' => 19000, 'bpjs_biaya' => 25650] as $component => $amount) {
                    $entries->push(['employee_id' => $id, 'tanggal' => $date, 'component' => $component,
                        'nominal' => $amount, 'jumlah' => in_array($component, ['rit', 'ob']) ? 1 : 0,
                        'jenis_ob' => $component === 'ob' ? 'muat' : null, 'sumber' => 'OB Reguler']);
                }
            }
        }
        $entries->push(['employee_id' => 1, 'tanggal' => '2026-12-01', 'component' => 'ob', 'nominal' => 35000,
            'jumlah' => 1, 'jenis_ob' => 'antar_gudang', 'sumber' => 'OB Antar Gudang']);
        $this->mock(\App\Services\TunjanganUmkmCalculationService::class)->shouldReceive('entries')->andReturn($entries);
        $keys = collect(['rit', 'ob', 'uang_jalan', 'bpjs', 'bpjs_biaya'])->map(fn ($type) => '1_'.$type.'_2026-12-01')->all();
        $result = $this->calculate(['excluded_dates' => $keys]);
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $andi = collect($result['rows'])->firstWhere('id', 2);
        $this->assertEquals(469650, $budi['total']);
        $this->assertEquals(939300, $andi['total']);
        $this->assertEquals(1, $budi['jumlah_rit']);
        $this->assertEquals(1, $budi['jumlah_ob']);
        $this->assertEquals(0, $budi['jumlah_ob_antar_gudang']);
        $this->assertEquals(40000, $budi['total_ob']);
        $this->assertEquals(85000, $budi['total_rit']);
        $this->assertEquals(300000, $budi['total_uang_jalan']);
        $this->assertEquals(19000, $budi['total_bpjs']);
        $this->assertEquals(25650, $budi['total_bpjs_biaya']);
        $this->assertCount(1, $budi['details']['total']);
        $this->assertSame('2026-12-02', $budi['details']['total'][0]['tanggal']);
        foreach (['rit', 'ob', 'uang_jalan', 'bpjs', 'bpjs_biaya'] as $type) {
            $this->assertTrue($budi['details'][$type][0]['excluded']);
            $this->assertFalse($andi['details'][$type][0]['excluded']);
        }
        $this->assertTrue($budi['details']['ob'][1]['excluded']);
        $this->assertStringContainsString('Tidak dihitung', $result['html']);
        $restored = collect($this->calculate()['rows'])->firstWhere('id', 1);
        $this->assertEquals(974300, $restored['total']);
        $this->assertEquals(3, $restored['jumlah_ob']);
        $this->assertFalse($restored['details']['rit'][0]['excluded']);
        $onlyJht = collect($this->calculate(['excluded_dates' => ['1_bpjs_2026-12-01']])['rows'])->firstWhere('id', 1);
        $this->assertEquals(19000, $onlyJht['total_bpjs']);
        $this->assertEquals(51300, $onlyJht['total_bpjs_biaya']);
    }

    public function test_invalid_date_exclusion_keys_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->calculate(['excluded_dates' => ['1_total_2026-12-01']]);
    }

    public function test_regular_ob_choice_includes_muat_and_bongkar_but_excludes_antar_gudang_on_selected_date(): void
    {
        DB::table('pranota_obs')->insert(['id' => 1, 'tanggal_ob' => '2026-12-04']);
        foreach ([\App\Models\NaikKapal::class => 460000, \App\Models\Bl::class => 340000] as $type => $amount) {
            DB::table('pranota_ob_items')->insert(['pranota_ob_id' => 1, 'supir' => 'Budi', 'item_type' => $type, 'biaya' => $amount]);
        }
        DB::table('pranota_ob_antar_gudangs')->insert(['id' => 1]);
        foreach ([1 => '2026-12-04', 2 => '2026-12-05'] as $id => $date) {
            DB::table('tagihan_ob')->insert(['id' => $id, 'nama_supir' => 'Budi', 'tanggal_ob' => $date, 'biaya' => 35000]);
            DB::table('pranota_ob_antar_gudang_items')->insert(['pranota_ob_antar_gudang_id' => 1, 'tagihan_ob_id' => $id]);
        }
        $result = $this->calculate(['ob_choices' => ['1_2026-12-04' => 'reguler']]);
        $budi = collect($result['rows'])->firstWhere('id', 1);
        $this->assertEquals(835000, $budi['total_ob']);
        $this->assertEquals(800000, $budi['details']['ob'][0]['nominal']);
        $this->assertSame('reguler', $budi['details']['ob'][0]['ob_choice']);
        $this->assertEquals(1, $budi['jumlah_ob_antar_gudang']);
        $this->assertEquals(3, $budi['jumlah_ob']);
        $this->assertStringContainsString('OB Reguler saja', $result['html']);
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
        $service->shouldReceive('rows')->once()->withArgs(fn ($start, $end) => $start->format('Y-m-d H:i:s') === '2026-12-01 00:00:00'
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
