<?php

namespace App\Services;

use App\Models\BiayaBensin;
use App\Models\AuditLog;
use App\Models\MasterKartuBensinBatam;
use App\Models\MasterKartuBensinBatamHistory;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BiayaBensinCardService
{
    public function deleteExpense(int $id, Request $request): void
    {
        DB::transaction(function () use ($id, $request) {
            $item = BiayaBensin::lockForUpdate()->findOrFail($id);
            $oldValues = $item->toArray();
            // The saved card number may have changed without moving its original history.
            // Reverse the cards that actually contain this expense's usage.
            $created = AuditLog::where('auditable_type', BiayaBensin::class)
                ->where('auditable_id', $item->id)->where('action', 'created')->first();
            $cardIds = MasterKartuBensinBatamHistory::where('nomor_transaksi', $item->nomor_transaksi)
                ->pluck('master_kartu_bensin_batam_id')->unique();
            $candidates = MasterKartuBensinBatam::where(function ($query) use ($cardIds, $item, $created) {
                $query->whereIn('id', $cardIds)
                    ->orWhereIn('nomor_kartu', array_filter([
                        $item->nomor_kartu, data_get($created?->new_values, 'nomor_kartu'),
                    ]));
            })->orderBy('id')->lockForUpdate()->get();
            if ($cardIds->diff($candidates->pluck('id'))->isNotEmpty()) {
                throw new RuntimeException('Kartu riwayat biaya bensin tidak ditemukan.');
            }
            $removed = false;
            foreach ($candidates as $card) {
                $histories = $card->histories()->orderBy('id')->lockForUpdate()->get();
                if ($this->relatedHistoryIds($item, $histories, $card->nomor_kartu) === []) {
                    continue;
                }
                $this->removeUsage($item, $card->nomor_kartu);
                $removed = true;
            }
            if (! $removed && filled($item->nomor_kartu)) {
                throw ValidationException::withMessages([
                    'nomor_kartu' => "Riwayat pemakaian {$item->nomor_transaksi} tidak ditemukan. Data biaya bensin tidak dihapus.",
                ]);
            }
            $item->delete();
            AuditLog::create([
                'user_id' => auth()->id(),
                'user_name' => auth()->user()?->name ?? 'System',
                'auditable_type' => BiayaBensin::class,
                'auditable_id' => $id,
                'action' => 'deleted',
                'module' => 'biaya_bensin',
                'description' => 'Menghapus data biaya bensin',
                'old_values' => $oldValues,
                'new_values' => null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'url' => $request->fullUrl(),
            ]);
        });
    }

    public function removeUsage(BiayaBensin $item, string $cardNumber): void
    {
        $card = MasterKartuBensinBatam::where('nomor_kartu', $cardNumber)->lockForUpdate()->first();
        if (! $card) {
            throw ValidationException::withMessages(['nomor_kartu' => "Kartu bensin {$cardNumber} tidak ditemukan."]);
        }

        $histories = $card->histories()->orderBy('id')->lockForUpdate()->get();
        $relatedIds = $this->relatedHistoryIds($item, $histories, $cardNumber);

        if ($relatedIds === []) {
            throw ValidationException::withMessages([
                'nomor_kartu' => "Riwayat pemakaian {$item->nomor_transaksi} pada kartu {$cardNumber} tidak ditemukan.",
            ]);
        }

        $firstId = min($relatedIds);
        $relevant = $histories->filter(fn ($history) => $history->id >= $firstId)->values();
        $last = $histories->last();
        if (abs((float) $last->saldo_sesudah - (float) $card->saldo) >= 0.01) {
            throw new RuntimeException("Saldo kartu {$cardNumber} tidak cocok dengan riwayat terakhir.");
        }

        $balance = (float) $relevant->first()->saldo_sebelum;
        $previousOriginalBalance = $balance;
        foreach ($relevant as $history) {
            if (abs((float) $history->saldo_sebelum - $previousOriginalBalance) >= 0.01) {
                throw new RuntimeException("Urutan saldo kartu {$cardNumber} tidak konsisten.");
            }
            $signedAmount = match ($history->tipe) {
                'bertambah' => (float) $history->nominal,
                'berkurang' => -(float) $history->nominal,
                default => throw new RuntimeException("Tipe riwayat kartu {$cardNumber} tidak dikenal."),
            };
            if (abs((float) $history->saldo_sesudah - ((float) $history->saldo_sebelum + $signedAmount)) >= 0.01) {
                throw new RuntimeException("Nominal riwayat kartu {$cardNumber} tidak cocok dengan saldonya.");
            }
            $previousOriginalBalance = (float) $history->saldo_sesudah;

            if (in_array($history->id, $relatedIds, true)) {
                $history->delete();
                continue;
            }
            $nextBalance = round($balance + $signedAmount, 2);
            $history->updateQuietly(['saldo_sebelum' => $balance, 'saldo_sesudah' => $nextBalance]);
            $balance = $nextBalance;
        }
        $card->update(['saldo' => $balance]);
    }

    private function relatedHistoryIds(BiayaBensin $item, \Illuminate\Support\Collection $histories, string $cardNumber): array
    {
        $relatedIds = $histories->where('nomor_transaksi', $item->nomor_transaksi)->pluck('id')->all();

        // Riwayat lama belum menyimpan nomor transaksi; cocokkan dengan audit saat dibuat.
        $created = AuditLog::where('auditable_type', BiayaBensin::class)
            ->where('auditable_id', $item->id)->where('action', 'created')->first();
        $initial = $created?->new_values;
        if ($created && data_get($initial, 'nomor_kartu') === $cardNumber) {
            $legacy = $histories->filter(fn (MasterKartuBensinBatamHistory $history) =>
                blank($history->nomor_transaksi)
                && $history->tipe === 'berkurang'
                && (int) $history->created_by === (int) data_get($initial, 'created_by')
                && abs($history->created_at->diffInSeconds($created->created_at)) <= 60
                && abs((float) $history->nominal - (float) data_get($initial, 'biaya')) < 0.01
                && str_starts_with((string) $history->keterangan, 'Pengisian bensin Kendaraan ')
            );
            if ($legacy->count() > 1) {
                throw new RuntimeException("Riwayat lama {$item->nomor_transaksi} tidak tunggal.");
            }
            $relatedIds = array_merge($relatedIds, $legacy->pluck('id')->all());
        }

        return array_values(array_unique($relatedIds));
    }

    public function adjust(
        BiayaBensin $item,
        ?string $oldCardNumber,
        float $oldAmount,
        ?string $newCardNumber,
        float $newAmount,
        string $description
    ): void {
        $deltas = [];

        if (filled($oldCardNumber)) {
            $deltas[$oldCardNumber] = round(($deltas[$oldCardNumber] ?? 0) + $oldAmount, 2);
        }

        if (filled($newCardNumber)) {
            $deltas[$newCardNumber] = round(($deltas[$newCardNumber] ?? 0) - $newAmount, 2);
        }

        $cards = MasterKartuBensinBatam::whereIn('nomor_kartu', array_map('strval', array_keys($deltas)))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('nomor_kartu');

        foreach ($deltas as $cardNumber => $delta) {
            if (abs($delta) < 0.01) {
                continue;
            }

            $card = $cards->get($cardNumber);
            if (! $card) {
                throw ValidationException::withMessages([
                    'nomor_kartu' => "Kartu bensin {$cardNumber} tidak ditemukan. Saldo tidak diubah.",
                ]);
            }

            $saldoSebelum = (float) $card->saldo;
            $saldoSesudah = round($saldoSebelum + $delta, 2);
            $card->update(['saldo' => $saldoSesudah]);

            $card->histories()->create([
                'nomor_transaksi' => $item->nomor_transaksi,
                'tanggal' => now(),
                'tipe' => $delta > 0 ? 'bertambah' : 'berkurang',
                'nominal' => abs($delta),
                'saldo_sebelum' => $saldoSebelum,
                'saldo_sesudah' => $saldoSesudah,
                'keterangan' => $description,
                'created_by' => auth()->id(),
            ]);
        }
    }
}
