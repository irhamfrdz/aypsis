<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL can retain the created table when a later index statement fails.
        if (! Schema::hasTable('jadwal_kapal_berlabuh_universals')) {
            Schema::create('jadwal_kapal_berlabuh_universals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('master_kapal_id')->nullable()->constrained('master_kapals')->nullOnDelete();
                $table->string('nama_kapal');
                $table->string('no_voyage', 100)->nullable();
                $table->date('tanggal_etd');
                $table->unsignedSmallInteger('estimasi_hari')->default(3);
                $table->date('tanggal_eta');
                $table->string('posisi')->nullable();
                $table->text('keterangan')->nullable();
                $table->string('status')->default('aktif');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
        foreach (['universal_kapal_etd_idx' => ['master_kapal_id', 'tanggal_etd'], 'universal_eta_idx' => ['tanggal_eta']] as $name => $columns) {
            if (! Schema::hasIndex('jadwal_kapal_berlabuh_universals', $name)) {
                Schema::table('jadwal_kapal_berlabuh_universals', function (Blueprint $table) use ($name, $columns) {
                    $table->index($columns, $name);
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kapal_berlabuh_universals');
    }
};
