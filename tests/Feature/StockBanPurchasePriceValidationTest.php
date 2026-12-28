<?php

namespace Tests\Feature;

use App\Http\Controllers\StockBanController;
use App\Http\Controllers\StockBanLuarBatamController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockBanPurchasePriceValidationTest extends TestCase
{
    public function test_create_and_edit_require_a_positive_purchase_price_for_all_stock_types(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Schema::create('nama_stock_bans', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->softDeletes();
        });
        foreach (['BAN LUAR', 'BAN DALAM', 'RING VELG', 'VELG'] as $id => $name) {
            DB::table('nama_stock_bans')->insert(['id' => $id + 1, 'nama' => $name]);
        }
        foreach (['stock_bans', 'stock_ban_luar_batams', 'stock_ban_dalams', 'stock_ring_velgs', 'stock_velgs'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->decimal('harga_beli', 15, 2)->nullable();
                $table->softDeletes();
            });
            DB::table($name)->insert(['id' => 1, 'harga_beli' => 0]);
        }

        $controller = new StockBanController;
        $batam = new StockBanLuarBatamController;
        $actions = [];
        foreach ([1, 2, 3, 4] as $masterId) {
            $actions[] = fn ($payload) => $controller->store(Request::create('/', 'POST', ['nama_stock_ban_id' => $masterId] + $payload));
        }
        $actions[] = fn ($payload) => $controller->update(Request::create('/', 'PUT', $payload), 1);
        foreach (['ban-dalam', 'ring-velg', 'velg'] as $type) {
            $actions[] = fn ($payload) => $controller->updateStockLain(Request::create('/', 'PUT', $payload), $type, 1);
        }
        $actions[] = fn ($payload) => $batam->store(Request::create('/', 'POST', $payload));
        $actions[] = fn ($payload) => $batam->update(Request::create('/', 'PUT', $payload), 1);

        foreach ($actions as $action) {
            foreach ([[], ['harga_beli' => null], ['harga_beli' => ''], ['harga_beli' => 0], ['harga_beli' => -1], ['harga_beli' => 'abc'], ['harga_beli' => '0.01'], ['harga_beli' => '315000']] as $payload) {
                try {
                    // Other required fields are omitted so positive prices can be
                    // validated without writing any stock records.
                    $action($payload);
                    $this->fail('Expected validation for the incomplete stock form.');
                } catch (ValidationException $exception) {
                    $validPrice = in_array($payload['harga_beli'] ?? null, ['0.01', '315000'], true);
                    $this->assertSame(! $validPrice, array_key_exists('harga_beli', $exception->errors()));
                }
            }
        }
    }
}
