<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan_lolo_batam_v2_items', function (Blueprint $table) {
            $table->foreignId('operator_karyawan_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('operator')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tagihan_lolo_batam_v2_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('operator_karyawan_id');
            $table->dropColumn('operator');
        });
    }
};
