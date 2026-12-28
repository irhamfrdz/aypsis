<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendancePicApprovalTest extends TestCase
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
            $table->string('divisi')->nullable();
            $table->string('pekerjaan')->nullable();
            $table->string('nik_supervisor')->nullable();
        });
        (require database_path('migrations/2026_11_30_170000_add_pic_absensi_to_karyawans_table.php'))->up();
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id')->nullable();
            $table->string('nik')->nullable();
            $table->string('status');
            $table->string('tipe')->nullable();
            $table->date('tanggal_kerja_manual')->nullable();
            $table->string('device')->nullable();
            $table->text('keterangan')->nullable();
            $table->dateTime('waktu');
            $table->timestamps();
        });
        DB::table('karyawans')->insert([
            ['id' => 1, 'nik' => 'PIC1', 'nama_lengkap' => 'PIC Satu', 'pic_absensi_id' => null, 'nik_supervisor' => null],
            ['id' => 2, 'nik' => 'PIC2', 'nama_lengkap' => 'PIC Dua', 'pic_absensi_id' => null, 'nik_supervisor' => null],
            ['id' => 3, 'nik' => 'EMP1', 'nama_lengkap' => 'Karyawan Satu', 'pic_absensi_id' => 1, 'nik_supervisor' => 'PIC2'],
            ['id' => 4, 'nik' => 'EMP2', 'nama_lengkap' => 'Karyawan Dua', 'pic_absensi_id' => 2, 'nik_supervisor' => 'PIC1'],
            ['id' => 5, 'nik' => 'EMP3', 'nama_lengkap' => 'Belum Ada PIC', 'pic_absensi_id' => null, 'nik_supervisor' => 'PIC1'],
        ]);
        foreach ([3, 4, 5] as $id) {
            DB::table('absensis')->insert(['id' => $id, 'karyawan_id' => $id, 'nik' => 'EMP'.($id - 2),
                'status' => 'PERSETUJUAN', 'waktu' => '2026-11-30 13:00:00']);
        }
        $this->withoutMiddleware();
    }

    private function loginAsPic(?int $id, string $username = 'pic'): void
    {
        $user = new User(['username' => $username]);
        $user->id = 99;
        $user->setRelation('karyawan', $id ? Karyawan::findOrFail($id) : null);
        $user->setRelation('permissions', new \Illuminate\Database\Eloquent\Collection([
            new \App\Models\Permission(['name' => 'approval-absensi-view']),
        ]));
        $this->actingAs($user);
    }

    private function createPermissionSchema(): void
    {
        DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', fn (...$parts) => implode('', $parts));
        foreach (\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->integer('karyawan_id')->nullable();
                foreach (['nik', 'nama', 'divisi', 'jenis_izin', 'jenis_cuti', 'tipe_absen', 'status', 'alasan', 'keterangan', 'lampiran', 'foto', 'jam_mulai', 'jam_selesai', 'waktu'] as $column) {
                    $table->string($column)->nullable();
                }
                foreach (['tanggal_mulai', 'tanggal_selesai', 'tanggal'] as $column) {
                    $table->date($column)->nullable();
                }
                $table->timestamps();
            });
            foreach ([3, 4, 5] as $id) {
                DB::table($name)->insert(['id' => $id, 'karyawan_id' => $id, 'nik' => 'EMP'.($id - 2),
                    'jenis_izin' => 'Sakit', 'jenis_cuti' => 'Tahunan', 'tipe_absen' => 'masuk',
                    'tanggal_mulai' => '2026-11-30', 'tanggal_selesai' => '2026-11-30',
                    'status' => in_array($name, ['persetujuan_absensi_lupas', 'persetujuan_absensi_lemburs'], true) ? 'pending' : 'PENDING', 'created_at' => now()]);
            }
        }
        Schema::create('saldo_cutis', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id');
            $table->integer('tahun');
            $table->integer('total_cuti');
            $table->integer('cuti_terpakai');
            $table->integer('sisa_cuti');
            $table->timestamps();
        });
    }

    private function earlyLeavePermission(?string $time = '15:00'): void
    {
        $this->createPermissionSchema();
        DB::table('permohonan_izins')->where('id', 3)->update([
            'jenis_izin' => 'pulang_cepat', 'waktu' => $time,
        ]);
        $this->loginAsPic(1);
    }

    public function test_early_leave_approval_creates_checkout_at_requested_time_only_once(): void
    {
        $this->earlyLeavePermission();
        \App\Models\Absensi::withoutEvents(function () {
            $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3])->assertOk();
            $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3])->assertConflict();
        });
        $this->assertDatabaseHas('absensis', [
            'nik' => 'EMP1', 'waktu' => '2026-11-30 15:00:00', 'tipe' => 'Pulang',
            'status' => 'HADIR', 'device' => 'Persetujuan Izin', 'tanggal_kerja_manual' => '2026-11-30',
        ]);
        $this->assertSame(1, DB::table('absensis')->where('tipe', 'Pulang')->count());
    }

    public function test_early_leave_approval_preserves_existing_actual_checkout(): void
    {
        $this->earlyLeavePermission();
        DB::table('absensis')->insert(['nik' => 'EMP1', 'karyawan_id' => 3,
            'tipe' => 'Pulang', 'status' => 'HADIR', 'waktu' => '2026-11-30 15:20:00']);
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3])->assertOk();
        $this->assertSame(1, DB::table('absensis')->where('tipe', 'Pulang')->count());
        $this->assertDatabaseHas('absensis', ['tipe' => 'Pulang', 'waktu' => '2026-11-30 15:20:00']);
    }

    public function test_early_leave_without_valid_time_does_not_approve_or_create_checkout(): void
    {
        $this->earlyLeavePermission(null);
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors('waktu');
        $this->assertDatabaseHas('permohonan_izins', ['id' => 3, 'status' => 'PENDING']);
        $this->assertSame(0, DB::table('absensis')->where('tipe', 'Pulang')->count());
    }

    public function test_early_leave_resolves_employee_by_nik_and_covers_each_permission_date(): void
    {
        $this->earlyLeavePermission('15:30');
        DB::table('permohonan_izins')->where('id', 3)->update([
            'karyawan_id' => null, 'tanggal_selesai' => '2026-12-01',
        ]);
        \App\Models\Absensi::withoutEvents(function () {
            $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3])->assertOk();
        });
        $this->assertSame(2, DB::table('absensis')->where('tipe', 'Pulang')->count());
        $this->assertDatabaseHas('absensis', ['karyawan_id' => 3, 'waktu' => '2026-12-01 15:30:00', 'tipe' => 'Pulang']);
    }

    public function test_permission_inbox_and_history_follow_the_same_pic(): void
    {
        $this->createPermissionSchema();
        $this->loginAsPic(1, 'admin');
        $response = $this->getJson('/master/api/admin/pending-permissions')->assertOk()->assertJsonCount(3);
        $this->assertSame([3], array_values(array_unique(array_column($response->json(), 'karyawan_id'))));
        foreach (\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES as $name) {
            DB::table($name)->update(['status' => 'APPROVED']);
        }
        $response = $this->getJson('/master/api/admin/history-permissions')->assertOk()->assertJsonCount(4);
        $this->assertSame([3], array_values(array_unique(array_column($response->json(), 'karyawan_id'))));
        $this->loginAsPic(null, 'admin');
        $this->getJson('/master/api/admin/history-permissions')->assertExactJson([]);
    }

    public function test_permissions_cannot_be_processed_or_printed_by_another_pic(): void
    {
        $this->createPermissionSchema();
        $this->loginAsPic(2);
        foreach (\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES as $name) {
            foreach (['approve', 'reject'] as $action) {
                $this->postJson('/master/api/admin/permissions/'.$action, ['permission_id' => 3, 'tabel_sumber' => $name])->assertForbidden();
                $this->assertSame('PENDING', strtoupper(DB::table($name)->where('id', 3)->value('status')));
            }
            $this->getJson('/master/persetujuan-absensi/print/'.$name.'/3')->assertForbidden();
            $this->getJson('/master/persetujuan-absensi/print-multiple?'.http_build_query([
                'items' => [['type' => $name, 'id' => 3]],
            ]))->assertForbidden();
        }
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3, 'tabel_sumber' => 'karyawans'])->assertUnprocessable();
    }

    public function test_pic_can_approve_annual_leave_once_and_reject_own_permission(): void
    {
        $this->createPermissionSchema();
        $this->loginAsPic(1);
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3, 'tabel_sumber' => 'cutis'])->assertOk();
        $this->assertEquals(1, DB::table('saldo_cutis')->where('karyawan_id', 3)->value('cuti_terpakai'));
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 3, 'tabel_sumber' => 'cutis'])->assertConflict();
        $this->assertEquals(1, DB::table('saldo_cutis')->where('karyawan_id', 3)->value('cuti_terpakai'));
        $this->postJson('/master/api/admin/permissions/reject', ['permission_id' => 3, 'tabel_sumber' => 'permohonan_izins'])->assertOk();
        $this->assertSame('REJECTED', DB::table('permohonan_izins')->where('id', 3)->value('status'));
    }

    public function test_inbox_follows_pic_instead_of_supervisor_and_hides_unassigned_employees(): void
    {
        $this->loginAsPic(1);
        $this->getJson('/master/api/admin/pending-attendance')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 3);
        $this->loginAsPic(2);
        $this->getJson('/master/api/admin/pending-attendance')->assertOk()->assertJsonCount(1)->assertJsonPath('0.id', 4);
        $this->loginAsPic(null, 'admin');
        $this->getJson('/master/api/admin/pending-attendance')->assertOk()->assertExactJson([]);
    }

    public function test_other_pic_cannot_approve_or_reject_by_submitting_another_attendance_id(): void
    {
        $this->loginAsPic(2);
        foreach (['approve', 'reject'] as $action) {
            $this->postJson('/master/api/attendance/'.$action, ['attendance_id' => 3])->assertForbidden();
            $this->assertSame('PERSETUJUAN', DB::table('absensis')->where('id', 3)->value('status'));
        }
        $this->loginAsPic(1);
        $this->postJson('/master/api/attendance/approve', ['attendance_id' => 3])->assertOk();
        $this->assertSame('HADIR', DB::table('absensis')->where('id', 3)->value('status'));
        $this->postJson('/master/api/attendance/reject', ['attendance_id' => 3])->assertForbidden();
        $this->loginAsPic(2);
        $this->postJson('/master/api/attendance/reject', ['attendance_id' => 4])->assertOk();
        $this->assertSame('DITOLAK', DB::table('absensis')->where('id', 4)->value('status'));
    }

    public function test_reassignment_moves_pending_request_to_new_pic(): void
    {
        DB::table('karyawans')->where('id', 3)->update(['pic_absensi_id' => 2]);
        $this->loginAsPic(1);
        $this->getJson('/master/api/admin/pending-attendance')->assertExactJson([]);
        $this->loginAsPic(2);
        $this->getJson('/master/api/admin/pending-attendance')->assertJsonCount(2);
    }

    public function test_admin_and_hrd_still_only_receive_their_own_pic_assignments(): void
    {
        DB::table('karyawans')->where('id', 1)->update(['pekerjaan' => 'HRD']);
        $this->loginAsPic(1, 'admin');
        $this->getJson('/master/api/admin/pending-attendance')->assertJsonCount(1)->assertJsonPath('0.id', 3);
        $this->postJson('/master/api/attendance/approve', ['attendance_id' => 4])->assertForbidden();
        $this->loginAsPic(1);
        $this->getJson('/master/api/admin/pending-attendance')->assertJsonCount(1)->assertJsonPath('0.id', 3);
    }

    public function test_hrd_can_process_all_permission_requests_with_pending_status_guard(): void
    {
        $this->createPermissionSchema();
        DB::table('karyawans')->where('id', 1)->update(['pekerjaan' => ' hrd ']);
        DB::table('permohonan_izins')->where('id', 4)->update(['jenis_izin' => 'Pulang Cepat', 'status' => 'Pending SPV']);
        $this->loginAsPic(1);
        $response = $this->getJson('/master/api/admin/pending-permissions')->assertOk()->assertJsonCount(9);
        $this->assertContains('Pulang Cepat', array_column($response->json(), 'jenis_izin'));
        $this->assertSame([3, 4, 5], array_values(array_unique(array_column($response->json(), 'karyawan_id'))));
        $this->postJson('/master/api/admin/permissions/reject', ['permission_id' => 4, 'tabel_sumber' => 'permohonan_izins'])->assertOk();
        $this->assertSame('REJECTED', DB::table('permohonan_izins')->where('id', 4)->value('status'));
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 5, 'tabel_sumber' => 'cutis'])->assertOk();
        $this->postJson('/master/api/admin/permissions/approve', ['permission_id' => 5, 'tabel_sumber' => 'cutis'])->assertConflict();
        $this->postJson('/master/api/admin/permissions/reject', ['permission_id' => 5, 'tabel_sumber' => 'persetujuan_absensi_lupas'])->assertOk();
        $record = \App\Services\AttendanceApprovalAccess::authorizePermission(auth()->user(), 'permohonan_izins', 4, false);
        $this->assertEquals(4, $record->id);
        foreach (\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES as $name) {
            DB::table($name)->update(['status' => 'APPROVED']);
        }
        $this->getJson('/master/api/admin/history-permissions')->assertOk()->assertJsonCount(12);
        auth()->user()->setRelation('permissions', new \Illuminate\Database\Eloquent\Collection);
        $this->getJson('/master/api/admin/pending-permissions')->assertForbidden();
    }

    public function test_assigned_pic_still_requires_menu_permission(): void
    {
        $this->loginAsPic(1);
        auth()->user()->setRelation('permissions', new \Illuminate\Database\Eloquent\Collection);
        $this->getJson('/master/api/admin/pending-attendance')->assertForbidden();
        $this->postJson('/master/api/attendance/approve', ['attendance_id' => 3])->assertForbidden();
    }
}
