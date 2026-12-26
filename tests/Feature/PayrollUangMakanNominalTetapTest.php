<?php

namespace Tests\Feature;

use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PranotaUangMakanController;
use App\Models\Karyawan;
use App\Models\PayrollUangMakan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PayrollUangMakanNominalTetapTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
        });

        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nik');
            $table->string('status');
            $table->string('departemen')->nullable();
            $table->string('grup')->nullable();
            $table->string('cabang')->nullable();
            $table->string('penempatan')->nullable();
            $table->decimal('nominal_uang_makan')->default(0);
        });
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
            $table->string('tipe');
        });
        Schema::create('uang_makans', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
            $table->decimal('nominal');
        });
        Schema::create('departemens', function (Blueprint $table) {
            $table->id();
            $table->string('nama_departemen');
            $table->boolean('is_active');
        });
        Schema::create('pranota_uang_makans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota');
            $table->date('tanggal_pranota')->nullable();
            $table->timestamps();
        });
        Schema::create('pranota_uang_makan_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_uang_makan_id');
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
        });
        Schema::create('payroll_uang_makans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
            $table->date('periode_start');
            $table->date('periode_end');
            $table->integer('total_kehadiran');
            $table->integer('multiplier');
            $table->decimal('nominal_per_hari');
            $table->decimal('total_payout');
            $table->string('status');
            $table->timestamps();
        });

        foreach ([
            [1, ' jakarta satpam pel ', null, 350000],
            [2, 'JAKARTA KANTOR', null, 25000],
            [3, 'LAINNYA', '["SATPAM PELABUHAN"]', 300000],
        ] as [$id, $departemen, $grup, $nominal]) {
            DB::table('karyawans')->insert([
                'id' => $id, 'nama_lengkap' => 'Karyawan '.$id, 'nik' => 'NIK'.$id,
                'status' => 'active', 'departemen' => $departemen, 'grup' => $grup,
                'penempatan' => 'Pelabuhan 1', 'nominal_uang_makan' => 10000,
            ]);
            DB::table('uang_makans')->insert([
                'karyawan_id' => $id, 'tipe_karyawan' => Karyawan::class, 'nominal' => $nominal, 'tanggal' => '2026-10-12',
            ]);
            foreach (['2026-10-12', '2026-10-13', '2026-10-18'] as $date) {
                DB::table('absensis')->insert([
                    'karyawan_id' => $id, 'waktu' => $date.' 08:00:00', 'tipe' => 'Masuk',
                ]);
            }
        }
    }

    private function parameters(): array
    {
        return ['start_date' => '2026-10-12', 'end_date' => '2026-10-18', 'tipe_karyawan' => 'Karyawan'];
    }

    public function test_registered_holiday_is_excluded_from_preview_and_payment_except_for_satpam(): void
    {
        DB::table('hari_liburs')->insert(['tanggal' => '2026-10-13']);
        // Before 06:00 still belongs to the holiday work date.
        DB::table('absensis')->insert([
            'karyawan_id' => 2, 'waktu' => '2026-10-14 05:30:00', 'tipe' => 'Pulang',
        ]);
        $this->seedJakartaSatpam();
        $controller = new PayrollController;
        $view = $controller->uangMakan(Request::create('/', 'GET', $this->parameters() + ['generate' => 1]));
        $rows = collect($view->getData()['payrolls'])->keyBy(fn ($row) => $row['karyawan']->id);
        $this->assertSame(['2026-10-12'], $rows[2]['dates_kehadiran']);
        $this->assertEquals(50000, $rows[2]['total_payout']);
        $this->assertSame(3, $rows[4]['total_kehadiran']);
        $this->assertEquals(75000, $rows[4]['total_payout']);

        Excel::shouldReceive('download')->once()->andReturn(response('export'));
        $controller->storeUangMakan(Request::create('/', 'POST', $this->parameters()));
        $stored = PayrollUangMakan::all()->keyBy('karyawan_id');
        $this->assertEquals(1, $stored[2]->total_kehadiran);
        $this->assertEquals(50000, $stored[2]->total_payout);
        $this->assertEquals(3, $stored[4]->total_kehadiran);
        $this->assertEquals(75000, $stored[4]->total_payout);
    }

    public function test_payroll_uses_the_same_six_am_workday_as_attendance(): void
    {
        DB::table('absensis')->where('karyawan_id', 1)->delete();
        foreach ([
            ['2026-11-14 05:53:26', 'Masuk'], // Belongs to November 13.
            ['2026-11-15 07:38:18', 'Pulang'],
            ['2026-11-15 20:01:28', 'Masuk'],
            ['2026-11-16 07:00:04', 'Pulang'],
            ['2026-11-17 19:26:38', 'Masuk'],
            ['2026-11-18 21:19:00', 'Masuk'],
            ['2026-11-19 19:00:00', 'Masuk'],
            ['2026-11-20 19:37:23', 'Masuk'],
            ['2026-11-21 05:30:00', 'Pulang'], // Still November 20.
            ['2026-11-21 06:00:00', 'Masuk'], // Outside the period.
        ] as [$time, $type]) {
            DB::table('absensis')->insert(['karyawan_id' => 1, 'waktu' => $time, 'tipe' => $type]);
        }
        $parameters = ['start_date' => '2026-11-14', 'end_date' => '2026-11-20', 'tipe_karyawan' => 'Karyawan'];
        $controller = new PayrollController;
        $view = $controller->uangMakan(Request::create('/', 'GET', $parameters + ['generate' => 1]));
        $row = collect($view->getData()['payrolls'])->first(fn ($row) => $row['karyawan']->id === 1);
        $this->assertSame(6, $row['total_kehadiran']);
        $this->assertSame(['2026-11-15', '2026-11-16', '2026-11-17', '2026-11-18', '2026-11-19', '2026-11-20'], $row['dates_kehadiran']);

        Excel::shouldReceive('download')->once()->andReturn(response('export'));
        $controller->storeUangMakan(Request::create('/', 'POST', $parameters));
        $this->assertEquals(6, PayrollUangMakan::where('karyawan_id', 1)->firstOrFail()->total_kehadiran);

        DB::table('pranota_uang_makans')->insert(['id' => 1, 'nomor_pranota' => 'PUM-WORKDAY']);
        $request = Request::create('/', 'POST', $parameters + [
            'row_items' => [['key' => 'Karyawan_1', 'kehadiran' => '7 Hari', 'nominal_awal' => 350000]],
        ]);
        $refreshed = (new PranotaUangMakanController)->refreshAbsensi($request, 1)->getData(true)['data']['Karyawan_1'];
        $this->assertSame('6 Hari', $refreshed['kehadiran']);
    }

    public function test_preview_uses_fixed_master_amount_without_day_or_location_multiplier(): void
    {
        $view = (new PayrollController)->uangMakan(Request::create('/payroll/uang-makan', 'GET', $this->parameters() + ['generate' => 1]));
        $rows = collect($view->getData()['payrolls'])->keyBy(fn ($row) => $row['karyawan']->id);

        $this->assertEquals(350000, $rows[1]['total_payout']);
        $this->assertSame(1, $rows[1]['multiplier']);
        $this->assertTrue($rows[1]['is_nominal_tetap']);
        $this->assertSame(3, $rows[1]['total_kehadiran']);
        $this->assertEquals(100000, $rows[2]['total_payout']);
        $this->assertEquals(600000, $rows[3]['total_payout']);
    }

    public function test_stored_payroll_matches_preview_fixed_amount(): void
    {
        Excel::shouldReceive('download')->once()->andReturn(response('export'));
        (new PayrollController)->storeUangMakan(Request::create('/payroll/uang-makan', 'POST', $this->parameters()));

        $rows = PayrollUangMakan::all()->keyBy('karyawan_id');
        $this->assertEquals(350000, $rows[1]->total_payout);
        $this->assertEquals(1, $rows[1]->multiplier);
        $this->assertEquals(100000, $rows[2]->total_payout);
        $this->assertEquals(600000, $rows[3]->total_payout);
    }

    public function test_pranota_refresh_keeps_fixed_amount_and_fallback_is_not_divided_by_days(): void
    {
        DB::table('pranota_uang_makans')->insert(['id' => 1, 'nomor_pranota' => 'PUM-TEST']);
        $request = Request::create('/refresh', 'POST', $this->parameters() + [
            'row_items' => [['key' => 'Karyawan_1', 'kehadiran' => '7 Hari', 'nominal_awal' => 350000]],
        ]);
        $controller = new PranotaUangMakanController;
        $row = $controller->refreshAbsensi($request, 1)->getData(true)['data']['Karyawan_1'];
        $this->assertEquals(350000, $row['nominal_awal']);
        $this->assertSame(1, $row['multiplier']);

        DB::table('uang_makans')->where('karyawan_id', 1)->delete();
        DB::table('karyawans')->where('id', 1)->update(['nominal_uang_makan' => 0]);
        $row = $controller->refreshAbsensi($request, 1)->getData(true)['data']['Karyawan_1'];
        $this->assertEquals(350000, $row['nominal_awal']);
        $this->assertEquals(350000, $row['nominal_per_hari']);
    }

    public function test_clock_out_alone_counts_and_same_day_logs_do_not_double_pay(): void
    {
        DB::table('absensis')->where('karyawan_id', 2)->delete();
        foreach ([
            ['2026-10-12 17:00:00', 'Pulang'],
            ['2026-10-13 08:00:00', 'Masuk'],
            ['2026-10-13 17:00:00', 'Pulang'],
            ['2026-10-13 18:00:00', 'Pulang'],
            ['2026-10-14 12:00:00', 'Istirahat_Keluar'],
            ['2026-10-18 17:00:00', 'Pulang'],
            ['2026-10-19 17:00:00', 'Pulang'],
        ] as [$time, $type]) {
            DB::table('absensis')->insert(['karyawan_id' => 2, 'waktu' => $time, 'tipe' => $type]);
        }

        $controller = new PayrollController;
        $view = $controller->uangMakan(Request::create('/', 'GET', $this->parameters() + ['generate' => 1]));
        $row = collect($view->getData()['payrolls'])->first(fn ($row) => $row['karyawan']->id === 2);
        $this->assertSame(2, $row['total_kehadiran']);
        $this->assertEqualsCanonicalizing(['2026-10-12', '2026-10-13'], $row['dates_kehadiran']);
        $this->assertEquals(100000, $row['total_payout']);

        Excel::shouldReceive('download')->once()->andReturn(response('export'));
        $controller->storeUangMakan(Request::create('/', 'POST', $this->parameters()));
        $stored = PayrollUangMakan::where('karyawan_id', 2)->firstOrFail();
        $this->assertEquals(2, $stored->total_kehadiran);
        $this->assertEquals(100000, $stored->total_payout);

        DB::table('pranota_uang_makans')->insert(['id' => 1, 'nomor_pranota' => 'PUM-PULANG']);
        $request = Request::create('/refresh', 'POST', $this->parameters() + [
            'row_items' => [['key' => 'Karyawan_2', 'kehadiran' => '1 Hari', 'nominal_awal' => 50000]],
        ]);
        $refreshed = (new PranotaUangMakanController)->refreshAbsensi($request, 1)->getData(true)['data']['Karyawan_2'];
        $this->assertSame('2 Hari', $refreshed['kehadiran']);
        $this->assertEquals(100000, $refreshed['nominal_awal']);
    }

    private function seedJakartaSatpam(): void
    {
        DB::table('karyawans')->insert([
            'id' => 4, 'nik' => 'SATPAM4', 'nama_lengkap' => 'Satpam Jakarta', 'status' => 'active',
            'departemen' => ' jakarta satpam ', 'grup' => null, 'penempatan' => 'KANTOR JAKARTA',
            'nominal_uang_makan' => 25000,
        ]);
        DB::table('uang_makans')->insert([
            'karyawan_id' => 4, 'tipe_karyawan' => Karyawan::class, 'nominal' => 25000, 'tanggal' => '2026-10-12',
        ]);
        foreach (['2026-10-12 08:00:00', '2026-10-13 08:00:00', '2026-10-18 08:00:00', '2026-10-18 09:00:00'] as $time) {
            DB::table('absensis')->insert(['karyawan_id' => 4, 'waktu' => $time, 'tipe' => 'Masuk']);
        }
    }

    public function test_jakarta_satpam_preview_counts_sunday_once_and_only_when_present(): void
    {
        $this->seedJakartaSatpam();
        $controller = new PayrollController;
        $parameters = $this->parameters() + ['generate' => 1];
        $view = $controller->uangMakan(Request::create('/', 'GET', $parameters));
        $rows = collect($view->getData()['payrolls'])->keyBy(fn ($row) => $row['karyawan']->id);
        $this->assertSame(3, $rows[4]['total_kehadiran']);
        $this->assertSame(['2026-10-12', '2026-10-13', '2026-10-18'], $rows[4]['dates_kehadiran']);
        $this->assertEquals(75000, $rows[4]['total_payout']);
        $this->assertFalse($rows[4]['is_nominal_tetap']);
        $this->assertSame(2, $rows[2]['total_kehadiran']);

        DB::table('absensis')->where('karyawan_id', 4)->whereDate('waktu', '2026-10-18')->delete();
        $withoutSunday = $controller->uangMakan(Request::create('/', 'GET', $parameters));
        $satpam = collect($withoutSunday->getData()['payrolls'])->first(fn ($row) => $row['karyawan']->id === 4);
        $this->assertSame(2, $satpam['total_kehadiran']);
        $this->assertEquals(50000, $satpam['total_payout']);
    }

    public function test_jakarta_satpam_payroll_persists_sunday_and_handles_a_sunday_only_range(): void
    {
        $this->seedJakartaSatpam();
        Excel::shouldReceive('download')->twice()->andReturn(response('export'));
        $controller = new PayrollController;
        $controller->storeUangMakan(Request::create('/', 'POST', $this->parameters()));
        $row = PayrollUangMakan::where('karyawan_id', 4)->firstOrFail();
        $this->assertEquals(3, $row->total_kehadiran);
        $this->assertEquals(75000, $row->total_payout);
        $this->assertEquals(1, $row->multiplier);
        $controller->storeUangMakan(Request::create('/', 'POST', array_merge($this->parameters(), [
            'start_date' => '2026-10-18', 'end_date' => '2026-10-18',
        ])));
        $sunday = PayrollUangMakan::where('karyawan_id', 4)->whereDate('periode_start', '2026-10-18')->firstOrFail();
        $this->assertEquals(1, $sunday->total_kehadiran);
        $this->assertEquals(25000, $sunday->total_payout);
    }

    public function test_jakarta_satpam_pranota_refresh_includes_sunday_using_the_daily_rate(): void
    {
        $this->seedJakartaSatpam();
        DB::table('pranota_uang_makans')->insert(['id' => 1, 'nomor_pranota' => 'PUM-SATPAM']);
        $request = Request::create('/refresh', 'POST', $this->parameters() + [
            'row_items' => [['key' => 'Karyawan_4', 'kehadiran' => '2 Hari', 'nominal_awal' => 50000]],
        ]);
        $row = (new PranotaUangMakanController)->refreshAbsensi($request, 1)->getData(true)['data']['Karyawan_4'];
        $this->assertSame('3 Hari', $row['kehadiran']);
        $this->assertEquals(75000, $row['nominal_awal']);
        $this->assertEquals(25000, $row['nominal_per_hari']);
    }

    public function test_redesigned_payroll_renders_summary_and_keeps_filter_and_payout_bindings(): void
    {
        DB::table('karyawans')->insert([
            'id' => 5, 'nama_lengkap' => 'Belum Absen', 'nik' => 'NO-ATTENDANCE',
            'status' => 'active', 'penempatan' => 'Kantor',
        ]);
        $request = Request::create('/master/payroll/uang-makan', 'GET', $this->parameters() + ['generate' => 1]);
        $this->app->instance('request', $request);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $view = (new PayrollController)->uangMakan($request);
        $html = $view->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(4, $xpath->query('//*[@id="payroll-summary"]/div')->length);
        $this->assertSame(4, $view->getData()['summaryEmployeeCount']);
        $this->assertSame(4, $view->getData()['summaryActiveCount']);
        $this->assertSame('Rp '.number_format(collect($view->getData()['payrolls'])->sum('total_payout'), 0, ',', '.'), trim($xpath->query('//*[@id="payroll-summary-payout"]')->item(0)->textContent));
        foreach (['start_date', 'end_date', 'group', 'sub_group', 'cabang', 'tipe_karyawan'] as $name) {
            $this->assertGreaterThan(0, $xpath->query('//*[@name="'.$name.'"]')->length);
        }
        foreach (['check-all', 'btn-refresh-data', 'btn-masukkan-pranota', 'table-search-input', 'table-sub-group-filter', 'form-payout'] as $id) {
            $this->assertSame(1, $xpath->query('//*[@id="'.$id.'"]')->length);
        }
        $this->assertSame(3, $xpath->query('//input[@form="form-payout" and @data-kehadiran and @data-multiplier]')->length);
        $this->assertStringContainsString('css/payroll-uang-makan.css?v=', $html);
        $this->assertStringContainsString('openRiwayatPranotaModal()', $html);
    }

    public function test_redesigned_initial_screen_renders_without_calculated_data(): void
    {
        $request = Request::create('/master/payroll/uang-makan', 'GET', $this->parameters());
        $this->app->instance('request', $request);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = (new PayrollController)->uangMakan($request)->render();
        $this->assertStringContainsString('Menunggu kalkulasi absensi', $html);
        $this->assertStringContainsString('Siap menghitung uang makan', $html);
        $this->assertStringNotContainsString('id="results-card"', $html);
    }

    public function test_history_modal_preserves_employee_dropdown_actions_and_status_based_delete(): void
    {
        $detail = (new \App\Models\PranotaUangMakanDetail)->forceFill([
            'kehadiran' => '3 Hari', 'total_akhir' => 125000, 'adjustment' => 0,
        ])->setRelation('karyawan', Karyawan::findOrFail(1));
        $draft = (new \App\Models\PranotaUangMakan)->forceFill([
            'id' => 101, 'nomor_pranota' => 'PUM-DRAFT', 'tanggal_pranota' => '2026-11-12',
            'created_at' => now(), 'total_nominal' => 125000, 'details_count' => 1, 'status' => 'draft',
        ])->setRelation('details', collect([$detail]));
        $linked = (new \App\Models\PranotaUangMakan)->forceFill([
            'id' => 102, 'nomor_pranota' => 'PUM-LINKED', 'tanggal_pranota' => '2026-11-11',
            'total_nominal' => 75000, 'details_count' => 0, 'status' => 'draft', 'pranota_puml_id' => 99,
        ])->setRelation('details', collect());
        $request = Request::create('/master/payroll/uang-makan', 'GET', $this->parameters());
        $this->app->instance('request', $request);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $html = (new PayrollController)->uangMakan($request)->with('riwayatPranota', collect([$draft, $linked]))->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xpath = new \DOMXPath($dom);
        $modal = '//*[@id="riwayat-pranota-modal"]';
        $this->assertSame(3, $xpath->query($modal.'//*[contains(concat(" ",normalize-space(@class)," ")," pmh-stat ")]')->length);
        $this->assertSame(2, $xpath->query($modal.'//tr[contains(@class,"riwayat-row")]')->length);
        $this->assertSame(1, $xpath->query($modal.'//form')->length);
        $this->assertStringContainsString('/101', $xpath->query($modal.'//form')->item(0)->getAttribute('action'));
        $this->assertStringContainsString('confirm(', $xpath->query($modal.'//form')->item(0)->getAttribute('onsubmit'));
        foreach (['Lihat Rincian', 'Edit Pranota', 'Cetak Pranota'] as $title) {
            $this->assertSame(2, $xpath->query($modal.'//a[@title="'.$title.'"]')->length);
        }
        $this->assertSame(2, $xpath->query($modal.'//button[starts-with(@onclick,"toggleKaryawanRow(")]')->length);
        $this->assertSame(1, $xpath->query($modal.'//*[@id="karyawan-row-101"]')->length);
        $this->assertStringContainsString('Rp 200.000', $xpath->query($modal)->item(0)->textContent);
        $this->assertStringContainsString('Masuk PUML', $xpath->query($modal)->item(0)->textContent);
        $this->assertSame('filterRiwayatPranota()', $xpath->query('//*[@id="riwayat-search-input"]')->item(0)->getAttribute('oninput'));
        $this->assertStringContainsString('css/payroll-pranota-history.css?v=', $html);
    }
}
