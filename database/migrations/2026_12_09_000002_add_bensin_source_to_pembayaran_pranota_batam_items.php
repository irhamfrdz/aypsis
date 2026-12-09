<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_pranota_batam_items', function (Blueprint $table) {
            $table->foreignId('pranota_biaya_bensin_id')->nullable()->unique()
                ->constrained('pranota_biaya_bensins')->restrictOnDelete();
            $table->string('status_sebelumnya', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_pranota_batam_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pranota_biaya_bensin_id');
            $table->dropColumn('status_sebelumnya');
        });
    }
};
