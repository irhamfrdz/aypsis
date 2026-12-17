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

class ReportUangJalanAccurateSearchTest extends TestCase
{
    public function test_only_service_and_depot_transfers_from_mixed_ob_pranota_are_reported(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pranota');
            $table->string('nomor_pranota');
            $table->decimal('adjustment', 15, 2);
            $table->decimal('grand_total', 15, 2);
        });
        Schema::create('pranota_ob_muat_temas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pranota');
        });
        Schema::create('pranota_ob_antar_gudang_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_ob_antar_gudang_id');
            $table->unsignedBigInteger('tagihan_ob_id');
        });
        Schema::create('tagihan_ob', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_ob');
            $table->string('nomor_kontainer');
            $table->string('status_kontainer')->nullable();
            $table->string('keterangan');
            $table->decimal('biaya', 15, 2);
        });
        Schema::create('history_kontainers', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_kegiatan');
            $table->string('nomor_kontainer');
            $table->string('keterangan');
        });
        Schema::create('pembayaran_pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_kas');
            $table->json('pranota_ob_antar_gudang_ids');
            $table->string('nomor_accurate');
        });
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nama_lengkap', 'nama_panggilan', 'nik', 'plat'] as $column) {
                $table->string($column)->nullable();
            }
            $table->softDeletes();
        });
        DB::table('pranota_ob_antar_gudangs')->insert(['id' => 1, 'tanggal_pranota' => '2026-12-10', 'nomor_pranota' => 'OB-MIX', 'adjustment' => 50000, 'grand_total' => 550000]);
        foreach ([
            ['SERVICE', null, 'Antar Gudang: Gudang A → Gudang B'],
            ['ZONA', 'empty', 'Antar Gudang: Depo ZONA → Gudang A'],
            ['DPE', 'full', 'Antar Gudang: Gudang A → Depo DPE'],
            ['CUSTOM', 'empty', 'Pengembalian kontainer'],
            ['INTERNAL', 'full', 'Antar Gudang: Gudang A → Depo Internal'],
        ] as $index => [$container, $status, $description]) {
            DB::table('tagihan_ob')->insert(['id' => $index + 1, 'tanggal_ob' => '2026-12-09', 'nomor_kontainer' => $container, 'status_kontainer' => $status, 'keterangan' => $description, 'biaya' => 100000]);
            DB::table('pranota_ob_antar_gudang_items')->insert(['pranota_ob_antar_gudang_id' => 1, 'tagihan_ob_id' => $index + 1]);
        }
        DB::table('history_kontainers')->insert(['tanggal_kegiatan' => '2026-12-09', 'nomor_kontainer' => 'CUSTOM', 'keterangan' => 'OB Antar Gudang: Gudang A -> Depo Fortune']);
        DB::table('pembayaran_pranota_ob_antar_gudangs')->insert(['tanggal_kas' => '2026-12-10', 'pranota_ob_antar_gudang_ids' => '[1]', 'nomor_accurate' => 'OB-ACCURATE']);

        $rows = collect();
        $start = Carbon::parse('2026-12-01');
        $end = Carbon::parse('2026-12-31');
        (new \ReflectionMethod(ReportUangJalanController::class, 'appendPranotaObRows'))->invokeArgs(new ReportUangJalanController, [&$rows, $start, $end, null]);

        $this->assertSame(['SERVICE', 'ZONA', 'DPE', 'CUSTOM'], $rows->pluck('_report_kontainer')->all());
        $this->assertEquals(440000, $rows->sum('jumlah_total'));
        $this->assertSame(['OB-ACCURATE'], $rows->pluck('_report_nomor_bukti')->unique()->values()->all());
        $excelRows = (new ReportUangJalanExport($rows, $start, $end))->array();
        $this->assertEquals(440000, end($excelRows)[18]);
    }

    public function test_accurate_search_finds_linked_payments_with_or_without_spaces(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['uang_jalans', 'pranota_uang_jalans', 'pembayaran_pranota_uang_jalans'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('nomor_accurate')->nullable();
                $table->softDeletes();
            });
        }
        Schema::create('pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('uang_jalan_id');
            $table->unsignedBigInteger('pranota_uang_jalan_id');
        });
        Schema::create('pembayaran_pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('pranota_uang_jalan_id');
            $table->unsignedBigInteger('pembayaran_pranota_uang_jalan_id');
        });
        DB::table('uang_jalans')->insert([['id' => 1], ['id' => 2]]);
        DB::table('pranota_uang_jalans')->insert(['id' => 1]);
        DB::table('pembayaran_pranota_uang_jalans')->insert(['id' => 1, 'nomor_accurate' => 'BTJ26 0900044']);
        DB::table('pranota_uang_jalan_items')->insert(['uang_jalan_id' => 1, 'pranota_uang_jalan_id' => 1]);
        DB::table('pembayaran_pranota_uang_jalan_items')->insert(['pranota_uang_jalan_id' => 1, 'pembayaran_pranota_uang_jalan_id' => 1]);
        $method = new \ReflectionMethod(ReportUangJalanController::class, 'filterNomorAccurate');
        foreach (['BTJ26 0900044', 'BTJ260900044', '0900044', 'NOT-FOUND'] as $search) {
            $query = UangJalan::whereHas('pranotaUangJalan.pembayaranPranotaUangJalans', function ($query) use ($method, $search) {
                $method->invoke(new ReportUangJalanController, $query, $search);
            });
            $this->assertSame($search === 'NOT-FOUND' ? [] : [1], $query->pluck('id')->all());
        }
    }
}
