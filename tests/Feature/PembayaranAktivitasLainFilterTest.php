<?php

namespace Tests\Feature;

use App\Http\Controllers\PembayaranAktivitasLainController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PembayaranAktivitasLainFilterTest extends TestCase
{
    public function test_activity_filter_applies_to_both_payment_types_pagination_and_print(): void
    {
        foreach (['pembayaran_aktivitas_lains', 'pembayaran_invoice_aktivitas_lain'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('nomor');
                $table->string('nomor_accurate')->nullable();
                $table->string('jenis_aktivitas');
                $table->date('tanggal');
                $table->text('keterangan')->nullable();
                $table->decimal('jumlah_dibayar')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
            DB::table($tableName)->insert([
                ['nomor' => 'MATCH', 'jenis_aktivitas' => 'Pembayaran Kendaraan', 'tanggal' => '2026-12-30'],
                ['nomor' => 'OTHER', 'jenis_aktivitas' => 'Pembayaran Lain Lain', 'tanggal' => '2026-12-30'],
                ['nomor' => 'OLDER', 'jenis_aktivitas' => 'Pembayaran Kendaraan', 'tanggal' => '2026-11-01'],
                ['nomor' => 'SIMILAR', 'jenis_aktivitas' => 'Pembayaran Kendaraan Tambahan', 'tanggal' => '2026-12-30'],
            ]);
        }
        Schema::create('akun_coa', fn (Blueprint $table) => $table->id());
        try {
            $controller = new PembayaranAktivitasLainController;
            foreach (['semua' => 2, 'langsung' => 1, 'invoice' => 1] as $type => $count) {
                $request = Request::create('/pembayaran-aktivitas-lain', 'GET', [
                    'tipe_pembayaran' => $type, 'jenis_aktivitas' => 'Pembayaran Kendaraan',
                    'tanggal_dari' => '2026-12-01', 'search' => 'MATCH',
                ]);
                $data = $controller->index($request)->getData();
                $this->assertSame($count, $data['pembayarans']->total());
                $this->assertSame(['MATCH'], $data['pembayarans']->pluck('nomor')->unique()->values()->all());
                $this->assertCount(3, $data['jenisAktivitasOptions']);
                parse_str(parse_url($data['pembayarans']->url(2), PHP_URL_QUERY), $query);
                $this->assertSame('Pembayaran Kendaraan', $query['jenis_aktivitas']);
                $this->assertSame($type, $query['tipe_pembayaran']);
            }
            $printed = $controller->printIndex($request)->getData()['pembayarans'];
            $this->assertSame(['MATCH'], $printed->pluck('nomor')->all());
            $unfiltered = $controller->index(Request::create('/', 'GET'))->getData()['pembayarans'];
            $this->assertSame(8, $unfiltered->total());
        } finally {
            Schema::dropIfExists('pembayaran_aktivitas_lains');
            Schema::dropIfExists('pembayaran_invoice_aktivitas_lain');
            Schema::dropIfExists('akun_coa');
        }
    }
}
