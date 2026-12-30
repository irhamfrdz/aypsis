<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pranota_ob_palka_pipas', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota')->unique();
            $table->date('tanggal')->index();
            $table->decimal('total', 15, 2);
            $table->string('status', 30)->default('belum_dibayar');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->foreignId('pranota_ob_palka_pipa_id')->nullable()->constrained('pranota_ob_palka_pipas')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pranota_ob_palka_pipa_id');
        });
        Schema::dropIfExists('pranota_ob_palka_pipas');
    }
};
