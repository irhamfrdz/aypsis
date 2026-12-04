<?php

namespace Tests\Feature;

use App\Exports\KasTruckExport;
use App\Http\Controllers\Report\KasBatamController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KasBatamReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_akun');
            $table->string('nama_akun');
        });
        Schema::create('coa_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coa_id');
            $table->date('tanggal_transaksi');
            $table->string('nomor_referensi')->nullable();
            $table->string('jenis_transaksi');
            $table->text('keterangan')->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
        });
        Schema::create('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->unsignedBigInteger('akun_bank_id');
            $table->decimal('pph_nominal', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->softDeletes();
        });
        Schema::create('pembayaran_aktivitas_atbs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->string('nomor_accurate');
            $table->unsignedBigInteger('akun_coa_id');
        });
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nomor_akun' => '1102.017', 'nama_akun' => 'Bank BCA Batam dengan nama berbeda'],
            ['id' => 2, 'nomor_akun' => '1102.999', 'nama_akun' => 'Bank BCA Batam - 168 0579 888'],
            ['id' => 3, 'nomor_akun' => '5101', 'nama_akun' => 'Biaya Pelindo'],
        ]);
    }

    private function transaction(int $account, string $date, ?string $reference, float $debit, float $credit, string $type = 'Pembayaran Aktivitas ATB'): int
    {
        return DB::table('coa_transactions')->insertGetId([
            'coa_id' => $account, 'tanggal_transaksi' => $date, 'nomor_referensi' => $reference,
            'jenis_transaksi' => $type, 'keterangan' => $type, 'debit' => $debit, 'kredit' => $credit,
        ]);
    }

    public function test_report_and_export_include_only_the_batam_account_across_payment_types(): void
    {
        $this->transaction(1, '2026-11-30', 'OPEN', 1000000, 0);
        $this->transaction(1, '2026-12-01', 'ATB-1', 0, 150000);
        $this->transaction(1, '2026-12-02', 'UJ-1', 0, 200000, 'Pembayaran Pranota Uang Jalan Batam');
        $this->transaction(1, '2026-12-03', null, 50000, 0, 'Debit');
        $this->transaction(1, '2027-01-01', 'FUTURE', 0, 900000);
        $otherId = $this->transaction(2, '2026-12-01', 'OTHER', 0, 999999);
        DB::table('pembayaran_aktivitas_atbs')->insert(['nomor' => 'ATB-1', 'nomor_accurate' => 'ACC-ATB', 'akun_coa_id' => 3]);
        $request = Request::create('/', 'GET', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
        $data = app(KasBatamController::class)->view($request)->getData();
        $this->assertSame(1, $data['akunCoa']->id);
        $this->assertCount(3, $data['transactions']);
        $this->assertEquals(1000000, $data['saldoAwal']);
        $this->assertEquals(50000, $data['totalDebit']);
        $this->assertEquals(350000, $data['totalKredit']);
        $this->assertEquals(700000, $data['saldoAkhir']);
        $atb = $data['transactions']->firstWhere('nomor_referensi', 'ATB-1');
        $this->assertSame('ACC-ATB', $atb->nomor_accurate);
        $this->assertSame('Biaya Pelindo', $atb->akun_pembayaran);
        $this->assertSame('report.kas-batam', $data['routePrefix']);
        $rows = (new KasTruckExport($data))->array();
        $this->assertSame(['Laporan Kas Batam'], $rows[0]);
        $this->assertEquals(700000, $rows[array_key_last($rows)][6]);

        try {
            app(KasBatamController::class)->swap($otherId);
            $this->fail('Transactions belonging to another account must not be changed.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->assertEquals(999999, DB::table('coa_transactions')->where('id', $otherId)->value('kredit'));
        }
    }

    public function test_search_and_missing_account_are_handled(): void
    {
        $this->transaction(1, '2026-12-01', 'MATCH', 0, 100);
        $this->transaction(1, '2026-12-02', 'OTHER', 0, 200);
        $controller = app(KasBatamController::class);
        $data = $controller->view(Request::create('/', 'GET', ['search' => 'MATCH']))->getData();
        $this->assertCount(1, $data['transactions']);
        DB::table('akun_coa')->where('id', 1)->delete();
        $data = $controller->view(Request::create('/'))->getData();
        $this->assertNull($data['akunCoa']);
        $this->assertCount(0, $data['transactions']);
    }
}
