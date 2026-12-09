<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_pranota_batam_items', function (Blueprint $table) {
            $table->foreignId('topup_kartu_bensin_id')->nullable()->unique()
                ->constrained('master_kartu_bensin_batam_histories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_pranota_batam_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('topup_kartu_bensin_id');
        });
    }
};
