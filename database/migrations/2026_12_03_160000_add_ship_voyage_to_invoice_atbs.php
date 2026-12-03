<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->string('nama_kapal')->nullable();
            $table->string('no_voyage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atbs', fn (Blueprint $table) => $table->dropColumn(['nama_kapal', 'no_voyage']));
    }
};
