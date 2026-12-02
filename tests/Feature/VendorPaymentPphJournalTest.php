<?php
namespace Tests\Feature;

use App\Http\Controllers\PembayaranPranotaInvoiceVendorSupirController;
use App\Models\CoaTransaction;
use App\Models\PembayaranPranotaVendorSupir;
use App\Services\CoaTransactionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VendorPaymentPphJournalTest extends TestCase
{
    public function test_signed_pph_is_saved_and_journal_is_balanced(): void
    {
        Schema::create('akun_coa', function (Blueprint $t) { $t->id(); $t->string('nama_akun'); });
        Schema::create('pembayaran_pranota_vendor_supirs', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('akun_biaya_coa_id')->nullable(); $t->timestamps();
        });
        Schema::create('pembayaran_pranota_vendor_supir_coa_items', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('pembayaran_id'); $t->unsignedBigInteger('akun_coa_id');
            $t->decimal('nominal', 15, 2); $t->text('memo')->nullable(); $t->timestamps();
        });
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nama_akun' => 'Biaya Trucking'], ['id' => 2, 'nama_akun' => 'Utang pajak PPH 23'],
        ]);
        DB::table('pembayaran_pranota_vendor_supirs')->insert(['id' => 1]);
        $payment = PembayaranPranotaVendorSupir::findOrFail(1);
        $journal = [];
        $service = $this->mock(CoaTransactionService::class);
        $service->shouldReceive('recordTransaction')->times(3)->andReturnUsing(function ($name, $debit, $credit, $date, $ref, $type, $memo) use (&$journal) {
            $journal[] = compact('name', 'debit', 'credit', 'memo');
            return new CoaTransaction;
        });
        $controller = new PembayaranPranotaInvoiceVendorSupirController($service);
        (new \ReflectionMethod($controller, 'saveAccountItems'))->invoke($controller, $payment, [
            ['akun_coa_id' => 1, 'nominal' => 8250000, 'memo' => 'Biaya Trucking'],
            ['akun_coa_id' => 2, 'nominal' => -165000, 'memo' => 'Potong PPH 2%'],
        ]);
        $this->assertEquals([8250000, -165000], $payment->akunBiayaItems()->pluck('nominal')->all());
        $payment->forceFill(['tanggal_pembayaran' => '2026-10-03', 'nomor_pembayaran' => 'TEST-PPh',
            'metode_pembayaran' => 'kredit', 'bank' => 'Bank', 'total_tagihan_setelah_penyesuaian' => 8085000]);
        (new \ReflectionMethod($controller, 'recordAccountJournal'))->invoke($controller, $payment);
        $this->assertEquals(8250000, $journal[0]['debit']);
        $this->assertEquals(165000, $journal[1]['credit']);
        $this->assertSame('Potong PPH 2%', $journal[1]['memo']);
        $this->assertEquals(8085000, $journal[2]['credit']);
        $this->assertEquals(array_sum(array_column($journal, 'debit')), array_sum(array_column($journal, 'credit')));
    }
}
