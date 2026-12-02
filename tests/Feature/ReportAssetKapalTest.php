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
            $table->softDeletes();
        });
        DB::table('master_kapals')->insert(['id' => 1, 'nama_kapal' => 'KM TEST']);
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
        $request = Request::create('/', 'GET', ['tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31']);
        $data = app(ReportAssetKapalController::class)->view($request)->getData();
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $key) {
            $this->assertSame(2, $data[$key]->total());
            $this->assertSame([1, 2], $data[$key]->pluck('id')->all());
        }
        $this->assertSame('amprahan_page', $data['amprahans']->getPageName());
        $this->assertSame('ban_page', $data['bans']->getPageName());
        $this->assertSame('pembayaran_page', $data['pembayarans']->getPageName());
        $html = view('report.asset-kapal._sources', $data)->render();
        $this->assertStringContainsString('Stock Amprahan', $html);
        $this->assertStringContainsString('Stock Ban', $html);
        $this->assertStringContainsString('Pembayaran Aktivitas Lain', $html);
    }
}
