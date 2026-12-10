<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('riwayat_utang_karyawans', function (Blueprint $table) {
            // Existing history and automatic salary deductions have no Accurate number.
            $table->string('nomor_accurate')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('riwayat_utang_karyawans', function (Blueprint $table) {
            $table->dropIndex(['nomor_accurate']);
            $table->dropColumn('nomor_accurate');
        });
    }
};
