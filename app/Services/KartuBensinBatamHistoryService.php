<?php

namespace App\Services;

use App\Models\BiayaBensin;
use App\Models\MasterKartuBensinBatam;
use Illuminate\Support\Collection;

class KartuBensinBatamHistoryService
{
    public function attachLegacyTransactions(MasterKartuBensinBatam $card, Collection $histories): void
    {
        $legacyHistories = $histories->filter(fn ($log) => $log->tipe === 'berkurang'
            && ! $log->nomor_transaksi
            && str_starts_with((string) $log->keterangan, 'Pengisian bensin Kendaraan '));
        if ($legacyHistories->isEmpty()) {
            return;
        }
        $from = $legacyHistories->min('created_at')->copy()->subMinute();
        $to = $legacyHistories->max('created_at')->copy()->addMinute();
        $fuelEntries = BiayaBensin::with('mobil')
            ->whereBetween('created_at', [$from, $to])->where('nomor_kartu', $card->nomor_kartu)
            ->whereIn('biaya', $legacyHistories->pluck('nominal')->unique())
            ->get(['id', 'created_at', 'created_by', 'biaya', 'mobil_id']);
        $legacyHistories->each(function ($log) use ($fuelEntries) {
            $plat = substr($log->keterangan, strlen('Pengisian bensin Kendaraan '));
            $matches = $fuelEntries->filter(fn ($fuel) => $fuel->created_by == $log->created_by
                && abs($fuel->created_at->diffInSeconds($log->created_at)) <= 60
                && abs((float) $fuel->biaya - (float) $log->nominal) < 0.01
                && ($plat === '-' || $fuel->mobil?->nomor_polisi === $plat));
            if ($matches->count() === 1) {
                $log->setAttribute('legacy_nomor_transaksi', $matches->first()->nomor_transaksi);
            }
        });
    }
}
