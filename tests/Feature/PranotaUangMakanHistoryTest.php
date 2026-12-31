<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaUangMakanController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PranotaUangMakanHistoryTest extends TestCase
{
    public function test_history_includes_submitted_pranotas_linked_to_puml(): void
    {
        Schema::create('pranota_uang_makans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota');
            $table->date('tanggal_pranota');
            $table->string('status');
            $table->unsignedBigInteger('pranota_puml_id')->nullable();
            $table->decimal('total_nominal', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('pranota_uang_makan_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_uang_makan_id');
        });
        try {
            DB::table('pranota_uang_makans')->insert([
                ['id' => 1, 'nomor_pranota' => 'PUM-DRAFT', 'tanggal_pranota' => '2026-12-31', 'status' => 'draft', 'pranota_puml_id' => null],
                ['id' => 2, 'nomor_pranota' => 'PUM-SUBMITTED', 'tanggal_pranota' => '2026-12-25', 'status' => 'submitted', 'pranota_puml_id' => 10],
                ['id' => 3, 'nomor_pranota' => 'PUM-PAID', 'tanggal_pranota' => '2026-12-24', 'status' => 'paid', 'pranota_puml_id' => 11],
            ]);
            $view = (new PranotaUangMakanController)->index();
            $this->assertEqualsCanonicalizing([1, 2], $view->getData()['pranotas']->modelKeys());
            $html = $view->render();
            $this->assertStringContainsString('25/12/2026', $html);
            $this->assertStringContainsString('Submitted', $html);
            $this->assertStringContainsString(route('pranota-uang-makan.show', 2), $html);
            $this->assertStringNotContainsString(route('pranota-uang-makan.edit', 2), $html);
            $this->assertStringNotContainsString('action="'.route('pranota-uang-makan.destroy', 2).'"', $html);
        } finally {
            Schema::dropIfExists('pranota_uang_makan_details');
            Schema::dropIfExists('pranota_uang_makans');
        }
    }
}
