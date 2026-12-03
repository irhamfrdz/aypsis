<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pranota_atbs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota')->unique();
            $table->date('tanggal');
            $table->text('catatan')->nullable();
            $table->decimal('total', 15, 2);
            $table->string('status', 30)->default('belum_dibayar');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->foreignId('pranota_atb_id')->nullable()->constrained('pranota_atbs')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atbs', fn (Blueprint $table) => $table->dropConstrainedForeignId('pranota_atb_id'));
        Schema::dropIfExists('pranota_atbs');
    }
};
