<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus'] as $action => $label) {
            if (! DB::table('permissions')->where('name', 'master-perencanaan-lembur-'.$action)->exists()) {
                DB::table('permissions')->insert([
                    'name' => 'master-perencanaan-lembur-'.$action,
                    'description' => $label.' Master Perencanaan Lembur',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', array_map(fn ($action) => 'master-perencanaan-lembur-'.$action, ['view', 'create', 'update', 'delete']))->pluck('id');
        DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
