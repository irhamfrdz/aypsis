<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('permissions')->where('name', 'rekap-kendaraan-view')->pluck('id');
        DB::table('user_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        DB::table('permissions')->insertOrIgnore([
            'name' => 'rekap-kendaraan-view',
            'description' => 'Melihat Menu Rekap Kendaraan',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
