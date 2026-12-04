<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atb_items', function (Blueprint $table) {
            $table->text('keterangan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atb_items', fn (Blueprint $table) => $table->dropColumn('keterangan'));
    }
};
