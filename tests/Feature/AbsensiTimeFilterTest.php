<?php

namespace Tests\Feature;

use App\Http\Controllers\AbsensiController;
use App\Models\Absensi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AbsensiTimeFilterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
            $table->string('tipe');
        });
        foreach ([
            ['001', '2026-12-18 08:59:00', 'Masuk'],
            ['001', '2026-12-18 09:10:00', 'Masuk'],
            ['001', '2026-12-18 17:15:00', 'Pulang'],
            ['002', '2026-12-18 09:00:00', 'Masuk'],
            ['002', '2026-12-18 18:00:00', 'Pulang'],
            ['003', '2026-12-18 09:30:59', 'Masuk'],
            ['003', '2026-12-19 02:00:00', 'Pulang'],
            ['004', '2026-12-18 09:31:00', 'Masuk'],
            ['004', '2026-12-18 22:00:00', 'Pulang'],
        ] as [$nik, $waktu, $tipe]) {
            DB::table('absensis')->insert(compact('nik', 'waktu', 'tipe'));
        }
    }

    private function filtered(array $parameters)
    {
        $query = Absensi::query()->workDates('2026-12-18')
            ->selectRaw('nik, '.Absensi::workDateSql().' as tanggal,
                MIN(CASE WHEN tipe = \'Masuk\' THEN waktu END) as waktu_masuk,
                MAX(CASE WHEN tipe = \'Pulang\' THEN waktu END) as waktu_pulang')
            ->groupBy('nik', 'tanggal');
        (new \ReflectionMethod(AbsensiController::class, 'applyAttendanceTimeFilter'))
            ->invoke(new AbsensiController, $query, Request::create('/absensi', 'GET', $parameters));

        return $query->orderBy('nik');
    }

    public function test_range_matches_displayed_first_clock_in_and_preserves_clock_out(): void
    {
        $rows = $this->filtered(['start_time' => '09:00', 'end_time' => '09:30'])->get();
        $this->assertSame(['002', '003'], $rows->pluck('nik')->all());
        $this->assertSame('2026-12-18 18:00:00', $rows->first()->waktu_pulang);
        $page = $this->filtered(['start_time' => '09:00', 'end_time' => '09:30'])->paginate(1);
        $this->assertSame(2, $page->total());
    }

    public function test_overnight_checkout_range_matches_both_sides_of_midnight(): void
    {
        $rows = $this->filtered(['time_field' => 'waktu_pulang', 'start_time' => '22:00', 'end_time' => '02:00'])->get();
        $this->assertSame(['003', '004'], $rows->pluck('nik')->all());
        $this->assertSame('2026-12-18', $rows->first()->tanggal);
        $this->assertSame('2026-12-18 09:30:59', $rows->first()->waktu_masuk);
    }

    public function test_optional_bounds_and_empty_range(): void
    {
        $this->assertCount(4, $this->filtered([])->get());
        $this->assertSame(['004'], $this->filtered(['start_time' => '09:31'])->get()->pluck('nik')->all());
        $this->assertSame(['001'], $this->filtered(['end_time' => '08:59'])->get()->pluck('nik')->all());
    }

    public function test_invalid_times_and_unknown_columns_are_rejected(): void
    {
        foreach ([['start_time' => '25:00'], ['end_time' => 'invalid'], ['time_field' => 'unknown', 'start_time' => '09:00']] as $parameters) {
            try {
                $this->filtered($parameters);
                $this->fail('Invalid filter should fail validation.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
    }
}
