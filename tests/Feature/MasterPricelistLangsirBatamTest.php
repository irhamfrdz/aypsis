<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterPricelistLangsirBatamController;
use App\Models\MasterPricelistLangsirBatam;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MasterPricelistLangsirBatamTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description');
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_17_190000_create_master_pricelist_langsir_batams_table.php'))->up();
    }

    public function test_migration_preserves_existing_tariffs_and_route_permissions(): void
    {
        $tariffs = MasterPricelistLangsirBatam::activeTariffs();
        $this->assertCount(7, $tariffs);
        $this->assertSame(40000, MasterPricelistLangsirBatam::resolveTariff($tariffs, 'Srimas', 'pelabuhan', '20 FT', 'full', false));
        $this->assertSame(45000, MasterPricelistLangsirBatam::resolveTariff($tariffs, 'PELABUHAN', 'SRIMAS', '40', 'EMPTY', false));
        $this->assertSame(60000, MasterPricelistLangsirBatam::resolveTariff($tariffs, 'PELABUHAN', 'SRIMAS', '40FT', 'FULL', false, 'TPK/RTG'));
        $this->assertSame(50000, MasterPricelistLangsirBatam::resolveTariff($tariffs, 'TPK/RTG', 'SRIMAS', '20FT', 'FULL', false));
        $this->assertSame(20000, MasterPricelistLangsirBatam::resolveTariff($tariffs, null, null, '45FT', 'EMPTY', true));
        $this->assertNull(MasterPricelistLangsirBatam::resolveTariff($tariffs, 'TPK/RTG', 'SRIMAS', '20FT', 'EMPTY', false));
        $this->assertDatabaseCount('permissions', 4);
        $this->assertContains('can:master-pricelist-langsir-batam-create', Route::getRoutes()->getByName('master.pricelist-langsir-batam.store')->gatherMiddleware());
        $this->assertNotContains('can:master-pricelist-langsir-batam-delete', Route::getRoutes()->getByName('master.pricelist-langsir-batam.store')->gatherMiddleware());
    }

    public function test_master_can_change_tariff_and_reject_duplicate_reverse_route(): void
    {
        $controller = new MasterPricelistLangsirBatamController;
        $data = ['mode' => 'RUTE', 'dari' => 'Gudang B', 'ke' => 'Gudang A', 'size' => '20FT', 'status_kontainer' => 'FULL', 'tarif' => 75000, 'status' => 'aktif'];
        MasterPricelistLangsirBatam::withoutEvents(fn () => $controller->store(Request::create('/', 'POST', $data)));
        $item = MasterPricelistLangsirBatam::where('dari', 'GUDANG A')->firstOrFail();
        $this->assertSame(75000, $item->tarif);
        try {
            MasterPricelistLangsirBatam::withoutEvents(fn () => $controller->store(Request::create('/', 'POST', array_replace($data, ['dari' => 'GUDANG A', 'ke' => 'GUDANG B']))));
            $this->fail('Duplicate reverse route accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status_kontainer', $exception->errors());
        }

        MasterPricelistLangsirBatam::withoutEvents(fn () => $controller->update(Request::create('/', 'PUT', array_replace($data, ['tarif' => 85000])), $item));
        $this->assertSame(85000, MasterPricelistLangsirBatam::resolveTariff(MasterPricelistLangsirBatam::activeTariffs(), 'Gudang A', 'Gudang B', '20FT', 'FULL', false));
        MasterPricelistLangsirBatam::withoutEvents(fn () => $controller->update(Request::create('/', 'PUT', array_replace($data, ['status' => 'non-aktif'])), $item));
        $this->assertNull(MasterPricelistLangsirBatam::resolveTariff(MasterPricelistLangsirBatam::activeTariffs(), 'Gudang A', 'Gudang B', '20FT', 'FULL', false));
        MasterPricelistLangsirBatam::withoutEvents(fn () => $controller->destroy($item));
        $this->assertDatabaseMissing('master_pricelist_langsir_batams', ['id' => $item->id]);
    }
}
