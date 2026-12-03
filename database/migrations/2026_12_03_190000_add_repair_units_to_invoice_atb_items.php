<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->foreignId('mobil_id')->nullable()->constrained('mobils')->nullOnDelete();
            $table->foreignId('alat_berat_id')->nullable()->constrained('alat_berats')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mobil_id');
            $table->dropConstrainedForeignId('alat_berat_id');
        });
    }
};
