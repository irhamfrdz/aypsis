<?php

namespace Tests\Feature;

use App\Http\Controllers\PerhitunganLemburController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PerhitunganLemburMidnightTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Cache::flush();

        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'grup', 'pekerjaan', 'divisi', 'cabang', 'penempatan'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('tanggal_berhenti')->nullable();
            $table->integer('nominal_uang_makan')->default(20000);
        });
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id');
            $table->string('nik');
            $table->string('tipe');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
        });
        Schema::create('uang_makans', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id');
            $table->integer('nominal');
            $table->date('tanggal');
            $table->string('tipe_karyawan')->nullable();
        });
        Schema::create('master_uang_lemburs', function (Blueprint $table) {
            $table->id();
            $table->string('group');
            $table->string('sub_group');
            $table->integer('pengali_uang_makan_hari_libur')->default(1);
        });
        Schema::create('uang_lembur_rules', function (Blueprint $table) {
            $table->id();
            $table->integer('uang_lembur_id');
            $table->string('tipe_hari');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->boolean('is_sampai_selesai')->default(false);
            $table->string('satuan');
            $table->integer('nominal');
        });
        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
        });
        Schema::create('pranota_lembur_karyawan_headers', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pranota')->nullable();
            $table->date('periode_mulai')->nullable();
            $table->date('periode_selesai')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('pranota_lembur_karyawans', function (Blueprint $table) {
            $table->id();
            $table->integer('pranota_lembur_karyawan_header_id');
            $table->integer('karyawan_id');
        });
    }

    public static function midnightCases(): array
    {
        return [
            'renamed employee group' => ['JAKARTA PELABUHAN 1', 'PELABUHAN 1', '06:00:00', 'Hari Biasa', 6, 30000],
            'renamed master group ignores extra minute' => ['PELABUHAN 1', 'JAKARTA PELABUHAN 1', '06:01:00', 'Hari Biasa', 6, 30000],
            'both renamed on holiday' => ['JAKARTA PELABUHAN 1', 'JAKARTA PELABUHAN 1', '06:00:00', 'Hari Libur', 6, 30000],
            'legacy group' => ['PELABUHAN 1', 'PELABUHAN 1', '06:00:00', 'Hari Biasa', 6, 30000],
        ];
    }

    public static function garasiNightCases(): array
    {
        return [
            'checkout at one' => ['01:00:00', 7],
            'checkout at seven' => ['07:00:00', 13],
        ];
    }

    public static function overtimeSecondsCases(): array
    {
        return [
            'ignore leftover seconds' => ['00:54:24', 6],
            'ignore a complete extra minute' => ['00:54:26', 6],
            'ignore fifty-nine minutes and seconds' => ['01:53:25', 7],
            'count the next completed hour' => ['02:00:00', 8],
        ];
    }

    public function test_only_start_time_is_rounded_at_the_thirty_minute_boundary(): void
    {
        $end = \Carbon\Carbon::parse('2026-12-13 00:54:24');
        foreach (['17:20:00' => '17:00:00', '17:30:59' => '17:00:00', '17:31:00' => '18:00:00', '23:59:59' => '00:00:00'] as $actual => $rounded) {
            $expectedStart = \Carbon\Carbon::parse(($rounded === '00:00:00' ? '2026-12-13 ' : '2026-12-12 ').$rounded);
            $this->assertEquals(
                $expectedStart->diffInMinutes($end),
                \App\Services\OvertimeAttendanceService::payableMinutes(\Carbon\Carbon::parse('2026-12-12 '.$actual), $end)
            );
        }
        $this->assertSame('00:54:24', $end->format('H:i:s'));
    }

    #[DataProvider('overtimeSecondsCases')]
    public function test_only_completed_overtime_hours_are_paid(string $checkout, int $hours): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '101', 'nama_lengkap' => 'NUR YAHYA', 'grup' => json_encode(['LEMBUR:PELABUHAN 1'])]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'PELABUHAN 1']);
        DB::table('uang_lembur_rules')->insert([
            'uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '18:00:00',
            'jam_selesai' => '08:00:00', 'satuan' => 'Jam', 'nominal' => 5000,
        ]);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur masuk', 'waktu' => '2026-12-12 17:53:26'],
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => '2026-12-13 '.$checkout],
        ]);

        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-12-12', 'end_date' => '2026-12-12']));
        $detail = collect($view->getData()['rekapData'])->first()['detail'][0];
        $this->assertEquals($hours, $detail['durasi_jam']);
        $this->assertEquals($hours * 5000, $detail['nominal']);

        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-12-12', '2026-12-12')[1];
        $this->assertEquals($hours, $pranota['total_jam']);
        $this->assertEquals($hours * 5000, $pranota['nominal_lembur']);
    }

    #[DataProvider('garasiNightCases')]
    public function test_exact_night_tariff_wins_over_extension_of_a_cheaper_daily_package(string $checkout, int $hours): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '0974', 'nama_lengkap' => 'STIEVEN OWEN PURBA', 'grup' => json_encode(['LEMBUR:GARASI'])]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'GARASI']);
        DB::table('uang_lembur_rules')->insert([
            ['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '18:00:00', 'jam_selesai' => '00:00:00', 'is_sampai_selesai' => false, 'satuan' => 'Hari', 'nominal' => 40000],
            ['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '00:01:00', 'jam_selesai' => null, 'is_sampai_selesai' => true, 'satuan' => 'Hari', 'nominal' => 60000],
        ]);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '0974', 'tipe' => 'lembur masuk', 'waktu' => '2026-12-01 18:00:00'],
            ['karyawan_id' => 1, 'nik' => '0974', 'tipe' => 'lembur pulang', 'waktu' => '2026-12-02 '.$checkout],
        ]);
        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-12-01', 'end_date' => '2026-12-01']));
        $detail = collect($view->getData()['rekapData'])->first()['detail'][0];
        $this->assertEquals($hours, $detail['durasi_jam']);
        $this->assertEquals(60000, $detail['nominal']);
        $this->assertSame('Hari x 60.000', $detail['rule']);
        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-12-01', '2026-12-01')[1];
        $this->assertEquals(60000, $pranota['nominal_lembur']);
    }

    public function test_midnight_sessions_ignore_unpaired_checkout_and_pay_six_hours_per_day(): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '101', 'nama_lengkap' => 'CASMADI', 'grup' => json_encode(['LEMBUR:PELABUHAN 1'])]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'PELABUHAN 1']);
        DB::table('uang_lembur_rules')->insert([
            'uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '18:00:00',
            'jam_selesai' => '08:00:00', 'satuan' => 'Jam', 'nominal' => 5000,
        ]);
        foreach (['2026-12-01', '2026-12-02'] as $date) {
            DB::table('absensis')->insert([
                ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur masuk', 'waktu' => $date.' 00:00:00'],
                ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => $date.' 06:00:00'],
                ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => $date.' 23:59:00'],
            ]);
        }
        // The prior night ends exactly when the midnight session starts.
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur masuk', 'waktu' => '2026-11-30 18:00:00'],
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => '2026-12-01 00:00:00'],
        ]);

        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-12-01', 'end_date' => '2026-12-02']));
        $details = collect($view->getData()['rekapData'])->first()['detail'];
        $this->assertCount(2, $details);
        foreach ($details as $detail) {
            $this->assertEquals(6, $detail['durasi_jam']);
            $this->assertEquals(30000, $detail['nominal']);
            $this->assertSame('00:00:00', $detail['jam_masuk']);
            $this->assertSame('06:00:00', $detail['jam_pulang']);
        }
        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-12-01', '2026-12-02')[1];
        $this->assertEquals(12, $pranota['total_jam']);
        $this->assertEquals(60000, $pranota['nominal_lembur']);
    }

    public function test_daily_night_package_stays_fifty_thousand_when_checkout_extends_to_nine(): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '101', 'nama_lengkap' => 'PIRMAN ARIANSYAH', 'grup' => json_encode(['LEMBUR:PELABUHAN'])]);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur masuk', 'waktu' => '2026-11-28 17:00:00'],
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => '2026-11-29 09:00:00'],
        ]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'PELABUHAN']);
        DB::table('uang_lembur_rules')->insert([
            'uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '17:00:00',
            'jam_selesai' => '08:00:00', 'satuan' => 'Hari', 'nominal' => 50000,
        ]);

        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-11-28', 'end_date' => '2026-11-28']));
        $detail = collect($view->getData()['rekapData'])->first()['detail'][0];
        $this->assertEquals(16, $detail['durasi_jam']);
        $this->assertEquals(50000, $detail['nominal']);
        $this->assertSame('Hari x 50.000', $detail['rule']);

        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-11-28', '2026-11-28')[1];
        $this->assertEquals(16, $pranota['total_jam']);
        $this->assertEquals(50000, $pranota['nominal_lembur']);
    }

    public static function holidayCheckoutCases(): array
    {
        return [
            'Tomi ten-hour session past cutoff' => ['10:00:00', '20:00:00', 100000],
            'exactly at cutoff' => ['10:00:00', '17:00:00', 50000],
            'exactly at evening tariff start' => ['10:00:00', '18:00:00', 100000],
            'after evening tariff start' => ['10:00:00', '18:01:00', 100000],
            'long session before cutoff' => ['06:00:00', '17:00:00', 50000],
        ];
    }

    #[DataProvider('holidayCheckoutCases')]
    public function test_holiday_package_uses_checkout_time_in_page_and_pranota(string $start, string $end, int $amount): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '0225', 'nama_lengkap' => 'TOMI SETIAWAN', 'grup' => json_encode(['LEMBUR:PELABUHAN'])]);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '0225', 'tipe' => 'lembur masuk', 'waktu' => '2026-11-22 '.$start],
            ['karyawan_id' => 1, 'nik' => '0225', 'tipe' => 'lembur pulang', 'waktu' => '2026-11-22 '.$end],
        ]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'PELABUHAN']);
        DB::table('uang_lembur_rules')->insert([
            ['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Libur', 'jam_mulai' => '08:00:00', 'jam_selesai' => '17:00:00', 'is_sampai_selesai' => false, 'satuan' => 'Hari', 'nominal' => 50000],
            ['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Libur', 'jam_mulai' => '18:00:00', 'jam_selesai' => null, 'is_sampai_selesai' => true, 'satuan' => 'Hari', 'nominal' => 100000],
        ]);

        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-11-22', 'end_date' => '2026-11-22']));
        $page = collect($view->getData()['rekapData'])->first();
        $this->assertEquals($amount, $page['detail'][0]['nominal']);

        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-11-22', '2026-11-22')[1];
        $this->assertEquals($amount, $pranota['nominal_lembur']);
        $this->assertEquals($page['detail'][0]['uang_makan_lembur'], $pranota['uang_makan_lembur']);
    }

    #[DataProvider('midnightCases')]
    public function test_midnight_tariff_in_page_and_pranota_calculation(string $employeeGroup, string $masterGroup, string $end, string $dayType, int $hours, int $amount): void
    {
        DB::table('karyawans')->insert(['id' => 1, 'nik' => '101', 'nama_lengkap' => 'DARMINTO', 'grup' => json_encode(['LEMBUR:'.$employeeGroup])]);
        DB::table('absensis')->insert([
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur masuk', 'waktu' => '2026-10-15 00:00:00'],
            ['karyawan_id' => 1, 'nik' => '101', 'tipe' => 'lembur pulang', 'waktu' => '2026-10-15 '.$end],
        ]);
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => $masterGroup]);
        DB::table('uang_lembur_rules')->insert([
            'uang_lembur_id' => 1, 'tipe_hari' => $dayType, 'jam_mulai' => '18:00:00',
            'jam_selesai' => '08:00:00', 'satuan' => 'Jam', 'nominal' => 5000,
        ]);
        if ($dayType === 'Hari Libur') {
            DB::table('hari_liburs')->insert(['tanggal' => '2026-10-15']);
        }

        $view = app(PerhitunganLemburController::class)->index(Request::create('/', 'GET', ['start_date' => '2026-10-15', 'end_date' => '2026-10-15']));
        $page = collect($view->getData()['rekapData'])->first();
        $this->assertNotNull($page);
        $detail = $page['detail'][0];
        $this->assertEquals($hours, $detail['durasi_jam']);
        $this->assertEquals($amount, $detail['nominal']);
        $this->assertEquals($dayType === 'Hari Libur' ? 20000 : 0, $detail['uang_makan_lembur']);

        $pranota = PerhitunganLemburController::calculateAttendanceForKaryawans([1], '2026-10-15', '2026-10-15')[1];
        $this->assertEquals($hours, $pranota['total_jam']);
        $this->assertEquals($amount, $pranota['nominal_lembur']);
        $this->assertEquals($detail['uang_makan_lembur'], $pranota['uang_makan_lembur']);
    }
}
