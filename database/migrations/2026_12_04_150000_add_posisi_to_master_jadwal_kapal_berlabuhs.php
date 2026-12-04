<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_jadwal_kapal_berlabuhs', function (Blueprint $table) {
            $table->string('posisi')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('master_jadwal_kapal_berlabuhs', function (Blueprint $table) {
            $table->dropColumn('posisi');
        });
    }
};
