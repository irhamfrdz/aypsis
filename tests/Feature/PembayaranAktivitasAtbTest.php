<?php

namespace Tests\Feature;

use App\Http\Controllers\PembayaranAktivitasAtbController;
use App\Http\Controllers\UserController;
use App\Models\PembayaranAktivitasAtb;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PembayaranAktivitasAtbTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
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
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('nama_akun');
            $table->string('nomor_akun')->nullable();
            $table->string('kode_nomor')->nullable();
            $table->decimal('saldo', 18, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('coa_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coa_id');
            $table->date('tanggal_transaksi');
            $table->string('nomor_referensi');
            $table->string('jenis_transaksi')->nullable();
            $table->text('keterangan')->nullable();
            foreach (['debit', 'kredit', 'saldo'] as $column) {
                $table->decimal($column, 18, 2)->default(0);
            }
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi')->nullable();
            $table->string('no_kir')->nullable();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'auditable_id'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['user_name', 'auditable_type', 'action', 'module', 'description', 'old_values', 'new_values', 'ip_address', 'user_agent', 'url'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->string('nomor_accurate')->nullable();
        });
        (require database_path('migrations/2026_12_01_120000_create_pembayaran_aktivitas_atbs_table.php'))->up();
        DB::table('pembayaran_aktivitas_lains')->insert(['id' => 1, 'nomor' => 'PAL/TEST/0001', 'nomor_accurate' => 'ORIGINAL']);
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nama_akun' => 'Biaya ATB', 'saldo' => 0],
            ['id' => 2, 'nama_akun' => 'Bank', 'saldo' => 1000000],
            ['id' => 3, 'nama_akun' => 'PPh', 'saldo' => 0],
        ]);
        DB::table('users')->insert(['id' => 1, 'username' => 'penguji']);
        $user = User::findOrFail(1);
        $user->setRelation('karyawan', null);
        $user->setRelation('roles', collect());
        $user->setRelation('permissions', collect());
        $user->setRelation('unreadNotifications', collect());
        $this->actingAs($user);
        foreach (['view', 'create', 'update', 'delete', 'approve', 'print'] as $action) {
            Gate::define('pembayaran-aktivitas-atb-'.$action, fn () => true);
        }
    }

    private function payload(int $amount = 100000): array
    {
        return [
            'tanggal' => '2026-12-01', 'jenis_aktivitas' => 'Pembayaran Lain Lain',
            'lokasi' => 'jakarta', 'penerima' => 'Vendor ATB', 'keterangan' => 'Biaya aktivitas ATB',
            'debit_kredit' => 'kredit', 'akun_bank_id' => 2,
            'pph_persen' => '2', 'akun_pph_id' => 3,
            'akun_details' => [['akun_coa_id' => 1, 'nominal' => $amount, 'memo' => 'Jasa ATB']],
        ];
    }

    public function test_direct_payment_and_edit_keep_tax_journal_balanced_and_delete_restores_balances(): void
    {
        $this->post(route('pembayaran-aktivitas-atb.store'), $this->payload())
            ->assertRedirect(route('pembayaran-aktivitas-atb.index'));
        $payment = PembayaranAktivitasAtb::sole();
        $this->assertStringStartsWith('PATB/', $payment->nomor);
        $this->assertSame(2000, $payment->pph_nominal);
        $this->assertSame(98000, $payment->grand_total);
        $this->assertDatabaseHas('coa_transactions', ['coa_id' => 2, 'kredit' => 98000, 'nomor_referensi' => $payment->nomor]);
        $this->assertEquals(100000, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(100000, DB::table('coa_transactions')->sum('kredit'));

        $this->put(route('pembayaran-aktivitas-atb.update', $payment), $this->payload(200000))
            ->assertRedirect(route('pembayaran-aktivitas-atb.show', $payment));
        $this->assertSame(196000, $payment->fresh()->grand_total);
        $this->assertDatabaseCount('coa_transactions', 3);
        $this->assertDatabaseHas('akun_coa', ['id' => 2, 'saldo' => 804000]);
        $this->assertDatabaseHas('pembayaran_aktivitas_lains', ['id' => 1, 'nomor_accurate' => 'ORIGINAL']);

        $this->delete(route('pembayaran-aktivitas-atb.destroy', $payment))
            ->assertRedirect(route('pembayaran-aktivitas-atb.index'));
        $this->assertSoftDeleted('pembayaran_aktivitas_atbs', ['id' => $payment->id]);
        $this->assertDatabaseCount('coa_transactions', 0);
        $this->assertDatabaseHas('akun_coa', ['id' => 2, 'saldo' => 1000000]);
        $this->assertDatabaseHas('akun_coa', ['id' => 1, 'saldo' => 0]);
        $this->assertDatabaseHas('akun_coa', ['id' => 3, 'saldo' => 0]);
    }

    public function test_approval_and_paid_do_not_post_the_journal_again(): void
    {
        $this->post(route('pembayaran-aktivitas-atb.store'), $this->payload())->assertSessionHasNoErrors();
        $payment = PembayaranAktivitasAtb::sole();
        $this->post(route('pembayaran-aktivitas-atb.mark-as-paid', $payment))->assertStatus(422);
        $this->post(route('pembayaran-aktivitas-atb.approve', $payment))->assertRedirect();
        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame(1, $payment->fresh()->approved_by);
        $this->post(route('pembayaran-aktivitas-atb.approve', $payment))->assertStatus(422);
        $this->post(route('pembayaran-aktivitas-atb.mark-as-paid', $payment))->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertDatabaseCount('coa_transactions', 3);
    }

    public function test_permissions_are_separate_and_denied_requests_do_not_write_data(): void
    {
        Gate::define('pembayaran-aktivitas-atb-create', fn () => false);
        Gate::define('pembayaran-aktivitas-lain-create', fn () => true);
        $this->post(route('pembayaran-aktivitas-atb.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseCount('pembayaran_aktivitas_atbs', 0);
        $this->assertDatabaseCount('coa_transactions', 0);
        $this->assertDatabaseCount('permissions', 6);
    }

    public function test_model_binding_and_accurate_update_do_not_touch_original_payment_with_same_id(): void
    {
        $this->post(route('pembayaran-aktivitas-atb.store'), $this->payload())->assertRedirect();
        $payment = PembayaranAktivitasAtb::sole();
        $this->patch(route('pembayaran-aktivitas-atb.update-nomor-accurate', $payment), ['nomor_accurate' => 'ATB-001'])->assertRedirect();
        $this->assertSame('ATB-001', $payment->fresh()->nomor_accurate);
        $this->assertDatabaseHas('pembayaran_aktivitas_lains', ['id' => 1, 'nomor_accurate' => 'ORIGINAL']);
        $route = Route::getRoutes()->match(Request::create('/pembayaran-aktivitas-atb/print'));
        $this->assertSame('pembayaran-aktivitas-atb.print.index', $route->getName());
        $this->assertFalse(Route::has('pembayaran-aktivitas-atb.store-invoice'));
    }

    public function test_filtered_list_and_receipt_only_use_atb_payments(): void
    {
        $this->post(route('pembayaran-aktivitas-atb.store'), $this->payload())->assertRedirect();
        $controller = app(PembayaranAktivitasAtbController::class);
        $view = $controller->index(Request::create('/', 'GET', ['search' => 'Vendor tidak ada']));
        $this->assertCount(0, $view->getData()['pembayarans']);
        $view = $controller->index(Request::create('/', 'GET', ['search' => 'PATB/']));
        $this->assertCount(1, $view->getData()['pembayarans']);
        $this->assertStringContainsString('Pembayaran Aktivitas ATB', $controller->print(PembayaranAktivitasAtb::sole())->render());
    }

    public function test_master_user_matrix_saves_and_restores_all_six_atb_permissions(): void
    {
        $controller = app(UserController::class);
        $actions = ['view', 'create', 'update', 'delete', 'approve', 'print'];
        $input = ['pembayaran-aktivitas-atb' => array_fill_keys($actions, '1')];
        $ids = $controller->testConvertMatrixPermissionsToIds($input);
        $this->assertCount(6, $ids);
        $names = DB::table('permissions')->whereIn('id', $ids)->pluck('name')->all();
        $matrix = $controller->testConvertPermissionsToMatrix($names);
        foreach ($actions as $action) {
            $this->assertTrue($matrix['pembayaran-aktivitas-atb'][$action]);
        }
        $this->assertArrayNotHasKey('pembayaran-aktivitas-lain', $matrix);

        $ids = $controller->testConvertMatrixPermissionsToIds([
            'pembayaran-aktivitas-atb' => ['view' => '1', 'create' => '0', 'approve' => false, 'print' => '1', 'export' => '1'],
        ]);
        $this->assertEqualsCanonicalizing(
            ['pembayaran-aktivitas-atb-view', 'pembayaran-aktivitas-atb-print'],
            DB::table('permissions')->whereIn('id', $ids)->pluck('name')->all()
        );
    }

    public function test_master_user_edit_displays_saved_atb_checkboxes(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = view('master-user.edit', [
            'user' => auth()->user(), 'permissions' => collect(), 'userPermissions' => [],
            'userSimplePermissions' => [], 'karyawans' => collect(), 'karyawanTidakTetaps' => collect(),
            'users' => collect(), 'templates' => [],
            'userMatrixPermissions' => ['pembayaran-aktivitas-atb' => ['view' => true, 'approve' => true]],
        ])->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        foreach (['view', 'create', 'update', 'delete', 'approve', 'print'] as $action) {
            $nodes = $xpath->query('//input[@name="permissions[pembayaran-aktivitas-atb]['.$action.']"]');
            $this->assertCount(1, $nodes);
            $this->assertSame(in_array($action, ['view', 'approve'], true), $nodes->item(0)->hasAttribute('checked'));
        }
    }
}
