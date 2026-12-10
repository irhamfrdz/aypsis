<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterKapalController;
use App\Models\MasterKapal;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterKapalAmprahanTest extends TestCase
{
    public function test_ship_usage_excludes_other_ships_and_deleted_rows_and_filters_dates_and_categories(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('master_nama_barang_amprahans', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->string('nama_barang')->nullable();
        });
        Schema::create('stock_amprahans', function (Blueprint $table) {
            $table->id();
            $table->integer('master_nama_barang_amprahan_id')->nullable();
            foreach (['nama_barang', 'type_barang', 'satuan', 'nomor_bukti'] as $field) $table->string($field)->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->string('jenis_transaksi')->default('PEMBELIAN BARANG');
            $table->string('kategori_utama')->default('Ban, Velg & Roda');
        });
        Schema::create('stock_amprahan_usages', function (Blueprint $table) {
            $table->id();
            $table->integer('stock_amprahan_id');
            $table->integer('kapal_id');
            $table->string('nomor_voyage')->nullable();
            $table->date('tanggal_pengambilan');
            $table->decimal('jumlah', 12, 2);
            $table->string('keterangan')->nullable();
            $table->softDeletes();
        });
        DB::table('master_nama_barang_amprahans')->insert(['id' => 1, 'kategori' => 'ban-velg', 'nama_barang' => 'Master Ban']);
        DB::table('stock_amprahans')->insert([
            ['id' => 1, 'master_nama_barang_amprahan_id' => 1, 'nama_barang' => 'Ban Kapal', 'harga_satuan' => 100000],
            ['id' => 2, 'master_nama_barang_amprahan_id' => null, 'nama_barang' => 'Barang Lain', 'harga_satuan' => 50000],
        ]);
        DB::table('stock_amprahans')->where('id', 2)->update(['jenis_transaksi' => 'OPERASIONAL']);
        foreach ([[1, 1, '2026-11-01', null], [1, 2, '2026-11-01', null], [1, 1, '2026-11-01', '2026-11-02'], [1, 1, '2026-12-01', null], [2, 1, '2026-11-01', null]] as [$stock, $ship, $date, $deleted]) {
            DB::table('stock_amprahan_usages')->insert(['stock_amprahan_id' => $stock, 'kapal_id' => $ship, 'tanggal_pengambilan' => $date, 'jumlah' => 2, 'deleted_at' => $deleted, 'nomor_voyage' => 'V001']);
        }
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->integer('kapal_id');
            $table->string('kode_asset');
            $table->softDeletes();
        });
        $ship = new MasterKapal(['nama_kapal' => 'Kapal Uji']);
        $ship->id = 1;
        $ship->setRelation('assets', collect());
        $data = app(MasterKapalController::class)->show($ship)->getData();
        $this->assertEquals(3, $data['amprahanSummary']->total_transaksi);
        $this->assertEquals(500000, $data['amprahanSummary']->total_biaya);
        $this->assertEquals(100000, $data['amprahanGroups']['OPERASIONAL']->total_biaya);
        $this->app->instance('request', Request::create('/master-kapal/1', 'GET', ['tab' => 'amprahan', 'amprahan_category' => 'PEMBELIAN BARANG', 'amprahan_start_date' => '2026-11-01', 'amprahan_end_date' => '2026-11-30']));
        $data = app(MasterKapalController::class)->show($ship)->getData();
        $this->assertEquals(1, $data['amprahanSummary']->total_transaksi);
        $this->assertEquals(200000, $data['amprahanSummary']->total_biaya);
        $this->assertCount(1, $data['amprahanItems']);
        $this->assertCount(2, $data['amprahanGroups']);
        $html = view('master-kapal._amprahan', array_merge($data, ['errors' => new \Illuminate\Support\ViewErrorBag]))->render();
        $this->assertStringContainsString('Kapal Uji', $html);
        $this->assertStringContainsString('V001', $html);
        $this->assertStringContainsString('Rp 200.000', $html);
        $this->assertStringContainsString('/master-kapal/1', $html);
        app('blade.compiler')->compile(view()->getFinder()->find('master-kapal.show'));
        $this->assertFileExists(app('blade.compiler')->getCompiledPath(view()->getFinder()->find('master-kapal.show')));
        DB::table('master_nama_barang_amprahans')->insert(['id' => 2, 'kategori' => 'ban-velg', 'nama_barang' => 'Master Velg']);
        DB::table('stock_amprahans')->insert(['id' => 3, 'master_nama_barang_amprahan_id' => 2, 'nama_barang' => 'Velg Uji', 'harga_satuan' => 10000, 'kategori_utama' => 'Mesin & Peralatan']);
        DB::table('stock_amprahan_usages')->insert(['stock_amprahan_id' => 3, 'kapal_id' => 1, 'jumlah' => 1, 'tanggal_pengambilan' => '2026-11-02']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'PEMBELIAN BARANG', 'amprahan_main_category' => 'Ban, Velg & Roda', 'amprahan_start_date' => '2026-11-01', 'amprahan_end_date' => '2026-11-30']));
        $typed = app(MasterKapalController::class)->show($ship)->getData();
        $this->assertCount(2, $typed['amprahanMainCategories']);
        $this->assertEquals(1, $typed['amprahanSummary']->total_transaksi);
        $this->assertEquals('Ban, Velg & Roda', $typed['amprahanItems']->first()->kategori_utama);
        $this->assertEquals(10000, $typed['amprahanMainCategories']->firstWhere('kategori_utama', 'Mesin & Peralatan')->total_biaya);
        $html = view('master-kapal._amprahan', array_merge($typed, ['errors' => new \Illuminate\Support\ViewErrorBag]))->render();
        $this->assertStringContainsString('Mesin &amp; Peralatan', $html);
        $this->assertStringNotContainsString('Velg Uji', $html);
        $this->assertStringContainsString('amprahan_main_category=', $html);
        $this->assertStringContainsString('name="amprahan_main_category" value="Ban, Velg &amp; Roda"', $html);
        $this->assertStringNotContainsString('Master/Type', $html);
        $this->assertSame(['OPERASIONAL', 'PEMBELIAN BARANG', 'JASA PERBAIKAN'], array_keys($typed['amprahanCategories']));
        DB::table('stock_amprahans')->where('id', 3)->update(['jenis_transaksi' => 'Perbaikan/Jasa']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'JASA PERBAIKAN']));
        $repairs = app(MasterKapalController::class)->show($ship)->getData();
        $this->assertEquals(10000, $repairs['amprahanSummary']->total_biaya);
        $this->assertCount(0, $repairs['amprahanMainCategories']);
    }
}
