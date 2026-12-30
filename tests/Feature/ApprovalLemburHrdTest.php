<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\ApprovalLemburHrd;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\OvertimeAttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class ApprovalLemburHrdTest extends MasterPerencanaanLemburTest
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['attendance.require_overtime_plan_approval' => true]);
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik');
            $table->string('tipe');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
            $table->unsignedBigInteger('mesin_id')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_29_000001_create_approval_lembur_hrds_table.php'))->up();
        (require database_path('migrations/2026_10_15_110000_create_absensi_deletion_marks_table.php'))->up();
        Gate::define('approval-lembur-hrd-view', fn ($user) => $user->username === 'hrd');
        Gate::define('approval-lembur-hrd-approve', fn ($user) => $user->username === 'hrd');
    }

    private function hrd(string $username = 'hrd'): void
    {
        $user = (new User)->forceFill(['id' => 99, 'username' => $username]);
        foreach (['roles', 'permissions', 'unreadNotifications'] as $relation) {
            $user->setRelation($relation, new Collection);
        }
        $user->setRelation('karyawan', null);
        $this->actingAs($user);
    }

    private function scan(string $type, string $at): Absensi
    {
        return Absensi::create(['karyawan_id' => 1, 'nik' => '0133', 'tipe' => $type, 'waktu' => $at]);
    }

    private function calculated()
    {
        return app(OvertimeAttendanceService::class)->dailyForEmployees(Karyawan::all(), Carbon::parse('2026-12-28'), Carbon::parse('2026-12-28'))->get(1, collect());
    }

    private function plan(): void
    {
        DB::table('perencanaan_lemburs')->insert([
            'karyawan_id' => 1, 'nik' => '0133', 'tanggal' => '2026-12-28',
            'jam_mulai' => '19:00', 'jam_selesai' => '08:00', 'created_by' => 99,
        ]);
    }

    public function test_disabled_enforcement_does_not_hold_pending_or_rejected_overtime(): void
    {
        config(['attendance.require_overtime_plan_approval' => false]);
        $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $end = $this->scan('lembur_pulang', '2026-12-28 22:00:00');
        $this->assertDatabaseCount('approval_lembur_hrds', 2);
        $this->assertCount(1, $this->calculated());
        $this->assertEquals(180, $this->calculated()->first()->durasi_menit);
        DB::table('approval_lembur_hrds')->update(['status' => 'rejected']);
        $this->assertEquals(180, $this->calculated()->first()->durasi_menit);
        config(['attendance.require_overtime_plan_approval' => true]);
        $this->assertCount(0, $this->calculated());
        config(['attendance.require_overtime_plan_approval' => false]);
        $this->hrd();
        $this->get(route('master.approval-lembur-hrd.index'))->assertOk()->assertSee('sedang dinonaktifkan');
        $this->assertDatabaseHas('absensis', ['id' => $end->id, 'waktu' => '2026-12-28 22:00:00']);
    }

    public function test_unplanned_overtime_is_held_until_both_scans_are_approved(): void
    {
        $this->hrd();
        $start = $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $end = $this->scan('lembur_pulang', '2026-12-29 07:00:00');
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $end->id, 'tanggal_kerja' => '2026-12-28', 'status' => 'pending']);
        $this->assertCount(0, $this->calculated());
        foreach ([$start, $end] as $scan) {
            $review = ApprovalLemburHrd::where('absensi_id', $scan->id)->firstOrFail();
            $this->post(route('master.approval-lembur-hrd.decide', $review), ['status' => 'approved', 'revision' => $review->revision, 'catatan_hrd' => 'Pekerjaan darurat diverifikasi.'])->assertRedirect();
            if ($scan->id === $start->id) {
                $this->assertCount(0, $this->calculated());
            }
        }
        $this->assertCount(1, $this->calculated());
        $this->assertEquals(720, $this->calculated()->first()->durasi_menit);
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $end->id, 'decided_by' => 99, 'status' => 'approved']);
        $this->assertDatabaseHas('absensis', ['id' => $end->id, 'waktu' => '2026-12-29 07:00:00']);
        $review = ApprovalLemburHrd::where('absensi_id', $start->id)->first();
        $this->postJson(route('master.approval-lembur-hrd.decide', $review), ['status' => 'rejected', 'catatan_hrd' => 'Ubah keputusan'])->assertUnprocessable();
        $start->update(['waktu' => '2026-12-28 20:00:00']);
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $start->id, 'status' => 'pending', 'decided_by' => null]);
        $this->assertCount(0, $this->calculated());
    }

    public function test_planned_overnight_scans_pass_but_outside_hours_are_held(): void
    {
        $this->plan();
        $start = $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $end = $this->scan('lembur_pulang', '2026-12-29 07:00:00');
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $start->id, 'status' => 'matched']);
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $end->id, 'status' => 'matched']);
        $this->assertCount(1, $this->calculated());
        $end->update(['waktu' => '2026-12-29 09:00:00']);
        $this->assertDatabaseHas('approval_lembur_hrds', ['absensi_id' => $end->id, 'status' => 'pending']);
        $this->assertCount(0, $this->calculated());
    }

    public function test_permissions_notes_rejection_and_menu_filters(): void
    {
        $log = $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $review = ApprovalLemburHrd::where('absensi_id', $log->id)->firstOrFail();
        $url = route('master.approval-lembur-hrd.decide', $review);
        $this->hrd('pic');
        $this->get(route('master.approval-lembur-hrd.index'))->assertForbidden();
        $this->post($url, ['status' => 'approved', 'catatan_hrd' => 'PIC'])->assertForbidden();
        $this->hrd();
        $this->get(route('master.approval-lembur-hrd.index'))->assertOk()->assertSee('0133')->assertSee('Approval Lembur HRD');
        $this->postJson($url, ['status' => 'approved'])->assertUnprocessable();
        $this->post($url, ['status' => 'rejected', 'revision' => $review->revision, 'catatan_hrd' => 'Tidak ada penugasan.'])->assertRedirect();
        $this->get(route('master.approval-lembur-hrd.index', ['status' => 'rejected']))->assertOk()->assertSee('Tidak ada penugasan.');
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => ApprovalLemburHrd::class, 'action' => 'updated']);
        $this->assertCount(0, $this->calculated());
    }

    public function test_missing_review_fails_closed_and_historical_scans_remain_unchanged(): void
    {
        $this->plan();
        $start = $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $this->scan('lembur_pulang', '2026-12-28 22:00:00');
        DB::table('approval_lembur_hrds')->where('absensi_id', $start->id)->delete();
        $this->assertCount(0, $this->calculated());
        DB::table('absensis')->update(['lembur_requires_review' => false]);
        $this->assertCount(1, $this->calculated());
    }

    public function test_stale_approval_form_cannot_approve_a_corrected_scan(): void
    {
        $this->hrd();
        $scan = $this->scan('lembur_masuk', '2026-12-28 19:00:00');
        $review = ApprovalLemburHrd::where('absensi_id', $scan->id)->firstOrFail();
        $scan->update(['waktu' => '2026-12-28 20:00:00']);
        $this->postJson(route('master.approval-lembur-hrd.decide', $review), [
            'status' => 'approved', 'revision' => $review->revision, 'catatan_hrd' => 'Form lama',
        ])->assertUnprocessable();
        $this->assertSame('pending', $review->fresh()->status);
    }

    public function test_usb_import_checks_plans_preserves_machine_types_and_skips_duplicates(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'aypsis-attlog-');
        try {
            file_put_contents($file, "0133 2026-12-29 07:00:00 1 5\n0133 2026-12-28 19:00:00 1 4\n");
            $this->artisan('import:attlog', ['file' => $file])->assertSuccessful();
            $this->assertDatabaseCount('approval_lembur_hrds', 2);
            $this->assertDatabaseHas('approval_lembur_hrds', ['tipe' => 'lembur_pulang', 'tanggal_kerja' => '2026-12-28', 'status' => 'pending']);
            $this->assertCount(0, $this->calculated());
            $this->artisan('import:attlog', ['file' => $file])->assertSuccessful();
            $this->assertDatabaseCount('absensis', 2);
        } finally {
            unlink($file);
        }
    }

    public function test_hrd_permissions_roundtrip_in_user_matrix(): void
    {
        $controller = app(\App\Http\Controllers\UserController::class);
        $ids = $controller->testConvertMatrixPermissionsToIds(['approval-lembur-hrd' => ['view' => '1', 'approve' => '1', 'delete' => '1']]);
        $this->assertCount(2, $ids);
        $method = new \ReflectionMethod($controller, 'convertPermissionsToMatrix');
        $matrix = $method->invoke($controller, DB::table('permissions')->whereIn('id', $ids)->pluck('name')->all());
        $this->assertSame(['view' => true, 'approve' => true], $matrix['approval-lembur-hrd']);
    }

    public function test_hrd_permission_checkboxes_preserve_saved_access(): void
    {
        foreach ([[], ['approval-lembur-hrd' => ['view' => true, 'approve' => true]]] as $matrix) {
            $html = view('master-user.partials.approval-lembur-hrd-permissions', ['userMatrixPermissions' => $matrix])->render();
            $this->assertStringContainsString('data-parent="approval"', $html);
            $this->assertStringContainsString('permissions[approval-lembur-hrd][view]', $html);
            $this->assertStringContainsString('permissions[approval-lembur-hrd][approve]', $html);
            $this->assertSame($matrix === [] ? 0 : 2, substr_count($html, 'checked'));
        }
    }
}
