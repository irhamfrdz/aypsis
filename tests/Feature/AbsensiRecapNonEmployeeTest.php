<?php

namespace Tests\Feature;

use App\Http\Controllers\AbsensiController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AbsensiRecapNonEmployeeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['karyawans', 'karyawan_tidak_tetaps'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                foreach (['nik', 'nama_lengkap', 'nama_panggilan', 'penempatan', 'divisi', 'cabang', 'pekerjaan', 'departemen', 'status', 'grup_bpjs'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->text($name === 'karyawans' ? 'grup' : 'group')->nullable();
                if ($name === 'karyawan_tidak_tetaps') {
                    $table->text('sub_group')->nullable();
                }
                $table->date('tanggal_berhenti')->nullable();
            });
        }
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik');
            $table->string('tipe');
            $table->dateTime('waktu');
            $table->date('tanggal_kerja_manual')->nullable();
        });
        foreach (['permohonan_izins', 'cutis'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('karyawan_id');
                foreach (['status', 'jenis_izin', 'jenis_cuti', 'keterangan', 'alasan'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->date('tanggal_mulai');
                $table->date('tanggal_selesai');
            });
        }
        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
        });
        Schema::create('departemens', function (Blueprint $table) {
            $table->id();
            $table->string('nama_departemen');
            $table->boolean('is_active');
        });
        DB::table('karyawans')->insert(['id' => 3, 'nik' => '0003', 'nama_lengkap' => 'Karyawan Tetap', 'status' => 'active', 'penempatan' => 'KANTOR JAKARTA']);
        DB::table('karyawan_tidak_tetaps')->insert(['id' => 3, 'nik' => 'P0023', 'nama_lengkap' => 'MUHAMMAD SUHARMIN', 'penempatan' => 'JAKARTA PELABUHAN', 'divisi' => 'NON KARYAWAN', 'cabang' => 'JAKARTA', 'group' => '["UANG MAKAN"]']);
        DB::table('absensis')->insert([
            ['karyawan_id' => null, 'nik' => 'P0023', 'tipe' => 'Masuk', 'waktu' => '2026-12-18 10:00:00'],
            ['karyawan_id' => null, 'nik' => 'P0023', 'tipe' => 'Pulang', 'waktu' => '2026-12-18 17:00:00'],
        ]);
    }

    private function recap(array $parameters = []): array
    {
        $request = Request::create('/absensi/rekap', 'GET', $parameters + ['start_date' => '2026-12-18', 'end_date' => '2026-12-18']);
        $this->app->instance('request', $request);

        return (new AbsensiController)->rekap($request)->getData();
    }

    public function test_afternoon_checkin_is_late_and_other_scans_do_not_fake_a_checkout(): void
    {
        DB::table('absensis')->insert([
            ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'istirahat_keluar', 'waktu' => '2026-12-18 08:00:00'],
            ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'Masuk', 'waktu' => '2026-12-18 14:00:00'],
            ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'lembur_masuk', 'waktu' => '2026-12-18 19:00:00'],
        ]);
        $stats = $this->recap()['rekapData'][3];
        $this->assertSame(1, $stats['terlambat_kali']);
        $this->assertSame(300, $stats['terlambat_menit']);
        $this->assertSame(1, $stats['tidak_absen_pulang_kali']);
    }

    public function test_early_leave_is_compared_to_approved_time_and_export_uses_same_minutes(): void
    {
        Schema::table('permohonan_izins', fn (Blueprint $table) => $table->string('waktu')->nullable());
        DB::table('permohonan_izins')->insert([
            'karyawan_id' => 3, 'jenis_izin' => 'pulang_cepat', 'status' => 'APPROVED',
            'tanggal_mulai' => '2026-12-18', 'tanggal_selesai' => '2026-12-18', 'waktu' => '15:00',
        ]);
        DB::table('absensis')->insert([
            ['karyawan_id' => null, 'nik' => '0003', 'tipe' => 'Masuk', 'waktu' => '2026-12-18 09:00:00'],
            ['karyawan_id' => null, 'nik' => '0003', 'tipe' => 'Pulang', 'waktu' => '2026-12-18 14:00:00'],
        ]);
        $this->assertSame(60, $this->recap()['rekapData'][3]['pulang_cepat_menit']);
        $export = new \App\Exports\AbsensiRekapExport('2026-12-18', '2026-12-18', search: '0003');
        $rows = $export->array();
        $this->assertEquals(60, $rows[5][10]); // Six identity columns, one date, then normal/present/late/early.
        DB::table('absensis')->where('nik', '0003')->where('tipe', 'Pulang')->update(['waktu' => '2026-12-18 15:00:00']);
        $this->assertSame(0, $this->recap()['rekapData'][3]['pulang_cepat_menit']);
    }

    public function test_late_filter_paginates_only_matching_employees_and_renders_second_page(): void
    {
        for ($id = 4; $id <= 20; $id++) {
            DB::table('karyawans')->insert([
                'id' => $id, 'nik' => 'L'.$id, 'nama_lengkap' => sprintf('Late %02d', $id),
                'status' => 'active', 'penempatan' => 'KANTOR JAKARTA',
            ]);
            DB::table('absensis')->insert([
                'karyawan_id' => $id, 'nik' => 'L'.$id, 'tipe' => 'Masuk', 'waktu' => '2026-12-18 10:00:00',
            ]);
        }
        $first = $this->recap(['kehadiran' => 'terlambat']);
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $first['karyawans']);
        $this->assertSame(17, $first['karyawans']->total());
        $this->assertCount(15, $first['karyawans']);
        $second = $this->recap(['kehadiran' => 'terlambat', 'page' => 2]);
        $this->assertSame(16, $second['karyawans']->firstItem());
        $this->assertCount(2, $second['karyawans']);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $this->assertStringContainsString('Late 20', view('absensi.rekap', $second)->render());

        DB::table('absensis')->where('nik', 'like', 'L%')->update(['waktu' => '2026-12-18 08:00:00']);
        $empty = $this->recap(['kehadiran' => 'terlambat']);
        $this->assertSame(0, $empty['karyawans']->total());
        $this->assertNotEmpty(view('absensi.rekap', $empty)->render());
    }

    public function test_sunday_scans_do_not_count_as_present_in_recap_or_summary_export(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-22 12:00:00'));
        foreach (['2026-12-19', '2026-12-20', '2026-12-21'] as $date) {
            DB::table('absensis')->insert([
                ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'Masuk', 'waktu' => $date.' 08:00:00'],
                ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'Pulang', 'waktu' => $date.' 17:00:00'],
            ]);
        }
        $filters = ['search' => 'Karyawan Tetap', 'start_date' => '2026-12-19', 'end_date' => '2026-12-21'];
        $stats = $this->recap($filters)['rekapData'][3];
        $this->assertSame(2, $stats['total_masuk']);
        $this->assertSame([
            \Carbon\Carbon::parse('2026-12-19')->translatedFormat('d M Y'),
            \Carbon\Carbon::parse('2026-12-21')->translatedFormat('d M Y'),
        ], $stats['detail_hadir']);
        $sundayStats = $this->recap(['search' => 'Karyawan Tetap', 'start_date' => '2026-12-20', 'end_date' => '2026-12-20'])['rekapData'][3];
        $this->assertSame(0, $sundayStats['total_masuk']);
        $this->assertSame([], $sundayStats['detail_hadir']);
        $this->assertSame(0, $sundayStats['alpha']);
        $this->assertDatabaseCount('absensis', 8);

        \Maatwebsite\Excel\Facades\Excel::fake();
        (new AbsensiController)->rekap(Request::create('/absensi/rekap', 'GET', $filters + ['export' => 'ringkasan_excel']));
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('ringkasan-absensi-2026-12-19-sd-2026-12-21.xlsx', function ($export) {
            $this->assertSame([['Karyawan Tetap', 2, 0, 0, 0, 0, 0]], $export->array());

            return true;
        });
    }

    private function seedRecapLeaves(bool $allowDelete = true): void
    {
        $this->withoutMiddleware();
        $this->actingAs((new \App\Models\User)->forceFill(['id' => 1, 'name' => 'Admin']));
        \Illuminate\Support\Facades\Gate::define('absensi-rekap', fn ($user) => true);
        \Illuminate\Support\Facades\Gate::define('data-cuti-delete', fn ($user) => $allowDelete);
        $this->travelTo(\Carbon\Carbon::parse('2026-12-28 12:00:00'));
        DB::table('cutis')->insert(['id' => 1, 'karyawan_id' => 3, 'status' => 'APPROVED', 'jenis_cuti' => 'Tahunan', 'tanggal_mulai' => '2026-12-19', 'tanggal_selesai' => '2026-12-19']);
        DB::table('permohonan_izins')->insert(['id' => 1, 'karyawan_id' => 3, 'status' => 'APPROVED', 'jenis_izin' => 'Cuti', 'tanggal_mulai' => '2026-12-24', 'tanggal_selesai' => '2026-12-26']);
    }

    public function test_deleting_a_leave_from_recap_targets_its_source_and_recalculates_totals(): void
    {
        $this->seedRecapLeaves();
        $filters = ['search' => 'Karyawan Tetap', 'start_date' => '2026-12-19', 'end_date' => '2026-12-26'];
        $stats = $this->recap($filters)['rekapData'][3];
        $this->assertSame(4, $stats['cuti']);
        $this->assertSame(3, $stats['alpha']);
        $this->assertStringContainsString('/3/cuti/1', $stats['detail_cuti'][0]['delete_url']);
        $url = $stats['detail_cuti'][1]['delete_url'];
        $this->assertSame($url, $stats['detail_cuti'][3]['delete_url']);
        $this->assertSame('2026-12-25', $stats['detail_cuti'][2]['tanggal_hapus']);
        $this->deleteJson($url, ['tanggal' => '2026-12-25'])->assertOk();
        $this->assertDatabaseHas('cutis', ['id' => 1]);
        $this->assertDatabaseHas('permohonan_izins', ['id' => 1, 'tanggal_mulai' => '2026-12-24', 'tanggal_selesai' => '2026-12-24']);
        $this->assertDatabaseHas('permohonan_izins', ['tanggal_mulai' => '2026-12-26', 'tanggal_selesai' => '2026-12-26']);
        $this->assertDatabaseCount('absensis', 2);
        $stats = $this->recap($filters)['rekapData'][3];
        $this->assertSame(3, $stats['cuti']);
        $this->assertSame(4, $stats['alpha']);
        $this->assertSame(['2026-12-19', '2026-12-24', '2026-12-26'], array_column($stats['detail_cuti'], 'tanggal_hapus'));
        $this->deleteJson($stats['detail_cuti'][0]['delete_url'], ['tanggal' => '2026-12-19'])->assertOk();
        $this->assertDatabaseCount('cutis', 0);
    }

    public function test_recap_leave_deletion_requires_permission_and_does_not_expose_delete_links(): void
    {
        $this->seedRecapLeaves(false);
        $stats = $this->recap(['search' => 'Karyawan Tetap', 'start_date' => '2026-12-19', 'end_date' => '2026-12-26'])['rekapData'][3];
        $this->assertNull($stats['detail_cuti'][0]['delete_url']);
        $this->deleteJson(route('absensi.rekap.cuti.destroy', ['karyawan' => 3, 'sumber' => 'cuti', 'id' => 1]))->assertForbidden();
        $this->assertDatabaseCount('cutis', 1);
    }

    public function test_recap_leave_deletion_rejects_wrong_employee_non_leave_and_pending_requests(): void
    {
        $this->seedRecapLeaves();
        $this->deleteJson(route('absensi.rekap.cuti.destroy', ['karyawan' => 99, 'sumber' => 'cuti', 'id' => 1]), ['tanggal' => '2026-12-19'])->assertNotFound();
        DB::table('permohonan_izins')->where('id', 1)->update(['jenis_izin' => 'Sakit']);
        $this->deleteJson(route('absensi.rekap.cuti.destroy', ['karyawan' => 3, 'sumber' => 'izin', 'id' => 1]), ['tanggal' => '2026-12-24'])->assertStatus(422);
        DB::table('cutis')->where('id', 1)->update(['status' => 'PENDING']);
        $this->deleteJson(route('absensi.rekap.cuti.destroy', ['karyawan' => 3, 'sumber' => 'cuti', 'id' => 1]), ['tanggal' => '2026-12-19'])->assertNotFound();
        $this->assertDatabaseCount('cutis', 1);
        $this->assertDatabaseCount('permohonan_izins', 1);
    }

    public static function leaveDayCases(): array
    {
        $cases = [];
        foreach (['cuti', 'izin'] as $source) {
            $cases[$source.' first day'] = [$source, '2026-12-24', [['2026-12-25', '2026-12-26']]];
            $cases[$source.' middle day'] = [$source, '2026-12-25', [['2026-12-24', '2026-12-24'], ['2026-12-26', '2026-12-26']]];
            $cases[$source.' last day'] = [$source, '2026-12-26', [['2026-12-24', '2026-12-25']]];
        }

        return $cases;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('leaveDayCases')]
    public function test_only_selected_day_is_removed_and_other_dates_and_metadata_are_kept(string $source, string $date, array $ranges): void
    {
        $this->seedRecapLeaves();
        $table = $source === 'cuti' ? 'cutis' : 'permohonan_izins';
        DB::table($table)->where('id', 1)->update([
            'tanggal_mulai' => '2026-12-24', 'tanggal_selesai' => '2026-12-26',
            $source === 'cuti' ? 'keterangan' : 'alasan' => 'Ke Bandung',
        ]);
        $original = (array) DB::table($table)->where('id', 1)->first();
        $url = route('absensi.rekap.cuti.destroy', ['karyawan' => 3, 'sumber' => $source, 'id' => 1]);
        $this->deleteJson($url, ['tanggal' => $date])->assertOk();
        $rows = DB::table($table)->orderBy('tanggal_mulai')->get();
        $this->assertSame($ranges, $rows->map(fn ($row) => [$row->tanggal_mulai, $row->tanggal_selesai])->all());
        unset($original['id'], $original['tanggal_mulai'], $original['tanggal_selesai']);
        foreach ($rows as $row) {
            $this->assertEquals($original, array_intersect_key((array) $row, $original));
        }
    }

    public function test_missing_invalid_or_stale_selected_date_cannot_delete_a_request(): void
    {
        $this->seedRecapLeaves();
        $url = route('absensi.rekap.cuti.destroy', ['karyawan' => 3, 'sumber' => 'izin', 'id' => 1]);
        $this->deleteJson($url)->assertUnprocessable();
        $this->deleteJson($url, ['tanggal' => 'not-a-date'])->assertUnprocessable();
        $this->deleteJson($url, ['tanggal' => '2026-12-23'])->assertUnprocessable();
        $this->assertDatabaseHas('permohonan_izins', ['id' => 1, 'tanggal_mulai' => '2026-12-24', 'tanggal_selesai' => '2026-12-26']);
        $this->deleteJson($url, ['tanggal' => '2026-12-24'])->assertOk();
        $this->deleteJson($url, ['tanggal' => '2026-12-24'])->assertUnprocessable();
        $this->assertDatabaseHas('permohonan_izins', ['id' => 1, 'tanggal_mulai' => '2026-12-25', 'tanggal_selesai' => '2026-12-26']);
    }

    public function test_summary_export_uses_the_same_attendance_totals_and_excludes_sunday_and_holiday(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-22 12:00:00'));
        DB::table('permohonan_izins')->insert([
            ['karyawan_id' => 3, 'status' => 'APPROVED', 'jenis_izin' => 'Sakit', 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-14'],
            ['karyawan_id' => 3, 'status' => 'APPROVED', 'jenis_izin' => 'Izin', 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15'],
        ]);
        DB::table('cutis')->insert(['karyawan_id' => 3, 'status' => 'APPROVED', 'jenis_cuti' => 'Tahunan', 'tanggal_mulai' => '2026-12-16', 'tanggal_selesai' => '2026-12-16']);
        DB::table('hari_liburs')->insert(['tanggal' => '2026-12-21']);
        DB::table('absensis')->insert([
            ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'Masuk', 'waktu' => '2026-12-18 08:00:00'],
            ['karyawan_id' => 3, 'nik' => '0003', 'tipe' => 'Pulang', 'waktu' => '2026-12-18 17:00:00'],
        ]);
        \Maatwebsite\Excel\Facades\Excel::fake();
        $request = Request::create('/absensi/rekap', 'GET', [
            'export' => 'ringkasan_excel', 'search' => 'Karyawan Tetap',
            'start_date' => '2026-12-14', 'end_date' => '2026-12-22', 'page' => 2,
        ]);
        (new AbsensiController)->rekap($request);
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('ringkasan-absensi-2026-12-14-sd-2026-12-22.xlsx', function ($export) {
            $this->assertSame([['Karyawan Tetap', 1, 6, 1, 1, 1, 3]], $export->array());

            return true;
        });
    }

    public function test_summary_export_includes_all_filtered_pages_and_respects_selection(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-22 12:00:00'));
        for ($id = 4; $id <= 20; $id++) {
            DB::table('karyawans')->insert(['id' => $id, 'nik' => 'K'.$id, 'nama_lengkap' => 'Karyawan '.$id, 'cabang' => 'JAKARTA']);
        }
        \Maatwebsite\Excel\Facades\Excel::fake();
        $parameters = ['export' => 'ringkasan_excel', 'cabang' => 'JAKARTA', 'start_date' => '2026-12-18', 'end_date' => '2026-12-18', 'page' => 2];
        (new AbsensiController)->rekap(Request::create('/absensi/rekap', 'GET', $parameters));
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('ringkasan-absensi-2026-12-18-sd-2026-12-18.xlsx', function ($export) {
            $this->assertCount(18, $export->array());

            return true;
        });
        \Maatwebsite\Excel\Facades\Excel::fake();
        $parameters['selected_karyawan'] = [4, 5, 3];
        (new AbsensiController)->rekap(Request::create('/absensi/rekap', 'GET', $parameters));
        \Maatwebsite\Excel\Facades\Excel::assertDownloaded('ringkasan-absensi-2026-12-18-sd-2026-12-18.xlsx', function ($export) {
            $this->assertSame(['Karyawan 4', 'Karyawan 5'], array_column($export->array(), 0));

            return true;
        });
    }

    public function test_subgroup_alone_and_combined_with_group_match_non_employee_subgroup(): void
    {
        DB::table('karyawan_tidak_tetaps')->where('id', 3)->update(['sub_group' => '["JAKARTA PELABUHAN"]']);
        foreach ([['sub_grup' => 'JAKARTA PELABUHAN'], ['grup' => 'UANG MAKAN', 'sub_grup' => 'JAKARTA PELABUHAN']] as $filter) {
            $this->assertSame(['P0023'], $this->recap($filter)['karyawans']->pluck('nik')->all());
        }
        $this->assertSame([], $this->recap(['grup' => 'GAJI', 'sub_grup' => 'JAKARTA PELABUHAN'])['karyawans']->pluck('nik')->all());
        $this->assertSame([], $this->recap(['sub_grup' => 'KANTOR JAKARTA'])['karyawans']->pluck('nik')->all());
    }

    public function test_non_employee_uses_own_placement_and_nik_without_overwriting_same_employee_id(): void
    {
        $data = $this->recap();
        $this->assertSame(2, $data['karyawans']->total());
        $non = $data['karyawans']->firstWhere('nik', 'P0023');
        $this->assertSame('JAKARTA PELABUHAN', $non->penempatan);
        $this->assertSame(-3, $non->id);
        $this->assertSame(1, $data['rekapData'][-3]['total_masuk']);
        $this->assertSame(0, $data['rekapData'][3]['total_masuk']);
        $this->assertSame(0, $data['rekapData'][-3]['terlambat_kali']);
    }

    public function test_search_group_placement_and_attendance_filters_include_non_employees(): void
    {
        foreach ([['search' => 'SUHARMIN'], ['grup' => 'UANG MAKAN'], ['penempatan' => 'JAKARTA PELABUHAN'], ['kehadiran' => 'tidak_absen_istirahat']] as $filter) {
            $data = $this->recap($filter);
            $this->assertSame(['P0023'], $data['karyawans']->pluck('nik')->all());
        }
    }
}
