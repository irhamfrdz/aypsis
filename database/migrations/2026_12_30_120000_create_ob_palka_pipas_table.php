<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ob_palka_pipas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('jenis', 10)->index();
            $table->string('nama_kapal');
            $table->string('no_voyage', 100);
            $table->string('nama_supir');
            $table->string('nomor_polisi', 30);
            $table->string('asal');
            $table->string('tujuan');
            $table->decimal('jumlah', 12, 2);
            $table->decimal('tarif', 15, 2);
            $table->decimal('total', 15, 2);
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['nama_kapal', 'no_voyage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ob_palka_pipas');
    }
};
