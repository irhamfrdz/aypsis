<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportAssetKapalController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportAssetKapalTest extends TestCase
{
    public function test_report_filters_each_source_by_its_date_and_ship_or_voyage(): void
    {
        foreach (['assets', 'stock_amprahan_usages', 'stock_bans', 'pembayaran_aktivitas_lains'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->unsignedBigInteger('kapal_id')->nullable();
                $table->string('nomor_voyage')->nullable();
                $table->softDeletes();
                if ($name === 'assets') {
                    $table->string('lokasi');
                    $table->date('tanggal_perolehan');
                } elseif ($name === 'stock_amprahan_usages') {
                    $table->unsignedBigInteger('stock_amprahan_id')->nullable();
                    $table->date('tanggal_pengambilan');
                } elseif ($name === 'stock_bans') {
                    $table->unsignedBigInteger('nama_stock_ban_id')->nullable();
                    $table->date('tanggal_kirim');
                } else {
                    $table->date('tanggal');
                }
            });
        }
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('pelayaran');
            $table->softDeletes();
        });
        DB::table('master_kapals')->insert([
            ['id' => 1, 'nama_kapal' => 'KM TEST', 'pelayaran' => 'PT. ALEXINDO YAKIN PRIMA'],
            ['id' => 2, 'nama_kapal' => 'KM OTHER', 'pelayaran' => 'PERUSAHAAN LAIN'],
            ['id' => 3, 'nama_kapal' => 'KM SECOND', 'pelayaran' => 'pt alexindo yakinprima'],
        ]);
        foreach (['bls' => 'no_voyage', 'pergerakan_kapal' => 'voyage'] as $table => $column) {
            Schema::create($table, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
                $table->string('nama_kapal');
            });
            DB::table($table)->insert([$column => 'TESTPJ26', 'nama_kapal' => 'KM. TEST']);
            DB::table($table)->insert([$column => 'OTHERPJ26', 'nama_kapal' => 'KM OTHER']);
        }
        $dates = ['assets' => 'tanggal_perolehan', 'stock_amprahan_usages' => 'tanggal_pengambilan',
            'stock_bans' => 'tanggal_kirim', 'pembayaran_aktivitas_lains' => 'tanggal'];
        foreach ($dates as $table => $date) {
            foreach (['2026-12-01', '2026-12-31', '2026-11-30', '2027-01-01'] as $day) {
                $row = [$date => $day, 'kapal_id' => 1, 'nomor_voyage' => 'TESTPJ26'];
                if ($table === 'assets') $row['lokasi'] = 'Di kapal';
                DB::table($table)->insert($row);
            }
            $row = [$date => '2026-12-15'];
            if ($table === 'assets') $row['lokasi'] = 'Jakarta';
            DB::table($table)->insert($row);
        }
        foreach ($dates as $table => $date) {
            $row = [$date => '2026-12-10', 'kapal_id' => 2, 'nomor_voyage' => 'OTHERPJ26'];
            if ($table === 'assets') $row['lokasi'] = 'Di kapal';
            DB::table($table)->insert($row);
        }
        DB::table('bls')->insert(['no_voyage' => 'AMBIGUOUS', 'nama_kapal' => 'KM TEST']);
        DB::table('pergerakan_kapal')->insert(['voyage' => 'AMBIGUOUS', 'nama_kapal' => 'KM OTHER']);
        DB::table('pembayaran_aktivitas_lains')->insert(['tanggal' => '2026-12-10', 'nomor_voyage' => 'AMBIGUOUS']);
        $request = Request::create('/', 'GET', ['tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31']);
        $data = app(ReportAssetKapalController::class)->view($request)->getData();
        $this->assertSame([3, 1], $data['shipSections']->pluck('kapal.id')->all());
        $section = $data['shipSections']->firstWhere('kapal.id', 1);
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $key) {
            $this->assertCount(2, $section[$key]);
            $this->assertSame([1, 2], $section[$key]->pluck('id')->all());
        }
        $empty = $data['shipSections']->firstWhere('kapal.id', 3);
        $this->assertTrue($empty['assets']->isEmpty());
        $this->assertTrue($empty['pembayarans']->isEmpty());
        $html = view('report.asset-kapal._items', $section)->render();
        $this->assertStringContainsString('Stock Amprahan', $html);
        $this->assertStringContainsString('Stock Ban', $html);
        $this->assertStringContainsString('Pembayaran Aktivitas Lain', $html);
        $this->assertStringNotContainsString('OTHERPJ26', $html);
        $this->assertStringNotContainsString('AMBIGUOUS', $html);
        $this->assertStringContainsString('Master Asset Kapal', $html);
        $this->assertSame(1, substr_count($html, '<table '));
        $this->assertSame(8, substr_count($html, '<td class="px-4 py-3 whitespace-nowrap">'));
        $emptyHtml = view('report.asset-kapal._items', $empty)->render();
        $this->assertSame(1, substr_count($emptyHtml, 'Tidak ada data pada rentang tanggal ini.'));
    }
}
