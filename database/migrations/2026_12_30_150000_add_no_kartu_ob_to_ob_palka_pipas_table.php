<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->string('no_kartu_ob', 100)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->dropColumn('no_kartu_ob');
        });
    }
};
