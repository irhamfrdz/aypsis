<?php

namespace Tests\Feature;

use App\Models\PranotaLemburKaryawanHeader;
use App\Models\User;
use App\Services\PranotaLemburEmployeeService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PranotaLemburAddEmployeesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        Cache::flush();
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'grup'] as $column) {
                $table->string($column);
            }
            $table->integer('nominal_uang_makan')->default(0);
        });
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->integer('karyawan_id')->nullable();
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
            $table->time('jam_mulai');
            $table->time('jam_selesai');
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
            $table->string('nomor_pranota');
            foreach (['tanggal_pranota', 'periode_mulai', 'periode_selesai'] as $column) {
                $table->date($column);
            }
            foreach (['total_biaya', 'adjustment', 'total_setelah_adjustment'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
            $table->integer('pranota_puml_id')->nullable();
            $table->integer('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('pranota_lembur_karyawans', function (Blueprint $table) {
            $table->id();
            $table->integer('pranota_lembur_karyawan_header_id');
            $table->integer('karyawan_id');
            $table->date('periode_mulai')->nullable();
            $table->date('periode_selesai')->nullable();
            $table->json('tanggal_lembur')->nullable();
            $table->string('jam_lembur')->nullable();
            foreach (['nominal_awal', 'adjustment', 'total_akhir'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
        Schema::create('pranota_pumls', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            foreach (['total_lembur', 'total_uang_makan', 'grand_total'] as $column) {
                $table->decimal($column, 15, 2);
            }
            $table->timestamps();
        });
        for ($id = 1; $id <= 4; $id++) {
            DB::table('karyawans')->insert(['id' => $id, 'nik' => (string) $id, 'nama_lengkap' => 'Karyawan '.$id, 'grup' => json_encode(['LEMBUR:PELABUHAN 1'])]);
        }
        DB::table('master_uang_lemburs')->insert(['id' => 1, 'group' => 'LEMBUR', 'sub_group' => 'PELABUHAN 1']);
        DB::table('uang_lembur_rules')->insert(['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Biasa', 'jam_mulai' => '18:00:00', 'jam_selesai' => '08:00:00', 'satuan' => 'Jam', 'nominal' => 5000]);
        for ($id = 2; $id <= 3; $id++) {
            foreach (['2026-10-19', '2026-10-20'] as $date) {
                foreach (['lembur_masuk' => '19:00:00', 'lembur_pulang' => '22:00:00'] as $type => $time) {
                    DB::table('absensis')->insert(['karyawan_id' => $id, 'nik' => (string) $id, 'tipe' => $type, 'waktu' => $date.' '.$time]);
                }
            }
        }
        foreach ([1, 2, 3] as $id) {
            DB::table('pranota_lembur_karyawan_headers')->insert([
                'id' => $id, 'nomor_pranota' => 'PML-TEST-'.$id, 'tanggal_pranota' => '2026-10-24',
                'periode_mulai' => '2026-10-19', 'periode_selesai' => '2026-10-20',
                'total_biaya' => $id === 1 ? 100000 : 20000, 'adjustment' => $id === 1 ? 5000 : 0,
                'total_setelah_adjustment' => $id === 1 ? 105000 : 20000,
            ]);
        }
        DB::table('pranota_lembur_karyawans')->insert([
            ['pranota_lembur_karyawan_header_id' => 1, 'karyawan_id' => 1, 'tanggal_lembur' => '["2026-10-19"]', 'nominal_awal' => 100000, 'adjustment' => 5000, 'total_akhir' => 105000],
            ['pranota_lembur_karyawan_header_id' => 2, 'karyawan_id' => 2, 'tanggal_lembur' => '["2026-10-19"]', 'nominal_awal' => 10000, 'adjustment' => 0, 'total_akhir' => 10000],
            ['pranota_lembur_karyawan_header_id' => 2, 'karyawan_id' => 3, 'tanggal_lembur' => '["2026-10-19","2026-10-20"]', 'nominal_awal' => 10000, 'adjustment' => 0, 'total_akhir' => 10000],
        ]);
        $user = new User(['username' => 'pranota-test', 'status' => 'approved', 'karyawan_id' => 1]);
        $user->id = 1;
        $user->setRelation('karyawan', null);
        $this->actingAs($user);
        Gate::define('payroll-view', fn () => true);
    }

    public function test_existing_employee_days_are_merged_once_preserving_adjustment_and_puml_totals(): void
    {
        DB::table('pranota_lembur_karyawans')->where('karyawan_id', 2)->update([
            'jam_lembur' => '3 Jam', 'adjustment' => 2500, 'total_akhir' => 12500, 'catatan' => 'Tetap disimpan',
        ]);
        DB::table('pranota_pumls')->insert(['id' => 1, 'status' => 'draft', 'total_lembur' => 22500, 'total_uang_makan' => 100000, 'grand_total' => 122500]);
        DB::table('pranota_lembur_karyawan_headers')->where('id', 2)->update(['pranota_puml_id' => 1]);
        $range = ['existing_only' => true, 'start_date' => '2026-10-19', 'end_date' => '2026-10-20'];
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 2).'?'.http_build_query($range))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.karyawan_id', 2)
            ->assertJsonPath('data.0.tanggal_lembur', ['2026-10-20']);
        $url = route('pranota-lembur-karyawan.add-employees', 2);
        $payload = array_merge($range, ['karyawan_ids' => [2], 'nominal_awal' => 999999]);
        $this->postJson($url, $payload)->assertOk();
        $detail = PranotaLemburKaryawanHeader::findOrFail(2)->karyawans()->where('karyawan_id', 2)->firstOrFail();
        $this->assertSame(['2026-10-19', '2026-10-20'], $detail->tanggal_lembur);
        $this->assertSame('6 Jam', $detail->jam_lembur);
        $this->assertEquals(25000, $detail->nominal_awal);
        $this->assertEquals(2500, $detail->adjustment);
        $this->assertEquals(27500, $detail->total_akhir);
        $this->assertSame('Tetap disimpan', $detail->catatan);
        $this->assertDatabaseHas('pranota_pumls', ['id' => 1, 'total_lembur' => 37500, 'grand_total' => 137500]);
        $this->postJson($url, $payload)->assertUnprocessable();
        $this->assertSame(2, DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 2)->count());
        foreach (['approved', 'paid'] as $status) {
            DB::table('pranota_pumls')->where('id', 1)->update(['status' => $status]);
            $this->postJson($url, $payload)->assertForbidden();
        }
    }

    public function test_existing_employee_cannot_add_days_reserved_by_another_pranota(): void
    {
        DB::table('pranota_lembur_karyawans')->insert([
            'pranota_lembur_karyawan_header_id' => 3, 'karyawan_id' => 2,
            'tanggal_lembur' => '["2026-10-20"]', 'nominal_awal' => 15000, 'total_akhir' => 15000,
        ]);
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 2).'?existing_only=1')
            ->assertOk()->assertJsonCount(0, 'data')
            ->assertJsonCount(2, 'existing_employees')
            ->assertJsonPath('existing_employees.0.karyawan_id', 2)
            ->assertJsonPath('existing_employees.0.nama_lengkap', 'Karyawan 2')
            ->assertJsonPath('existing_employees.1.karyawan_id', 3);
        $this->postJson(route('pranota-lembur-karyawan.add-employees', 2), ['existing_only' => true, 'karyawan_ids' => [2]])
            ->assertUnprocessable();
    }

    public function test_candidates_only_include_new_employees_and_unbilled_dates(): void
    {
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonCount(0, 'existing_employees')
            ->assertJsonPath('data.0.karyawan_id', 2)
            ->assertJsonPath('data.0.tanggal_lembur', ['2026-10-20'])
            ->assertJsonPath('data.0.nominal_awal', 15000);
    }

    public function test_append_recalculates_totals_and_puml_without_changing_existing_adjustments(): void
    {
        DB::table('pranota_pumls')->insert(['id' => 1, 'status' => 'draft', 'total_lembur' => 125000, 'total_uang_makan' => 100000, 'grand_total' => 225000]);
        DB::table('pranota_lembur_karyawan_headers')->whereIn('id', [1, 3])->update(['pranota_puml_id' => 1]);
        $url = route('pranota-lembur-karyawan.add-employees', 1);
        $this->postJson($url, ['karyawan_ids' => [2], 'nominal_awal' => 99999999])->assertOk();
        $this->assertDatabaseHas('pranota_lembur_karyawans', ['pranota_lembur_karyawan_header_id' => 1, 'karyawan_id' => 2, 'nominal_awal' => 15000, 'total_akhir' => 15000]);
        $this->assertDatabaseHas('pranota_lembur_karyawans', ['pranota_lembur_karyawan_header_id' => 1, 'karyawan_id' => 1, 'adjustment' => 5000, 'total_akhir' => 105000]);
        $this->assertDatabaseHas('pranota_lembur_karyawan_headers', ['id' => 1, 'total_biaya' => 115000, 'adjustment' => 5000, 'total_setelah_adjustment' => 120000]);
        $this->assertDatabaseHas('pranota_pumls', ['id' => 1, 'total_lembur' => 140000, 'grand_total' => 240000]);
        $this->postJson(route('pranota-lembur-karyawan.refresh-attendance', 1))
            ->assertOk()->assertJsonFragment(['karyawan_id' => 2, 'nominal_awal' => 15000]);
        $this->postJson($url, ['karyawan_ids' => [2]])->assertUnprocessable();
        $this->assertSame(2, DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 1)->count());
    }

    public function test_invalid_selection_is_atomic_and_locked_puml_rejects_changes(): void
    {
        $url = route('pranota-lembur-karyawan.add-employees', 1);
        $this->postJson($url, ['karyawan_ids' => [2, 3]])->assertUnprocessable();
        $this->assertSame(1, DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 1)->count());
        foreach (['approved', 'paid'] as $status) {
            DB::table('pranota_pumls')->updateOrInsert(['id' => 1], ['status' => $status, 'total_lembur' => 105000, 'total_uang_makan' => 0, 'grand_total' => 105000]);
            DB::table('pranota_lembur_karyawan_headers')->where('id', 1)->update(['pranota_puml_id' => 1]);
            $this->postJson($url, ['karyawan_ids' => [2]])->assertForbidden();
            $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1))->assertForbidden();
        }
    }

    public function test_legacy_period_reservations_and_deleted_pranotas_are_respected(): void
    {
        DB::table('pranota_lembur_karyawans')->where('karyawan_id', 2)->update(['tanggal_lembur' => null]);
        $service = app(PranotaLemburEmployeeService::class);
        $header = PranotaLemburKaryawanHeader::findOrFail(1);
        $this->assertCount(0, $service->candidates($header));
        DB::table('pranota_lembur_karyawan_headers')->where('id', 2)->update(['deleted_at' => now()]);
        $this->assertCount(2, $service->candidates($header));
    }

    public function test_invalid_ids_duplicates_and_missing_permission_do_not_change_pranota(): void
    {
        $url = route('pranota-lembur-karyawan.add-employees', 1);
        foreach ([[], [2, 2], [999], [1, 2]] as $ids) {
            $this->postJson($url, ['karyawan_ids' => $ids])->assertUnprocessable();
        }
        Gate::define('payroll-view', fn () => false);
        $this->postJson($url, ['karyawan_ids' => [2]])->assertForbidden();
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1))->assertForbidden();
        $this->assertSame(1, DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 1)->count());
    }

    public function test_selected_range_controls_preview_daily_details_and_saved_employee_dates(): void
    {
        $url = route('pranota-lembur-karyawan.employee-candidates', 1);
        $this->getJson($url.'?start_date=2026-10-19&end_date=2026-10-19')->assertOk()->assertJsonCount(0, 'data');
        $range = ['start_date' => '2026-10-20', 'end_date' => '2026-10-20'];
        $this->getJson($url.'?'.http_build_query($range))->assertOk()
            ->assertJsonPath('start_date', '2026-10-20')->assertJsonPath('end_date', '2026-10-20')
            ->assertJsonCount(1, 'data.0.detail')
            ->assertJsonPath('data.0.detail.0.tanggal', '2026-10-20')
            ->assertJsonPath('data.0.detail.0.waktu_lembur_masuk', '2026-10-20 19:00:00')
            ->assertJsonPath('data.0.detail.0.waktu_lembur_pulang', '2026-10-20 22:00:00')
            ->assertJsonPath('data.0.detail.0.durasi_jam', 3)
            ->assertJsonPath('data.0.detail.0.total', 15000);
        $this->postJson(route('pranota-lembur-karyawan.add-employees', 1), array_merge($range, ['karyawan_ids' => [2]]))->assertOk();
        $this->assertDatabaseHas('pranota_lembur_karyawans', [
            'pranota_lembur_karyawan_header_id' => 1, 'karyawan_id' => 2,
            'periode_mulai' => '2026-10-20 00:00:00', 'periode_selesai' => '2026-10-20 00:00:00', 'nominal_awal' => 15000,
        ]);
    }

    public function test_outside_range_expands_header_and_preserves_legacy_employee_period(): void
    {
        foreach ([['id' => 2, 'date' => '2026-10-16'], ['id' => 2, 'date' => '2026-10-22'], ['id' => 1, 'date' => '2026-10-19'], ['id' => 1, 'date' => '2026-10-22']] as $log) {
            foreach (['lembur_masuk' => '19:00:00', 'lembur_pulang' => '22:00:00'] as $type => $time) {
                DB::table('absensis')->insert(['karyawan_id' => $log['id'], 'nik' => (string) $log['id'], 'tipe' => $type, 'waktu' => $log['date'].' '.$time]);
            }
        }
        DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 1)->update(['tanggal_lembur' => null]);
        $range = ['start_date' => '2026-10-16', 'end_date' => '2026-10-22'];
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1).'?'.http_build_query($range))
            ->assertOk()->assertJsonPath('periode_berubah', true)
            ->assertJsonPath('periode_setelah_penambahan', '16/10/2026 – 22/10/2026')
            ->assertJsonPath('data.0.tanggal_lembur', ['2026-10-16', '2026-10-20', '2026-10-22'])
            ->assertJsonPath('data.0.nominal_awal', 45000);
        $this->postJson(route('pranota-lembur-karyawan.add-employees', 1), array_merge($range, ['karyawan_ids' => [2]]))->assertOk();
        $header = PranotaLemburKaryawanHeader::findOrFail(1);
        $this->assertSame('2026-10-16', $header->periode_mulai->toDateString());
        $this->assertSame('2026-10-22', $header->periode_selesai->toDateString());
        $this->assertEquals(150000, $header->total_setelah_adjustment);
        $old = $header->karyawans()->where('karyawan_id', 1)->firstOrFail();
        $this->assertSame('2026-10-19', $old->periode_mulai->toDateString());
        $this->assertSame('2026-10-20', $old->periode_selesai->toDateString());
        $this->assertEquals(105000, $old->total_akhir);
        $this->postJson(route('pranota-lembur-karyawan.refresh-attendance', 1))->assertOk()
            ->assertJsonFragment(['karyawan_id' => 1, 'nominal_awal' => 15000])
            ->assertJsonFragment(['karyawan_id' => 2, 'nominal_awal' => 45000]);
    }

    public function test_overnight_holiday_details_match_total_including_meal_allowance(): void
    {
        DB::table('absensis')->where('karyawan_id', 2)->where('waktu', '2026-10-20 22:00:00')->update(['waktu' => '2026-10-21 04:00:00']);
        DB::table('hari_liburs')->insert(['tanggal' => '2026-10-20']);
        DB::table('karyawans')->where('id', 2)->update(['nominal_uang_makan' => 20000]);
        DB::table('uang_lembur_rules')->insert(['uang_lembur_id' => 1, 'tipe_hari' => 'Hari Libur', 'jam_mulai' => '18:00:00', 'jam_selesai' => '08:00:00', 'satuan' => 'Jam', 'nominal' => 5000]);
        $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1).'?start_date=2026-10-20&end_date=2026-10-20')->assertOk()
            ->assertJsonPath('data.0.nominal_awal', 65000)
            ->assertJsonPath('data.0.detail.0.waktu_lembur_pulang', '2026-10-21 04:00:00')
            ->assertJsonPath('data.0.detail.0.tipe_hari', 'Hari Libur')
            ->assertJsonPath('data.0.detail.0.durasi_jam', 9)
            ->assertJsonPath('data.0.detail.0.nominal_lembur', 45000)
            ->assertJsonPath('data.0.detail.0.uang_makan_lembur', 20000)
            ->assertJsonPath('data.0.detail.0.total', 65000);
    }

    public function test_removed_employee_with_nik_only_logs_can_be_added_again_without_reusing_other_pranota_dates(): void
    {
        DB::table('karyawans')->where('id', 2)->update(['nama_lengkap' => 'NUR YAHYA']);
        DB::table('absensis')->where('nik', '2')->update(['karyawan_id' => null]);
        $header = PranotaLemburKaryawanHeader::findOrFail(2);
        $kept = $header->karyawans()->where('karyawan_id', 3)->firstOrFail();
        $this->put(route('pranota-lembur-karyawan.update', 2), [
            'tanggal_pranota' => '2026-10-24',
            'karyawans' => [[
                'detail_id' => $kept->id, 'karyawan_id' => 3,
                'jam_lembur' => '6 Jam', 'nominal_awal' => 10000,
            ]],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('pranota_lembur_karyawans', ['pranota_lembur_karyawan_header_id' => 2, 'karyawan_id' => 2]);
        // The removed dates become available again immediately.
        $url = route('pranota-lembur-karyawan.employee-candidates', 2);
        $response = $this->getJson($url)->assertOk();
        $candidate = collect($response->json('data'))->firstWhere('karyawan_id', 2);
        $this->assertNotNull($candidate);
        $this->assertSame(['2026-10-19', '2026-10-20'], $candidate['tanggal_lembur']);
        $this->postJson(route('pranota-lembur-karyawan.add-employees', 2), ['karyawan_ids' => [2]])->assertOk();
        $this->assertSame(1, $header->karyawans()->where('karyawan_id', 2)->count());
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_invalid_or_incomplete_date_ranges_are_rejected_without_mutation(): void
    {
        foreach ([['start_date' => '2026-10-20'], ['end_date' => '2026-10-20'], ['start_date' => 'invalid', 'end_date' => '2026-10-20'], ['start_date' => '2026-10-21', 'end_date' => '2026-10-20']] as $range) {
            $this->getJson(route('pranota-lembur-karyawan.employee-candidates', 1).'?'.http_build_query($range))->assertUnprocessable();
            $this->postJson(route('pranota-lembur-karyawan.add-employees', 1), array_merge($range, ['karyawan_ids' => [2]]))->assertUnprocessable();
        }
        $this->assertSame(1, DB::table('pranota_lembur_karyawans')->where('pranota_lembur_karyawan_header_id', 1)->count());
    }
}
