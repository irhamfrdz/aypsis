<?php

namespace Tests\Feature;

use App\Models\Karyawan;
use App\Services\OvertimeAttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OvertimeAttendanceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik')->nullable();
            $table->string('tipe');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
        });
    }

    public function test_groups_overnight_overtime_without_mixing_employees_or_days(): void
    {
        $this->log(1, '101', 'lembur_masuk', '2026-10-15 22:00:00');
        $this->log(1, '101', 'lembur_pulang', '2026-10-16 02:00:00');
        $this->log(1, '101', 'lembur masuk', '2026-10-16 21:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-10-17 02:00:00');
        $this->log(2, '202', 'lembur masuk', '2026-10-16 18:00:00');
        $this->log(2, '202', 'lembur pulang', '2026-10-16 20:00:00');

        $employees = collect([
            new Karyawan(['id' => 1, 'nik' => '101']),
            new Karyawan(['id' => 2, 'nik' => '202']),
        ]);
        // Eloquent does not fill the primary key via mass assignment.
        $employees[0]->id = 1;
        $employees[1]->id = 2;

        $daily = app(OvertimeAttendanceService::class)->dailyForEmployees(
            $employees,
            Carbon::parse('2026-10-16'),
            Carbon::parse('2026-10-16')
        );

        $this->assertCount(1, $daily->get(1));
        $this->assertSame('2026-10-16 21:00:00', $daily->get(1)->first()->waktu_lembur_masuk);
        $this->assertSame('2026-10-17 02:00:00', $daily->get(1)->first()->waktu_lembur_pulang);
        $this->assertSame('2026-10-16 18:00:00', $daily->get(2)->first()->waktu_lembur_masuk);
        $this->assertSame('2026-10-16 20:00:00', $daily->get(2)->first()->waktu_lembur_pulang);
    }

    public function test_matching_by_nik_and_same_time_end_follow_existing_work_date_rules(): void
    {
        $this->log(null, '101', 'lembur masuk', '2026-10-16 22:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-10-17 01:00:00');
        $this->log(1, '101', 'lembur masuk', '2026-10-17 23:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-10-17 23:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-10-18 01:00:00');

        $employee = new Karyawan(['nik' => '101']);
        $employee->id = 1;
        $daily = app(OvertimeAttendanceService::class)->dailyForEmployees(
            collect([$employee]),
            Carbon::parse('2026-10-16'),
            Carbon::parse('2026-10-18')
        );

        $this->assertSame('2026-10-16 22:00:00', $daily->get(1)->first()->waktu_lembur_masuk);
        $this->assertEquals(180, $daily->get(1)->first()->durasi_menit);
        $this->assertSame('2026-10-17 01:00:00', $daily->get(1)->first()->waktu_lembur_pulang);
        $this->assertCount(2, $daily->get(1));
        $this->assertSame('2026-10-18 01:00:00', $daily->get(1)[1]->waktu_lembur_pulang);
        $this->assertEquals(120, $daily->get(1)[1]->durasi_menit);
    }

    public function test_manual_end_does_not_move_to_or_close_the_overlapping_midnight_session(): void
    {
        $this->log(1, '1004', 'lembur_masuk', '2026-10-19 19:00:00');
        $this->log(1, '1004', 'lembur_masuk', '2026-10-20 00:30:00');
        $this->log(1, '1004', 'lembur_pulang', '2026-10-20 04:00:00');
        DB::table('absensis')->where('waktu', '2026-10-20 04:00:00')->update(['tanggal_kerja_manual' => '2026-10-19']);
        $this->log(1, '1004', 'lembur_pulang', '2026-10-20 06:30:00');

        $employee = new Karyawan(['nik' => '1004']);
        $employee->id = 1;
        $days = app(OvertimeAttendanceService::class)->dailyForEmployees(
            collect([$employee]), Carbon::parse('2026-10-19'), Carbon::parse('2026-10-20')
        )->get(1)->keyBy('tanggal');
        $this->assertSame('2026-10-19 19:00:00', $days['2026-10-19']->waktu_lembur_masuk);
        $this->assertSame('2026-10-20 04:00:00', $days['2026-10-19']->waktu_lembur_pulang);
        $this->assertSame('2026-10-20 00:30:00', $days['2026-10-20']->waktu_lembur_masuk);
        $this->assertSame('2026-10-20 06:30:00', $days['2026-10-20']->waktu_lembur_pulang);
    }

    public function test_duration_sums_completed_sessions_without_counting_gaps_or_stale_starts(): void
    {
        $this->log(1, '101', 'lembur masuk', '2026-12-01 00:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-12-01 06:00:00');
        $this->log(1, '101', 'lembur masuk', '2026-12-01 18:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-12-02 00:00:00');
        $this->log(1, '101', 'lembur masuk', '2026-12-02 00:00:00');
        $this->log(1, '101', 'lembur masuk', '2026-12-02 18:00:00');
        $this->log(1, '101', 'lembur pulang', '2026-12-03 00:00:00');
        $employee = new Karyawan(['nik' => '101']);
        $employee->id = 1;
        $days = app(OvertimeAttendanceService::class)->dailyForEmployees(
            collect([$employee]), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-02')
        )->get(1)->keyBy('tanggal');

        $this->assertEquals(720, $days['2026-12-01']->durasi_menit);
        $this->assertEquals(360, $days['2026-12-02']->durasi_menit);
        $this->assertSame('2026-12-02 18:00:00', $days['2026-12-02']->waktu_lembur_masuk);
    }

    public function test_repeated_checkins_keep_earliest_start_in_each_open_session(): void
    {
        $this->log(1, 'A0671', 'Mulai Lembur', '2026-12-19 18:00:00');
        $this->log(1, 'A0671', 'lembur_masuk', '2026-12-19 19:48:02');
        $this->log(1, 'A0671', 'Selesai Lembur', '2026-12-19 20:00:00');
        $this->log(1, 'A0671', 'Mulai Lembur', '2026-12-22 18:00:00');
        $this->log(null, 'A0671', 'lembur_masuk', '2026-12-22 19:48:02');
        $this->log(1, 'A0671', 'Selesai Lembur', '2026-12-23 01:00:00');
        $employee = (new Karyawan)->forceFill(['id' => 1, 'nik' => 'A0671']);
        $days = app(OvertimeAttendanceService::class)->dailyForEmployees(
            collect([$employee]), Carbon::parse('2026-12-19'), Carbon::parse('2026-12-22')
        )->get(1)->keyBy('tanggal');

        $this->assertSame('2026-12-19 18:00:00', $days['2026-12-19']->waktu_lembur_masuk);
        $this->assertEquals(120, $days['2026-12-19']->durasi_menit);
        $this->assertSame('2026-12-22 18:00:00', $days['2026-12-22']->waktu_lembur_masuk);
        $this->assertSame('2026-12-23 01:00:00', $days['2026-12-22']->waktu_lembur_pulang);
        $this->assertEquals(420, $days['2026-12-22']->durasi_menit);
    }

    private function log(?int $employeeId, string $nik, string $type, string $time): void
    {
        DB::table('absensis')->insert([
            'karyawan_id' => $employeeId,
            'nik' => $nik,
            'tipe' => $type,
            'waktu' => $time,
        ]);
    }
}
