<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_amprahans', function (Blueprint $table) {
            $table->string('jenis_transaksi')->nullable();
            $table->string('kategori_utama')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_amprahans', function (Blueprint $table) {
            $table->dropColumn(['jenis_transaksi', 'kategori_utama']);
        });
    }
};
