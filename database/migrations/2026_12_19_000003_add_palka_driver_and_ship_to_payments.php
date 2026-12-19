<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->unsignedBigInteger('palka_supir_id')->nullable();
            $table->unsignedBigInteger('palka_kapal_id')->nullable();
            $table->text('palka_plat')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->dropColumn(['palka_supir_id', 'palka_kapal_id', 'palka_plat']);
        });
    }
};
