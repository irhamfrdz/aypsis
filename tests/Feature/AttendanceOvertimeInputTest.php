<?php

namespace Tests\Feature;

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AbsensiImportController;
use App\Http\Controllers\Api\ApiAttendanceController;
use App\Models\Absensi;
use App\Models\Karyawan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceOvertimeInputTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik');
            $table->unsignedBigInteger('mesin_id')->nullable();
            $table->dateTime('waktu');
            $table->string('tipe');
            foreach (['verify_mode', 'keterangan', 'foto', 'device', 'detail_lokasi', 'status'] as $column) {
                $table->string($column)->nullable();
            }
            $table->decimal('latitude')->nullable();
            $table->decimal('longitude')->nullable();
            $table->timestamps();
            $table->unique(['nik', 'waktu', 'tipe']);
        });
        (require database_path('migrations/2026_10_24_090000_add_manual_work_date_to_absensis_table.php'))->up();
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            foreach (['nama_lengkap', 'nama_panggilan', 'pekerjaan', 'departemen', 'divisi', 'cabang'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('tanggal_berhenti')->nullable();
        });
        Schema::create('absensi_deletion_marks', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->dateTime('waktu');
            $table->string('tipe');
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('auditable_id');
            foreach (['user_name', 'auditable_type', 'action', 'module', 'description', 'ip_address', 'user_agent', 'url'] as $column) {
                $table->string($column)->nullable();
            }
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('lokasi_absensis', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active');
            $table->string('tipe_penugasan')->nullable();
        });
        Schema::create('lokasi_absensi_karyawan', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->unsignedBigInteger('lokasi_absensi_id');
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public static function machineEmployeeIds(): array
    {
        return [
            'missing employee ID' => [null, false],
            'linked employee ID' => [1, false],
            'existing checkout and overlapping midnight session' => [1, true],
            'new checkout with overlapping midnight session' => [1, true, false],
        ];
    }

    public static function originalAttendanceStatuses(): array
    {
        return [[null], ['Selesai'], ['Persetujuan'], ['Manual']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('originalAttendanceStatuses')]
    public function test_edit_preserves_original_status_and_notes_while_new_log_is_manual(?string $status): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '1593']);
        $id = DB::table('absensis')->insertGetId([
            'karyawan_id' => 1, 'nik' => '1593', 'waktu' => '2026-11-26 08:55:00',
            'tipe' => 'Masuk', 'status' => $status, 'keterangan' => 'Keterangan asal',
            'foto' => 'uploads/attendance/masuk/original.jpg',
        ]);

        $request = Request::create('/absensi/update', 'PUT', [
            'nik' => '1593', 'tanggal' => '2026-11-26',
            'waktu_masuk' => '08:50', 'waktu_pulang' => '17:00',
        ]);
        Absensi::withoutEvents(fn () => app(AbsensiController::class)->update($request));

        $existing = Absensi::findOrFail($id);
        $this->assertSame('08:50:00', $existing->waktu->format('H:i:s'));
        $this->assertSame($status, $existing->status);
        $this->assertSame('Keterangan asal', $existing->keterangan);
        $this->assertSame('uploads/attendance/masuk/original.jpg', $existing->foto);
        $added = Absensi::where('tipe', 'Pulang')->sole();
        $this->assertSame('Manual', $added->status);
        $this->assertSame('Ditambahkan dari edit manual', $added->keterangan);

        Absensi::withoutEvents(fn () => app(AbsensiController::class)->update($request));
        $this->assertSame('Ditambahkan dari edit manual', $added->fresh()->keterangan);
        $this->assertSame(2, Absensi::count());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('machineEmployeeIds')]
    public function test_manual_overnight_checkout_stays_on_the_same_row_as_machine_logs(?int $employeeId, bool $overlappingSession, bool $existingCheckout = true): void
    {
        Schema::create('mesins', fn (Blueprint $table) => $table->id());
        Schema::create('karyawan_tidak_tetaps', function (Blueprint $table) {
            $table->id();
            $table->string('nik');
            $table->string('nama_lengkap');
        });
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '1004', 'nama_lengkap' => 'DARMINTO']);
        DB::table('absensis')->insert([
            ['karyawan_id' => $employeeId, 'nik' => '1004', 'waktu' => '2026-10-19 08:33:00', 'tipe' => 'Masuk'],
            ['karyawan_id' => $employeeId, 'nik' => '1004', 'waktu' => '2026-10-19 18:52:00', 'tipe' => 'Pulang'],
            ['karyawan_id' => $employeeId, 'nik' => '1004', 'waktu' => '2026-10-19 19:00:00', 'tipe' => 'lembur_masuk'],
        ]);
        if ($overlappingSession) {
            // Reproduce the logs shown in DARMINTO's October 20 detail.
            DB::table('absensis')->insert([
                ['karyawan_id' => 1, 'nik' => '1004', 'waktu' => '2026-10-20 00:30:00', 'tipe' => 'lembur_masuk'],
                ['karyawan_id' => 1, 'nik' => '1004', 'waktu' => '2026-10-20 06:30:00', 'tipe' => 'lembur_pulang'],
            ]);
            if ($existingCheckout) {
                DB::table('absensis')->insert([
                    'karyawan_id' => 1, 'nik' => '1004', 'waktu' => '2026-10-20 04:00:00', 'tipe' => 'lembur_pulang',
                ]);
            }
            $this->assertSame($existingCheckout ? 3 : 2, Absensi::where('nik', '1004')->workDates('2026-10-20')->count());
        }
        $request = Request::create('/absensi', 'PUT', [
            'nik' => '1004', 'tanggal' => '2026-10-19',
            'waktu_masuk' => '08:33', 'waktu_pulang' => '18:52',
            'waktu_lembur_masuk' => '19:00', 'waktu_lembur_pulang' => '04:00',
        ]);
        $controller = app(AbsensiController::class);
        Absensi::withoutEvents(fn () => $controller->update($request));
        $checkout = Absensi::where('waktu', '2026-10-20 04:00:00')->first();
        $this->assertSame('2026-10-19', $checkout->tanggal_kerja_manual);
        $this->assertSame('2026-10-20 04:00:00', $checkout->waktu->format('Y-m-d H:i:s'));

        $view = $controller->index(Request::create('/absensi', 'GET', [
            'search' => '1004', 'start_date' => '2026-10-19', 'end_date' => '2026-10-19',
        ]));
        $rows = $view->getData()['absensis'];
        $this->assertSame(1, $rows->total());
        $row = $rows->first();
        $this->assertSame('2026-10-19', $row->tanggal);
        $this->assertSame('2026-10-19 19:00:00', $row->waktu_lembur_masuk);
        $this->assertSame('2026-10-20 04:00:00', $row->waktu_lembur_pulang);
        $this->assertSame('DARMINTO', $row->karyawan->nama_lengkap);
        $this->assertEquals(9, Carbon::parse($row->waktu_lembur_masuk)->diffInHours(Carbon::parse($row->waktu_lembur_pulang)));
        $this->assertSame($overlappingSession ? 2 : 0, Absensi::where('nik', '1004')->workDates('2026-10-20')->count());
        $detail = $controller->show('1004', '2026-10-19')->getData()['absensis'];
        $this->assertTrue($detail->contains('id', $checkout->id));
        $nextDetail = $controller->show('1004', '2026-10-20')->getData()['absensis'];
        $this->assertFalse($nextDetail->contains('id', $checkout->id));

        // Reopening and saving the same edit must not create another checkout.
        Absensi::withoutEvents(fn () => $controller->update($request));
        $this->assertSame($overlappingSession ? 6 : 4, Absensi::count());
        $data = $controller->getData(Request::create('/absensi/get-data', 'GET', [
            'nik' => '1004', 'tanggal' => '2026-10-19',
        ]))->getData(true);
        $this->assertSame('04:00', $data['waktu_lembur_pulang']);
    }

    public function test_dat_import_preserves_machine_overtime_codes_four_and_five(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'attendance-overtime-');
        file_put_contents($path, "1001\t2026-10-22 17:00:00\t1\t1\n1001\t2026-10-22 18:00:00\t4\t1\n1001\t2026-10-23 04:00:00\t5\t1\n");
        try {
            $method = new \ReflectionMethod(AbsensiImportController::class, 'parseDatFile');
            $count = Absensi::withoutEvents(fn () => $method->invoke(app(AbsensiImportController::class), $path));
            $this->assertSame(3, $count);
            $this->assertSame(['Pulang', 'lembur_masuk', 'lembur_pulang'], Absensi::orderBy('waktu')->pluck('tipe')->all());
            $this->assertSame(3, Absensi::workDates('2026-10-22')->count());
        } finally {
            unlink($path);
        }
    }

    public function test_api_accepts_overnight_overtime_and_deduplicates_the_work_session(): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '1001']);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 17:00:00', 'tipe' => 'Pulang'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 18:00:00', 'tipe' => 'lembur_masuk'],
        ]);
        $user = new User(['karyawan_id' => 1]);
        $employee = new Karyawan(['nik' => '1001']);
        $employee->id = 1;
        $user->setRelation('karyawan', $employee);
        $request = Request::create('/api/attendance', 'POST', ['tipe' => 'Lembur_Pulang']);
        $request->setUserResolver(fn () => $user);
        Carbon::setTestNow(Carbon::parse('2026-10-23 04:00:00', 'Asia/Jakarta'));

        $controller = app(ApiAttendanceController::class);
        $response = Absensi::withoutEvents(fn () => $controller->store($request));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('lembur_pulang', $response->getData(true)['data']['tipe']);
        $this->assertSame(1, Absensi::where('tipe', 'Pulang')->count());
        $this->assertSame(3, Absensi::workDates('2026-10-22')->count());

        $request->merge(['tipe' => 'Pulang']);
        $duplicate = $controller->store($request);
        $this->assertSame(400, $duplicate->getStatusCode());
        $this->assertSame(3, Absensi::count());
    }

    public function test_excel_import_accepts_named_overtime_types(): void
    {
        $import = new \App\Imports\AbsensiImport;
        Absensi::withoutEvents(fn () => $import->collection(collect([
            collect(['1001', '2026-10-22 17:00:00', 'Pulang']),
            collect(['1001', '2026-10-22 18:00:00', 'Lembur_Masuk']),
            collect(['1001', '2026-10-23 04:00:00', 'Lembur_Pulang']),
        ])));
        $this->assertSame(3, $import->importedCount);
        $this->assertSame(['Pulang', 'lembur_masuk', 'lembur_pulang'], Absensi::orderBy('waktu')->pluck('tipe')->all());
    }

    public function test_repair_is_previewed_audited_and_keeps_regular_checkout_and_timestamps(): void
    {
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 17:00:00', 'tipe' => 'Pulang'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 18:00:00', 'tipe' => 'lembur_masuk'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-23 04:00:00', 'tipe' => 'Pulang'],
        ]);
        $this->artisan('absensi:repair-overtime-checkouts')
            ->expectsOutputToContain('1 scan teridentifikasi')->assertExitCode(0);
        $this->assertSame(2, Absensi::where('tipe', 'Pulang')->count());
        $this->artisan('absensi:repair-overtime-checkouts', ['--apply' => true])
            ->expectsOutputToContain('1 scan diperbaiki')->assertExitCode(0);
        $this->assertSame('Pulang', Absensi::where('waktu', '2026-10-22 17:00:00')->value('tipe'));
        $this->assertSame('lembur_pulang', Absensi::where('waktu', '2026-10-23 04:00:00')->value('tipe'));
        $this->assertSame(3, Absensi::count());
        $this->assertSame(1, DB::table('audit_logs')->count());
        $this->artisan('absensi:repair-overtime-checkouts')
            ->expectsOutputToContain('0 scan teridentifikasi')->assertExitCode(0);
    }

    public function test_repair_handles_an_existing_overtime_log_at_the_same_timestamp_without_deleting_records(): void
    {
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 17:00:00', 'tipe' => 'Pulang'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-22 18:00:00', 'tipe' => 'lembur_masuk'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-23 04:00:00', 'tipe' => 'Pulang'],
            ['karyawan_id' => 1, 'nik' => '1001', 'waktu' => '2026-10-23 04:00:00', 'tipe' => 'lembur_pulang'],
        ]);
        $this->artisan('absensi:repair-overtime-checkouts', ['--apply' => true])
            ->expectsOutputToContain('1 scan diperbaiki')->assertExitCode(0);
        $this->assertSame(4, Absensi::count());
        $this->assertSame(1, Absensi::where('tipe', 'Pulang')->count());
        $this->assertSame(2, Absensi::where('waktu', '2026-10-23 04:00:00')->count());
        $this->assertSame('Pulang', Absensi::where('waktu', '2026-10-22 17:00:00')->value('tipe'));
    }
}
