<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Edit', 'delete' => 'Hapus', 'print' => 'Cetak'] as $action => $label) {
            $name = 'tagihan-lolo-batam-v2-'.$action;

            if (! DB::table('permissions')->where('name', $name)->exists()) {
                DB::table('permissions')->insert([
                    'name' => $name,
                    'description' => $label.' Tagihan LOLO Batam Ver2',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Preserve permissions also registered by the original table migration
        // and any user assignments that already depend on them.
    }
};
