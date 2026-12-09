<?php

namespace App\Traits;

use App\Models\PembayaranPranotaBatamItem;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

trait ProtectsBatamPaymentSource
{
    protected static function bootProtectsBatamPaymentSource(): void
    {
        $guard = function ($source) {
            $source->assertNotPaidByBatam();
        };
        static::updating($guard);
        static::deleting($guard);
    }

    public function assertNotPaidByBatam(): void
    {
        $column = match ($this->getTable()) {
            'biaya_kapals' => 'biaya_kapal_id',
            'pranota_stocks' => 'pranota_stock_id',
            'pranota_biaya_bensins' => 'pranota_biaya_bensin_id',
            'pranota_tagihan_lain_lain_batams' => 'pranota_tagihan_id',
        };
        if (Schema::hasTable('pembayaran_pranota_batam_items') && PembayaranPranotaBatamItem::where($column, $this->id)->exists()) {
            throw ValidationException::withMessages(['pembayaran' => 'Dokumen sudah dibayar melalui Pembayaran Pranota Batam dan tidak dapat diubah atau dihapus.']);
        }
    }
}
