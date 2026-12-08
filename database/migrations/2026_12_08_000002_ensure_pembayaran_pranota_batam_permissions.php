<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'pembayaran-pranota-batam-view' => 'Lihat Pembayaran Pranota Batam',
            'pembayaran-pranota-batam-create' => 'Buat Pembayaran Pranota Batam',
        ] as $name => $description) {
            DB::table('permissions')->insertOrIgnore([
                'name' => $name,
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // These permissions are also owned by the original payment tables migration.
        // Preserve existing permissions and user assignments when rolling back this repair.
    }
};
