<?php

namespace Tests\Feature;

use App\Http\Controllers\RekapPremiAbkController;
use App\Http\Controllers\UserController;
use App\Models\PremiAbk;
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
        $this->assertSame(1, $controller->index()->getData()['premis']->total());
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

    public function test_invalid_inputs_do_not_create_premi(): void
    {
        foreach ([['karyawan_id' => 2], ['karyawan_id' => 3], ['nama_kapal' => ''], ['nama_kapal' => '   '], ['nama_kapal' => str_repeat('A', 256)], ['jumlah' => '-1'], ['jumlah' => '0'], ['jumlah' => '12.345'], ['tanggal' => 'invalid'], ['no_kbj' => '']] as $invalid) {
            try {
                app(RekapPremiAbkController::class)->store(Request::create('/', 'POST', array_replace($this->payload(), $invalid)));
                $this->fail('Invalid input should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey(array_key_first($invalid), $exception->errors());
            }
        }
        $this->assertSame(0, PremiAbk::count());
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
