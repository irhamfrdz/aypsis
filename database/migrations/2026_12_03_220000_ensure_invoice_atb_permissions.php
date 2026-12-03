<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'invoice-atb-view' => 'Lihat dan cetak Invoice ATB',
            'invoice-atb-create' => 'Buat Invoice ATB',
            'invoice-atb-update' => 'Ubah Invoice ATB dan masukkan ke pranota',
            'invoice-atb-delete' => 'Hapus Invoice ATB',
        ];
        DB::transaction(function () use ($permissions) {
            foreach ($permissions as $name => $description) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $name, 'description' => $description,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('permissions')->where('name', $name)->update([
                    'description' => $description, 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Permissions also exist in the original Invoice ATB migration.
        // Preserve existing user assignments on rollback.
    }
};
