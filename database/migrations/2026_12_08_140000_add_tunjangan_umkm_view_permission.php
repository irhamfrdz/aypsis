<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'name' => 'tunjangan-umkm-view',
            'description' => 'Lihat Tunjangan UMKM',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->where('name', 'tunjangan-umkm-view')->pluck('id');
        DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};
