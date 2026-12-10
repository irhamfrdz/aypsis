<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_lolo_batam_v2_sequences', function (Blueprint $table) {
            $table->string('periode', 6)->primary();
            $table->unsignedBigInteger('nomor_terakhir')->default(0);
        });
        Schema::table('tagihan_lolo_batam_v2', function (Blueprint $table) {
            $table->dropColumn('vendor');
        });
    }

    public function down(): void
    {
        Schema::table('tagihan_lolo_batam_v2', function (Blueprint $table) {
            $table->string('vendor')->default('');
        });
        Schema::dropIfExists('tagihan_lolo_batam_v2_sequences');
    }
};
