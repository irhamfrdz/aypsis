<?php

namespace Tests\Feature;

use App\Http\Controllers\ObPalkaPipaController;
use App\Models\ObPalkaPipa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ObPalkaPipaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2026_12_30_120000_create_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_12_30_130000_remove_ship_and_voyage_from_ob_palka_pipas_table.php'))->up();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'tanggal' => '2026-12-30', 'jenis' => 'palka',
            'nama_supir' => 'Supir Uji', 'nomor_polisi' => 'b 1234 ab',
            'asal' => 'Pelabuhan', 'tujuan' => 'Gudang', 'jumlah' => '2.50', 'tarif' => '20000',
            'keterangan' => 'Pengantaran palka', 'total' => 1,
        ], $overrides);
    }

    public function test_crud_persists_fields_calculates_total_and_soft_deletes(): void
    {
        $user = new User;
        $user->forceFill(['id' => 99]);
        $this->actingAs($user);
        $controller = new ObPalkaPipaController;
        $response = $controller->store(Request::create('/', 'POST', $this->payload()));
        $this->assertSame(route('ob-palka-pipa.index'), $response->getTargetUrl());
        $record = ObPalkaPipa::sole();
        $this->assertSame('50000.00', $record->total);
        $this->assertSame('2.50', $record->jumlah);
        $this->assertSame('20000.00', $record->tarif);
        $this->assertSame('B 1234 AB', $record->nomor_polisi);
        $this->assertSame('2026-12-30', $record->tanggal->format('Y-m-d'));
        $this->assertSame(99, $record->created_by);
        $this->assertFalse(Schema::hasColumn('ob_palka_pipas', 'nama_kapal'));
        $this->assertFalse(Schema::hasColumn('ob_palka_pipas', 'no_voyage'));
        $this->assertSame('Supir Uji', $record->nama_supir);
        $this->assertSame('Pelabuhan', $record->asal);
        $this->assertSame('Gudang', $record->tujuan);
        $this->assertSame($record->id, $controller->edit($record)->getData()['record']->id);
        $controller->update(Request::create('/', 'PUT', $this->payload(['jenis' => 'pipa', 'jumlah' => 3, 'tarif' => '15000.50', 'created_by' => 1])), $record);
        $this->assertSame('45001.50', $record->fresh()->total);
        $this->assertSame('pipa', $record->fresh()->jenis);
        $this->assertSame(99, $record->fresh()->created_by);
        $controller->destroy($record);
        $this->assertSame(0, ObPalkaPipa::count());
        $this->assertNotNull(ObPalkaPipa::withTrashed()->sole()->deleted_at);
    }

    public function test_invalid_values_are_rejected_before_saving(): void
    {
        foreach ([['jenis' => 'lain'], ['jumlah' => 0], ['tarif' => -1], ['jumlah' => '1.001'], ['nama_supir' => ''], ['jumlah' => 9999999999, 'tarif' => 9999999999999]] as $invalid) {
            try {
                (new ObPalkaPipaController)->store(Request::create('/', 'POST', $this->payload($invalid)));
                $this->fail('Invalid OB data must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, ObPalkaPipa::count());
    }

    public function test_removing_ship_columns_preserves_existing_job_and_cost_data(): void
    {
        $migration = require database_path('migrations/2026_12_30_130000_remove_ship_and_voyage_from_ob_palka_pipas_table.php');
        $migration->down();
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload(['nama_kapal' => 'IGNORED', 'no_voyage' => 'IGNORED'])));
        $record = ObPalkaPipa::sole();
        $this->assertNull($record->nama_kapal);
        $this->assertNull($record->no_voyage);
        DB::table('ob_palka_pipas')->where('id', $record->id)->update(['nama_kapal' => 'KM UJI', 'no_voyage' => 'V001']);
        $migration->up();
        $this->assertFalse(Schema::hasColumn('ob_palka_pipas', 'nama_kapal'));
        $this->assertFalse(Schema::hasColumn('ob_palka_pipas', 'no_voyage'));
        $saved = ObPalkaPipa::sole();
        $this->assertSame($record->id, $saved->id);
        $this->assertSame('Supir Uji', $saved->nama_supir);
        $this->assertSame('50000.00', $saved->total);
    }

    public function test_filters_and_total_only_include_matching_active_records(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $controller->store(Request::create('/', 'POST', $this->payload(['jenis' => 'pipa'])));
        $controller->store(Request::create('/', 'POST', $this->payload(['tanggal' => '2026-11-01'])));
        $controller->store(Request::create('/', 'POST', $this->payload(['nama_supir' => 'Supir Lain'])));
        $filtered = $controller->index(Request::create('/', 'GET', [
            'jenis' => 'palka', 'tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31', 'search' => 'Supir Uji',
        ]))->getData();
        $this->assertSame(1, $filtered['records']->total());
        $this->assertSame(50000.0, (float) $filtered['total']);
        $this->assertSame(4, $controller->index(Request::create('/', 'GET'))->getData()['records']->total());
        $this->assertSame(4, $controller->index(Request::create('/', 'GET', ['tanggal_sampai' => '2026-12-31']))->getData()['records']->total());
    }

    public function test_routes_require_authentication_and_action_permissions(): void
    {
        $this->get(route('ob-palka-pipa.index'))->assertRedirect(route('login'));
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureKaryawanPresent::class,
            \App\Http\Middleware\EnsureUserApproved::class,
            \App\Http\Middleware\EnsureCrewChecklistComplete::class,
        ]);
        $user = new User;
        $user->forceFill(['id' => 10, 'username' => 'ob_test_user', 'role' => 'staff']);
        $this->actingAs($user);
        foreach (['view', 'create', 'update', 'delete'] as $action) {
            Gate::define('ob-palka-pipa-'.$action, fn () => false);
        }
        $this->getJson(route('ob-palka-pipa.index'))->assertForbidden();
        $this->getJson(route('ob-palka-pipa.create'))->assertForbidden();
        $this->postJson(route('ob-palka-pipa.store'), $this->payload())->assertForbidden();
        $record = ObPalkaPipa::create($this->payload());
        $this->getJson(route('ob-palka-pipa.edit', $record))->assertForbidden();
        $this->putJson(route('ob-palka-pipa.update', $record), $this->payload())->assertForbidden();
        $this->deleteJson(route('ob-palka-pipa.destroy', $record))->assertForbidden();
        $this->assertSame(1, ObPalkaPipa::count());
        Gate::define('ob-palka-pipa-create', fn () => true);
        $this->postJson(route('ob-palka-pipa.store'), $this->payload())->assertRedirect(route('ob-palka-pipa.index'));
        $this->assertSame(2, ObPalkaPipa::count());
        Gate::define('ob-palka-pipa-update', fn () => true);
        $this->putJson(route('ob-palka-pipa.update', $record), $this->payload(['jumlah' => 3]))->assertRedirect(route('ob-palka-pipa.index'));
        $this->assertSame('60000.00', $record->fresh()->total);
        Gate::define('ob-palka-pipa-delete', fn () => true);
        $this->deleteJson(route('ob-palka-pipa.destroy', $record))->assertRedirect(route('ob-palka-pipa.index'));
        $this->assertTrue($record->fresh()->trashed());
    }

    public function test_blade_content_renders_form_and_saved_rows(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $record = ObPalkaPipa::sole();
        foreach ([
            'form' => $controller->edit($record)->getData(),
            'index' => $controller->index(Request::create('/', 'GET'))->getData(),
        ] as $view => $data) {
            $template = file_get_contents(resource_path('views/ob-palka-pipa/'.$view.'.blade.php'));
            $template = str_replace("@extends('layouts.app')", '', $template)."\n@yield('content')";
            $html = \Illuminate\Support\Facades\Blade::render($template, [...$data, 'errors' => new \Illuminate\Support\ViewErrorBag]);
            $this->assertStringContainsString('Supir Uji', $html);
            $this->assertStringNotContainsString('name="nama_kapal"', $html);
            $this->assertStringNotContainsString('name="no_voyage"', $html);
            $this->assertStringContainsString('OB Palka/Pipa', $html);
        }
    }

    public function test_permission_migration_creates_all_action_permissions(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        $migration = require database_path('migrations/2026_12_30_120100_add_ob_palka_pipa_permissions.php');
        $migration->up();
        $migration->up();
        $this->assertSame(4, DB::table('permissions')->where('name', 'like', 'ob-palka-pipa-%')->count());
        $migration->down();
        $this->assertSame(0, DB::table('permissions')->count());
    }
}
