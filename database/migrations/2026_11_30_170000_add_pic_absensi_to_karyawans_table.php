<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('karyawans', function (Blueprint $table) {
            $table->foreignId('pic_absensi_id')->nullable()->constrained('karyawans')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('karyawans', fn (Blueprint $table) => $table->dropConstrainedForeignId('pic_absensi_id'));
    }
};
