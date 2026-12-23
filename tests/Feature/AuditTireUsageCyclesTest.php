<?php

namespace Tests\Feature;

use App\Models\StockBan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditTireUsageCyclesTest extends TestCase
{
    public function test_dry_run_apply_linked_date_and_repeat_are_safe(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        foreach (['stock_bans', 'stock_ban_usage_histories'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('status')->nullable();
                $t->string('nomor_seri')->nullable();
                $t->string('unit_name')->nullable();
                $t->integer('nama_stock_ban_id')->nullable();
                foreach (['nama_ban', 'merk', 'ukuran', 'nomor_bukti_pakai', 'penerima_id', 'penerima_name', 'keterangan'] as $field) {
                    $t->text($field)->nullable();
                }
                $t->string('source_type')->nullable();
                $t->integer('source_id')->nullable();
                $t->integer('audit_log_id')->nullable();
                $t->integer('mobil_id')->nullable();
                $t->integer('alat_berat_id')->nullable();
                $t->string('tanggal_digunakan')->nullable();
                $t->string('tanggal_keluar')->nullable();
                $t->string('kondisi')->nullable();
                $t->integer('jumlah_masak')->nullable();
                $t->timestamps();
            });
        }
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('auditable_type');
            $t->integer('auditable_id');
            $t->string('action');
            $t->text('old_values')->nullable();
            $t->text('new_values')->nullable();
        });
        Schema::create('pemakaian_ban', function (Blueprint $t) {
            $t->string('nomor_seri')->nullable();
            foreach (['nama_barang', 'merk', 'ukuran', 'nomor_bukti_pakai', 'penerima_id', 'penerima_name', 'unit_name', 'keterangan'] as $field) {
                $t->text($field)->nullable();
            }
            $t->id();
            $t->string('source_table');
            $t->integer('source_id');
            $t->date('tanggal_digunakan');
            $t->timestamps();
        });
        DB::table('stock_bans')->insert(['id' => 1, 'status' => 'Sedang Dimasak', 'kondisi' => 'kanisir', 'jumlah_masak' => 2]);
        DB::table('audit_logs')->insert([
            ['id' => 1, 'auditable_type' => StockBan::class, 'auditable_id' => 1, 'action' => 'updated', 'old_values' => json_encode(['status' => 'Terpakai', 'mobil_id' => 1, 'tanggal_keluar' => '2026-04-17T17:00:00Z']), 'new_values' => json_encode(['status' => 'Stok', 'mobil_id' => null, 'tanggal_keluar' => null])],
            ['id' => 2, 'auditable_type' => StockBan::class, 'auditable_id' => 1, 'action' => 'updated', 'old_values' => json_encode(['status' => 'Stok', 'jumlah_masak' => 1]), 'new_values' => json_encode(['status' => 'Sedang Dimasak', 'jumlah_masak' => 2])],
        ]);
        DB::table('stock_ban_usage_histories')->insert(['id' => 1, 'source_type' => 'stock_bans', 'source_id' => 1, 'audit_log_id' => 1, 'mobil_id' => 1, 'tanggal_digunakan' => '2026-04-17']);
        DB::table('pemakaian_ban')->insert(['id' => 1, 'source_table' => 'stock_ban_usage_histories', 'source_id' => 1, 'tanggal_digunakan' => '2026-04-17']);
        $this->assertSame(0, Artisan::call('ban:audit-siklus'));
        $this->assertNull(DB::table('stock_ban_usage_histories')->value('kondisi'));
        $this->assertSame('2026-04-17', DB::table('pemakaian_ban')->value('tanggal_digunakan'));
        $this->assertSame(0, Artisan::call('ban:audit-siklus', ['--apply' => true]));
        $h = DB::table('stock_ban_usage_histories')->first();
        $this->assertSame('kanisir', $h->kondisi);
        $this->assertSame(1, $h->jumlah_masak);
        $this->assertSame('2026-04-18', $h->tanggal_digunakan);
        $this->assertSame('2026-04-18', DB::table('pemakaian_ban')->value('tanggal_digunakan'));
        $this->assertSame(0, Artisan::call('ban:audit-siklus', ['--apply' => true]));
        $this->assertStringContainsString('"unchanged":1', Artisan::output());
        $this->assertSame(1, DB::table('stock_ban_usage_histories')->count());
        $this->assertSame(2, DB::table('stock_bans')->value('jumlah_masak'));

        // Serial repair must recover the old number, not the current replacement.
        DB::table('stock_bans')->where('id', 1)->update(['nomor_seri' => 'NEW-SERIAL']);
        DB::table('stock_ban_usage_histories')->where('id', 1)->update(['unit_name' => 'JKT700173']);
        DB::table('audit_logs')->insert(['id' => 3, 'auditable_type' => StockBan::class, 'auditable_id' => 1, 'action' => 'updated', 'old_values' => json_encode(['nomor_seri' => 'OLD-SERIAL']), 'new_values' => json_encode(['nomor_seri' => 'NEW-SERIAL'])]);
        $this->assertSame(0, Artisan::call('ban:perbaiki-nomor-seri', ['--aktiva' => 'JKT700173']));
        $this->assertNull(DB::table('stock_ban_usage_histories')->value('nomor_seri'));
        $this->assertNull(DB::table('pemakaian_ban')->value('nomor_seri'));
        $this->assertSame(0, Artisan::call('ban:perbaiki-nomor-seri', ['--aktiva' => 'JKT700173', '--apply' => true]));
        $this->assertSame('OLD-SERIAL', DB::table('stock_ban_usage_histories')->value('nomor_seri'));
        $this->assertSame('OLD-SERIAL', DB::table('pemakaian_ban')->value('nomor_seri'));
        $this->assertSame('NEW-SERIAL', DB::table('stock_bans')->value('nomor_seri'));
        $this->assertSame(0, Artisan::call('ban:perbaiki-nomor-seri', ['--apply' => true]));
        $this->assertStringContainsString('"unchanged":1', Artisan::output());

        DB::table('stock_ban_usage_histories')->insert(['id' => 2, 'unit_name' => 'OTHER', 'source_type' => 'stock_bans', 'source_id' => 1, 'audit_log_id' => 1, 'mobil_id' => 1, 'tanggal_digunakan' => '2026-04-18']);
        DB::table('pemakaian_ban')->insert(['id' => 2, 'source_table' => 'stock_ban_usage_histories', 'source_id' => 2, 'tanggal_digunakan' => '2026-04-18', 'nomor_seri' => 'CONFLICT']);
        $this->assertSame(0, Artisan::call('ban:perbaiki-nomor-seri', ['--aktiva' => 'JKT700173', '--apply' => true]));
        $this->assertStringContainsString('"unresolved":0', Artisan::output());
        $this->assertSame(0, Artisan::call('ban:perbaiki-nomor-seri', ['--apply' => true]));
        $this->assertStringContainsString('"unresolved":1', Artisan::output());
        $this->assertNull(DB::table('stock_ban_usage_histories')->where('id', 2)->value('nomor_seri'));
        $this->assertSame('CONFLICT', DB::table('pemakaian_ban')->where('id', 2)->value('nomor_seri'));

        Schema::create('nama_stock_bans', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
        });
        DB::table('nama_stock_bans')->insert(['id' => 3, 'nama' => 'BAN LUAR']);
        DB::table('stock_bans')->where('id', 1)->update(['nama_stock_ban_id' => 3, 'merk' => 'NEW-BRAND', 'ukuran' => '1000']);
        DB::table('audit_logs')->where('id', 3)->update(['old_values' => json_encode(['nomor_seri' => 'OLD-SERIAL', 'merk' => 'OLD-BRAND']), 'new_values' => json_encode(['nomor_seri' => 'NEW-SERIAL', 'merk' => 'NEW-BRAND'])]);
        DB::table('pemakaian_ban')->where('id', 1)->update(['nama_barang' => 'Ban']);
        $this->assertSame(0, Artisan::call('ban:perbaiki-detail-pemakaian'));
        $this->assertNull(DB::table('stock_ban_usage_histories')->where('id', 1)->value('merk'));
        $this->assertSame(0, Artisan::call('ban:perbaiki-detail-pemakaian', ['--aktiva' => 'JKT700173', '--apply' => true]));
        $detail = DB::table('stock_ban_usage_histories')->where('id', 1)->first();
        $this->assertSame('OLD-BRAND', $detail->merk);
        $this->assertSame('1000', $detail->ukuran);
        $this->assertSame('BAN LUAR', $detail->nama_ban);
        $this->assertSame('OLD-SERIAL', $detail->nomor_seri);
        $this->assertSame('JKT700173', $detail->unit_name);
        $this->assertSame('BAN LUAR', DB::table('pemakaian_ban')->where('id', 1)->value('nama_barang'));
        $this->assertSame('OLD-BRAND', DB::table('pemakaian_ban')->where('id', 1)->value('merk'));
        $this->assertNull(DB::table('stock_ban_usage_histories')->where('id', 2)->value('merk'));
        $this->assertSame('NEW-BRAND', DB::table('stock_bans')->value('merk'));
        $this->assertSame(0, Artisan::call('ban:perbaiki-detail-pemakaian', ['--aktiva' => 'JKT700173', '--apply' => true]));
        $this->assertStringContainsString('"repairable":0', Artisan::output());
    }
}
