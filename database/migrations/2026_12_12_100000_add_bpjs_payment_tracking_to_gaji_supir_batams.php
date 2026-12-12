<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gaji_supir_batams', function (Blueprint $table) {
            $table->decimal('bpjs_override', 15, 2)->nullable();
            $table->decimal('bpjs_paid', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gaji_supir_batams', fn (Blueprint $table) => $table->dropColumn(['bpjs_override', 'bpjs_paid']));
    }
};
