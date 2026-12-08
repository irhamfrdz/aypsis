<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_pranota_batam_akun_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayaran_pranota_batams')->cascadeOnDelete();
            $table->foreignId('akun_coa_id')->constrained('akun_coa')->restrictOnDelete();
            $table->decimal('nominal', 15, 2);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Preserve the account allocation of existing payments without reposting journals.
        DB::table('pembayaran_pranota_batams')->orderBy('id')->chunkById(200, function ($payments) {
            $rows = $payments->map(fn ($payment) => [
                'pembayaran_id' => $payment->id,
                'akun_coa_id' => $payment->biaya_coa_id,
                'nominal' => $payment->total_pembayaran,
                'keterangan' => null,
                'created_at' => $payment->created_at,
                'updated_at' => $payment->updated_at,
            ])->all();
            DB::table('pembayaran_pranota_batam_akun_items')->insert($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_pranota_batam_akun_items');
    }
};
