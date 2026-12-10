<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan_lolo_batam_v2', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_tagihan', 100)->unique();
            $table->date('tanggal_tagihan')->index();
            $table->string('vendor');
            $table->string('kapal')->nullable();
            $table->string('voyage')->nullable();
            $table->text('keterangan')->nullable();
            $table->decimal('total_tagihan', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        Schema::create('tagihan_lolo_batam_v2_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan_lolo_batam_v2')->cascadeOnDelete();
            $table->string('nomor_kontainer', 100);
            $table->string('size', 10)->nullable();
            $table->date('tanggal_lolo');
            $table->string('kegiatan');
            $table->decimal('tarif', 15, 2);
            $table->unsignedInteger('jumlah');
            $table->decimal('total', 15, 2);
            $table->timestamps();
        });
        foreach (['view', 'create', 'update', 'delete', 'print'] as $action) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'tagihan-lolo-batam-v2-'.$action,
                'description' => ucfirst($action).' Tagihan LOLO Batam Ver2',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan_lolo_batam_v2_items');
        Schema::dropIfExists('tagihan_lolo_batam_v2');
        DB::table('permissions')->whereIn('name', array_map(fn ($action) => 'tagihan-lolo-batam-v2-'.$action, ['view', 'create', 'update', 'delete', 'print']))->delete();
    }
};
