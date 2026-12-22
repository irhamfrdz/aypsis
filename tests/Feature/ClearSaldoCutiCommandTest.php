<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClearSaldoCutiCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Schema::create('saldo_cutis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
            $table->integer('tahun');
            $table->integer('total_cuti');
            $table->integer('cuti_terpakai');
            $table->integer('sisa_cuti');
        });
        Schema::create('cutis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id');
        });
        DB::table('saldo_cutis')->insert([
            ['karyawan_id' => 1, 'tahun' => 2026, 'total_cuti' => 12, 'cuti_terpakai' => 2, 'sisa_cuti' => 10],
            ['karyawan_id' => 1, 'tahun' => 2027, 'total_cuti' => 0, 'cuti_terpakai' => 0, 'sisa_cuti' => 0],
        ]);
        DB::table('cutis')->insert(['karyawan_id' => 1]);
    }

    public function test_preview_does_not_change_data(): void
    {
        $this->artisan('saldo-cuti:clear')->assertSuccessful();
        $this->assertDatabaseCount('saldo_cutis', 2);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_apply_backs_up_exact_rows_and_clears_only_balances(): void
    {
        $before = DB::table('saldo_cutis')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
        $this->artisan('saldo-cuti:clear --apply')->assertSuccessful();
        $this->assertDatabaseCount('saldo_cutis', 0);
        $this->assertDatabaseCount('cutis', 1);
        $files = Storage::disk('local')->allFiles('backups');
        $this->assertCount(1, $files);
        $backup = json_decode(Storage::disk('local')->get($files[0]), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($before, $backup['rows']);

        $this->artisan('saldo-cuti:clear --apply')->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->allFiles('backups'));
    }

    public function test_backup_failure_prevents_deletion(): void
    {
        Storage::shouldReceive('disk')->with('local')->andReturnSelf();
        Storage::shouldReceive('put')->once()->andReturn(false);
        $this->artisan('saldo-cuti:clear --apply')->assertFailed();
        $this->assertDatabaseCount('saldo_cutis', 2);
        $this->assertDatabaseCount('cutis', 1);
    }
}
