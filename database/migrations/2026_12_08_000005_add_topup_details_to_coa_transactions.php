<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coa_transactions', function (Blueprint $table) {
            $table->string('nomor_accurate')->nullable();
            $table->foreignId('akun_coa_id')->nullable()->constrained('akun_coa')->restrictOnDelete();
            $table->string('memo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('coa_transactions', function (Blueprint $table) {
            $table->dropForeign(['akun_coa_id']);
            $table->dropColumn(['nomor_accurate', 'akun_coa_id', 'memo']);
        });
    }
};
