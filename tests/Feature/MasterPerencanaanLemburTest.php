<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCrewChecklistComplete;
use App\Http\Middleware\EnsureKaryawanPresent;
use App\Http\Middleware\EnsureUserApproved;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterPerencanaanLemburTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('nama_lengkap');
            $table->string('departemen')->nullable();
            $table->date('tanggal_berhenti')->nullable();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username');
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('permission_id');
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable();
            $table->integer('auditable_id');
            foreach (['user_name', 'auditable_type', 'action', 'module', 'description', 'old_values', 'new_values', 'ip_address', 'user_agent', 'url'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_28_000005_ensure_perencanaan_lemburs_table.php'))->up();
        (require database_path('migrations/2026_12_28_000006_add_master_perencanaan_lembur_permissions.php'))->up();
        DB::table('users')->insert(['id' => 99, 'username' => 'planner']);
        DB::table('karyawans')->insert([
            ['id' => 1, 'nik' => '0133', 'nama_lengkap' => 'Budi', 'departemen' => 'KANTOR', 'tanggal_berhenti' => null],
            ['id' => 2, 'nik' => '0134', 'nama_lengkap' => 'Sudah Berhenti', 'departemen' => 'KANTOR', 'tanggal_berhenti' => '2026-01-01'],
        ]);
        foreach (['view', 'create', 'update', 'delete'] as $action) {
            $name = 'master-perencanaan-lembur-'.$action;
            Gate::define($name, fn ($user) => $user->hasPermissionTo($name));
        }
        $this->withoutMiddleware([EnsureKaryawanPresent::class, EnsureUserApproved::class, EnsureCrewChecklistComplete::class]);
    }

    private function login(array $actions): void
    {
        $user = (new User)->forceFill(['id' => 99, 'username' => 'planner']);
        $user->setRelation('karyawan', null);
        $user->setRelation('roles', new Collection);
        $user->setRelation('unreadNotifications', new Collection);
        $user->setRelation('permissions', new Collection(array_map(fn ($action) => new Permission(['name' => 'master-perencanaan-lembur-'.$action]), $actions)));
        $this->actingAs($user);
    }

    private function payload(): array
    {
        return ['karyawan_id' => 1, 'tanggal' => '2026-12-28', 'jam_mulai' => '19:00', 'jam_selesai' => '08:00',
            'keterangan' => 'Bongkar muat', 'nik' => 'PALSU', 'created_by' => 123];
    }

    public function test_granular_permissions_protect_each_read_and_write_action(): void
    {
        $id = DB::table('perencanaan_lemburs')->insertGetId(['karyawan_id' => 1, 'nik' => '0133', 'tanggal' => '2026-12-28']);
        $this->login([]);
        foreach (['/master/perencanaan-lembur', '/master/perencanaan-lembur/create', '/master/perencanaan-lembur/'.$id.'/edit'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/master/perencanaan-lembur', $this->payload())->assertForbidden();
        $this->put('/master/perencanaan-lembur/'.$id, $this->payload())->assertForbidden();
        $this->delete('/master/perencanaan-lembur/'.$id)->assertForbidden();
        $this->assertDatabaseCount('perencanaan_lemburs', 1);
    }

    public function test_crud_uses_employee_nik_and_authenticated_creator_with_audit_trail(): void
    {
        $this->login(['view', 'create', 'update', 'delete']);
        $this->post('/master/perencanaan-lembur', $this->payload())->assertRedirect(route('master.perencanaan-lembur.index'));
        $plan = DB::table('perencanaan_lemburs')->first();
        $this->assertSame('0133', $plan->nik);
        $this->assertEquals(99, $plan->created_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'created', 'auditable_id' => $plan->id]);
        $payload = $this->payload();
        $payload['jam_selesai'] = null;
        $payload['keterangan'] = 'Sampai selesai';
        $this->put('/master/perencanaan-lembur/'.$plan->id, $payload)->assertRedirect();
        $this->assertDatabaseHas('perencanaan_lemburs', ['id' => $plan->id, 'jam_selesai' => null, 'created_by' => 99]);
        $this->delete('/master/perencanaan-lembur/'.$plan->id)->assertRedirect();
        $this->assertDatabaseCount('perencanaan_lemburs', 0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'deleted', 'auditable_id' => $plan->id]);
    }

    public function test_validation_rejects_invalid_employees_and_times_without_writing_data(): void
    {
        $this->login(['create']);
        foreach ([['karyawan_id' => 999], ['karyawan_id' => 2], ['jam_mulai' => '25:00'], ['jam_selesai' => '19:00'], ['tanggal' => 'bukan tanggal']] as $changes) {
            $this->postJson('/master/perencanaan-lembur', array_replace($this->payload(), $changes))->assertUnprocessable();
        }
        $this->assertDatabaseCount('perencanaan_lemburs', 0);
    }

    public function test_index_filters_records_and_hides_unauthorized_buttons(): void
    {
        $this->login(['view']);
        DB::table('perencanaan_lemburs')->insert([
            ['karyawan_id' => 1, 'nik' => '0133', 'tanggal' => '2026-12-28', 'keterangan' => 'TERPILIH', 'jam_mulai' => '19:00', 'jam_selesai' => '08:00'],
            ['karyawan_id' => 1, 'nik' => '0133', 'tanggal' => '2026-12-29', 'keterangan' => 'TIDAK TERPILIH', 'jam_mulai' => '19:00', 'jam_selesai' => null],
        ]);
        $this->get('/master/perencanaan-lembur?search=0133&start_date=2026-12-28&end_date=2026-12-28')
            ->assertOk()->assertViewHas('plans', fn ($plans) => $plans->total() === 1)
            ->assertSee('Hari berikutnya')->assertDontSee('Tambah Data')->assertDontSee('>Hapus<', false);
        $this->get('/master/perencanaan-lembur?end_date=2026-12-28')->assertOk();
    }

    public function test_form_preserves_current_inactive_employee_but_excludes_others(): void
    {
        $this->login(['create', 'update']);
        $this->get('/master/perencanaan-lembur/create')->assertOk()
            ->assertViewHas('employees', fn ($employees) => $employees->pluck('id')->all() === [1]);
        $id = DB::table('perencanaan_lemburs')->insertGetId(['karyawan_id' => 2, 'nik' => '0134', 'tanggal' => '2026-12-28']);
        $this->get('/master/perencanaan-lembur/'.$id.'/edit')->assertOk()
            ->assertViewHas('employees', fn ($employees) => $employees->contains('id', 2));
    }

    public function test_permission_matrix_roundtrip_and_migration_preserve_existing_table(): void
    {
        $controller = app(\App\Http\Controllers\UserController::class);
        $toIds = new \ReflectionMethod($controller, 'convertMatrixPermissionsToIds');
        $ids = $toIds->invoke($controller, ['master-perencanaan-lembur' => ['view' => '1', 'create' => '1']]);
        $this->assertCount(2, $ids);
        $toMatrix = new \ReflectionMethod($controller, 'convertPermissionsToMatrix');
        $matrix = $toMatrix->invoke($controller, Permission::whereIn('id', $ids)->pluck('name')->all());
        $this->assertSame(['view' => true, 'create' => true], $matrix['master-perencanaan-lembur']);
        DB::table('perencanaan_lemburs')->insert(['karyawan_id' => 1, 'tanggal' => '2026-12-28']);
        $migration = require database_path('migrations/2026_12_28_000005_ensure_perencanaan_lemburs_table.php');
        $migration->up();
        $migration->down();
        $this->assertDatabaseCount('perencanaan_lemburs', 1);
    }

    public function test_master_directory_visibility_follows_view_permission(): void
    {
        $this->login(['view']);
        $this->get('/master/data')->assertOk()->assertSee(route('master.perencanaan-lembur.index'), false);
        $this->login([]);
        $this->get('/master/data')->assertOk()->assertDontSee(route('master.perencanaan-lembur.index'), false);
    }
}
