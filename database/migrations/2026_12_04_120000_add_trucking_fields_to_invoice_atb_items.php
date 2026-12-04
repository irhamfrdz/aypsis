<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->foreignId('manifest_id')->nullable()->constrained('manifests')->nullOnDelete();
            $table->string('nomor_bl')->nullable();
            $table->string('nomor_kontainer')->nullable();
            $table->date('tanggal_kirim')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manifest_id');
            $table->dropColumn(['nomor_bl', 'nomor_kontainer', 'tanggal_kirim']);
        });
    }
};
