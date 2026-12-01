<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->renameColumn('jam_berangkat', 'tanggal_berangkat');
        });

        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->date('tanggal_berangkat')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->time('tanggal_berangkat')->nullable()->change();
        });

        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->renameColumn('tanggal_berangkat', 'jam_berangkat');
        });
    }
};
