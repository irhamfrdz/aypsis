<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('premi_abks', function (Blueprint $table) {
            $table->boolean('bpjs_tk_aktif')->default(false);
            $table->decimal('potongan_bpjs_tk', 15, 2)->default(0);
            $table->json('bpjs_tk_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('premi_abks', fn (Blueprint $table) => $table->dropColumn(['bpjs_tk_aktif', 'potongan_bpjs_tk', 'bpjs_tk_snapshot']));
    }
};
