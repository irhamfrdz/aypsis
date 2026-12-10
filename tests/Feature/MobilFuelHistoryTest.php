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
        Schema::create('master_nama_barang_amprahans', function (Blueprint $table) {
            $table->id();
            $table->string('kategori')->nullable();
            $table->string('nama_barang')->nullable();
        });
        DB::table('master_nama_barang_amprahans')->insert(['id' => 1, 'kategori' => 'ban-velg', 'nama_barang' => 'Master Ban']);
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
            foreach (['stock_amprahan_id', 'kendaraan_id', 'truck_id', 'buntut_id'] as $field) $table->integer($field)->nullable();
            $table->date('tanggal_pengambilan');
            $table->decimal('jumlah', 12, 2);
            $table->string('keterangan')->nullable();
            $table->softDeletes();
        });
        DB::table('stock_amprahans')->insert(['id' => 1, 'nama_barang' => 'Ban Windforce', 'harga_satuan' => 3000000, 'master_nama_barang_amprahan_id' => 1]);
        DB::table('stock_amprahan_usages')->insert([
            ['stock_amprahan_id' => 1, 'kendaraan_id' => 1, 'truck_id' => 1, 'jumlah' => 2, 'tanggal_pengambilan' => '2026-11-01'],
            ['stock_amprahan_id' => 1, 'kendaraan_id' => 2, 'truck_id' => null, 'jumlah' => 1, 'tanggal_pengambilan' => '2026-11-01'],
        ]);
        foreach (['stock_bans', 'stock_velgs'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->decimal('harga_beli', 15, 2)->nullable();
            });
        }
        DB::table('stock_bans')->insert(['id' => 1, 'harga_beli' => 250000]);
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
        $this->assertEquals(1, $data['amprahanSummary']->total_transaksi);
        $this->assertEquals(6000000, $data['amprahanSummary']->total_biaya);
        $this->assertCount(1, $data['amprahanItems']);
        $this->assertEquals(6000000, $data['amprahanGroups']['PEMBELIAN BARANG']->total_biaya);
        $this->assertEquals(110, $data['bbmSummary']->total_liter);
        $this->assertEquals(1100000, $data['bbmSummary']->total_biaya);
        $this->assertEquals(2, $data['tireSummary']->total_transaksi);
        $this->assertEquals(2, $data['tireSummary']->total_ban);
        $this->assertEquals(3, $data['tireSummary']->total_velg);
        $this->assertCount(2, $data['tireItems']);
        $this->assertEquals(250000, $data['tireItems']->firstWhere('jenis_komponen', 'ban')->harga_satuan);
        $this->assertEquals(500000, $data['tireItems']->firstWhere('jenis_komponen', 'ban')->subtotal);
        $html = view('master-mobil._tires', array_merge($data, ['errors' => new \Illuminate\Support\ViewErrorBag]))->render();
        $this->assertStringContainsString('Rp 250.000', $html);
        $this->assertStringContainsString('Rp 500.000', $html);
        Schema::drop('stock_bans');
        $withoutStock = app(MobilController::class)->show(1)->getData();
        $this->assertCount(2, $withoutStock['tireItems']);
        $this->assertNull($withoutStock['tireItems']->first()->harga_satuan);
        Schema::create('stock_bans', function (Blueprint $table) {
            $table->id();
            $table->decimal('harga_beli', 15, 2)->nullable();
        });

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
        DB::table('stock_amprahan_usages')->insert(['stock_amprahan_id' => null, 'kendaraan_id' => 1, 'jumlah' => 1, 'tanggal_pengambilan' => '2026-12-01']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'PEMBELIAN BARANG']));
        $grouped = app(MobilController::class)->show(1)->getData();
        $this->assertEquals(1, $grouped['amprahanSummary']->total_transaksi);
        $this->assertEquals(6000000, $grouped['amprahanGroups']['PEMBELIAN BARANG']->total_biaya);
        $this->assertSame('PEMBELIAN BARANG', $grouped['amprahanItems']->first()->kategori);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_start_date' => '2026-12-01']));
        $dated = app(MobilController::class)->show(1)->getData();
        $this->assertFalse($dated['amprahanGroups']->has('PEMBELIAN BARANG'));
        $this->assertEquals(1, $dated['amprahanSummary']->total_transaksi);
        $this->assertStringContainsString('Kelompok Pemakaian', view('master-mobil._amprahan', array_merge($dated, ['errors' => new \Illuminate\Support\ViewErrorBag]))->render());
        DB::table('master_nama_barang_amprahans')->insert(['id' => 2, 'kategori' => 'ban-velg', 'nama_barang' => 'Master Velg']);
        DB::table('stock_amprahans')->insert(['id' => 3, 'master_nama_barang_amprahan_id' => 2, 'nama_barang' => 'Velg Uji', 'harga_satuan' => 10000, 'kategori_utama' => 'Mesin & Peralatan']);
        DB::table('stock_amprahan_usages')->insert(['stock_amprahan_id' => 3, 'kendaraan_id' => 1, 'jumlah' => 1, 'tanggal_pengambilan' => '2026-11-02']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'PEMBELIAN BARANG', 'amprahan_main_category' => 'Ban, Velg & Roda', 'amprahan_start_date' => '2026-11-01', 'amprahan_end_date' => '2026-11-30']));
        $typed = app(MobilController::class)->show(1)->getData();
        $this->assertCount(2, $typed['amprahanMainCategories']);
        $this->assertEquals(1, $typed['amprahanSummary']->total_transaksi);
        $this->assertEquals('Ban, Velg & Roda', $typed['amprahanItems']->first()->kategori_utama);
        $this->assertEquals(10000, $typed['amprahanMainCategories']->firstWhere('kategori_utama', 'Mesin & Peralatan')->total_biaya);
        $html = view('master-mobil._amprahan', array_merge($typed, ['errors' => new \Illuminate\Support\ViewErrorBag]))->render();
        $this->assertStringContainsString('Mesin &amp; Peralatan', $html);
        $this->assertStringNotContainsString('Velg Uji', $html);
        $this->assertStringContainsString('amprahan_main_category=', $html);
        $this->assertStringContainsString('name="amprahan_main_category" value="Ban, Velg &amp; Roda"', $html);
        $this->assertStringNotContainsString('Master/Type', $html);
        $this->assertSame(['OPERASIONAL', 'PEMBELIAN BARANG', 'JASA PERBAIKAN'], array_keys($typed['amprahanCategories']));
        DB::table('stock_amprahans')->where('id', 3)->update(['jenis_transaksi' => 'Perbaikan/Jasa']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'JASA PERBAIKAN']));
        $repairs = app(MobilController::class)->show(1)->getData();
        $this->assertEquals(10000, $repairs['amprahanSummary']->total_biaya);
        $this->assertSame('Velg Uji', $repairs['amprahanItems']->first()->nama_barang);
        $this->assertCount(1, $repairs['amprahanItems']);
        $this->assertCount(0, $repairs['amprahanMainCategories']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'PEMBELIAN BARANG']));
        $purchases = app(MobilController::class)->show(1)->getData();
        $this->assertCount(1, $purchases['amprahanMainCategories']);
        $this->assertEquals(6000000, $purchases['amprahanSummary']->total_biaya);
        DB::table('stock_amprahans')->where('id', 3)->update(['jenis_transaksi' => 'OPERASIONAL']);
        $this->app->instance('request', Request::create('/', 'GET', ['amprahan_category' => 'OPERASIONAL', 'amprahan_start_date' => '2026-11-03']));
        $this->assertEquals(0, app(MobilController::class)->show(1)->getData()['amprahanSummary']->total_transaksi);
    }
}
