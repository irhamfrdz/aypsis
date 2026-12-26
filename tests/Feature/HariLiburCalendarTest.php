<?php

namespace Tests\Feature;

use App\Http\Controllers\AbsensiController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HariLiburCalendarTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('hari_liburs', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan');
            $table->timestamps();
        });
    }

    public function test_bulk_save_updates_existing_description_and_adds_selected_dates(): void
    {
        DB::table('hari_liburs')->insert(['tanggal' => '2026-12-25', 'keterangan' => 'Lama']);
        (new AbsensiController)->storeHariLibur(Request::create('/', 'POST', [
            'tanggals' => ['2026-12-25', '2026-12-26', '2027-01-01'], 'keterangan' => 'Libur bersama',
        ]));
        $this->assertSame(3, DB::table('hari_liburs')->count());
        $this->assertSame(3, DB::table('hari_liburs')->where('keterangan', 'Libur bersama')->count());
    }

    public function test_invalid_date_rejects_entire_selection(): void
    {
        try {
            (new AbsensiController)->storeHariLibur(Request::create('/', 'POST', [
                'tanggals' => ['2026-12-25', '2026-02-30'], 'keterangan' => 'Libur',
            ]));
            $this->fail('Invalid dates must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('tanggals.1', $exception->errors());
            $this->assertSame(0, DB::table('hari_liburs')->count());
        }
    }
}
