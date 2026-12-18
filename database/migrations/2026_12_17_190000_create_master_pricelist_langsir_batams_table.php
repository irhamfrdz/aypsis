<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_pricelist_langsir_batams', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 10);
            $table->string('dari', 100);
            $table->string('ke', 100);
            $table->string('size', 10);
            $table->string('status_kontainer', 10);
            $table->unsignedBigInteger('tarif');
            $table->string('status', 20)->default('aktif');
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['mode', 'dari', 'ke', 'size', 'status_kontainer'], 'pricelist_langsir_batam_unique');
        });

        // Preserve the previous automatic prices when the master is first installed.
        foreach ([
            ['RUTE', 'PELABUHAN', 'SRIMAS', '20FT', 'FULL', 40000],
            ['RUTE', 'PELABUHAN', 'SRIMAS', '20FT', 'EMPTY', 35000],
            ['RUTE', 'PELABUHAN', 'SRIMAS', '40FT', 'FULL', 50000],
            ['RUTE', 'PELABUHAN', 'SRIMAS', '40FT', 'EMPTY', 45000],
            ['RUTE', '*', 'TPK/RTG', '20FT', 'FULL', 50000],
            ['RUTE', '*', 'TPK/RTG', '40FT', 'FULL', 60000],
            ['OB', 'PELABUHAN', 'PELABUHAN', '*', '*', 20000],
        ] as [$mode, $dari, $ke, $size, $statusKontainer, $tarif]) {
            DB::table('master_pricelist_langsir_batams')->insert([
                'mode' => $mode, 'dari' => $dari, 'ke' => $ke, 'size' => $size,
                'status_kontainer' => $statusKontainer, 'tarif' => $tarif,
                'status' => 'aktif', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        foreach (['view' => 'Melihat', 'create' => 'Menambah', 'update' => 'Mengubah', 'delete' => 'Menghapus'] as $action => $label) {
            DB::table('permissions')->updateOrInsert(['name' => 'master-pricelist-langsir-batam-'.$action], [
                'description' => $label.' Pricelist Langsir Batam', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_map(fn ($action) => 'master-pricelist-langsir-batam-'.$action, ['view', 'create', 'update', 'delete']))->delete();
        Schema::dropIfExists('master_pricelist_langsir_batams');
    }
};
