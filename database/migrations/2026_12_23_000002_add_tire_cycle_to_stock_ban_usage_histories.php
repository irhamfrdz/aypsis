<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_ban_usage_histories', function (Blueprint $table) {
            $table->string('kondisi')->nullable();
            $table->unsignedInteger('jumlah_masak')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_ban_usage_histories', function (Blueprint $table) {
            $table->dropColumn(['kondisi', 'jumlah_masak']);
        });
    }
};
