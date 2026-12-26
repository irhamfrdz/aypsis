<?php

namespace Tests\Feature;

use App\Http\Controllers\PerbaikanKontainerController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerbaikanKontainerNomorPranotaTest extends TestCase
{
    public function test_generated_number_skips_soft_deleted_pranotas(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        try {
            Schema::create('pranota_perbaikan_kontainers', function (Blueprint $table) {
                $table->id();
                $table->string('nomor_pranota')->unique();
                $table->softDeletes();
            });

            DB::table('pranota_perbaikan_kontainers')->insert([
                ['nomor_pranota' => 'PTP-12-26-000003', 'deleted_at' => null],
                ['nomor_pranota' => 'PTP-12-26-000004', 'deleted_at' => now()],
            ]);

            $response = app(PerbaikanKontainerController::class)->generateNomorPranota();

            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame('PTP-12-26-000005', $response->getData()->nomor_pranota);
        } finally {
            Schema::dropIfExists('pranota_perbaikan_kontainers');
            Carbon::setTestNow();
        }
    }
}
