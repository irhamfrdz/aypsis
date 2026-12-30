<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'] as $action => $label) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'ob-palka-pipa-'.$action,
                'description' => $label.' OB Palka/Pipa',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', [
            'ob-palka-pipa-view', 'ob-palka-pipa-create', 'ob-palka-pipa-update', 'ob-palka-pipa-delete',
        ])->delete();
    }
};
