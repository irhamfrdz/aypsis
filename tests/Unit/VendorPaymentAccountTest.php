<?php
namespace Tests\Unit;
use App\Services\VendorPaymentAccountService;
use PHPUnit\Framework\TestCase;
class VendorPaymentAccountTest extends TestCase
{
    public function test_pph_is_credited_and_bank_matches_net_payment(): void
    {
        $service = new VendorPaymentAccountService;
        foreach ([false, true] as $reverse) {
            foreach ([165000, -165000] as $pph) {
            $lines = $service->lines([
                ['nama_akun' => 'Biaya Trucking', 'nominal' => 8250000],
                ['nama_akun' => 'Utang pajak PPH 23', 'nominal' => $pph],
            ], 8085000, $reverse);
            $this->assertEquals(8250000, $lines[0][$reverse ? 'kredit' : 'debit']);
            $this->assertEquals(165000, $lines[1][$reverse ? 'debit' : 'kredit']);
            }
        }
    }
    public function test_negative_non_tax_accounts_are_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        (new VendorPaymentAccountService)->lines([['nama_akun' => 'Biaya', 'nominal' => -10]], 100, false);
    }
    public function test_wrong_net_is_rejected(): void
    {
        $this->expectException(\RuntimeException::class);
        (new VendorPaymentAccountService)->lines([['nama_akun' => 'Biaya', 'nominal' => 8250000]], 8085000, false);
    }
}
