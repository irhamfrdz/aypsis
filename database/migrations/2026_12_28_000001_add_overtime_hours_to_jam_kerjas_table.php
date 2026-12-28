<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->time('jam_lembur_mulai')->nullable();
            $table->time('jam_lembur_pulang')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->dropColumn(['jam_lembur_mulai', 'jam_lembur_pulang']);
        });
    }
};
