<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->unsignedSmallInteger('absen_pulang_lebih_lambat_menit')->default(60);
            $table->string('jenis_jadwal', 20)->default('tetap');
        });
        Schema::table('absensis', function (Blueprint $table) {
            $table->string('tipe_asal')->nullable();
            $table->dateTime('waktu_asal')->nullable();
            $table->text('session_review_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->dropColumn(['tipe_asal', 'waktu_asal', 'session_review_reason']);
        });
        Schema::table('jam_kerjas', function (Blueprint $table) {
            $table->dropColumn(['absen_pulang_lebih_lambat_menit', 'jenis_jadwal']);
        });
    }
};
