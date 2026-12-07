<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Http\Controllers\RekapKendaraanController;
use Illuminate\Http\Request;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RekapKendaraanAccessTest extends TestCase
{
    public function test_recap_only_lists_tractor_heads(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi');
            $table->string('jenis')->nullable();
            $table->string('lokasi');
        });
        Schema::create('biaya_bensin', function (Blueprint $table) {
            $table->id();
            $table->integer('mobil_id')->nullable();
            $table->date('tanggal')->nullable();
            $table->decimal('liter', 12, 2)->default(0);
            $table->decimal('biaya', 15, 2)->default(0);
        });
        DB::table('mobils')->insert([
            ['nomor_polisi' => 'B 1001 AA', 'jenis' => 'TRACTOR HEAD', 'lokasi' => 'JKT'],
            ['nomor_polisi' => 'BP 1002 AA', 'jenis' => ' tractor head ', 'lokasi' => 'BTM'],
            ['nomor_polisi' => 'B 1003 AA', 'jenis' => 'CHASIS', 'lokasi' => 'JKT'],
        ]);
        $controller = app(RekapKendaraanController::class);
        DB::table('biaya_bensin')->insert([
            ['mobil_id' => 2],
            ['mobil_id' => 2],
            ['mobil_id' => 1],
            ['mobil_id' => null],
        ]);
        $request = Request::create('/rekap-kendaraan');
        $mobils = $controller->index($request)->getData()['mobils'];
        $this->assertSame(2, $mobils->total());
        $this->assertSame(['B 1001 AA', 'BP 1002 AA'], $mobils->pluck('nomor_polisi')->all());
        $this->assertEquals(2, $mobils->firstWhere('id', 2)->total_transaksi_bbm);
        $this->assertEquals(0, $mobils->firstWhere('id', 1)->total_transaksi_bbm);
        DB::table('biaya_bensin')->where('id', 1)->update(['tanggal' => '2026-12-01']);
        DB::table('biaya_bensin')->where('id', 2)->update(['tanggal' => '2026-12-07']);
        foreach ([
            ['start_date' => '2026-12-01', 'end_date' => '2026-12-01'],
            ['start_date' => '2026-12-07'],
            ['end_date' => '2026-12-01'],
        ] as $dates) {
            $dated = $controller->index(Request::create('/rekap-kendaraan', 'GET', $dates))->getData()['mobils'];
            $this->assertEquals(1, $dated->firstWhere('id', 2)->total_transaksi_bbm);
            $this->assertSame(2, $dated->total());
        }

        foreach (['BTM' => 'BP 1002 AA', 'JKT' => 'B 1001 AA'] as $lokasi => $plate) {
            $filtered = $controller->index(Request::create('/rekap-kendaraan', 'GET', ['lokasi' => $lokasi]))->getData()['mobils'];
            $this->assertSame([$plate], $filtered->pluck('nomor_polisi')->all());
        }

        $request->setUserResolver(fn () => (object) ['karyawan' => (object) ['cabang' => 'BTM']]);
        $detail = $controller->bbm(
            Request::create('/rekap-kendaraan/2/bbm', 'GET', ['start_date' => '2026-12-07', 'end_date' => '2026-12-07']),
            \App\Models\Mobil::findOrFail(2)
        )->getData()['items'];
        $this->assertSame(1, $detail->total());
        $this->assertEquals(2, $detail->first()->mobil_id);
        $this->assertEquals(2, $detail->first()->id);
        $mobils = $controller->index($request)->getData()['mobils'];
        $this->assertSame(['BP 1002 AA'], $mobils->pluck('nomor_polisi')->all());
    }

    public function test_permission_survives_user_access_matrix_round_trip(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        $id = DB::table('permissions')->insertGetId(['name' => 'rekap-kendaraan-view']);
        $controller = app(UserController::class);
        $matrix = $controller->testConvertPermissionsToMatrix(['rekap-kendaraan-view']);

        $this->assertTrue($matrix['rekap-kendaraan']['view']);
        $this->assertContains($id, $controller->testConvertMatrixPermissionsToIds($matrix));
        $this->assertNotContains($id, $controller->testConvertMatrixPermissionsToIds(['rekap-kendaraan' => ['view' => false]]));
    }

    public function test_vehicle_recap_route_requires_its_own_permission(): void
    {
        $route = Route::getRoutes()->getByName('rekap-kendaraan.index');

        $this->assertNotNull($route);
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('can:rekap-kendaraan-view', $route->gatherMiddleware());
        $this->assertContains('can:rekap-kendaraan-view', Route::getRoutes()->getByName('rekap-kendaraan.bbm')->gatherMiddleware());
    }
}
