<?php

namespace Tests\Feature;

use App\Http\Controllers\TagihanObController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PranotaObAntarGudangDateTest extends TestCase
{
    public function test_date_can_be_updated_from_pranota_detail_and_invalid_dates_are_rejected(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id(); $table->string('nomor_pranota'); $table->date('tanggal_pranota');
            $table->decimal('grand_total', 15, 2); $table->timestamps();
        });
        DB::table('pranota_ob_antar_gudangs')->insert([
            'id' => 1, 'nomor_pranota' => 'AG-001', 'tanggal_pranota' => '2026-12-04', 'grand_total' => 750000,
        ]);
        $this->actingAs(new User(['name' => 'Penguji']));
        Gate::define('pembayaran-pranota-ob-antar-gudang-edit', fn () => true);
        $controller = app(TagihanObController::class);
        $response = $controller->updateTanggalPranotaAntarGudang(Request::create('/', 'PATCH', [
            'tanggal_pranota' => '2026-12-01', 'grand_total' => 1,
        ]), 1);
        $this->assertSame(route('pranota-ob-antar-gudang.show', 1), $response->getTargetUrl());
        $this->assertDatabaseHas('pranota_ob_antar_gudangs', ['id' => 1, 'tanggal_pranota' => '2026-12-01', 'grand_total' => 750000]);
        try {
            $controller->updateTanggalPranotaAntarGudang(Request::create('/', 'PATCH', ['tanggal_pranota' => '2026-02-30']), 1);
            $this->fail('Invalid dates must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tanggal_pranota', $e->errors());
        }
        Gate::define('pembayaran-pranota-ob-antar-gudang-edit', fn () => false);
        $this->expectException(\Illuminate\Auth\Access\AuthorizationException::class);
        $controller->updateTanggalPranotaAntarGudang(Request::create('/', 'PATCH', ['tanggal_pranota' => '2026-12-02']), 1);
    }
}
