<?php

namespace Tests\Feature;

use App\Http\Controllers\RekapPremiAbkController;
use App\Http\Controllers\UserController;
use App\Models\PremiAbk;
use App\Models\RekapPremiAbk;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PremiAbkTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'divisi', 'pekerjaan', 'tanggal_berhenti'] as $field) {
                $table->string($field)->nullable();
            }
        });
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('status');
            $table->softDeletes();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        $migration = require database_path('migrations/2026_12_24_000002_create_premi_abks_table.php');
        $migration->up();
        (require database_path('migrations/2026_12_28_000004_allow_manual_ship_name_on_premi_abks.php'))->up();
        (require database_path('migrations/2026_12_30_000001_create_rekap_premi_abks_table.php'))->up();
        (require database_path('migrations/2026_12_30_000002_add_rekap_premi_abk_update_permission.php'))->up();
        (require database_path('migrations/2026_12_30_000003_add_bpjs_tk_to_premi_abks.php'))->up();
        DB::table('karyawans')->insert([
            ['id' => 1, 'nik' => 'A0133', 'nama_lengkap' => 'ABK Aktif', 'divisi' => 'ABK', 'tanggal_berhenti' => null],
            ['id' => 2, 'nik' => 'A0134', 'nama_lengkap' => 'Admin', 'divisi' => 'ADMIN', 'tanggal_berhenti' => null],
            ['id' => 3, 'nik' => 'A0135', 'nama_lengkap' => 'ABK Berhenti', 'divisi' => 'ABK', 'tanggal_berhenti' => '2026-12-01'],
        ]);
        DB::table('master_kapals')->insert([
            ['id' => 1, 'nama_kapal' => 'Kapal Aktif', 'status' => 'aktif', 'deleted_at' => null],
            ['id' => 2, 'nama_kapal' => 'Kapal Nonaktif', 'status' => 'nonaktif', 'deleted_at' => null],
            ['id' => 3, 'nama_kapal' => 'Kapal Dihapus', 'status' => 'aktif', 'deleted_at' => now()],
        ]);
        DB::table('karyawans')->where('id', 1)->update(['pekerjaan' => 'MASINIS']);
    }

    private function payload(): array
    {
        return [
            'karyawan_id' => 1, 'bagian' => 'Mesin', 'jumlah' => '125000.50',
            'tanggal' => '2026-12-24', 'no_kbj' => 'KBJ-001', 'nama_kapal' => '  Kapal Manual Baru  ',
            'keterangan' => 'Premi pelayaran', 'masa' => 'MASA PALSU',
            'nik' => 'PALSU', 'nama_abk' => 'PALSU',
        ];
    }

    public function test_form_and_store_use_manual_ship_name_and_valid_abk_data(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $form = $controller->create()->getData();
        $this->assertSame([1], $form['abks']->pluck('id')->all());
        $this->assertSame('MASINIS', $form['abks']->first()->pekerjaan);
        $this->assertArrayNotHasKey('kapals', $form);
        $response = $controller->store(Request::create('/', 'POST', $this->payload()));
        $this->assertSame(route('rekap-premi-abk.index'), $response->getTargetUrl());
        $premi = PremiAbk::firstOrFail();
        $this->assertSame('A0133', $premi->nik);
        $this->assertSame('ABK Aktif', $premi->nama_abk);
        $this->assertSame('MASINIS', $premi->bagian);
        $this->assertSame('Kapal Manual Baru', $premi->nama_kapal);
        $this->assertNull($premi->kapal_id);
        $this->assertSame('125000.50', $premi->jumlah);
        $this->assertSame('2026-12-24', $premi->tanggal->format('Y-m-d'));
        $this->assertSame('12', $premi->masa);
        $this->assertSame(1, $controller->index()->getData()['rekaps']->total());
        foreach (['rekap-premi-abk.create', 'rekap-premi-abk.index'] as $view) {
            app('blade.compiler')->compile(view()->getFinder()->find($view));
        }
        $permissions = app(UserController::class);
        $id = DB::table('permissions')->where('name', 'rekap-premi-abk-create')->value('id');
        $this->assertEquals([$id], $permissions->testConvertMatrixPermissionsToIds(['rekap-premi-abk' => ['create' => 1]]));
        $this->assertSame(['rekap-premi-abk' => ['create' => true]], $permissions->testConvertPermissionsToMatrix(['rekap-premi-abk-create']));
        foreach (['create', 'store'] as $route) {
            $middleware = app('router')->getRoutes()->getByName('rekap-premi-abk.'.$route)->gatherMiddleware();
            $this->assertContains('can:rekap-premi-abk-view', $middleware);
            $this->assertContains('can:rekap-premi-abk-create', $middleware);
        }
    }

    public function test_manual_ship_does_not_require_master_kapal_and_ignores_submitted_id(): void
    {
        DB::table('master_kapals')->delete();
        $payload = array_replace($this->payload(), ['kapal_id' => 999]);
        app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', $payload));
        $premi = PremiAbk::firstOrFail();
        $this->assertNull($premi->kapal_id);
        $this->assertSame('Kapal Manual Baru', $premi->nama_kapal);
    }

    public function test_nomor_kbj_is_optional_for_single_and_batch_entries(): void
    {
        $controller = app(RekapPremiAbkController::class);
        foreach (['', null, '   '] as $value) {
            $controller->store(Request::create('/', 'POST', array_replace($this->payload(), ['no_kbj' => $value])));
        }
        $payload = $this->payload();
        unset($payload['no_kbj']);
        $controller->store(Request::create('/', 'POST', $payload));
        $controller->store(Request::create('/', 'POST', ['premis' => [$payload, array_replace($payload, ['no_kbj' => null])]]));

        $this->assertSame(array_fill(0, 6, ''), PremiAbk::orderBy('id')->pluck('no_kbj')->all());
    }

    public function test_invalid_inputs_do_not_create_premi(): void
    {
        foreach ([['karyawan_id' => 2], ['karyawan_id' => 3], ['nama_kapal' => ''], ['nama_kapal' => '   '], ['nama_kapal' => str_repeat('A', 256)], ['jumlah' => '-1'], ['jumlah' => '0'], ['jumlah' => '12.345'], ['tanggal' => 'invalid'], ['no_kbj' => str_repeat('A', 101)]] as $invalid) {
            try {
                app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', array_replace($this->payload(), $invalid)));
                $this->fail('Invalid input should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(array_key_first($invalid), $exception->errors());
            }
        }
        $this->assertSame(0, PremiAbk::count());
    }

    public function test_multiple_premis_save_independent_details_and_ignore_spoofed_identity(): void
    {
        $second = array_replace($this->payload(), [
            'jumlah' => '50000', 'tanggal' => '2027-01-05', 'nama_kapal' => 'Kapal Kedua',
            'no_kbj' => 'KBJ-002', 'kapal_id' => 999,
        ]);
        $request = Request::create('/', 'POST', ['premis' => [0 => $this->payload(), 2 => $second]]);
        $response = app(RekapPremiAbkController::class)->store($request);
        $this->assertSame(route('rekap-premi-abk.index'), $response->getTargetUrl());
        $premis = PremiAbk::orderBy('id')->get();
        $this->assertCount(2, $premis);
        $this->assertSame(['125000.50', '50000.00'], $premis->pluck('jumlah')->all());
        $this->assertSame(['12', '1'], $premis->pluck('masa')->all());
        $this->assertSame(['Kapal Manual Baru', 'Kapal Kedua'], $premis->pluck('nama_kapal')->all());
        $this->assertSame(['KBJ-001', 'KBJ-002'], $premis->pluck('no_kbj')->all());
        $this->assertSame(['A0133', 'A0133'], $premis->pluck('nik')->all());
        $this->assertSame([null, null], $premis->pluck('kapal_id')->all());
        $this->assertSame(1, RekapPremiAbk::count());
        $this->assertSame(1, $premis->pluck('rekap_premi_abk_id')->unique()->count());
    }

    public function test_invalid_batch_row_prevents_all_inserts(): void
    {
        $payload = ['premis' => [$this->payload(), array_replace($this->payload(), ['karyawan_id' => 2, 'jumlah' => '-1'])]];
        try {
            app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', $payload));
            $this->fail('Invalid batch should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('premis.1.karyawan_id', $exception->errors());
            $this->assertArrayHasKey('premis.1.jumlah', $exception->errors());
        }
        $this->assertSame(0, PremiAbk::count());
    }

    public function test_empty_malformed_and_oversized_batches_are_rejected(): void
    {
        foreach ([[], 'invalid', null, [null], array_fill(0, 51, $this->payload())] as $rows) {
            try {
                app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', ['premis' => $rows]));
                $this->fail('Invalid batch should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, PremiAbk::count());
    }

    public function test_database_failure_rolls_back_the_whole_batch(): void
    {
        DB::unprepared("CREATE TRIGGER reject_test_premi BEFORE INSERT ON premi_abks WHEN NEW.no_kbj = 'FAIL' BEGIN SELECT RAISE(ABORT, 'Simulated database failure'); END");
        $rows = [$this->payload(), array_replace($this->payload(), ['no_kbj' => 'FAIL'])];
        try {
            app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', ['premis' => $rows]));
            $this->fail('Database failure should be propagated.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertStringContainsString('Simulated database failure', $exception->getMessage());
        }
        $this->assertSame(0, PremiAbk::count());
        $this->assertSame(0, RekapPremiAbk::count());
    }

    public function test_submissions_on_the_same_date_share_one_rekap_and_other_dates_are_separate(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', [
            'tanggal_rekap' => '2026-12-30',
            'premis' => [$this->payload(), array_replace($this->payload(), ['jumlah' => '50000'])],
        ]));
        $controller->store(Request::create('/', 'POST', [
            'tanggal_rekap' => '2026-12-30', 'premis' => [$this->payload()],
        ]));
        $controller->store(Request::create('/', 'POST', [
            'tanggal_rekap' => '2026-12-31', 'premis' => [$this->payload()],
        ]));
        $rekaps = $controller->index()->getData()['rekaps'];
        $this->assertSame(2, $rekaps->total());
        $this->assertEquals([1, 3], $rekaps->pluck('premis_count')->all());
        $this->assertEquals([125000.50, 300001.00], $rekaps->pluck('premis_sum_jumlah')->all());

        $first = RekapPremiAbk::orderBy('id')->firstOrFail();
        $detail = $controller->show($first)->getData();
        $this->assertSame('2026-12-30', $detail['rekap']->tanggal->format('Y-m-d'));
        $this->assertSame(3, $detail['premis']->total());
        $this->assertSame([$first->id], $detail['premis']->pluck('rekap_premi_abk_id')->unique()->values()->all());
        $this->assertStringContainsString('KBJ-001', view('rekap-premi-abk.show', $detail)->render());
        $this->assertStringContainsString('Lihat Detail', $controller->index()->render());
        $middleware = app('router')->getRoutes()->getByName('rekap-premi-abk.show')->gatherMiddleware();
        $this->assertContains('can:rekap-premi-abk-view', $middleware);
    }

    public function test_migration_groups_legacy_details_by_creation_date_without_changing_premi(): void
    {
        $controller = app(RekapPremiAbkController::class);
        foreach (['2026-12-28 08:00:00', '2026-12-28 09:00:00', '2026-12-29 08:00:00'] as $createdAt) {
            $controller->store(Request::create('/', 'POST', $this->payload()));
            DB::table('premi_abks')->where('id', PremiAbk::max('id'))->update(['created_at' => $createdAt]);
        }
        $before = DB::table('premi_abks')->orderBy('id')->get()->map(function ($row) {
            unset($row->rekap_premi_abk_id);
            return (array) $row;
        })->all();
        $migration = require database_path('migrations/2026_12_30_000001_create_rekap_premi_abks_table.php');
        $migration->down();
        $migration->up();

        $this->assertSame(2, RekapPremiAbk::count());
        $this->assertSame([2, 1], RekapPremiAbk::orderBy('tanggal')->withCount('premis')->pluck('premis_count')->all());
        $after = DB::table('premi_abks')->orderBy('id')->get()->map(function ($row) {
            unset($row->rekap_premi_abk_id);
            return (array) $row;
        })->all();
        $this->assertSame($before, $after);
    }

    public function test_card_restores_row_values_and_field_errors(): void
    {
        $errors = new \Illuminate\Support\ViewErrorBag;
        $errors->put('default', new \Illuminate\Support\MessageBag(['premis.2.jumlah' => 'Jumlah tidak valid.']));
        $html = view('rekap-premi-abk.partials.premi-fields', [
            'index' => 2, 'premi' => $this->payload(),
            'abks' => app(RekapPremiAbkController::class)->create()->getData()['abks'],
            'errors' => $errors,
        ])->render();
        $this->assertStringContainsString('name="premis[2][jumlah]"', $html);
        $this->assertStringContainsString('value="125000.50"', $html);
        $this->assertStringContainsString('Jumlah tidak valid.', $html);
        $this->assertStringContainsString('selected', $html);
    }

    public function test_edit_updates_only_selected_detail_and_recalculates_rekap_total(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', ['premis' => [$this->payload(), $this->payload()]]));
        $premi = PremiAbk::firstOrFail();
        $rekap = $premi->rekap;
        $form = $controller->edit($rekap, $premi)->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
        $this->assertStringContainsString('value="125000.50"', $form);
        $this->assertStringContainsString('value="2026-12-24"', $form);
        $payload = array_replace($this->payload(), [
            'jumlah' => '200000.25', 'tanggal' => '2027-01-03', 'no_kbj' => '',
            'nama_kapal' => ' Kapal Edit ', 'keterangan' => 'Premi diperbarui', 'rekap_premi_abk_id' => 999,
        ]);
        $response = $controller->update(Request::create('/', 'PUT', ['premis' => [$payload]]), $rekap, $premi);
        $this->assertSame(route('rekap-premi-abk.show', $rekap), $response->getTargetUrl());
        $premi->refresh();
        $this->assertSame('200000.25', $premi->jumlah);
        $this->assertSame('Kapal Edit', $premi->nama_kapal);
        $this->assertSame('', $premi->no_kbj);
        $this->assertSame('1', $premi->masa);
        $this->assertSame('A0133', $premi->nik);
        $this->assertSame('ABK Aktif', $premi->nama_abk);
        $this->assertSame($rekap->id, $premi->rekap_premi_abk_id);
        $this->assertSame('125000.50', PremiAbk::orderByDesc('id')->first()->jumlah);
        $this->assertEquals(325000.75, $controller->show($rekap)->getData()['rekap']->premis_sum_jumlah);
        $this->assertSame(2, PremiAbk::count());
    }

    public function test_edit_rejects_invalid_inputs_and_details_from_another_rekap(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $premi = PremiAbk::firstOrFail();
        $other = RekapPremiAbk::create(['tanggal' => '2027-02-01']);
        foreach (['edit', 'update'] as $action) {
            try {
                if ($action === 'edit') {
                    $controller->edit($other, $premi);
                } else {
                    $controller->update(Request::create('/', 'PUT', ['premis' => [$this->payload()]]), $other, $premi);
                }
                $this->fail('Mismatched rekap should be rejected.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $exception) {
                $this->assertSame(404, $exception->getStatusCode());
            }
        }
        foreach ([['jumlah' => '-1'], ['tanggal' => 'invalid'], ['nama_kapal' => ''], ['karyawan_id' => 2]] as $invalid) {
            try {
                $controller->update(Request::create('/', 'PUT', ['premis' => [array_replace($this->payload(), $invalid)]]), $premi->rekap, $premi);
                $this->fail('Invalid edit should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('premis.0.'.array_key_first($invalid), $exception->errors());
            }
        }
        $this->assertSame('125000.50', $premi->fresh()->jumlah);
    }

    public function test_edit_preserves_existing_inactive_abk_and_permission_roundtrip(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $premi = PremiAbk::firstOrFail();
        DB::table('karyawans')->where('id', 1)->update(['tanggal_berhenti' => '2026-12-29']);
        $this->assertSame([1], $controller->edit($premi->rekap, $premi)->getData()['abks']->pluck('id')->all());
        $controller->update(Request::create('/', 'PUT', ['premis' => [$this->payload()]]), $premi->rekap, $premi);
        $permissions = app(UserController::class);
        $id = DB::table('permissions')->where('name', 'rekap-premi-abk-update')->value('id');
        $this->assertEquals([$id], $permissions->testConvertMatrixPermissionsToIds(['rekap-premi-abk' => ['update' => 1]]));
        $this->assertSame(['rekap-premi-abk' => ['update' => true]], $permissions->testConvertPermissionsToMatrix(['rekap-premi-abk-update']));
        foreach (['edit', 'update'] as $route) {
            $middleware = app('router')->getRoutes()->getByName('rekap-premi-abk.'.$route)->gatherMiddleware();
            $this->assertContains('can:rekap-premi-abk-view', $middleware);
            $this->assertContains('can:rekap-premi-abk-edit-detail', $middleware);
        }
    }

    public function test_edit_button_is_visible_to_premi_creators_and_editors_but_not_read_only_users(): void
    {
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $premi = PremiAbk::firstOrFail();
        \Illuminate\Support\Facades\Gate::define('rekap-premi-abk-create', fn ($user) => $user->username === 'creator');
        \Illuminate\Support\Facades\Gate::define('rekap-premi-abk-update', fn ($user) => $user->username === 'editor');
        $url = route('rekap-premi-abk.edit', [$premi->rekap, $premi]);
        foreach (['creator' => true, 'editor' => true, 'viewer' => false] as $username => $canEdit) {
            $user = new \App\Models\User(['username' => $username]);
            $user->id = 1;
            $this->actingAs($user);
            $this->assertSame($canEdit, \Illuminate\Support\Facades\Gate::allows('rekap-premi-abk-edit-detail'));
            $html = \Illuminate\Support\Facades\Blade::render(
                "@can('rekap-premi-abk-edit-detail')<a href=\"{{ \$url }}\">Edit</a>@endcan",
                ['url' => $url]
            );
            if ($canEdit) {
                $this->assertStringContainsString($url, $html);
            } else {
                $this->assertStringNotContainsString($url, $html);
            }
        }
    }

    public function test_excel_export_contains_all_rekap_details_numeric_totals_and_safe_text(): void
    {
        $controller = app(RekapPremiAbkController::class);
        DB::table('karyawans')->where('id', 1)->update(['nik' => '00123']);
        $payload = array_replace($this->payload(), ['jumlah' => '1000.25', 'keterangan' => '=1+1']);
        $controller->store(Request::create('/', 'POST', ['tanggal_rekap' => '2026-12-30', 'premis' => array_fill(0, 50, $payload)]));
        $controller->store(Request::create('/', 'POST', ['tanggal_rekap' => '2026-12-30', 'premis' => [$payload]]));
        $controller->store(Request::create('/', 'POST', ['tanggal_rekap' => '2026-12-31', 'premis' => [$this->payload()]]));
        $rekap = RekapPremiAbk::where('tanggal', '2026-12-30')->firstOrFail();
        $path = tempnam(sys_get_temp_dir(), 'premi-export-');
        try {
            file_put_contents($path, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapPremiAbkExport($rekap), \Maatwebsite\Excel\Excel::XLSX));
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder);
            $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(53, $sheet->getHighestRow());
            $this->assertSame('Nama ABK', $sheet->getCell('D1')->getValue());
            $this->assertSame('30/12/2026', $sheet->getCell('C2')->getValue());
            $this->assertSame('00123', $sheet->getCell('E2')->getValue());
            $this->assertSame('s', $sheet->getCell('E2')->getDataType());
            $this->assertSame('=1+1', $sheet->getCell('L2')->getValue());
            $this->assertSame('s', $sheet->getCell('L2')->getDataType());
            $this->assertSame('n', $sheet->getCell('K2')->getDataType());
            $this->assertSame('Total Premi', $sheet->getCell('J53')->getValue());
            $this->assertEquals(51012.75, $sheet->getCell('K53')->getCalculatedValue());
            $this->assertEquals(0, $sheet->getCell('N53')->getCalculatedValue());
            $this->assertEquals(51012.75, $sheet->getCell('O53')->getCalculatedValue());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
        \Maatwebsite\Excel\Facades\Excel::fake();
        $controller->export($rekap);
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('rekap-premi-abk-2026-12-30.xlsx');
        $middleware = app('router')->getRoutes()->getByName('rekap-premi-abk.export')->gatherMiddleware();
        $this->assertContains('can:rekap-premi-abk-view', $middleware);
        $print = $controller->print($rekap);
        $this->assertCount(51, $print->getData()['premis']);
        $this->assertStringContainsString('51.012,75', $print->render());
    }

    private function seedBpjsTk(): int
    {
        Schema::create('pranota_bpjs_headers', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota');
            $table->date('tanggal_pranota');
            $table->softDeletes();
        });
        Schema::create('pranota_bpjs_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_bpjs_header_id');
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
            $table->text('snapshot_bpjs')->nullable();
            $table->text('rincian_bpjs')->nullable();
        });
        DB::table('pranota_bpjs_headers')->insert([
            ['id' => 1, 'nomor_pranota' => 'BPJS-DEC', 'tanggal_pranota' => '2026-12-01'],
            ['id' => 2, 'nomor_pranota' => 'BPJS-FUTURE', 'tanggal_pranota' => '2027-01-01'],
        ]);
        foreach ([1, 2] as $id) {
            DB::table('pranota_bpjs_details')->insert([
                'id' => $id, 'pranota_bpjs_header_id' => $id, 'karyawan_id' => 1,
                'tipe_karyawan' => \App\Models\Karyawan::class,
                'snapshot_bpjs' => json_encode(['karyawan' => ['group_bp_jamsostek' => 'PPU', 'tipe_bp_jamsostek' => 'KARY']]),
                'rincian_bpjs' => json_encode(['jht_hutang' => $id === 1 ? 40000 : 90000, 'jp_hutang' => 10000]),
            ]);
        }
        return 1;
    }

    public function test_bpjs_tk_can_be_enabled_disabled_and_preserves_saved_deductions(): void
    {
        $detailId = $this->seedBpjsTk();
        $controller = app(RekapPremiAbkController::class);
        $payload = array_replace($this->payload(), ['bpjs_tk_aktif' => '1', 'potongan_bpjs_tk' => '1']);
        $controller->store(Request::create('/', 'POST', ['premis' => [$payload, $this->payload()]]));
        $premi = PremiAbk::firstOrFail();
        $this->assertTrue($premi->bpjs_tk_aktif);
        $this->assertSame('50000.00', $premi->potongan_bpjs_tk);
        $this->assertEquals(75000.50, $premi->jumlah_bersih);
        $this->assertSame('BPJS-DEC', $premi->bpjs_tk_snapshot['nomor_pranota']);
        $this->assertFalse(PremiAbk::orderByDesc('id')->first()->bpjs_tk_aktif);
        $this->assertEquals(50000, $controller->show($premi->rekap)->getData()['rekap']->premis_sum_potongan_bpjs_tk);

        DB::table('pranota_bpjs_details')->where('id', $detailId)->update(['rincian_bpjs' => json_encode(['jht_hutang' => 70000])]);
        $controller->update(Request::create('/', 'PUT', ['premis' => [$payload]]), $premi->rekap, $premi);
        $this->assertSame('50000.00', $premi->fresh()->potongan_bpjs_tk);
        $controller->update(Request::create('/', 'PUT', ['premis' => [array_replace($payload, ['bpjs_tk_aktif' => '0'])]]), $premi->rekap, $premi);
        $this->assertSame('0.00', $premi->fresh()->potongan_bpjs_tk);
        $this->assertNull($premi->fresh()->bpjs_tk_snapshot);
        $controller->update(Request::create('/', 'PUT', ['premis' => [$payload]]), $premi->rekap, $premi);
        $this->assertSame('70000.00', $premi->fresh()->potongan_bpjs_tk);
    }

    public function test_missing_bpjs_source_rolls_back_all_premi_and_rekap(): void
    {
        $this->seedBpjsTk();
        DB::table('pranota_bpjs_headers')->update(['deleted_at' => now()]);
        try {
            app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', ['premis' => [
                $this->payload(), array_replace($this->payload(), ['bpjs_tk_aktif' => '1']),
            ]]));
            $this->fail('Missing BPJS must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('premis.1.bpjs_tk_aktif', $exception->errors());
        }
        $this->assertSame(0, PremiAbk::count());
        $this->assertSame(0, RekapPremiAbk::count());
    }

    public function test_bpjs_preview_and_excessive_deductions(): void
    {
        $this->seedBpjsTk();
        $controller = app(RekapPremiAbkController::class);
        $preview = $controller->bpjsPreview(Request::create('/', 'GET', ['karyawan_id' => 1, 'tanggal' => '2026-12-24']))->getData(true);
        $this->assertSame('50000.00', $preview['potongan_bpjs_tk']);
        try {
            $controller->store(Request::create('/', 'POST', array_replace($this->payload(), ['jumlah' => '10000', 'bpjs_tk_aktif' => true])));
            $this->fail('Deduction above gross should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
        $this->assertSame(0, PremiAbk::count());
        $columns = (new \App\Exports\RekapPremiAbkExport(new RekapPremiAbk))->headings();
        $this->assertContains('Potongan BPJS TK (Rp)', $columns);
        $this->assertContains('Premi Bersih (Rp)', $columns);
    }

    public function test_bpjs_nominal_comes_directly_from_employee_master_without_pranota(): void
    {
        Schema::create('master_rumus_bpjs', function (Blueprint $table) {
            $table->id();
            foreach (['jenis', 'group_name', 'tipe', 'cabang_bpjs', 'hutang_tiers', 'employee_targets',
                'diskon_status', 'diskon_pengecualian', 'diskon_nilai', 'jht_hutang', 'jp_hutang', 'jp_max_dpp', 'jp_max_age', 'hutang_persen'] as $field) {
                $table->text($field)->nullable();
            }
            $table->softDeletes();
        });
        DB::table('master_rumus_bpjs')->insert([
            'id' => 1, 'jenis' => 'jamsostek', 'group_name' => 'BPU-ALEXINDO PLUIT', 'tipe' => 'CREW',
            'hutang_tiers' => json_encode([['dpp' => 2200000, 'potongan' => 5720, 'potongan_tanpa_diskon' => 14000]]),
        ]);
        $employee = \App\Models\Karyawan::findOrFail(1)->forceFill([
            'dpp_bp_jamsostek' => '2.200.000,00', 'group_bp_jamsostek' => 'BPU-ALEXINDO PLUIT', 'tipe_bp_jamsostek' => 'Crew',
        ]);
        $service = app(\App\Services\PremiAbkBpjsService::class);
        $values = $service->attributes($employee, '2026-12-24', true);
        $this->assertSame('14000.00', $values['potongan_bpjs_tk']);
        $this->assertSame('master', $values['bpjs_tk_snapshot']['sumber']);
        $this->assertSame('0.00', $service->attributes($employee, '2026-12-24', false)['potongan_bpjs_tk']);
        DB::table('master_rumus_bpjs')->where('id', 1)->update(['diskon_status' => 'ada', 'diskon_nilai' => '50']);
        $this->assertSame('5720.00', $service->attributes($employee, '2026-12-24', true)['potongan_bpjs_tk']);
        DB::table('master_rumus_bpjs')->where('id', 1)->update(['diskon_pengecualian' => '["Karyawan_1"]']);
        $this->assertSame('14000.00', $service->attributes($employee, '2026-12-24', true)['potongan_bpjs_tk']);

        DB::table('master_rumus_bpjs')->insert([
            'id' => 2, 'jenis' => 'jamsostek', 'group_name' => 'PPU', 'tipe' => 'KARY',
            'jht_hutang' => '2', 'jp_hutang' => '1', 'jp_max_dpp' => '1000000', 'jp_max_age' => '59',
        ]);
        $employee->forceFill(['group_bp_jamsostek' => 'PPU', 'tipe_bp_jamsostek' => 'KARY', 'tanggal_lahir' => '1990-01-01']);
        $this->assertSame('54000.00', $service->attributes($employee, '2026-12-24', true)['potongan_bpjs_tk']);
        $employee->forceFill(['tanggal_lahir' => '1960-01-01']);
        $this->assertSame('44000.00', $service->attributes($employee, '2026-12-24', true)['potongan_bpjs_tk']);
    }

    public function test_excel_and_print_use_saved_bpjs_amounts_and_sources(): void
    {
        $this->seedBpjsTk();
        $controller = app(RekapPremiAbkController::class);
        $controller->store(Request::create('/', 'POST', ['premis' => [
            array_replace($this->payload(), ['bpjs_tk_aktif' => true]), $this->payload(),
        ]]));
        $rekap = RekapPremiAbk::firstOrFail();
        DB::table('pranota_bpjs_details')->update(['rincian_bpjs' => json_encode(['jht_hutang' => 999999])]);
        $path = tempnam(sys_get_temp_dir(), 'premi-bpjs-export-');
        try {
            file_put_contents($path, \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\RekapPremiAbkExport($rekap), \Maatwebsite\Excel\Excel::XLSX));
            \PhpOffice\PhpSpreadsheet\Cell\Cell::setValueBinder(new \PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder);
            $workbook = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('Aktif', $sheet->getCell('M2')->getValue());
            $this->assertEquals(50000, $sheet->getCell('N2')->getValue());
            $this->assertEquals(75000.50, $sheet->getCell('O2')->getValue());
            $this->assertSame('BPJS-DEC', $sheet->getCell('P2')->getValue());
            $this->assertSame('Nonaktif', $sheet->getCell('M3')->getValue());
            $this->assertEquals(0, $sheet->getCell('N3')->getValue());
            $this->assertEquals(50000, $sheet->getCell('N4')->getCalculatedValue());
            $this->assertEquals(200001, $sheet->getCell('O4')->getCalculatedValue());
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
        $html = $controller->print($rekap)->render();
        $this->assertStringContainsString('50.000,00', $html);
        $this->assertStringContainsString('200.001,00', $html);
        $this->assertStringContainsString('BPJS-DEC', $html);
        $this->assertStringNotContainsString('999.999', $html);
        $this->assertStringContainsString('window.print()', $html);
        $middleware = app('router')->getRoutes()->getByName('rekap-premi-abk.print')->gatherMiddleware();
        $this->assertContains('can:rekap-premi-abk-view', $middleware);
    }

    public function test_masa_is_month_number_without_year_or_leading_zero(): void
    {
        $payload = $this->payload();
        unset($payload['masa']);
        foreach (['2027-01-01' => '1', '2026-02-28' => '2', '2026-12-31' => '12'] as $tanggal => $masa) {
            $payload['tanggal'] = $tanggal;
            app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', $payload));
            $this->assertSame($masa, PremiAbk::latest('id')->first()->masa);
        }
    }
}
