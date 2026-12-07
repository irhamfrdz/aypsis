<?php

use App\Services\AmprahanCategoryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_nama_barang_amprahans', function (Blueprint $table) {
            $table->string('kategori', 40)->nullable()->index();
        });
        DB::table('master_nama_barang_amprahans')->orderBy('id')->chunkById(500, function ($items) {
            foreach ($items as $item) {
                $category = AmprahanCategoryService::suggest($item->nama_barang);
                if ($category !== null) {
                    DB::table('master_nama_barang_amprahans')->where('id', $item->id)->update(['kategori' => $category]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('master_nama_barang_amprahans', fn (Blueprint $table) => $table->dropColumn('kategori'));
    }
};
