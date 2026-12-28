<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('perencanaan_lemburs')) {
            Schema::create('perencanaan_lemburs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('karyawan_id');
                $table->string('nik')->nullable();
                $table->date('tanggal');
                $table->string('jam_mulai', 10)->nullable();
                $table->string('jam_selesai', 10)->nullable();
                $table->text('keterangan')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->index(['karyawan_id', 'tanggal']);
            });
        } elseif (! Schema::hasColumn('perencanaan_lemburs', 'nik')) {
            Schema::table('perencanaan_lemburs', fn (Blueprint $table) => $table->string('nik')->nullable());
        }
    }

    public function down(): void
    {
        // This table is shared with PWA. Preserve its data when rolling back the menu.
    }
};
