<?php

namespace App\Services;

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\InvoiceAtb;
use App\Models\Kontainer;
use App\Models\StockKontainer;
use Illuminate\Validation\ValidationException;

class InvoiceAtbTruckingMovementService
{
    /** Called within the invoice transaction, after its items have been saved. */
    public function sync(InvoiceAtb $invoice): void
    {
        $desired = [];
        if ($invoice->jenis_biaya === 'trucking') {
            foreach ($invoice->items()->orderBy('tanggal_kirim')->get() as $item) {
                foreach (preg_split('/[,;\r\n]+/', (string) $item->nomor_kontainer) as $number) {
                    $number = strtoupper(preg_replace('/[\s.\-]+/', '', $number));
                    // BL-only cargo has no physical container to move.
                    if (! preg_match('/^[A-Z]{4}\d{7}$/', $number)) {
                        continue;
                    }
                    $date = $item->tanggal_kirim->format('Y-m-d');
                    $key = $number.'|'.$date;
                    $desired[$key] ??= ['number' => $number, 'date' => $date, 'bls' => []];
                    if (filled($item->nomor_bl)) {
                        $desired[$key]['bls'][] = $item->nomor_bl;
                    }
                }
            }
        }

        $destination = null;
        if ($desired !== []) {
            $destinations = Gudang::whereRaw('UPPER(TRIM(nama_gudang)) = ?', ['DEPO TANJUNG PINANG'])
                ->where('status', 'aktif')->get();
            if ($destinations->count() !== 1) {
                throw ValidationException::withMessages(['items' => 'Gudang Depo Tanjung Pinang aktif harus tersedia tepat satu untuk mencatat pergerakan kontainer.']);
            }
            $destination = $destinations->first();
        }

        $existing = HistoryKontainer::where('invoice_atb_id', $invoice->id)->lockForUpdate()->get();
        foreach ($existing as $history) {
            $key = $history->nomor_kontainer.'|'.$history->tanggal_kegiatan->format('Y-m-d');
            if (! isset($desired[$key])) {
                $history->delete();
            }
        }

        ksort($desired);
        foreach ($desired as $movement) {
            $number = $movement['number'];
            $date = $movement['date'];
            $container = Kontainer::where('nomor_seri_gabungan', $number)->lockForUpdate()->first();
            $stock = StockKontainer::where('nomor_seri_gabungan', $number)->lockForUpdate()->first();
            $history = HistoryKontainer::where('invoice_atb_id', $invoice->id)
                ->where('nomor_kontainer', $number)->whereDate('tanggal_kegiatan', $date)->first()
                ?? new HistoryKontainer([
                    'invoice_atb_id' => $invoice->id, 'nomor_kontainer' => $number, 'tanggal_kegiatan' => $date,
                ]);
            $previous = HistoryKontainer::where('nomor_kontainer', $number)
                ->where(function ($query) use ($date, $history) {
                    $query->whereDate('tanggal_kegiatan', '<', $date)
                        ->orWhere(function ($sameDay) use ($date, $history) {
                            $sameDay->whereDate('tanggal_kegiatan', $date);
                            if ($history->exists) {
                                $sameDay->where('id', '<', $history->id);
                            }
                        });
                })->orderByDesc('tanggal_kegiatan')->orderByDesc('id')->first();
            $originId = $previous?->gudang_id ?? ($history->exists ? $history->asal_gudang_id : null);
            if (! $previous && ! HistoryKontainer::where('nomor_kontainer', $number)->exists()) {
                $originId = $container?->gudangs_id ?? $stock?->gudangs_id;
            }
            $history->fill([
                'tipe_kontainer' => $container ? 'kontainer' : ($stock ? 'stock' : ($previous?->tipe_kontainer ?? 'kontainer')),
                'jenis_kegiatan' => 'Masuk',
                'asal_gudang_id' => $originId,
                'gudang_id' => $destination->id,
                'keterangan' => 'Trucking via Invoice ATB: '.$invoice->nomor_invoice
                    .'. Kapal: '.$invoice->nama_kapal.'. Voyage: '.$invoice->no_voyage
                    .'. BL: '.implode(', ', array_unique($movement['bls'])),
            ]);
            if (! $history->exists) {
                $history->created_by = auth()->id();
            }
            $history->save();
        }
    }

    public function remove(InvoiceAtb $invoice): void
    {
        // Model events restore the latest remaining location in both master tables.
        HistoryKontainer::where('invoice_atb_id', $invoice->id)->lockForUpdate()->get()
            ->each(fn ($history) => $history->delete());
    }
}
