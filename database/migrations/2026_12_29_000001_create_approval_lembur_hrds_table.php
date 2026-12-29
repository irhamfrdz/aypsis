<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            $table->boolean('lembur_requires_review')->default(false);
        });
        Schema::create('approval_lembur_hrds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('absensi_id')->unique();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nik')->nullable();
            $table->date('tanggal_kerja');
            $table->dateTime('waktu');
            $table->string('tipe');
            $table->unsignedBigInteger('perencanaan_lembur_id')->nullable();
            $table->string('status')->default('pending');
            $table->unsignedInteger('revision')->default(1);
            $table->text('alasan');
            $table->text('rencana_snapshot')->nullable();
            $table->text('catatan_hrd')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'tanggal_kerja']);
        });
        foreach (['view' => 'Lihat', 'approve' => 'Setujui / Tolak'] as $action => $label) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'approval-lembur-hrd-'.$action, 'description' => $label.' Approval Lembur HRD',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['approval-lembur-hrd-view', 'approval-lembur-hrd-approve'])->pluck('id');
        DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('approval_lembur_hrds');
        Schema::table('absensis', fn (Blueprint $table) => $table->dropColumn('lembur_requires_review'));
    }
};
