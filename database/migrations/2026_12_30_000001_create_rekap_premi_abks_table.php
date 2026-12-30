<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_premi_abks', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->timestamps();
        });
        Schema::table('premi_abks', function (Blueprint $table) {
            $table->foreignId('rekap_premi_abk_id')->nullable()->constrained('rekap_premi_abks')->restrictOnDelete();
        });

        // Original submissions have no batch identifier; retain every detail
        // and collect historical records by their recorded creation date.
        $dateSql = 'DATE(COALESCE(created_at, tanggal))';
        $dates = DB::table('premi_abks')->selectRaw($dateSql.' AS rekap_date')->distinct()->pluck('rekap_date');
        foreach ($dates as $date) {
            DB::transaction(function () use ($date, $dateSql) {
                $id = DB::table('rekap_premi_abks')->insertGetId([
                    'tanggal' => $date, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('premi_abks')->whereRaw($dateSql.' = ?', [$date])->update(['rekap_premi_abk_id' => $id]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('premi_abks', fn (Blueprint $table) => $table->dropConstrainedForeignId('rekap_premi_abk_id'));
        Schema::dropIfExists('rekap_premi_abks');
    }
};
