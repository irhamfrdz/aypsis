<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_pranota_batams', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pembayaran')->unique();
            $table->string('nomor_accurate')->nullable();
            $table->date('tanggal_pembayaran');
            $table->foreignId('bank_coa_id')->constrained('akun_coa')->restrictOnDelete();
            $table->foreignId('biaya_coa_id')->constrained('akun_coa')->restrictOnDelete();
            $table->decimal('total_pembayaran', 15, 2);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('pembayaran_pranota_batam_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran_pranota_batams')->restrictOnDelete();
            // Separate foreign keys protect each source from deletion after payment.
            $table->foreignId('biaya_kapal_id')->nullable()->unique()->constrained('biaya_kapals')->restrictOnDelete();
            $table->foreignId('pranota_tagihan_id')->nullable()->unique()->constrained('pranota_tagihan_lain_lain_batams')->restrictOnDelete();
            $table->foreignId('pranota_stock_id')->nullable()->unique()->constrained('pranota_stocks')->restrictOnDelete();
            $table->string('jenis');
            $table->string('nomor_pranota');
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
        foreach (['view' => 'Lihat', 'create' => 'Buat'] as $action => $label) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'pembayaran-pranota-batam-'.$action,
                'description' => $label.' Pembayaran Pranota Batam',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', ['pembayaran-pranota-batam-view', 'pembayaran-pranota-batam-create'])->pluck('id');
        DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        Schema::dropIfExists('pembayaran_pranota_batam_items');
        Schema::dropIfExists('pembayaran_pranota_batams');
    }
};
