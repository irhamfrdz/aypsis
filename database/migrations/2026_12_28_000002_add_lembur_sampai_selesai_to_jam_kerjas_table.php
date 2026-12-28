<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->boolean('lembur_sampai_selesai')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->dropColumn('lembur_sampai_selesai');
        });
    }
};
