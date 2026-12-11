<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportUangJalanController;
use App\Models\UangJalan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportUangJalanAccurateSearchTest extends TestCase
{
    public function test_accurate_search_finds_linked_payments_with_or_without_spaces(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach (['uang_jalans', 'pranota_uang_jalans', 'pembayaran_pranota_uang_jalans'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('nomor_accurate')->nullable();
                $table->softDeletes();
            });
        }
        Schema::create('pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('uang_jalan_id');
            $table->unsignedBigInteger('pranota_uang_jalan_id');
        });
        Schema::create('pembayaran_pranota_uang_jalan_items', function (Blueprint $table) {
            $table->unsignedBigInteger('pranota_uang_jalan_id');
            $table->unsignedBigInteger('pembayaran_pranota_uang_jalan_id');
        });
        DB::table('uang_jalans')->insert([['id' => 1], ['id' => 2]]);
        DB::table('pranota_uang_jalans')->insert(['id' => 1]);
        DB::table('pembayaran_pranota_uang_jalans')->insert(['id' => 1, 'nomor_accurate' => 'BTJ26 0900044']);
        DB::table('pranota_uang_jalan_items')->insert(['uang_jalan_id' => 1, 'pranota_uang_jalan_id' => 1]);
        DB::table('pembayaran_pranota_uang_jalan_items')->insert(['pranota_uang_jalan_id' => 1, 'pembayaran_pranota_uang_jalan_id' => 1]);
        $method = new \ReflectionMethod(ReportUangJalanController::class, 'filterNomorAccurate');
        foreach (['BTJ26 0900044', 'BTJ260900044', '0900044', 'NOT-FOUND'] as $search) {
            $query = UangJalan::whereHas('pranotaUangJalan.pembayaranPranotaUangJalans', function ($query) use ($method, $search) {
                $method->invoke(new ReportUangJalanController, $query, $search);
            });
            $this->assertSame($search === 'NOT-FOUND' ? [] : [1], $query->pluck('id')->all());
        }
    }
}
