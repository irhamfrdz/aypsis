<?php

namespace Tests\Feature;

use App\Http\Controllers\StockBanController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockBanOtherUsageReportTest extends TestCase
{
    public function test_report_filters_other_goods_and_print_includes_all_rows(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi');
        });
        Schema::create('stock_ban_usage_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mobil_id');
            $table->date('tanggal_digunakan');
        });
        Schema::create('nama_stock_bans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->softDeletes();
        });
        foreach (['stock_ban_dalams', 'stock_ring_velgs', 'stock_velgs'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('nama_stock_ban_id');
                $table->string('ukuran')->nullable();
                $table->string('type')->nullable();
                $table->softDeletes();
            });
        }
        Schema::create('stock_ban_dalam_usages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mobil_id');
            $table->unsignedBigInteger('stock_ban_dalam_id')->nullable();
            $table->unsignedBigInteger('penerima_id')->nullable();
            $table->date('tanggal_digunakan')->nullable();
            $table->date('tanggal_keluar');
            $table->integer('qty');
            $table->text('keterangan')->nullable();
        });
        DB::table('mobils')->insert(['id' => 1, 'nomor_polisi' => 'B 1234 ABC']);
        DB::table('nama_stock_bans')->insert([['id' => 1, 'nama' => 'CAT PUTIH'], ['id' => 2, 'nama' => 'VELG LOBANG 8']]);
        DB::table('stock_ban_dalams')->insert(['id' => 1, 'nama_stock_ban_id' => 1, 'type' => 'KALENG', 'deleted_at' => '2026-12-20']);
        DB::table('stock_velgs')->insert(['id' => 1, 'nama_stock_ban_id' => 2, 'type' => 'PCS']);
        $usage = ['mobil_id' => 1, 'stock_ban_dalam_id' => 1, 'tanggal_keluar' => '2026-12-01', 'qty' => 2];
        for ($i = 0; $i < 26; $i++) {
            DB::table('stock_ban_dalam_usages')->insert($usage);
        }
        DB::table('stock_ban_dalam_usages')->insert(array_merge($usage, ['stock_ban_dalam_id' => null, 'keterangan' => '[Velg ID: 1] Dipasang']));
        DB::table('stock_ban_dalam_usages')->insert(array_merge($usage, ['mobil_id' => 2]));
        DB::table('stock_ban_dalam_usages')->insert(array_merge($usage, ['tanggal_keluar' => '2026-11-30']));
        // The explicit usage date takes precedence over the outbound date.
        DB::table('stock_ban_dalam_usages')->insert(array_merge($usage, ['tanggal_digunakan' => '2027-01-01']));
        $request = Request::create('/', 'GET', ['unit' => 1, 'start_date' => '2026-12-01', 'end_date' => '2026-12-01']);
        $route = new Route('GET', '/', []);
        $route->name('stock-ban.pemakaian.hasil');
        $request->setRouteResolver(fn () => $route);
        $controller = new StockBanController;
        $data = $controller->hasilPemakaian($request)->getData();
        $this->assertSame(27, $data['otherItems']->total());
        $this->assertCount(25, $data['otherItems']);
        $this->assertSame('VELG LOBANG 8', $data['otherItems']->first()->nama_barang);
        $this->assertSame('CAT PUTIH', $data['otherItems'][1]->nama_barang);
        $this->assertSame('KALENG', $data['otherItems'][1]->satuan_barang);
        $route->setAction(['as' => 'stock-ban.pemakaian.print']);
        $data = $controller->hasilPemakaian($request)->getData();
        $this->assertCount(27, $data['otherItems']);
    }
}

