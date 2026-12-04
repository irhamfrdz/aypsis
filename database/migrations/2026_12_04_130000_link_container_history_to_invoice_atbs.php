<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('history_kontainers', function (Blueprint $table) {
            $table->foreignId('invoice_atb_id')->nullable()->constrained('invoice_atbs')->nullOnDelete();
            $table->unique(['invoice_atb_id', 'nomor_kontainer', 'tanggal_kegiatan'], 'history_invoice_atb_container_date_unique');
        });
    }

    public function down(): void
    {
        Schema::table('history_kontainers', function (Blueprint $table) {
            $table->dropUnique('history_invoice_atb_container_date_unique');
            $table->dropConstrainedForeignId('invoice_atb_id');
        });
    }
};
