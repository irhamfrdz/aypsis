<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biaya_kapal_labuh_tambat', function (Blueprint $table) {
            $table->text('adjustment_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('biaya_kapal_labuh_tambat', function (Blueprint $table) {
            $table->dropColumn('adjustment_reason');
        });
    }
};
