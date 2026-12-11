<?php

namespace Tests\Feature;

use App\Exports\ReportUangJalanExport;
use App\Http\Controllers\ReportUangJalanController;
use App\Models\UangJalan;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportUangJalanPaymentReconciliationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', function (Blueprint $table) { $table->id(); });
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nama_lengkap', 'nama_panggilan', 'nik', 'plat'] as $field) $table->string($field)->nullable();
        });
        Schema::create('uang_jalans', function (Blueprint $table) {
            $table->id();
            $table->decimal('jumlah_total', 15, 2);
        });
        Schema::create('pranota_uang_jalans', function (Blueprint $table) {
            $table->id(); $table->string('nomor_pranota'); $table->softDeletes();
        });
        Schema::create('pembayaran_pranota_uang_jalans', function (Blueprint $table) {
            $table->id();
            foreach (['nomor_pembayaran', 'nomor_accurate', 'status_pembayaran'] as $field) $table->string($field);
            $table->date('tanggal_pembayaran');
            $table->decimal('total_pembayaran', 15, 2);
            $table->decimal('total_tagihan_setelah_penyesuaian', 15, 2)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
        });
        Schema::create('pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('uang_jalan_id'); $table->unsignedBigInteger('pranota_uang_jalan_id');
            $table->timestamps();
        });
        Schema::create('pembayaran_pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('pembayaran_pranota_uang_jalan_id'); $table->unsignedBigInteger('pranota_uang_jalan_id');
            $table->decimal('subtotal', 15, 2); $table->timestamps();
        });
        DB::table('uang_jalans')->insert(['id' => 1, 'jumlah_total' => 5377500]);
        DB::table('pranota_uang_jalans')->insert(['id' => 1, 'nomor_pranota' => 'PUJ-1126-001221']);
        DB::table('pembayaran_pranota_uang_jalans')->insert([
            'id' => 1, 'nomor_pembayaran' => 'SIS-11-26-001303', 'nomor_accurate' => 'BTJ26 1100105',
            'status_pembayaran' => 'paid', 'tanggal_pembayaran' => '2026-11-10',
            'total_pembayaran' => 5727500, 'total_tagihan_setelah_penyesuaian' => 5727500,
        ]);
        DB::table('pranota_uang_jalan_items')->insert(['uang_jalan_id' => 1, 'pranota_uang_jalan_id' => 1]);
        DB::table('pembayaran_pranota_uang_jalan_items')->insert(['pembayaran_pranota_uang_jalan_id' => 1, 'pranota_uang_jalan_id' => 1, 'subtotal' => 5727500]);
    }

    private function reconciliation($search = 'BTJ261100105', $start = '2026-11-01')
    {
        $rows = collect();
        (new \ReflectionMethod(ReportUangJalanController::class, 'appendPaymentReconciliation'))->invokeArgs(
            new ReportUangJalanController, [&$rows, Carbon::parse($start), Carbon::parse('2026-11-30'), $search]
        );
        return $rows;
    }

    public function test_missing_details_are_reconciled_to_historical_payment_including_excel(): void
    {
        $rows = $this->reconciliation();
        $this->assertCount(1, $rows);
        $this->assertEquals(350000, $rows->first()->jumlah_total);
        $this->assertSame('BTJ26 1100105', $rows->first()->_report_nomor_bukti);
        $this->assertStringContainsString('5.377.500', $rows->first()->_report_note);
        $export = new ReportUangJalanExport($rows, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'), collect());
        $excelRow = collect($export->array())->first(fn ($row) => ($row[3] ?? null) === 'BTJ26 1100105');
        $this->assertEquals(350000, $excelRow[18]);
        $this->assertStringContainsString('historis', $excelRow[19]);
        $xlsx = \Maatwebsite\Excel\Facades\Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $path = tempnam(sys_get_temp_dir(), 'uj-report-');
        try {
            file_put_contents($path, $xlsx);
            $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertEquals(55, $sheet->getColumnDimension('T')->getWidth());
            $this->assertTrue($sheet->getStyle('T5')->getAlignment()->getWrapText());
            $this->assertGreaterThan(30, $sheet->getRowDimension(5)->getRowHeight());
            $this->assertEquals(350000, $sheet->getCell('S6')->getValue());
            $this->assertSame('E5', $sheet->getFreezePane());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
        $this->assertDatabaseCount('uang_jalans', 1);
    }

    public function test_equal_amounts_do_not_add_rows_and_excess_is_subtracted(): void
    {
        DB::table('uang_jalans')->update(['jumlah_total' => 5727500]);
        $this->assertCount(0, $this->reconciliation());
        DB::table('uang_jalans')->update(['jumlah_total' => 5807500]);
        $this->assertEquals(-80000, $this->reconciliation()->first()->jumlah_total);
    }

    public function test_payment_with_all_details_missing_still_appears_and_filters_apply(): void
    {
        DB::table('pranota_uang_jalan_items')->delete();
        $this->assertEquals(5727500, $this->reconciliation()->first()->jumlah_total);
        $this->assertCount(0, $this->reconciliation('UNKNOWN'));
        $this->assertCount(0, $this->reconciliation('BTJ261100105', '2026-11-11'));
        DB::table('pembayaran_pranota_uang_jalans')->update(['status_pembayaran' => 'cancelled']);
        $this->assertCount(0, $this->reconciliation());
    }

    public function test_accurate_search_does_not_include_adjustment_paid_under_another_number(): void
    {
        $adjustments = collect([1 => collect([
            (object) ['_resolved_nomor_bukti' => 'BTJ26 1100144', 'total' => 80000],
            (object) ['_resolved_nomor_bukti' => 'BTJ26 1100105', 'total' => 10000],
        ])]);
        $method = new \ReflectionMethod(ReportUangJalanController::class, 'filterAdjustmentsByAccurate');
        $result = $method->invoke(new ReportUangJalanController, $adjustments, 'BTJ261100105');
        $this->assertCount(1, $result[1]);
        $this->assertSame(10000, $result[1]->first()->total);
        $this->assertCount(2, $method->invoke(new ReportUangJalanController, $adjustments, null)[1]);
    }
}
