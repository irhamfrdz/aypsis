<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->unsignedSmallInteger('absen_masuk_lebih_awal_menit')->default(60);
        });
    }

    public function down(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->dropColumn('absen_masuk_lebih_awal_menit');
        });
    }
};
