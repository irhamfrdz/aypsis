<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->foreignId('karyawan_tidak_tetap_id')->nullable()
                ->constrained('karyawan_tidak_tetaps')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('karyawan_tidak_tetap_id');
        });
    }
};
