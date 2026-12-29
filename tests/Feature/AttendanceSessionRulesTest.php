<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\AbsensiSyncController;
use App\Http\Controllers\Api\ApiAttendanceController;
use App\Models\Absensi;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\WorkingHoursService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceSessionRulesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('departemen')->nullable();
        });
        Schema::create('jam_kerjas', function (Blueprint $table) {
            $table->id();
            $table->string('departemen');
            foreach (['jam_masuk', 'jam_keluar', 'jam_masuk_sabtu', 'jam_keluar_sabtu', 'jam_lembur_mulai', 'jam_lembur_pulang'] as $field) {
                $table->time($field)->nullable();
            }
            $table->integer('absen_masuk_lebih_awal_menit')->default(60);
            $table->integer('toleransi_keterlambatan')->default(0);
            $table->integer('toleransi_keterlambatan_sabtu')->default(0);
            $table->boolean('lembur_sampai_selesai')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id')->nullable();
            $table->string('nik');
            $table->string('tipe');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
            $table->integer('mesin_id')->nullable();
            foreach (['status', 'device', 'foto', 'detail_lokasi', 'keterangan'] as $field) {
                $table->text($field)->nullable();
            }
            $table->decimal('latitude')->nullable();
            $table->decimal('longitude')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_28_000004_add_attendance_session_rules.php'))->up();
        Schema::create('absensi_deletion_marks', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->dateTime('waktu');
            $table->string('tipe');
        });
        Schema::create('lokasi_absensis', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active');
            $table->string('tipe_penugasan')->nullable();
        });
        Schema::create('lokasi_absensi_karyawan', function (Blueprint $table) {
            $table->integer('karyawan_id');
            $table->integer('lokasi_absensi_id');
        });
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '0133', 'departemen' => 'KANTOR']);
        DB::table('jam_kerjas')->insert([
            'departemen' => 'KANTOR', 'jam_masuk' => '09:00', 'jam_keluar' => '17:00',
            'jam_masuk_sabtu' => '08:00', 'jam_keluar_sabtu' => '13:00',
            'jam_lembur_mulai' => '19:00', 'jam_lembur_pulang' => '08:00',
        ]);
        new Absensi; // Boot creating/saving listeners; suppress only audit/notification side effects.
        Event::forget('eloquent.created: '.Absensi::class);
    }

    private function scan(string $at, string $type): Absensi
    {
        return Absensi::create(['nik' => '0133', 'karyawan_id' => 1, 'waktu' => $at, 'tipe' => $type]);
    }

    public function test_regular_overtime_and_next_day_checkin_are_separate_sessions(): void
    {
        $this->scan('2026-12-25 08:00', 'Masuk');
        $checkout = $this->scan('2026-12-25 18:00', 'Pulang');
        $start = $this->scan('2026-12-25 19:00', 'Masuk');
        $end = $this->scan('2026-12-26 08:00', 'Pulang');
        $next = $this->scan('2026-12-26 09:00', 'Masuk');
        $this->assertSame('Pulang', $checkout->tipe);
        $this->assertNull($checkout->session_review_reason);
        $this->assertSame('lembur_masuk', $start->tipe);
        $this->assertSame('Masuk', $start->tipe_asal);
        $this->assertSame('lembur_pulang', $end->tipe);
        $this->assertSame('Pulang', $end->tipe_asal);
        $this->assertSame('2026-12-25', $end->tanggal_kerja_manual);
        $this->assertSame('2026-12-26 08:00:00', $end->waktu->format('Y-m-d H:i:s'));
        $this->assertSame('Masuk', $next->tipe);
        $this->assertSame('2026-12-26', $next->tanggal_kerja_manual);
        $this->assertSame(4, Absensi::workDates('2026-12-25')->count());
    }

    public function test_first_late_scan_is_regular_and_all_actual_minutes_are_preserved(): void
    {
        $scan = $this->scan('2026-12-25 14:00', 'Masuk');
        $this->assertSame('Masuk', $scan->tipe);
        $this->assertSame(300, (new WorkingHoursService)->lateMinutes(Karyawan::find(1), '2026-12-25', $scan->waktu));
        $actual = $this->scan('2026-12-26 09:02:30', 'Masuk');
        $this->assertSame('09:02:30', $actual->waktu->format('H:i:s'));
    }

    public function test_early_and_late_out_of_range_scans_remain_recorded_for_review(): void
    {
        $early = $this->scan('2026-12-25 07:00', 'Masuk');
        $this->assertSame('Masuk', $early->tipe);
        $this->assertStringContainsString('batas awal', $early->session_review_reason);
        $late = $this->scan('2026-12-25 18:01', 'Pulang');
        $this->assertSame('Pulang', $late->tipe);
        $this->assertStringContainsString('batas pulang', $late->session_review_reason);
    }

    public function test_missing_checkouts_are_not_fabricated_or_used_to_swallow_new_checkin(): void
    {
        $this->scan('2026-12-25 09:00', 'Masuk');
        $start = $this->scan('2026-12-25 19:00', 'Masuk');
        $this->assertSame('lembur_masuk', $start->tipe);
        $this->assertStringContainsString('pulang reguler', $start->session_review_reason);
        $next = $this->scan('2026-12-26 09:00', 'Masuk');
        $this->assertSame('Masuk', $next->tipe);
        $this->assertStringContainsString('lembur sebelumnya', $next->session_review_reason);
        $this->assertSame(0, Absensi::whereIn('tipe', ['Pulang', 'lembur_pulang'])->count());
        $end = $this->scan('2026-12-26 13:00', 'Pulang');
        $this->assertSame('Pulang', $end->tipe);
    }

    public function test_pwa_deduplication_allows_second_in_for_overtime_and_next_day_regular_in(): void
    {
        $user = (new User)->forceFill(['id' => 1, 'karyawan_id' => 1]);
        $user->setRelation('karyawan', Karyawan::find(1));
        foreach ([['2026-12-25 09:00', 'Masuk'], ['2026-12-25 18:00', 'Pulang'], ['2026-12-25 19:00', 'Masuk'], ['2026-12-26 08:00', 'Pulang'], ['2026-12-26 09:00', 'Masuk']] as [$at, $type]) {
            $this->travelTo(Carbon::parse($at));
            $request = Request::create('/api/attendance', 'POST', ['tipe' => $type]);
            $request->setUserResolver(fn () => $user);
            $response = app(ApiAttendanceController::class)->store($request);
            $this->assertSame(200, $response->getStatusCode(), $response->getContent());
        }
        $this->assertSame(5, Absensi::count());
        $this->assertSame(1, Absensi::where('tipe', 'lembur_masuk')->count());
    }

    public function test_machine_sync_retries_do_not_duplicate_inferred_overtime(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 12:00'));
        $logs = [
            ['nik' => '0133', 'waktu' => '2026-12-25 09:00:00', 'tipe' => 'Masuk'],
            ['nik' => '0133', 'waktu' => '2026-12-25 18:00:00', 'tipe' => 'Pulang'],
            ['nik' => '0133', 'waktu' => '2026-12-25 19:00:00', 'tipe' => 'Masuk'],
            ['nik' => '0133', 'waktu' => '2026-12-26 08:00:00', 'tipe' => 'Pulang'],
        ];
        $request = Request::create('/api/absensi/push', 'POST', ['mesin_id' => 1, 'logs' => array_reverse($logs)]);
        $request->headers->set('X-Sync-Secret', config('app.sync_secret', 'aypsis-sync-12345'));
        $this->assertSame(4, app(AbsensiSyncController::class)->push($request)->getData()->synced_count);
        $this->assertSame(0, app(AbsensiSyncController::class)->push($request)->getData()->synced_count);
        $this->assertSame(4, Absensi::count());
    }

    public function test_saturday_flexible_and_missing_department_schedules(): void
    {
        $schedule = (new WorkingHoursService)->scheduleFor(Karyawan::find(1), '2026-12-26');
        $this->assertSame('07:00', $schedule['earliest_checkin']->format('H:i'));
        $this->assertSame('14:00', $schedule['latest_checkout']->format('H:i'));
        DB::table('jam_kerjas')->update(['jenis_jadwal' => 'fleksibel']);
        $this->assertSame(0, (new WorkingHoursService)->lateMinutes(Karyawan::find(1), '2026-12-25', '11:00'));
        DB::table('jam_kerjas')->update(['is_active' => 0]);
        $log = $this->scan('2026-12-25 11:00', 'Masuk');
        $this->assertStringContainsString('Jadwal departemen', $log->session_review_reason);
    }

    public function test_until_finished_closes_on_actual_scan_and_approved_early_leave_has_exact_threshold(): void
    {
        DB::table('jam_kerjas')->update(['lembur_sampai_selesai' => 1, 'jam_lembur_pulang' => null]);
        $this->scan('2026-12-25 09:00', 'Masuk');
        $this->scan('2026-12-25 17:00', 'Pulang');
        $this->scan('2026-12-25 19:00', 'Masuk');
        $end = $this->scan('2026-12-26 10:00', 'Pulang');
        $this->assertSame('lembur_pulang', $end->tipe);
        $this->assertNull($end->session_review_reason);
        $service = new WorkingHoursService;
        $this->assertSame(0, $service->earlyLeaveMinutes(Karyawan::find(1), '2026-12-25', Carbon::parse('2026-12-25 15:00'), '15:00'));
        $this->assertSame(60, $service->earlyLeaveMinutes(Karyawan::find(1), '2026-12-25', Carbon::parse('2026-12-25 14:00'), '15:00'));
    }

    public function test_reclassify_preview_rolls_back_and_apply_preserves_original_evidence(): void
    {
        DB::table('absensis')->insert([
            'nik' => '0133', 'karyawan_id' => 1, 'tipe' => 'Masuk', 'waktu' => '2026-12-25 07:00:00',
        ]);
        $this->artisan('attendance:reclassify', ['--nik' => '0133'])->assertSuccessful();
        $this->assertNull(Absensi::first()->tipe_asal);
        $this->artisan('attendance:reclassify', ['--nik' => '0133', '--apply' => true])->assertSuccessful();
        $log = Absensi::first();
        $this->assertSame('Masuk', $log->tipe_asal);
        $this->assertSame('2026-12-25 07:00:00', $log->waktu_asal);
        $this->assertNotNull($log->session_review_reason);
    }

    public function test_master_saves_and_updates_limits_and_flexible_schedule(): void
    {
        $this->withoutMiddleware();
        $payload = [
            'departemen' => 'KANTOR', 'jam_masuk' => '09:00', 'jam_keluar' => '17:00',
            'jenis_jadwal' => 'fleksibel', 'absen_masuk_lebih_awal_menit' => 90,
            'absen_pulang_lebih_lambat_menit' => 120, 'jam_lembur_mulai' => '19:00',
            'lembur_sampai_selesai' => true,
        ];
        $id = $this->postJson('/api/working-hours', $payload)->assertOk()->json('id');
        $this->assertDatabaseHas('jam_kerjas', ['id' => $id, 'jenis_jadwal' => 'fleksibel',
            'absen_masuk_lebih_awal_menit' => 90, 'absen_pulang_lebih_lambat_menit' => 120,
            'lembur_sampai_selesai' => 1, 'jam_lembur_pulang' => null]);
        $payload['jenis_jadwal'] = 'tetap';
        $payload['absen_pulang_lebih_lambat_menit'] = 60;
        $this->putJson('/api/working-hours/'.$id, $payload)->assertOk();
        $this->assertDatabaseHas('jam_kerjas', ['id' => $id, 'jenis_jadwal' => 'tetap', 'absen_pulang_lebih_lambat_menit' => 60]);
        $payload['absen_pulang_lebih_lambat_menit'] = -1;
        $this->putJson('/api/working-hours/'.$id, $payload)->assertUnprocessable();
    }

    public function test_delayed_offline_overtime_start_repairs_subsequent_checkout(): void
    {
        $this->scan('2026-12-25 09:00', 'Masuk');
        $this->scan('2026-12-25 17:00', 'Pulang');
        $checkout = $this->scan('2026-12-26 08:00', 'Pulang');
        $this->assertSame('Pulang', $checkout->tipe);
        $start = $this->scan('2026-12-25 19:00', 'Masuk');
        app(\App\Services\AttendanceSessionService::class)->reconcileFollowing($start);
        $this->assertSame('lembur_pulang', $checkout->fresh()->tipe);
        $this->assertSame('2026-12-25', $checkout->fresh()->tanggal_kerja_manual);
        $this->assertSame('Pulang', $checkout->fresh()->tipe_asal);
    }

    public function test_actual_pwa_checkout_takes_priority_over_approved_departure_fallback(): void
    {
        $this->scan('2026-12-25 09:00', 'Masuk');
        Absensi::create(['nik' => '0133', 'karyawan_id' => 1, 'tipe' => 'Pulang',
            'waktu' => '2026-12-25 15:00', 'tanggal_kerja_manual' => '2026-12-25',
            'device' => 'Persetujuan Izin']);
        $user = (new User)->forceFill(['id' => 1, 'karyawan_id' => 1]);
        $user->setRelation('karyawan', Karyawan::find(1));
        $this->travelTo(Carbon::parse('2026-12-25 14:00'));
        $request = Request::create('/api/attendance', 'POST', ['tipe' => 'Pulang']);
        $request->setUserResolver(fn () => $user);
        $this->assertSame(200, app(ApiAttendanceController::class)->store($request)->getStatusCode());
        $actual = Absensi::selectRaw(Absensi::checkoutTimeSql().' as checkout')->first();
        $this->assertSame('2026-12-25 14:00:00', $actual->checkout);
    }

    public function test_group_edit_updates_all_selected_schedules_and_preserves_department_rules(): void
    {
        $this->withoutMiddleware();
        $second = DB::table('jam_kerjas')->insertGetId([
            'departemen' => 'LAPANGAN', 'jam_masuk' => '09:00', 'jam_keluar' => '17:00',
            'toleransi_keterlambatan' => 15, 'is_active' => 0, 'jenis_jadwal' => 'fleksibel',
        ]);
        $other = DB::table('jam_kerjas')->insertGetId(['departemen' => 'LAIN', 'jam_masuk' => '10:00', 'jam_keluar' => '18:00']);
        $payload = ['ids' => [1, $second], 'apply_department_rules' => false,
            'jam_masuk' => '08:30', 'jam_keluar' => '16:30',
            'jam_masuk_sabtu' => '08:30', 'jam_keluar_sabtu' => '14:30',
            'jam_lembur_mulai' => '19:00', 'lembur_sampai_selesai' => true];
        $this->putJson('/api/working-hours/group', $payload)->assertOk();
        foreach ([1, $second] as $id) {
            $this->assertDatabaseHas('jam_kerjas', ['id' => $id, 'jam_masuk' => '08:30',
                'jam_keluar' => '16:30', 'jam_keluar_sabtu' => '14:30', 'lembur_sampai_selesai' => 1]);
        }
        $this->assertDatabaseHas('jam_kerjas', ['id' => $second, 'departemen' => 'LAPANGAN',
            'toleransi_keterlambatan' => 15, 'is_active' => 0, 'jenis_jadwal' => 'fleksibel']);
        $this->assertDatabaseHas('jam_kerjas', ['id' => $other, 'jam_masuk' => '10:00']);
        $payload['apply_department_rules'] = true;
        $payload['toleransi_keterlambatan'] = 5;
        $this->putJson('/api/working-hours/group', $payload)->assertOk();
        $this->assertDatabaseHas('jam_kerjas', ['id' => $second, 'toleransi_keterlambatan' => 5, 'is_active' => 1, 'jenis_jadwal' => 'tetap']);
    }

    public function test_invalid_group_member_prevents_any_schedule_update(): void
    {
        $this->withoutMiddleware();
        $this->putJson('/api/working-hours/group', ['ids' => [1, 99999],
            'apply_department_rules' => false, 'jam_masuk' => '08:30', 'jam_keluar' => '16:30'])
            ->assertUnprocessable();
        $this->assertDatabaseHas('jam_kerjas', ['id' => 1, 'jam_masuk' => '09:00', 'jam_keluar' => '17:00']);
    }

    private function machineScan(string $at, string $sourceType = 'Masuk'): Absensi
    {
        return Absensi::create(['nik' => '0133', 'karyawan_id' => 1, 'mesin_id' => 1,
            'waktu' => $at, 'tipe' => $sourceType]);
    }

    public function test_machine_status_is_ignored_for_morning_and_afternoon_scans(): void
    {
        $morning = $this->machineScan('2026-12-28 07:18:02', 'lembur_pulang');
        $afternoon = $this->machineScan('2026-12-28 17:04:01', 'Masuk');
        $this->assertSame('Masuk', $morning->tipe);
        $this->assertSame('lembur_pulang', $morning->tipe_asal);
        $this->assertSame('Pulang', $afternoon->tipe);
        $this->assertSame('Masuk', $afternoon->tipe_asal);
        $this->assertSame('17:04:01', $afternoon->waktu->format('H:i:s'));
        $this->assertNull($afternoon->session_review_reason);
    }

    public function test_machine_classification_uses_each_departments_schedule_and_saturday(): void
    {
        DB::table('jam_kerjas')->update(['jam_masuk' => '07:00', 'jam_keluar' => '15:00']);
        $this->machineScan('2026-12-25 07:00', 'Pulang');
        $this->assertSame('Pulang', $this->machineScan('2026-12-25 15:04', 'lembur_masuk')->tipe);
        $this->machineScan('2026-12-26 08:00', 'Pulang');
        $this->assertSame('Pulang', $this->machineScan('2026-12-26 13:04', 'Masuk')->tipe);
    }

    public function test_machine_overtime_uses_schedule_even_when_all_source_codes_are_checkin(): void
    {
        $this->machineScan('2026-12-25 09:00');
        $this->assertSame('Pulang', $this->machineScan('2026-12-25 17:04')->tipe);
        $this->assertSame('lembur_masuk', $this->machineScan('2026-12-25 19:00')->tipe);
        $end = $this->machineScan('2026-12-26 08:00');
        $this->assertSame('lembur_pulang', $end->tipe);
        $this->assertSame('2026-12-25', $end->tanggal_kerja_manual);
        $this->assertSame('Masuk', $this->machineScan('2026-12-26 09:00', 'Pulang')->tipe);
    }

    public function test_machine_night_shift_closes_on_following_date(): void
    {
        DB::table('jam_kerjas')->update(['jam_masuk' => '20:00', 'jam_keluar' => '06:00',
            'jam_lembur_mulai' => null, 'jam_lembur_pulang' => null]);
        $this->machineScan('2026-12-23 20:00', 'Pulang');
        $end = $this->machineScan('2026-12-24 06:04');
        $this->assertSame('Pulang', $end->tipe);
        $this->assertSame('2026-12-23', $end->tanggal_kerja_manual);
    }

    public function test_machine_missing_schedule_is_flagged_without_using_source_status(): void
    {
        DB::table('jam_kerjas')->update(['is_active' => false]);
        $log = $this->machineScan('2026-12-28 17:04', 'Pulang');
        $this->assertSame('Masuk', $log->tipe);
        $this->assertStringContainsString('Jadwal departemen', $log->session_review_reason);
    }

    public function test_machine_first_late_scan_and_duplicate_morning_scan_do_not_become_checkout(): void
    {
        $this->assertSame('Masuk', $this->machineScan('2026-12-25 14:00', 'Pulang')->tipe);
        $this->machineScan('2026-12-28 08:00', 'Pulang');
        $second = $this->machineScan('2026-12-28 08:01', 'lembur_masuk');
        $this->assertSame('Masuk', $second->tipe);
        $this->assertNotNull($second->session_review_reason);
    }

    public function test_reclassifying_machine_history_repairs_checkout_and_preserves_source(): void
    {
        foreach (['07:18:02', '17:04:01'] as $clock) {
            DB::table('absensis')->insert(['nik' => '0133', 'karyawan_id' => 1, 'mesin_id' => 1,
                'tipe' => 'Masuk', 'waktu' => '2026-12-28 '.$clock]);
        }
        $this->artisan('attendance:reclassify', ['--nik' => '0133'])->assertSuccessful();
        $this->assertSame(2, Absensi::where('tipe', 'Masuk')->count());
        $this->artisan('attendance:reclassify', ['--nik' => '0133', '--apply' => true])->assertSuccessful();
        $end = Absensi::orderByDesc('waktu')->first();
        $this->assertSame('Pulang', $end->tipe);
        $this->assertSame('Masuk', $end->tipe_asal);
        $this->assertSame('2026-12-28 17:04:01', $end->waktu_asal);
    }

    public function test_delayed_machine_scan_repairs_following_sessions_without_source_status(): void
    {
        $this->machineScan('2026-12-25 09:00');
        $this->machineScan('2026-12-25 17:00');
        $end = $this->machineScan('2026-12-26 08:00');
        $start = $this->machineScan('2026-12-25 19:00');
        app(\App\Services\AttendanceSessionService::class)->reconcileFollowing($start);
        $this->assertSame('lembur_pulang', $end->fresh()->tipe);
        $this->assertSame('2026-12-25', $end->fresh()->tanggal_kerja_manual);
    }
}
