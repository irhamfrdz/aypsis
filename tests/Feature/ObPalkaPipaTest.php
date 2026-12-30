<?php

namespace Tests\Feature;

use App\Http\Controllers\ObPalkaPipaController;
use App\Models\ObPalkaPipa;
use App\Models\PranotaObPalkaPipa;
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
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->softDeletes();
        });
        DB::table('master_kapals')->insert([
            ['nama_kapal' => 'KM UJI', 'deleted_at' => null],
            ['nama_kapal' => 'KM LAIN', 'deleted_at' => null],
            ['nama_kapal' => 'KM DIHAPUS', 'deleted_at' => '2026-01-01 00:00:00'],
        ]);
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nik')->nullable();
            $table->string('divisi')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->string('plat')->nullable();
            $table->date('tanggal_berhenti')->nullable();
        });
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nomor_polisi')->nullable();
        });
        DB::table('karyawans')->insert([
            ['id' => 1, 'nama_lengkap' => 'Supir Uji', 'divisi' => 'SUPIR', 'plat' => 'B 0000 XX', 'tanggal_berhenti' => null],
            ['id' => 2, 'nama_lengkap' => 'Supir Lain', 'divisi' => 'driver', 'plat' => 'B 5678 CD', 'tanggal_berhenti' => null],
            ['id' => 3, 'nama_lengkap' => 'Supir Nonaktif', 'divisi' => 'SUPIR', 'plat' => 'B 1111 XX', 'tanggal_berhenti' => '2026-01-01'],
            ['id' => 4, 'nama_lengkap' => 'Staff Uji', 'divisi' => 'STAFF', 'plat' => 'B 2222 XX', 'tanggal_berhenti' => null],
            ['id' => 5, 'nama_lengkap' => 'Supir Tanpa Plat', 'divisi' => 'SUPIR', 'plat' => null, 'tanggal_berhenti' => null],
        ]);
        DB::table('mobils')->insert(['karyawan_id' => 1, 'nomor_polisi' => 'b 1234 ab']);
        (require database_path('migrations/2026_12_30_120000_create_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_12_30_130000_remove_ship_and_voyage_from_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_12_30_140000_add_supir_id_to_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_12_30_150000_add_no_kartu_ob_to_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_12_30_160000_create_pranota_ob_palka_pipas_table.php'))->up();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'tanggal' => '2026-12-30', 'jenis' => 'palka',
            'supir_id' => 1, 'nama_supir' => 'Supir Uji', 'nomor_polisi' => 'b 1234 ab',
            'asal' => 'KM UJI', 'tujuan' => 'Gudang', 'jumlah' => '2.50', 'tarif' => '20000',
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
        $this->assertSame('KM UJI', $record->asal);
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
        foreach ([['jenis' => 'lain'], ['jumlah' => 0], ['tarif' => -1], ['jumlah' => '1.001'], ['supir_id' => 999], ['supir_id' => 3], ['supir_id' => 4], ['supir_id' => 5], ['jumlah' => 9999999999, 'tarif' => 9999999999999]] as $invalid) {
            try {
                (new ObPalkaPipaController)->store(Request::create('/', 'POST', $this->payload($invalid)));
                $this->fail('Invalid OB data must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, ObPalkaPipa::count());
    }

    public function test_selected_transactions_create_one_pranota_with_server_total_and_unique_number(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $controller->store(Request::create('/', 'POST', $this->payload(['jumlah' => 3, 'tarif' => '15000.50'])));
        $ids = ObPalkaPipa::pluck('id')->all();
        $request = Request::create('/', 'POST', ['ob_ids' => $ids, 'tanggal_pranota' => '2026-12-30', 'total' => 1, 'nomor_pranota' => 'PALSU']);
        $response = $controller->storePranota($request);
        $pranota = PranotaObPalkaPipa::sole();
        $this->assertSame('95001.50', $pranota->total);
        $this->assertSame('2026-12-30', $pranota->tanggal->format('Y-m-d'));
        $this->assertSame('POPP-202612-000001', $pranota->nomor_pranota);
        $this->assertSame('belum_dibayar', $pranota->status);
        $this->assertCount(2, $pranota->transactions);
        $this->assertStringContainsString($pranota->nomor_pranota, $response->getSession()->get('success'));
        $this->assertSame($pranota->id, ObPalkaPipa::first()->pranota->id);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $new = ObPalkaPipa::latest('id')->first();
        try {
            $controller->storePranota(Request::create('/', 'POST', ['ob_ids' => [$ids[0], $new->id], 'tanggal_pranota' => '2026-12-30']));
            $this->fail('Already grouped transactions must be rejected atomically.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ob_ids', $exception->errors());
        }
        $this->assertSame(1, PranotaObPalkaPipa::count());
        $this->assertNull($new->fresh()->pranota_ob_palka_pipa_id);
        $controller->storePranota(Request::create('/', 'POST', ['ob_ids' => [$new->id], 'tanggal_pranota' => '2027-01-01']));
        $this->assertSame('POPP-202701-000002', $new->fresh()->pranota->nomor_pranota);
    }

    public function test_pranota_rejects_invalid_selection_dates_deleted_rows_and_zero_total(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $record = ObPalkaPipa::sole();
        foreach ([
            ['ob_ids' => [], 'tanggal_pranota' => '2026-12-30'],
            ['ob_ids' => [$record->id, $record->id], 'tanggal_pranota' => '2026-12-30'],
            ['ob_ids' => [9999], 'tanggal_pranota' => '2026-12-30'],
            ['ob_ids' => [$record->id], 'tanggal_pranota' => 'invalid'],
        ] as $input) {
            try {
                $controller->storePranota(Request::create('/', 'POST', $input));
                $this->fail('Invalid selections or dates must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $record->update(['total' => 0]);
        foreach ([false, true] as $deleted) {
            if ($deleted) {
                $record->delete();
            }
            try {
                $controller->storePranota(Request::create('/', 'POST', ['ob_ids' => [$record->id], 'tanggal_pranota' => '2026-12-30']));
                $this->fail('Deleted or zero cost transactions must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('ob_ids', $exception->errors());
            }
        }
        $this->assertSame(0, PranotaObPalkaPipa::count());
    }

    public function test_transactions_in_pranota_cannot_be_edited_or_deleted(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $record = ObPalkaPipa::sole();
        $controller->storePranota(Request::create('/', 'POST', ['ob_ids' => [$record->id], 'tanggal_pranota' => '2026-12-30']));
        foreach (['edit', 'update', 'destroy'] as $action) {
            try {
                if ($action === 'update') {
                    $controller->update(Request::create('/', 'PUT', $this->payload(['jumlah' => 9])), $record->fresh());
                } else {
                    $controller->$action($record->fresh());
                }
                $this->fail('Transactions in a pranota must remain immutable.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('pranota', $exception->errors());
            }
        }
        $this->assertFalse($record->fresh()->trashed());
        $this->assertSame('50000.00', $record->fresh()->total);
    }

    public function test_pranota_modal_renders_details_and_disables_already_grouped_rows(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload(['no_kartu_ob' => 'OB-001'])));
        $controller->store(Request::create('/', 'POST', $this->payload(['no_kartu_ob' => 'OB-002'])));
        $first = ObPalkaPipa::first();
        $controller->storePranota(Request::create('/', 'POST', ['ob_ids' => [$first->id], 'tanggal_pranota' => '2026-12-30']));
        $user = new User;
        $user->forceFill(['id' => 123, 'username' => 'pranota_ui_test']);
        $this->actingAs($user);
        Gate::define('ob-palka-pipa-update', fn () => true);
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/ob-palka-pipa/index.blade.php')))."\n@yield('content')";
        $html = \Illuminate\Support\Facades\Blade::render($source, [
            ...$controller->index(Request::create('/', 'GET'))->getData(),
            'errors' => new \Illuminate\Support\ViewErrorBag,
        ]);
        $this->assertStringContainsString('id="ob-pranota-modal"', $html);
        $this->assertStringContainsString('name="tanggal_pranota"', $html);
        $this->assertStringContainsString('POPP-202612-000001', $html);
        $this->assertMatchesRegularExpression('/value="'.$first->id.'" class="ob-row-checkbox[^>]+disabled/s', $html);
        $this->assertStringContainsString('OB-002', $html);
    }

    public function test_ob_card_number_can_be_saved_edited_searched_and_cleared(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload(['no_kartu_ob' => '000123/OB'])));
        $record = ObPalkaPipa::sole();
        $this->assertSame('000123/OB', $record->no_kartu_ob);
        $this->assertSame('000123/OB', $controller->edit($record)->getData()['record']->no_kartu_ob);
        $this->assertSame(1, $controller->index(Request::create('/', 'GET', ['search' => '000123/OB']))->getData()['records']->total());
        $controller->update(Request::create('/', 'PUT', $this->payload(['no_kartu_ob' => '000456/OB'])), $record);
        $this->assertSame('000456/OB', $record->fresh()->no_kartu_ob);
        $this->assertSame(0, $controller->index(Request::create('/', 'GET', ['search' => '000123/OB']))->getData()['records']->total());
        try {
            $controller->update(Request::create('/', 'PUT', $this->payload(['no_kartu_ob' => str_repeat('X', 101)])), $record);
            $this->fail('Card number must be limited to 100 characters.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('no_kartu_ob', $exception->errors());
        }
        $controller->update(Request::create('/', 'PUT', $this->payload(['no_kartu_ob' => null])), $record);
        $this->assertNull($record->fresh()->no_kartu_ob);
    }

    public function test_driver_dropdown_and_saved_plate_follow_master_data(): void
    {
        $controller = new ObPalkaPipaController;
        $drivers = $controller->create()->getData()['supirs'];
        $this->assertEqualsCanonicalizing([1, 2, 5], $drivers->pluck('id')->all());
        $this->assertSame('B 1234 AB', $drivers->firstWhere('id', 1)->nomor_polisi);
        $this->assertSame('B 5678 CD', $drivers->firstWhere('id', 2)->nomor_polisi);
        $controller->store(Request::create('/', 'POST', $this->payload(['nama_supir' => 'PALSU', 'nomor_polisi' => 'PALSU'])));
        $record = ObPalkaPipa::sole();
        $this->assertSame(1, $record->supir_id);
        $this->assertSame('Supir Uji', $record->nama_supir);
        $this->assertSame('B 1234 AB', $record->nomor_polisi);
        $controller->update(Request::create('/', 'PUT', $this->payload(['supir_id' => 2, 'nama_supir' => 'PALSU', 'nomor_polisi' => 'PALSU'])), $record);
        $this->assertSame(2, $record->fresh()->supir_id);
        $this->assertSame('Supir Lain', $record->fresh()->nama_supir);
        $this->assertSame('B 5678 CD', $record->fresh()->nomor_polisi);
        DB::table('mobils')->insert(['karyawan_id' => 1, 'nomor_polisi' => 'B 3333 CD']);
        $controller->update(Request::create('/', 'PUT', $this->payload()), $record);
        $this->assertSame('B 1234 AB, B 3333 CD', $record->fresh()->nomor_polisi);
    }

    public function test_origin_must_be_a_registered_ship_and_is_restored_on_edit(): void
    {
        $controller = new ObPalkaPipaController;
        $this->assertSame(['KM LAIN', 'KM UJI'], $controller->create()->getData()['kapals']->all());
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $record = ObPalkaPipa::sole();
        $controller->update(Request::create('/', 'PUT', $this->payload(['asal' => 'KM LAIN'])), $record);
        $this->assertSame('KM LAIN', $record->fresh()->asal);
        $this->assertContains($record->fresh()->asal, $controller->edit($record->fresh())->getData()['kapals']);
        foreach (['Tidak Terdaftar', 'KM DIHAPUS'] as $invalid) {
            try {
                $controller->update(Request::create('/', 'PUT', $this->payload(['asal' => $invalid])), $record);
                $this->fail('Unregistered or deleted ships must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('asal', $exception->errors());
            }
        }
        $this->assertSame('KM LAIN', $record->fresh()->asal);
    }

    public function test_driver_migration_links_unique_names_and_leaves_ambiguous_names_unlinked(): void
    {
        $controller = new ObPalkaPipaController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $migration = require database_path('migrations/2026_12_30_140000_add_supir_id_to_ob_palka_pipas_table.php');
        $migration->down();
        $migration->up();
        $this->assertSame(1, ObPalkaPipa::sole()->supir_id);
        $migration->down();
        DB::table('karyawans')->insert(['id' => 6, 'nama_lengkap' => 'Supir Uji', 'divisi' => 'SUPIR']);
        $migration->up();
        $this->assertNull(ObPalkaPipa::sole()->supir_id);
        $this->assertSame('Supir Uji', ObPalkaPipa::sole()->nama_supir);
        $this->assertSame('50000.00', ObPalkaPipa::sole()->total);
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
        $controller->store(Request::create('/', 'POST', $this->payload(['supir_id' => 2])));
        $filtered = $controller->index(Request::create('/', 'GET', [
            'jenis' => 'palka', 'tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31', 'search' => 'Supir Uji',
        ]))->getData();
        $this->assertSame(1, $filtered['records']->total());
        $this->assertSame(50000.0, (float) $filtered['total']);
        $this->assertSame(4, $controller->index(Request::create('/', 'GET'))->getData()['records']->total());
        $this->assertSame(4, $controller->index(Request::create('/', 'GET', ['tanggal_sampai' => '2026-12-31']))->getData()['records']->total());
    }

    public function test_page_size_choices_preserve_filters_and_reject_unsupported_sizes(): void
    {
        $rows = array_fill(0, 105, [
            'tanggal' => '2026-12-30', 'jenis' => 'palka', 'nama_supir' => 'Supir Uji',
            'nomor_polisi' => 'B 1234 AB', 'asal' => 'KM UJI', 'tujuan' => 'Gudang',
            'jumlah' => 1, 'tarif' => 20000, 'total' => 20000,
        ]);
        DB::table('ob_palka_pipas')->insert($rows);
        $controller = new ObPalkaPipaController;
        $this->assertSame(20, $controller->index(Request::create('/', 'GET'))->getData()['records']->perPage());
        foreach ([10, 20, 50, 100] as $size) {
            $data = $controller->index(Request::create('/', 'GET', ['per_page' => $size, 'jenis' => 'palka', 'search' => 'Supir Uji']))->getData();
            $this->assertSame($size, $data['records']->perPage());
            $this->assertCount($size, $data['records']->items());
            $this->assertSame(105, $data['records']->total());
            $this->assertEquals(2100000, $data['total']);
            parse_str(parse_url($data['records']->url(2), PHP_URL_QUERY), $query);
            $this->assertSame((string) $size, $query['per_page']);
            $this->assertSame('palka', $query['jenis']);
            $this->assertSame('Supir Uji', $query['search']);
        }
        try {
            $controller->index(Request::create('/', 'GET', ['per_page' => 1000]));
            $this->fail('Unsupported page sizes must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('per_page', $exception->errors());
        }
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
        $this->postJson(route('ob-palka-pipa.pranota.store'), ['ob_ids' => [$record->id], 'tanggal_pranota' => '2026-12-30'])->assertForbidden();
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
