<?php

namespace App\Services;

class VendorPaymentAccountService
{
    public function signedAmount(float $amount, string $accountName): float
    {
        return preg_match('/pph|pajak penghasilan/i', $accountName) ? -abs($amount) : $amount;
    }

    public function lines(array $items, float $net, bool $bankDebit): array
    {
        $sum = 0;
        $lines = [];
        foreach ($items as $item) {
            $cents = (int) round($this->signedAmount((float) $item['nominal'], $item['nama_akun']) * 100);
            if ($cents === 0 || ($cents < 0 && ! preg_match('/pph|pajak penghasilan/i', $item['nama_akun']))) {
                throw new \RuntimeException('Nominal minus hanya untuk akun PPh; nominal tidak boleh nol.');
            }
            $sum += $cents;
            $debit = $bankDebit ? $cents < 0 : $cents > 0;
            $lines[] = $item + ['debit' => $debit ? abs($cents) / 100 : 0, 'kredit' => $debit ? 0 : abs($cents) / 100];
        }
        if ($net <= 0 || $sum !== (int) round($net * 100)) {
            throw new \RuntimeException('Jumlah biaya bruto dikurangi PPh harus sama dengan total bayar final.');
        }

        return $lines;
    }
}
