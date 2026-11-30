<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterKartuBensinBatamController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class KartuBensinBatamHistoryExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Schema::create('master_kartu_bensin_batams', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kartu');
            $table->string('nama_kartu');
            $table->string('provider');
            $table->string('status');
            $table->decimal('saldo', 15, 2);
            $table->unsignedBigInteger('mobil_id')->nullable();
            $table->timestamps();
        });
        Schema::create('master_kartu_bensin_batam_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('master_kartu_bensin_batam_id');
            $table->string('nomor_transaksi')->nullable();
            $table->string('nomor_pranota')->nullable();
            $table->decimal('biaya_admin', 15, 2)->default(0);
            $table->dateTime('tanggal')->nullable();
            $table->string('tipe');
            $table->decimal('nominal', 15, 2);
            $table->decimal('saldo_sebelum', 15, 2);
            $table->decimal('saldo_sesudah', 15, 2);
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->unsignedBigInteger('karyawan_id')->nullable();
        });
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi');
        });
        Schema::create('biaya_bensin', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kartu');
            $table->decimal('biaya', 15, 2);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('mobil_id');
            $table->timestamps();
        });
        DB::table('users')->insert(['id' => 1, 'username' => 'Operator']);
        DB::table('mobils')->insert(['id' => 1, 'nomor_polisi' => 'BP 1234 AB']);
        foreach ([1 => '001234567890123456789', 2 => '002222', 3 => '003333'] as $id => $number) {
            DB::table('master_kartu_bensin_batams')->insert([
                'id' => $id, 'nomor_kartu' => $number, 'nama_kartu' => 'Kartu '.$id,
                'provider' => 'Pertamina', 'status' => $id === 2 ? 'tidak_aktif' : 'aktif', 'saldo' => 12345.67, 'mobil_id' => 1,
            ]);
        }
        DB::table('master_kartu_bensin_batam_histories')->insert([
            'master_kartu_bensin_batam_id' => 1, 'tanggal' => '2026-11-01 08:30:00', 'tipe' => 'berkurang',
            'nominal' => 5000, 'saldo_sebelum' => 50000, 'saldo_sesudah' => 45000,
            'keterangan' => 'Pengisian bensin Kendaraan BP 1234 AB', 'created_by' => 1, 'created_at' => '2026-11-01 08:30:00',
        ]);
        DB::table('biaya_bensin')->insert([
            'id' => 42, 'nomor_kartu' => '001234567890123456789', 'biaya' => 5000,
            'created_by' => 1, 'mobil_id' => 1, 'created_at' => '2026-11-01 08:30:10',
        ]);
        for ($i = 1; $i <= 27; $i++) {
            DB::table('master_kartu_bensin_batam_histories')->insert([
                'master_kartu_bensin_batam_id' => 1, 'tanggal' => '2026-11-02 10:00:00',
                'nomor_transaksi' => 'TOP-'.$i, 'nomor_pranota' => $i === 27 ? 'PTU-TEST' : null,
                'biaya_admin' => $i === 27 ? 2500 : 0, 'tipe' => 'bertambah',
                'nominal' => 10000, 'saldo_sebelum' => 10000, 'saldo_sesudah' => 20000,
                'keterangan' => '=1+1', 'created_by' => 1, 'created_at' => '2026-11-02 10:00:00',
            ]);
        }
    }

    public function test_selected_card_exports_all_history_and_preserves_numbers_amounts_and_legacy_transactions(): void
    {
        $response = (new MasterKartuBensinBatamController)->exportHistory(Request::create('/export', 'GET', ['kartu_id' => '1']));
        $path = $response->getFile()->getPathname();
        try {
            $workbook = IOFactory::load($path);
            $this->assertSame(1, $workbook->getSheetCount());
            $sheet = $workbook->getSheet(0);
            $this->assertSame('001234567890123456789', $sheet->getCell('B2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
            $this->assertSame('BP 1234 AB', $sheet->getCell('E3')->getValue());
            $this->assertEquals(12345.67, $sheet->getCell('E4')->getValue());
            $this->assertSame('TOP-27', $sheet->getCell('B7')->getValue());
            $this->assertSame('PTU-TEST', $sheet->getCell('C7')->getValue());
            $this->assertEquals(2500, $sheet->getCell('D7')->getValue());
            $this->assertEquals(12500, $sheet->getCell('E7')->getValue());
            $this->assertSame('Operator', $sheet->getCell('K7')->getValue());
            $this->assertSame('=1+1', $sheet->getCell('J7')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('J7')->getDataType());
            $this->assertSame('BBS-000042', $sheet->getCell('B34')->getValue());
            $this->assertEquals(-5000, $sheet->getCell('G34')->getValue());
            $this->assertEquals(45000, $sheet->getCell('I34')->getValue());
            $this->assertSame(34, $sheet->getHighestRow());
            $workbook->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_all_cards_get_separate_sheets_including_inactive_and_empty_cards(): void
    {
        $response = (new MasterKartuBensinBatamController)->exportHistory(Request::create('/export', 'GET', ['kartu_id' => 'all']));
        $path = $response->getFile()->getPathname();
        try {
            $workbook = IOFactory::load($path);
            $this->assertSame(3, $workbook->getSheetCount());
            $this->assertSame('002222', $workbook->getSheet(1)->getCell('B2')->getValue());
            $this->assertSame('Tidak Aktif', $workbook->getSheet(1)->getCell('B4')->getValue());
            $this->assertSame('Tanggal & Waktu', $workbook->getSheet(2)->getCell('A6')->getValue());
            $this->assertNull($workbook->getSheet(2)->getCell('A7')->getValue());
            $workbook->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_invalid_card_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new MasterKartuBensinBatamController)->exportHistory(Request::create('/export', 'GET', ['kartu_id' => '99999']));
    }

    public function test_export_route_is_registered_before_resource_and_requires_view_permission(): void
    {
        $route = app('router')->getRoutes()->match(Request::create('/master-kartu-bensin-batam/export-history'));
        $this->assertSame('master-kartu-bensin-batam.export-history', $route->getName());
        $this->assertContains('can:master-kartu-bensin-batam-view', $route->gatherMiddleware());
    }
}
