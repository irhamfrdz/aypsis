<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biaya_kapal_operasionals', function (Blueprint $table) {
            $table->string('bank')->nullable();
            $table->string('nomor_rekening')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('biaya_kapal_operasionals', function (Blueprint $table) {
            $table->dropColumn(['bank', 'nomor_rekening']);
        });
    }
};
