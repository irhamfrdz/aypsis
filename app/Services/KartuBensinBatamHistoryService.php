<?php

namespace App\Services;

use App\Models\BiayaBensin;
use App\Models\MasterKartuBensinBatam;
use Illuminate\Support\Collection;
use RuntimeException;

class KartuBensinBatamHistoryService
{
    /** The caller holds the card lock and wraps all changes in a transaction. */
    public function cancelTransactions(MasterKartuBensinBatam $card, array $historyIds): void
    {
        $histories = $card->histories()->orderBy('id')->lockForUpdate()->get();
        $ordered = $histories->sortBy(fn ($history) => $history->tanggal->format('Y-m-d H:i:s').sprintf('%020d', $history->id))->values();
        $cents = static fn ($amount) => (int) round((float) $amount * 100);
        $signed = static fn ($history) => match ($history->tipe) {
            'bertambah' => $cents($history->nominal),
            'berkurang' => -$cents($history->nominal),
            default => throw new RuntimeException('Tipe riwayat kartu bensin tidak dikenal.'),
        };
        if ($histories->isEmpty() || count(array_diff($historyIds, $histories->pluck('id')->all())) > 0) {
            throw new RuntimeException('Riwayat transaksi kartu bensin tidak ditemukan.');
        }
        $current = $cents($card->saldo);
        if ($cents($histories->last()->saldo_sesudah) !== $current && $cents($ordered->last()->saldo_sesudah) !== $current) {
            throw new RuntimeException("Saldo kartu {$card->nomor_kartu} tidak cocok dengan riwayat terakhir.");
        }
        foreach ($histories as $history) {
            if ($cents($history->saldo_sesudah) - $cents($history->saldo_sebelum) !== $signed($history)) {
                throw new RuntimeException("Nominal riwayat kartu {$card->nomor_kartu} tidak cocok dengan saldonya.");
            }
        }
        // Preserve the real opening balance, including cards registered with an opening balance.
        $balance = $current - $histories->sum($signed);
        $plan = [];
        foreach ($ordered as $history) {
            if (in_array($history->id, $historyIds, true)) {
                continue;
            }
            $next = $balance + $signed($history);
            $plan[] = [$history, $balance, $next];
            $balance = $next;
        }
        // Cancellation preserves the actual balance, including any resulting deficit.
        $histories->whereIn('id', $historyIds)->each(fn ($history) => $history->delete());
        foreach ($plan as [$history, $before, $after]) {
            $history->updateQuietly(['saldo_sebelum' => $before / 100, 'saldo_sesudah' => $after / 100]);
        }
        $card->update(['saldo' => $balance / 100, 'updated_by' => auth()->id()]);
    }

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
