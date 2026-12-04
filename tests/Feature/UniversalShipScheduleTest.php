<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterJadwalKapalBerlabuhController;
use App\Models\JadwalKapalBerlabuhUniversal;
use App\Models\MasterJadwalKapalBerlabuh;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UniversalShipScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('status');
            $table->softDeletes();
        });
        Schema::create('master_pelabuhans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pelabuhan');
            $table->string('status');
        });
        Schema::create('users', fn (Blueprint $table) => $table->id());
        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('no_voyage')->nullable();
            $table->date('tanggal_berangkat')->nullable();
            $table->date('tanggal_muat')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_09_16_093000_create_master_jadwal_kapal_berlabuhs_table.php'))->up();
        (require database_path('migrations/2026_12_04_150000_add_posisi_to_master_jadwal_kapal_berlabuhs.php'))->up();
        (require database_path('migrations/2026_12_04_160000_create_jadwal_kapal_berlabuh_universals_table.php'))->up();
        DB::table('master_kapals')->insert([
            ['id' => 1, 'nama_kapal' => 'KM SATU', 'status' => 'aktif'],
            ['id' => 2, 'nama_kapal' => 'KM DUA', 'status' => 'aktif'],
            ['id' => 3, 'nama_kapal' => 'KM NONAKTIF', 'status' => 'nonaktif'],
        ]);
        DB::table('master_pelabuhans')->insert(['id' => 1, 'nama_pelabuhan' => 'BATAM', 'status' => 'aktif']);
    }

    private function payload(): array
    {
        return ['jadwals' => [
            ['master_kapal_id' => 1, 'no_voyage' => '001', 'tanggal_etd' => '2026-12-04',
                'estimasi_hari' => 2, 'tanggal_eta' => '2026-12-20', 'posisi' => 'Laut Jawa', 'keterangan' => 'Muatan penuh'],
            ['master_kapal_id' => 2, 'no_voyage' => '002', 'tanggal_etd' => '2026-12-30',
                'tanggal_eta' => null, 'posisi' => 'Jakarta', 'keterangan' => null],
        ]];
    }

    public function test_saves_all_selected_ships_and_separate_positions(): void
    {
        JadwalKapalBerlabuhUniversal::withoutEvents(fn () => (new MasterJadwalKapalBerlabuhController)
            ->storeUniversal(Request::create('/', 'POST', $this->payload())));
        $rows = JadwalKapalBerlabuhUniversal::orderBy('master_kapal_id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(['KM SATU', 'KM DUA'], $rows->pluck('nama_kapal')->all());
        $this->assertSame(['Laut Jawa', 'Jakarta'], $rows->pluck('posisi')->all());
        $this->assertSame([2, 3], $rows->pluck('estimasi_hari')->all());
        $this->assertSame(0, MasterJadwalKapalBerlabuh::count());
        $this->assertSame('2026-12-06', $rows[0]->tanggal_eta->format('Y-m-d'));
        $this->assertSame('2027-01-02', $rows[1]->tanggal_eta->format('Y-m-d'));
        $this->assertSame(['aktif', 'aktif'], $rows->pluck('status')->all());
    }

    public function test_invalid_or_repeated_ships_reject_the_entire_batch(): void
    {
        foreach ([1, 3, 999] as $id) {
            $payload = $this->payload();
            $payload['jadwals'][1]['master_kapal_id'] = $id;
            try {
                (new MasterJadwalKapalBerlabuhController)->storeUniversal(Request::create('/', 'POST', $payload));
                $this->fail('Invalid batches must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('jadwals.1.master_kapal_id', $exception->errors());
            }
            $this->assertSame(0, JadwalKapalBerlabuhUniversal::count());
        }
    }

    public function test_legacy_rows_are_preserved_and_new_rows_only_appear_in_universal_storage(): void
    {
        DB::table('master_jadwal_kapal_berlabuhs')->insert([
            'nama_kapal' => 'KM LAMA', 'pelabuhan' => 'BATAM', 'no_voyage' => 'LAMA',
        ]);
        $before = DB::table('master_jadwal_kapal_berlabuhs')->get()->toJson();
        $response = JadwalKapalBerlabuhUniversal::withoutEvents(fn () => (new MasterJadwalKapalBerlabuhController)
            ->storeUniversal(Request::create('/', 'POST', $this->payload())));
        $this->assertSame(route('master-jadwal-kapal-berlabuh.universal'), $response->getTargetUrl());
        $this->assertSame($before, DB::table('master_jadwal_kapal_berlabuhs')->get()->toJson());
        $saved = (new MasterJadwalKapalBerlabuhController)->universal()->getData()['savedJadwals'];
        $this->assertSame(2, $saved->total());
        $this->assertSame(['KM DUA', 'KM SATU'], $saved->pluck('nama_kapal')->all());
    }

    public function test_last_voyage_comes_from_latest_manifest_for_each_ship(): void
    {
        DB::table('manifests')->insert([
            ['nama_kapal' => 'KM. SATU', 'no_voyage' => '009/JKT', 'tanggal_berangkat' => '2026-12-04'],
            ['nama_kapal' => 'KM SATU', 'no_voyage' => '008/JKT', 'tanggal_berangkat' => '2026-11-30'],
            ['nama_kapal' => 'KM SATU', 'no_voyage' => '', 'tanggal_berangkat' => '2026-12-05'],
            ['nama_kapal' => 'KM NONAKTIF', 'no_voyage' => '099', 'tanggal_berangkat' => '2026-12-06'],
        ]);
        $ships = (new MasterJadwalKapalBerlabuhController)->universal()->getData()['masterKapals']->keyBy('id');
        $this->assertSame('009/JKT', $ships[1]->last_voyage);
        $this->assertNull($ships[2]->last_voyage);
    }

    public function test_single_add_is_saved_immediately_and_edit_updates_the_same_record(): void
    {
        $controller = new MasterJadwalKapalBerlabuhController;
        $payload = ['jadwals' => [$this->payload()['jadwals'][0]]];
        JadwalKapalBerlabuhUniversal::withoutEvents(fn () => $controller->storeUniversal(Request::create('/', 'POST', $payload)));
        $saved = JadwalKapalBerlabuhUniversal::sole();
        $this->assertSame('2026-12-06', $saved->tanggal_eta->format('Y-m-d'));
        $payload['jadwals'][0]['estimasi_hari'] = 5;
        $payload['jadwals'][0]['posisi'] = 'BATAM';
        JadwalKapalBerlabuhUniversal::withoutEvents(fn () => $controller->updateUniversal(Request::create('/', 'PUT', $payload), $saved->id));
        $this->assertSame(1, JadwalKapalBerlabuhUniversal::count());
        $this->assertSame('2026-12-09', $saved->fresh()->tanggal_eta->format('Y-m-d'));
        $this->assertSame('BATAM', $saved->fresh()->posisi);
        $this->assertSame(0, MasterJadwalKapalBerlabuh::count());
    }

    public function test_invalid_day_estimate_does_not_save_any_schedule(): void
    {
        foreach ([-1, '1.5', 3651] as $days) {
            $payload = $this->payload();
            $payload['jadwals'][0]['estimasi_hari'] = $days;
            try {
                (new MasterJadwalKapalBerlabuhController)->storeUniversal(Request::create('/', 'POST', $payload));
                $this->fail('Invalid estimates must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('jadwals.0.estimasi_hari', $exception->errors());
            }
            $this->assertSame(0, JadwalKapalBerlabuhUniversal::count());
        }
    }

    public function test_view_renders_read_only_rows_with_edit_actions_and_active_ships(): void
    {
        $data = (new MasterJadwalKapalBerlabuhController)->universal()->getData();
        $data['errors'] = new \Illuminate\Support\ViewErrorBag;
        $this->assertCount(2, $data['masterKapals']);
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/master-jadwal-kapal-berlabuh/universal.blade.php')));
        $html = Blade::render($source."\n@yield('content')", $data);
        foreach (['NO', 'NAMA KAPAL', 'NO VOY', 'ETD', 'ETA', 'POSISI', 'KET', 'AKSI'] as $heading) {
            $this->assertStringContainsString('>'.$heading.'</th>', $html);
        }
        $this->assertStringContainsString('KM SATU', $html);
        $this->assertStringNotContainsString('KM NONAKTIF', $html);
        $this->assertStringNotContainsString('universal-port', $html);
        $this->assertStringNotContainsString('name="master_pelabuhan_id"', $html);
        $this->assertStringContainsString('id="universal-confirm" type="submit"', $html);
        $this->assertStringNotContainsString('Simpan Semua Jadwal', $html);
        $this->assertStringNotContainsString('universal-schedule-row', $html);
        $table = explode('</table>', explode('<table', $html)[1])[0];
        $this->assertStringNotContainsString('type="text"', $table);
        $this->assertStringNotContainsString('type="date"', $table);
        $this->assertStringNotContainsString('type="number"', $table);
        $this->assertStringNotContainsString('<textarea', $table);
    }
}
