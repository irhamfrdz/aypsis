<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_pranota_batams', function (Blueprint $table) {
            $table->decimal('total_dokumen', 15, 2)->default(0);
            $table->decimal('penyesuaian', 15, 2)->default(0);
        });
        DB::table('pembayaran_pranota_batams')->update(['total_dokumen' => DB::raw('total_pembayaran')]);
    }

    public function down(): void
    {
        Schema::table('pembayaran_pranota_batams', fn (Blueprint $table) => $table->dropColumn(['total_dokumen', 'penyesuaian']));
    }
};
