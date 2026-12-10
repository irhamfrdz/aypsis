<?php

namespace App\Services;

use App\Models\HistoryKontainer;
use App\Models\Kontainer;
use App\Models\StockKontainer;
use App\Models\TandaTerima;
use Illuminate\Support\Facades\DB;

class ApprovalPelabuhanHistoryService
{
    public function sync(TandaTerima $receipt, int $warehouseId, string $date, int $userId): void
    {
        DB::transaction(function () use ($receipt, $warehouseId, $date, $userId) {
            $receipt = TandaTerima::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            $receipt->loadMissing('suratJalan');
            $numbers = array_unique(array_filter(array_map('trim', explode(',', (string) ($receipt->no_kontainer ?: $receipt->suratJalan?->no_kontainer)))));
            $description = 'Masuk via Tanda Terima: '.$receipt->no_surat_jalan;
            $containers = Kontainer::whereIn('nomor_seri_gabungan', $numbers)->orderBy('id')->lockForUpdate()->get()->keyBy('nomor_seri_gabungan');
            $stocks = StockKontainer::whereIn('nomor_seri_gabungan', $numbers)->orderBy('id')->lockForUpdate()->get()->keyBy('nomor_seri_gabungan');

            foreach ($numbers as $number) {
                $history = HistoryKontainer::firstOrNew(['nomor_kontainer' => $number, 'keterangan' => $description]);
                $other = HistoryKontainer::where('nomor_kontainer', $number)
                    ->where(fn ($query) => $query->whereNull('keterangan')->orWhere('keterangan', '!=', $description));
                $previous = (clone $other)->whereDate('tanggal_kegiatan', '<=', $date)
                    ->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->first();
                $master = $containers->get($number) ?? $stocks->get($number);
                // A backdated approval must not use a later movement as its origin.
                $origin = $previous?->gudang_id ?? ($other->exists() ? null : ($history->asal_gudang_id ?? $master?->gudangs_id));
                $history->fill([
                    'tipe_kontainer' => $master?->tipe_kontainer ?? 'kontainer',
                    'jenis_kegiatan' => 'Masuk', 'tanggal_kegiatan' => $date,
                    'asal_gudang_id' => $origin, 'gudang_id' => $warehouseId,
                    'created_by' => $history->created_by ?? $userId,
                ])->save();
                // Always derive the current location from the latest dated movement,
                // including when events are disabled or this row did not change.
                HistoryKontainer::syncCurrentLocation($number);
            }
        });
    }
}
