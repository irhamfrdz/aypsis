<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = [
        'draft', 'active', 'completed', 'cancelled',
        'belum masuk checkpoint', 'sudah masuk checkpoint', 'gate in', 'gate out',
    ];

    public function up(): void
    {
        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->enum('status', [...self::STATUSES, 'dalam_perjalanan'])->default('draft')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('surat_jalan_bongkarans')->where('status', 'dalam_perjalanan')->exists()) {
            throw new RuntimeException('Ubah status dalam_perjalanan sebelum rollback migrasi ini.');
        }

        Schema::table('surat_jalan_bongkarans', function (Blueprint $table) {
            $table->enum('status', self::STATUSES)->default('draft')->change();
        });
    }
};
