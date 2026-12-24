<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premi_abks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawans');
            $table->string('nik');
            $table->string('nama_abk');
            $table->string('bagian');
            $table->decimal('jumlah', 15, 2);
            $table->date('tanggal')->index();
            $table->string('no_kbj', 100);
            $table->foreignId('kapal_id')->constrained('master_kapals');
            $table->string('nama_kapal');
            $table->text('keterangan')->nullable();
            $table->string('masa', 100);
            $table->timestamps();
        });
        DB::table('permissions')->insertOrIgnore([
            'name' => 'rekap-premi-abk-create',
            'description' => 'Tambah Data Premi ABK',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->where('name', 'rekap-premi-abk-create')->pluck('id');
        foreach (['user_permissions', 'permission_role'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('permission_id', $ids)->delete();
            }
        }
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('premi_abks');
    }
};
