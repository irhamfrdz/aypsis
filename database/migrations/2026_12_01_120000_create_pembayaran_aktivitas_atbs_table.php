<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_aktivitas_atbs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->string('nomor_accurate')->nullable();
            $table->date('tanggal');
            $table->string('jenis_aktivitas');
            $table->string('lokasi')->default('jakarta');
            $table->decimal('pph_persen', 3, 1)->nullable();
            $table->unsignedBigInteger('pph_nominal')->default(0);
            $table->boolean('pph_manual')->default(false);
            $table->unsignedBigInteger('grand_total')->default(0);
            $table->string('jenis_penyesuaian')->nullable();
            $table->json('tipe_penyesuaian')->nullable();
            $table->json('tipe_penyesuaian_detail')->nullable();
            $table->string('sub_jenis_kendaraan')->nullable();
            $table->string('nomor_polisi')->nullable();
            $table->json('nomor_polisi_list')->nullable();
            $table->json('kendaraan_details')->nullable();
            $table->string('nomor_voyage')->nullable();
            $table->string('no_surat_jalan')->nullable();
            $table->string('penerima')->nullable();
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('jumlah');
            $table->string('debit_kredit')->nullable();
            $table->string('metode_pembayaran')->nullable();
            $table->foreignId('akun_coa_id')->nullable()->constrained('akun_coa');
            $table->json('akun_details')->nullable();
            $table->boolean('gunakan_debit_kredit_per_akun')->default(false);
            $table->foreignId('akun_bank_id')->nullable()->constrained('akun_coa');
            $table->foreignId('akun_pph_id')->nullable()->constrained('akun_coa');
            $table->string('status')->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tanggal', 'status']);
        });

        foreach (['view', 'create', 'update', 'delete', 'approve', 'print'] as $action) {
            DB::table('permissions')->updateOrInsert(
                ['name' => "pembayaran-aktivitas-atb-{$action}"],
                ['description' => ucfirst($action).' Pembayaran Aktivitas ATB', 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_map(
            fn ($action) => "pembayaran-aktivitas-atb-{$action}",
            ['view', 'create', 'update', 'delete', 'approve', 'print']
        ))->delete();
        Schema::dropIfExists('pembayaran_aktivitas_atbs');
    }
};
