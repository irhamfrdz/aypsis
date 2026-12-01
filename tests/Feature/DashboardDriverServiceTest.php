<?php

namespace Tests\Feature;

use App\Services\DashboardDriverService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardDriverServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['surat_jalans', 'surat_jalan_bongkarans'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('supir');
                $t->string('status');
                $t->date('tanggal_surat_jalan');
                $t->string('status_pembayaran_uang_jalan')->nullable();
                $t->string('nomor_surat_jalan')->nullable();
            });
        }
        foreach (['uang_jalans', 'uang_jalan_bongkarans'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('surat_jalan_id')->nullable();
                $t->unsignedBigInteger('surat_jalan_bongkaran_id')->nullable();
                $t->string('status');
                $t->date('tanggal_uang_jalan');
                $t->decimal('jumlah_total', 15, 2);
                $t->softDeletes();
            });
        }
        foreach (['tanda_terimas', 'tanda_terima_bongkarans'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('surat_jalan_id')->nullable();
                $t->unsignedBigInteger('surat_jalan_bongkaran_id')->nullable();
                $t->string('status')->nullable();
                $t->string('approval_pelabuhan_status')->nullable();
                $t->timestamps();
            });
        }
    }

    private function bongkaran(int $id, int $amount, string $status = 'active', string $paid = 'lunas'): void
    {
        DB::table('surat_jalan_bongkarans')->insert([
            'id' => $id, 'nomor_surat_jalan' => 'SS '.$id, 'supir' => 'SARDI1',
            'status' => $status, 'tanggal_surat_jalan' => '2026-11-30',
        ]);
        DB::table('uang_jalans')->insert([
            'surat_jalan_bongkaran_id' => $id, 'jumlah_total' => $amount,
            'tanggal_uang_jalan' => '2026-11-30', 'status' => $paid,
        ]);
    }

    public function test_pending_bongkaran_is_included_but_draft_and_unpaid_are_excluded(): void
    {
        $this->bongkaran(1, 200);
        $this->bongkaran(2, 999, 'draft');
        $this->bongkaran(3, 999, 'active', 'belum_masuk_pranota');
        $rows = app(DashboardDriverService::class)->bongkaran(Carbon::parse('2026-12-01'));
        $this->assertCount(1, $rows);
        $this->assertSame('SS 1', $rows->first()->no_surat_jalan);
        $this->assertTrue($rows->first()->dashboard_bongkaran);
        $this->assertSame('200.00', $rows->first()->uangJalan->jumlah_total);
    }

    public function test_regular_and_bongkaran_balances_are_combined_without_id_collision(): void
    {
        $this->bongkaran(1, 200);
        $this->bongkaran(4, 300);
        DB::table('surat_jalans')->insert([
            'id' => 1, 'supir' => 'SARDI1', 'status' => 'active',
            'tanggal_surat_jalan' => '2026-11-30', 'status_pembayaran_uang_jalan' => 'dibayar',
        ]);
        DB::table('uang_jalans')->insert([
            'surat_jalan_id' => 1, 'jumlah_total' => 100,
            'tanggal_uang_jalan' => '2026-11-30', 'status' => 'lunas',
        ]);
        DB::table('tanda_terima_bongkarans')->insert([
            'surat_jalan_bongkaran_id' => 4, 'status' => 'completed', 'created_at' => '2026-11-30 12:00:00',
        ]);
        $service = app(DashboardDriverService::class);
        $date = Carbon::parse('2026-12-01');
        $this->assertFalse($service->completed($service->bongkaran($date)->firstWhere('id', 1), $date));
        $this->assertTrue($service->completed($service->bongkaran($date)->firstWhere('id', 4), $date));
        $m = $service->mutasi($date)->get('SARDI1');
        $this->assertEquals(600, $m->total_debit);
        $this->assertEquals(300, $m->total_kredit);
        $this->assertEquals(300, $m->debit_sebelumnya - $m->kredit_sebelumnya);
    }

    public function test_legacy_payment_is_used_only_when_no_unified_payment_exists(): void
    {
        $this->bongkaran(1, 200);
        DB::table('uang_jalan_bongkarans')->insert([
            'surat_jalan_bongkaran_id' => 1, 'jumlah_total' => 200,
            'tanggal_uang_jalan' => '2026-11-30', 'status' => 'lunas',
        ]);
        $service = app(DashboardDriverService::class);
        $date = Carbon::parse('2026-12-01');
        $this->assertEquals(200, $service->mutasi($date)->get('SARDI1')->total_debit);
        DB::table('uang_jalans')->delete();
        $this->assertCount(1, $service->bongkaran($date));
        $this->assertEquals(200, $service->mutasi($date)->get('SARDI1')->total_debit);
    }
}
