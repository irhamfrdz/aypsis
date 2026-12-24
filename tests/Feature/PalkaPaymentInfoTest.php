<?php

namespace Tests\Feature;

use App\Models\PembayaranAktivitasLain;
use App\Services\PalkaPaymentInfo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PalkaPaymentInfoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gudang');
            $table->string('lokasi')->nullable();
        });
        DB::table('gudangs')->insert(['id' => 1, 'nama_gudang' => 'Gudang Asal', 'lokasi' => 'Jakarta']);
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nama_lengkap', 'nik', 'divisi', 'pekerjaan'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('tanggal_berhenti')->nullable();
        });
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->string('nomor_polisi');
        });
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->softDeletes();
        });
        DB::table('karyawans')->insert([
            ['id' => 1, 'nama_lengkap' => 'Supir Satu', 'nik' => '001', 'divisi' => 'SUPIR', 'tanggal_berhenti' => null],
            ['id' => 2, 'nama_lengkap' => 'Staff', 'nik' => '002', 'divisi' => 'STAFF', 'tanggal_berhenti' => null],
            ['id' => 3, 'nama_lengkap' => 'Supir Lama', 'nik' => '003', 'divisi' => 'SUPIR', 'tanggal_berhenti' => '2026-01-01'],
        ]);
        DB::table('mobils')->insert(['karyawan_id' => 1, 'nomor_polisi' => 'B 1234 AB']);
        DB::table('master_kapals')->insert(['id' => 1, 'nama_kapal' => 'KM Contoh']);
    }

    public function test_driver_options_and_saved_plate_use_master_assignment(): void
    {
        $form = PalkaPaymentInfo::formData();
        $this->assertSame([1], $form['palkaDrivers']->pluck('id')->all());
        $this->assertSame('Gudang Asal', $form['palkaWarehouses']->first()->nama_gudang);
        $this->assertSame('B 1234 AB', $form['palkaDrivers']->first()['plat']);
        $data = PalkaPaymentInfo::prepare(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'palka_supir_id' => 1, 'palka_kapal_id' => 1, 'palka_plat' => 'FAKE']);
        $this->assertSame('B 1234 AB', $data['palka_plat']);
    }

    public function test_non_driver_or_former_driver_cannot_be_submitted(): void
    {
        foreach ([2, 3] as $id) {
            try {
                PalkaPaymentInfo::prepare(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'palka_supir_id' => $id, 'palka_kapal_id' => 1]);
                $this->fail('Invalid driver must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('palka_supir_id', $exception->errors());
            }
        }
    }

    public function test_additional_deliveries_get_master_plates_and_reject_inactive_drivers(): void
    {
        $data = ['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'palka_supir_id' => 1, 'palka_kapal_id' => 1];
        $data['palka_details'] = [['palka_supir_id' => 1, 'palka_kapal_id' => 1, 'tanggal' => '2026-12-21']];
        $prepared = PalkaPaymentInfo::prepare($data);
        $this->assertSame('B 1234 AB', $prepared['palka_details'][0]['palka_plat']);
        $this->assertSame('2026-12-21', $prepared['palka_details'][0]['tanggal']);
        $data['palka_details'][0]['palka_supir_id'] = 3;
        try {
            PalkaPaymentInfo::prepare($data);
            $this->fail('Inactive additional driver must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('palka_details.0.palka_supir_id', $exception->errors());
        }
    }

    public function test_edit_form_restores_selected_driver_and_ship(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $payment = (new PembayaranAktivitasLain)->forceFill(['palka_ke_area' => 'Area Dermaga', 'palka_gudang_id' => 1, 'palka_supir_id' => 1, 'palka_kapal_id' => 1, 'palka_plat' => 'B 1234 AB']);
        $html = view('pembayaran-aktivitas-lain._palka-driver-ship', PalkaPaymentInfo::formData() + compact('payment'))->render();
        $this->assertStringContainsString('value="Area Dermaga"', $html);
        $this->assertStringContainsString('Supir Satu (001)', $html);
        $this->assertStringContainsString('data-plat="B 1234 AB" selected', $html);
        $this->assertStringContainsString('value="1" selected>KM Contoh', $html);
        $this->assertStringContainsString('value="1" selected>Gudang Asal - Jakarta', $html);
    }

    public function test_warehouse_validation_rejects_unknown_ids_in_each_delivery(): void
    {
        $rules = PalkaPaymentInfo::detailRules();
        $validator = validator([
            'jenis_aktivitas' => 'Pembayaran Pengantaran Palka',
            'palka_gudang_id' => 999,
            'palka_details' => [[
                'tanggal' => '2026-12-21', 'jenis_barang_palka' => 'PALKA', 'lokasi' => 'jakarta',
                'palka_supir_id' => 1, 'palka_kapal_id' => 1, 'palka_gudang_id' => 999, 'keterangan' => 'Pengantaran',
            ]],
        ], $rules);
        $this->assertTrue($validator->fails());
        $this->assertTrue($validator->errors()->has('palka_gudang_id'));
        $this->assertTrue($validator->errors()->has('palka_details.0.palka_gudang_id'));
    }

    public function test_qty_accepts_positive_decimals_and_rejects_invalid_amounts_for_each_delivery(): void
    {
        foreach (['2.500' => true, '0.001' => true, '0' => false, '-1' => false, '1.1234' => false, 'abc' => false] as $qty => $valid) {
            $validator = validator([
                'jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'palka_qty' => $qty,
                'palka_details' => [[
                    'tanggal' => '2026-12-21', 'jenis_barang_palka' => 'PALKA', 'palka_qty' => $qty,
                    'lokasi' => 'jakarta', 'palka_supir_id' => 1, 'palka_kapal_id' => 1, 'keterangan' => 'Pengantaran',
                ]],
            ], PalkaPaymentInfo::detailRules());
            $this->assertSame($valid, $validator->passes());
            if (! $valid) {
                $this->assertTrue($validator->errors()->has('palka_qty'));
                $this->assertTrue($validator->errors()->has('palka_details.0.palka_qty'));
            }
        }
    }
    public function test_general_requires_area_for_first_and_additional_deliveries(): void
    {
        $data = [
            'jenis_aktivitas' => 'Pembayaran Pengantaran Palka',
            'jenis_barang_palka' => 'GENERAL', 'palka_gudang_id' => 999,
            'palka_details' => [[
                'tanggal' => '2026-12-24', 'jenis_barang_palka' => 'GENERAL',
                'lokasi' => 'jakarta', 'palka_supir_id' => 1, 'palka_kapal_id' => 1,
                'palka_gudang_id' => 999, 'keterangan' => 'Bongkar general',
            ]],
        ];
        $validator = validator($data, PalkaPaymentInfo::detailRules());
        $this->assertTrue($validator->errors()->has('palka_ke_area'));
        $this->assertTrue($validator->errors()->has('palka_details.0.palka_ke_area'));
        $this->assertFalse($validator->errors()->has('palka_gudang_id'));
        $this->assertFalse($validator->errors()->has('palka_details.0.palka_gudang_id'));

        $data['palka_ke_area'] = 'Area A';
        $data['palka_details'][0]['palka_ke_area'] = 'Area B';
        $validator = validator($data, PalkaPaymentInfo::detailRules());
        $this->assertTrue($validator->passes(), $validator->errors()->toJson());
        $prepared = PalkaPaymentInfo::prepare($validator->validated() + ['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'jenis_barang_palka' => 'GENERAL', 'palka_supir_id' => 1, 'palka_kapal_id' => 1]);
        $this->assertSame('Area A', $prepared['palka_ke_area']);
        $this->assertSame('Area B', $prepared['palka_details'][0]['palka_ke_area']);
        $this->assertSame(1, $prepared['palka_kapal_id']);
        $this->assertNull($prepared['palka_gudang_id']);
        $this->assertNull($prepared['palka_details'][0]['palka_gudang_id']);
    }

    public function test_palka_discards_stale_general_area(): void
    {
        $prepared = PalkaPaymentInfo::prepare([
            'jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'jenis_barang_palka' => 'PALKA',
            'palka_supir_id' => 1, 'palka_kapal_id' => 1, 'palka_gudang_id' => 1,
            'palka_ke_area' => 'Area lama',
        ]);
        $this->assertNull($prepared['palka_ke_area']);
        $this->assertSame(1, $prepared['palka_gudang_id']);
    }

    public function test_area_migration_can_save_and_roll_back(): void
    {
        Schema::create('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->id();
        });
        $migration = require database_path('migrations/2026_12_24_000003_add_palka_ke_area_to_pembayaran_aktivitas_lains.php');
        $migration->up();
        DB::table('pembayaran_aktivitas_lains')->insert(['palka_ke_area' => 'Area Dermaga']);
        $this->assertSame('Area Dermaga', DB::table('pembayaran_aktivitas_lains')->value('palka_ke_area'));
        $migration->down();
        $this->assertFalse(Schema::hasColumn('pembayaran_aktivitas_lains', 'palka_ke_area'));
    }

}
