<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->renameColumn('pihak_terkait', 'penerima');
        });
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->string('status', 20)->default('terbit')->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->renameColumn('penerima', 'pihak_terkait');
        });
        Schema::table('invoice_atbs', function (Blueprint $table) {
            $table->string('status', 20)->default('draft')->change();
        });
    }
};
