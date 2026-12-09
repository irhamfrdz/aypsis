<?php

namespace App\Services;

use App\Models\BiayaKapal;
use App\Models\Coa;
use App\Models\MasterKartuBensinBatamHistory;
use App\Models\NomorTerakhir;
use App\Models\PembayaranPranotaBatam;
use App\Models\PembayaranPranotaBatamItem;
use App\Models\PranotaBiayaBensin;
use App\Models\PranotaStock;
use App\Models\PranotaTagihanLainLainBatam;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PembayaranPranotaBatamService
{
    public const SOURCES = [
        'biaya_kapal' => [BiayaKapal::class, 'biaya_kapal_id', 'Biaya Kapal'],
        'tagihan' => [PranotaTagihanLainLainBatam::class, 'pranota_tagihan_id', 'Pranota Tagihan Batam'],
        'stock' => [PranotaStock::class, 'pranota_stock_id', 'Pranota Stock Amprahan'],
        'bensin' => [PranotaBiayaBensin::class, 'pranota_biaya_bensin_id', 'Pranota Biaya Bensin'],
        'topup_bensin' => [MasterKartuBensinBatamHistory::class, 'topup_kartu_bensin_id', 'Pranota Top Up Kartu Bensin Batam'],
    ];

    public function query(string $type)
    {
        [$model, $column] = self::SOURCES[$type];
        $query = $model::query()->whereNotIn('id', PembayaranPranotaBatamItem::select($column)->whereNotNull($column));
        if ($type === 'biaya_kapal') {
            $query->where(function ($q) {
                // Claim/document details own their location; parent defaults are not evidence.
                $q->whereHas('klaimDetails')->orWhereHas('dokumens')
                    ->orWhere(function ($other) {
                        $other->whereDoesntHave('klaimDetails')->whereDoesntHave('dokumens')
                            ->where(function ($location) {
                                $location->whereRaw('LOWER(lokasi) LIKE ?', ['%batam%'])
                                    ->orWhereNull('lokasi')->orWhereRaw("TRIM(lokasi) = ''");
                            });
                    });
            })
                // A payment settles the whole invoice; exclude any explicit non-Batam detail.
                ->whereDoesntHave('dokumens', fn ($doc) => $doc->whereNotNull('lokasi')
                    ->whereRaw("TRIM(lokasi) <> ''")->whereRaw('LOWER(TRIM(lokasi)) <> ?', ['batam']))
                ->whereDoesntHave('klaimDetails', fn ($claim) => $claim->whereNotNull('lokasi')
                    ->whereRaw("TRIM(lokasi) <> ''")->whereRaw('LOWER(TRIM(lokasi)) <> ?', ['batam']))
                ->where('status_pembayaran', 'pending')
                ->whereDoesntHave('pembayarans', fn ($q) => $q->where('status_pembayaran', 'paid'));
        } elseif ($type === 'topup_bensin') {
            $query->where('tipe', 'bertambah')->whereNotNull('nomor_pranota')->where('nomor_pranota', '<>', '');
        } elseif ($type === 'bensin') {
            $query->whereIn('status', ['draft', 'submitted', 'approved']);
        } elseif ($type === 'stock') {
            $query->whereRaw('LOWER(lokasi) LIKE ?', ['%batam%'])->where('status', 'approved')->whereDoesntHave('pembayaranPranotaStocks');
        }

        return $query;
    }

    public function cents($amount): int
    {
        return (int) round((float) $amount * 100);
    }

    public function subtotal(string $type, $source): int
    {
        if ($type === 'topup_bensin') {
            return $this->cents($source->nominal) + $this->cents($source->biaya_admin);
        }
        if ($type === 'stock') {
            return collect($source->hydrated_items ?? [])->sum(fn ($item) => $this->cents(($item['harga'] ?? 0) * ($item['jumlah'] ?? 0)) + $this->cents($item['adjustment'] ?? 0)) + $this->cents($source->adjustment ?? 0);
        }

        return $this->cents($source->total_biaya ?? $source->nominal);
    }

    public function pay(array $data, ?PembayaranPranotaBatam $payment = null): PembayaranPranotaBatam
    {
        Validator::make($data, [
            'total_dokumen' => 'required|numeric|min:0|decimal:0,2|max:9999999999999.99',
            'total_pembayaran' => 'required|numeric|gt:0|decimal:0,2|max:9999999999999.99',
            'akun_items' => 'required|array|min:1|max:100',
            'akun_items.*.akun_coa_id' => 'required|integer|exists:akun_coa,id|different:bank_coa_id',
            'akun_items.*.nominal' => 'required|numeric|not_in:0|decimal:0,2|min:-9999999999999.99|max:9999999999999.99',
            'akun_items.*.keterangan' => 'nullable|string|max:255',
        ])->validate();
        $data['akun_items'] = array_values($data['akun_items']);

        return DB::transaction(function () use ($data, $payment) {
            if ($payment) {
                $payment = PembayaranPranotaBatam::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                foreach (self::SOURCES as $type => [$model, $column]) {
                    $sources = $model::whereIn('id', $payment->items()->whereNotNull($column)->pluck($column))->orderBy('id')->lockForUpdate()->get();
                    $previousStatuses = $payment->items()->whereNotNull($column)->pluck('status_sebelumnya', $column);
                    $payment->items()->whereNotNull($column)->delete();
                    foreach ($sources as $source) {
                        if ($type === 'biaya_kapal') {
                            $source->update(['status_pembayaran' => 'pending']);
                        } elseif ($type === 'bensin') {
                            $source->update(['status' => $previousStatuses[$source->id] ?? 'draft']);
                        } elseif ($type === 'stock') {
                            $source->update(['status' => 'approved']);
                        }
                    }
                }
                $transactions = \App\Models\CoaTransaction::where('nomor_referensi', $payment->nomor_pembayaran)
                    ->where('jenis_transaksi', 'pembayaran_pranota_batam')->orderBy('id')->lockForUpdate()->get();
                $accountIds = $transactions->pluck('coa_id')->merge(collect($data['akun_items'])->pluck('akun_coa_id'))->push($data['bank_coa_id'])->unique();
                $lockedAccounts = Coa::whereIn('id', $accountIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($transactions as $transaction) {
                    $account = $lockedAccounts->get($transaction->coa_id);
                    if (! $account) {
                        throw new \RuntimeException('Akun jurnal lama tidak ditemukan.');
                    }
                    $account->saldo = ($this->cents($account->saldo) - $this->cents($transaction->debit) + $this->cents($transaction->kredit)) / 100;
                    $account->save();
                    $transaction->delete();
                }
                $payment->items()->delete();
                $payment->akunItems()->delete();
            }
            $lines = [];
            $total = 0;
            foreach (self::SOURCES as $type => [$model, $column]) {
                $ids = $data[$type.'_ids'] ?? [];
                if (! $ids) {
                    continue;
                }
                $sources = $this->query($type)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
                if ($sources->count() !== count($ids)) {
                    throw ValidationException::withMessages([$type.'_ids' => 'Dokumen sudah dibayar, belum disetujui, bukan lokasi Batam, atau tidak tersedia. Muat ulang halaman.']);
                }
                foreach ($sources as $source) {
                    $amount = $this->subtotal($type, $source);
                    if ($amount <= 0) {
                        throw ValidationException::withMessages([$type.'_ids' => 'Nominal dokumen harus lebih besar dari nol.']);
                    }
                    $lines[] = [$type, $column, $source, $amount];
                    $total += $amount;
                }
            }
            if ($total !== $this->cents($data['total_dokumen'])) {
                throw ValidationException::withMessages(['total_dokumen' => 'Pastikan total dokumen sesuai tagihan terbaru atau nol jika tanpa pranota. Muat ulang halaman jika nominal berubah.']);
            }
            $accountTotal = collect($data['akun_items'])->sum(fn ($line) => $this->cents($line['nominal']));
            if ($accountTotal !== $this->cents($data['total_pembayaran'])) {
                throw ValidationException::withMessages(['akun_items' => 'Total pembayaran harus sama dengan jumlah nominal seluruh akun, termasuk biaya admin atau penyesuaian.']);
            }
            $documentTotal = $total;
            $adjustment = $accountTotal - $documentTotal;
            $total = $accountTotal;
            $accountIds = collect($data['akun_items'])->pluck('akun_coa_id')->push($data['bank_coa_id'])->unique()->all();
            $accounts = Coa::whereIn('id', $accountIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $bank = $accounts->get($data['bank_coa_id']);
            if (! $bank || $accounts->count() !== count($accountIds) || ! preg_match('/bank|kas/i', $bank->tipe_akun.' '.$bank->nama_akun)) {
                throw ValidationException::withMessages(['bank_coa_id' => 'Pilih akun Kas/Bank dan akun biaya yang berbeda.']);
            }
            if (! $payment) {
                NomorTerakhir::firstOrCreate(['modul' => 'PPB'], ['nomor_terakhir' => 0, 'keterangan' => 'Pembayaran Pranota Batam']);
                $counter = NomorTerakhir::where('modul', 'PPB')->lockForUpdate()->firstOrFail();
                $counter->increment('nomor_terakhir');
                $payment = new PembayaranPranotaBatam([
                    'nomor_pembayaran' => 'PPB-'.now()->format('m-y').'-'.str_pad($counter->nomor_terakhir, 6, '0', STR_PAD_LEFT),
                    'created_by' => auth()->id(),
                ]);
            }
            $payment->fill([
                'nomor_accurate' => $data['nomor_accurate'] ?? null,
                'tanggal_pembayaran' => $data['tanggal_pembayaran'],
                'bank_coa_id' => $bank->id, 'biaya_coa_id' => $data['akun_items'][0]['akun_coa_id'],
                'total_pembayaran' => $total / 100, 'keterangan' => $data['keterangan'] ?? null,
                'total_dokumen' => $documentTotal / 100, 'penyesuaian' => $adjustment / 100,
            ]);
            $payment->save();
            $payment->akunItems()->createMany($data['akun_items']);
            foreach ($lines as [$type, $column, $source, $amount]) {
                $previousStatus = $type === 'bensin' ? $source->status : null;
                if ($type === 'biaya_kapal') {
                    $source->update(['status_pembayaran' => 'paid']);
                } elseif (in_array($type, ['stock', 'bensin'], true)) {
                    $source->update(['status' => 'paid']);
                }
                $payment->items()->create([
                    $column => $source->id, 'jenis' => $type,
                    'status_sebelumnya' => $type === 'bensin' ? $previousStatus : null,
                    'nomor_pranota' => $type === 'biaya_kapal' ? $source->nomor_invoice : $source->nomor_pranota,
                    'subtotal' => $amount / 100,
                ]);
            }
            $journal = app(CoaTransactionService::class);
            $description = 'Pembayaran Pranota Batam - '.$payment->nomor_pembayaran;
            if (! $journal->recordTransaction(
                $bank->nama_akun, 0, $total / 100,
                $data['tanggal_pembayaran'], $payment->nomor_pembayaran, 'pembayaran_pranota_batam', $data['keterangan'] ?? $description, $bank->id
            )) {
                throw new \RuntimeException('Jurnal pembayaran gagal disimpan.');
            }
            foreach ($data['akun_items'] as $line) {
                $account = $accounts->get($line['akun_coa_id']);
                $memo = trim((string) ($line['keterangan'] ?? ''));
                $amount = $this->cents($line['nominal']) / 100;
                if (! $journal->recordTransaction(
                    $account->nama_akun, max(0, $amount), max(0, -$amount),
                    $data['tanggal_pembayaran'], $payment->nomor_pembayaran, 'pembayaran_pranota_batam',
                    $memo === '' ? $description : $description.' - '.$memo, $account->id
                )) {
                    throw new \RuntimeException('Jurnal pembayaran gagal disimpan.');
                }
            }

            return $payment;
        });
    }
}
