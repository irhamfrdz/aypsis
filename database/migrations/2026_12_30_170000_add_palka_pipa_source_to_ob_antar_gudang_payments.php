<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->json('pranota_ob_palka_pipa_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran_pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->dropColumn('pranota_ob_palka_pipa_ids');
        });
    }
};
