<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->foreignId('supir_id')->nullable()->constrained('karyawans')->nullOnDelete();
            $table->string('nomor_polisi', 255)->change();
        });

        DB::table('ob_palka_pipas')->whereNull('supir_id')->orderBy('id')->chunkById(200, function ($records) {
            foreach ($records as $record) {
                $drivers = DB::table('karyawans')->where('nama_lengkap', $record->nama_supir)
                    ->where(function ($query) {
                        $query->whereRaw("UPPER(TRIM(divisi)) IN ('SUPIR', 'DRIVER')")
                            ->orWhereRaw("UPPER(TRIM(pekerjaan)) IN ('SUPIR', 'DRIVER')");
                    })->limit(2)->pluck('id');
                if ($drivers->count() === 1) {
                    DB::table('ob_palka_pipas')->where('id', $record->id)->update(['supir_id' => $drivers->first()]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('ob_palka_pipas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supir_id');
        });
    }
};
