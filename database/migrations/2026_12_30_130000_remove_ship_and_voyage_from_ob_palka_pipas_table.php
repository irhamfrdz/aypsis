<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->dropIndex(['nama_kapal', 'no_voyage']);
            $table->dropColumn(['nama_kapal', 'no_voyage']);
        });
    }

    public function down(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->string('nama_kapal')->nullable();
            $table->string('no_voyage', 100)->nullable();
            $table->index(['nama_kapal', 'no_voyage']);
        });
    }
};
