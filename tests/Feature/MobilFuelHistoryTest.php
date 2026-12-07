<?php

namespace Tests\Feature;

use App\Http\Controllers\MobilController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MobilFuelHistoryTest extends TestCase
{
    public function test_fuel_summary_and_history_follow_vehicle_and_date_range(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_11_10_020000_create_pemakaian_ban_table.php'))->up();
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi');
        });
        Schema::create('biaya_bensin', function (Blueprint $table) {
            $table->id();
            $table->integer('mobil_id');
            $table->date('tanggal');
            $table->decimal('liter', 12, 2);
            $table->decimal('biaya', 15, 2);
        });
        DB::table('mobils')->insert(['id' => 1, 'nomor_polisi' => 'BP8928YU']);
        foreach ([['ban', 1, 2, null], ['velg', 1, 3, null], ['ban', 2, 10, null], ['ban', 1, 5, '2026-11-02']] as [$kind, $vehicle, $qty, $deleted]) {
            DB::table('pemakaian_ban')->insert([
                'stock_table' => 'stock_bans', 'stock_id' => 1, 'jenis_komponen' => $kind,
                'nama_barang' => $kind,
                'mobil_id' => $vehicle, 'qty' => $qty, 'tanggal_digunakan' => '2026-11-01', 'deleted_at' => $deleted,
            ]);
        }
        DB::table('biaya_bensin')->insert([
            ['mobil_id' => 1, 'tanggal' => '2026-11-01', 'liter' => 50, 'biaya' => 500000],
            ['mobil_id' => 1, 'tanggal' => '2026-12-01', 'liter' => 60, 'biaya' => 600000],
            ['mobil_id' => 2, 'tanggal' => '2026-11-01', 'liter' => 100, 'biaya' => 1000000],
        ]);
        $data = app(MobilController::class)->show(1)->getData();
        $this->assertEquals(2, $data['bbmSummary']->total_transaksi);
        $this->assertEquals(110, $data['bbmSummary']->total_liter);
        $this->assertEquals(1100000, $data['bbmSummary']->total_biaya);
        $this->assertEquals(2, $data['tireSummary']->total_transaksi);
        $this->assertEquals(2, $data['tireSummary']->total_ban);
        $this->assertEquals(3, $data['tireSummary']->total_velg);
        $this->assertCount(2, $data['tireItems']);

        $this->app->instance('request', Request::create('/', 'GET', ['start_date' => '2026-11-01', 'end_date' => '2026-11-01']));
        $data = app(MobilController::class)->show(1)->getData();
        $this->assertEquals(1, $data['bbmSummary']->total_transaksi);
        $this->assertEquals(50, $data['bbmSummary']->total_liter);
        $this->assertEquals(500000, $data['bbmSummary']->total_biaya);
        $this->assertSame([1], $data['bbmItems']->pluck('id')->all());
        $this->app->instance('request', Request::create('/', 'GET', ['tire_start_date' => '2026-12-01']));
        $data = app(MobilController::class)->show(1)->getData();
        $this->assertEquals(0, $data['tireSummary']->total_transaksi);
        $this->assertEquals(0, $data['tireSummary']->total_ban);
        $this->assertEquals(0, $data['tireSummary']->total_velg);
        DB::table('pemakaian_ban')->where('jenis_komponen', 'velg')->update(['ukuran' => '8']);
        foreach (['ban_dalam', 'ban_perut', 'ring_velg', 'velg'] as $kind) {
            DB::table('pemakaian_ban')->insert([
                'stock_table' => 'stock_velgs', 'stock_id' => 2, 'nama_barang' => $kind,
                'jenis_komponen' => $kind, 'mobil_id' => 1, 'qty' => 1,
                'ukuran' => '10', 'tanggal_digunakan' => '2026-11-01',
            ]);
        }
        foreach (['ban_all' => 3, 'ban' => 1, 'ban_dalam' => 1, 'ban_perut' => 1, 'velg_all' => 3, 'ring_velg' => 1, 'velg_8' => 1, 'velg_10' => 1] as $component => $count) {
            $this->app->instance('request', Request::create('/', 'GET', ['tire_component' => $component]));
            $filtered = app(MobilController::class)->show(1)->getData();
            $this->assertEquals($count, $filtered['tireSummary']->total_transaksi, $component);
            $this->assertSame($count, $filtered['tireItems']->total(), $component);
        }
    }
}
