<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->string('arus_kas', 10)->nullable()->change();
            $table->unsignedBigInteger('akun_kas_id')->nullable()->change();
            $table->unsignedBigInteger('akun_lawan_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep nullable columns: invoices created without accounts must remain valid.
    }
};
