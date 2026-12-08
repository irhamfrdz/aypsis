<?php

namespace Tests\Feature;

use App\Http\Controllers\StockAmprahanController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockAmprahanPurchaseValuationTest extends TestCase
{
    public function test_master_type_filters_purchases_without_changing_pranota_period_or_location(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('master_nama_barang_amprahans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_barang');
        });
        Schema::create('stock_amprahans', function (Blueprint $table) {
            $table->id();
            $table->integer('master_nama_barang_amprahan_id');
            $table->integer('vendor_amprahan_id')->nullable();
            $table->string('nama_barang');
            $table->string('lokasi');
            $table->date('tanggal_beli');
            $table->integer('jumlah');
            $table->integer('harga_satuan');
            $table->timestamps();
        });
        Schema::create('stock_amprahan_usages', function (Blueprint $table) {
            $table->id();
            $table->integer('stock_amprahan_id');
            $table->integer('jumlah');
            $table->softDeletes();
        });
        Schema::create('pranota_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota');
            $table->date('tanggal_pranota');
            $table->text('items');
        });
        DB::table('master_nama_barang_amprahans')->insert([['id' => 1, 'nama_barang' => 'Ban'], ['id' => 2, 'nama_barang' => 'Oli']]);
        foreach ([[1, 1, 'BATAM'], [2, 2, 'BATAM'], [3, 1, 'JAKARTA'], [4, 1, 'BATAM']] as [$id, $type, $location]) {
            DB::table('stock_amprahans')->insert(['id' => $id, 'master_nama_barang_amprahan_id' => $type, 'nama_barang' => 'Barang '.$id, 'lokasi' => $location, 'tanggal_beli' => '2026-10-01', 'jumlah' => 2, 'harga_satuan' => 10000]);
        }
        DB::table('pranota_stocks')->insert([
            ['nomor_pranota' => 'P001', 'tanggal_pranota' => '2026-11-01', 'items' => json_encode([['id' => 1], ['id' => 2], ['id' => 3]])],
            ['nomor_pranota' => 'P002', 'tanggal_pranota' => '2026-12-01', 'items' => json_encode([['id' => 4]])],
        ]);
        $params = ['from_date' => '2026-11-01', 'to_date' => '2026-11-30', 'lokasi' => 'BATAM'];
        $controller = app(StockAmprahanController::class);
        $all = $controller->valuasiPembelianPrint(Request::create('/', 'GET', $params))->getData();
        $this->assertCount(2, $all['purchases']);
        $this->assertSame('Semua Master/Type', $all['masterTypeName']);
        $view = $controller->valuasiPembelianPrint(Request::create('/', 'GET', $params + ['master_nama_barang_amprahan_id' => 1]));
        $data = $view->getData();
        $this->assertSame([1], $data['purchases']->modelKeys());
        $this->assertSame('Ban', $data['masterTypeName']);
        $this->assertSame(['P001'], array_values($data['pranotaNumbersByStockId'][1]));
        $html = $view->render();
        $this->assertStringContainsString(': Ban', $html);
        $this->assertStringContainsString('Barang 1', $html);
        $this->assertStringNotContainsString('Barang 2', $html);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $controller->valuasiPembelianPrint(Request::create('/', 'GET', $params + ['master_nama_barang_amprahan_id' => 999]));
    }
}
