<?php

use App\Models\Permission;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Permission::firstOrCreate([
            'name' => 'master-nama-barang-amprahan-create',
        ], [
            'description' => 'Buat Master Nama Barang Amprahan',
        ]);
    }

    public function down(): void
    {
        Permission::where('name', 'master-nama-barang-amprahan-create')->delete();
    }
};
