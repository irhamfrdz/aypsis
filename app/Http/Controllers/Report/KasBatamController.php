<?php

namespace App\Http\Controllers\Report;

use App\Models\Coa;
use App\Models\CoaTransaction;
use App\Services\CoaTransactionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KasBatamController extends KasTruckController
{
    protected string $accountName = 'Bank BCA Batam - 168 0579 888';

    protected ?string $accountNumber = '1102.017';

    protected string $reportLabel = 'Kas Batam';

    protected string $routePrefix = 'report.kas-batam';

    public function view(Request $request)
    {
        $view = parent::view($request);
        $bank = $view->getData()['akunCoa'];
        foreach ($view->getData()['transactions'] as $transaction) {
            $transaction->can_delete_topup = $this->isTopupTransaction($transaction);
        }

        return $view->with('topupAccounts', Coa::query()
            ->when($bank, fn ($query) => $query->where('id', '!=', $bank->id))
            ->orderBy('nomor_akun')->get(['id', 'nomor_akun', 'nama_akun']));
    }

    public function topup(Request $request)
    {
        $bank = $this->account();
        if (! $bank) {
            return back()->withInput()->with('error', 'Gagal, Akun COA master tidak ditemukan di sistem.');
        }
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'nominal' => 'required|numeric|min:1|decimal:0,2|max:9999999999999.99',
            'keterangan' => 'required|string|max:5000',
            'no_referensi' => 'nullable|string|max:255',
            'nomor_accurate' => 'nullable|string|max:255',
            'akun_coa_id' => ['required', 'integer', 'exists:akun_coa,id', Rule::notIn([$bank->id])],
            'memo' => 'nullable|string|max:255',
        ], ['akun_coa_id.not_in' => 'Pilih akun yang berbeda dari rekening Kas Batam.']);

        try {
            DB::transaction(function () use ($bank, $data) {
                // Serialize balance changes in a consistent account order.
                $accounts = Coa::whereIn('id', [$bank->id, $data['akun_coa_id']])
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                if ($accounts->count() !== 2) {
                    throw ValidationException::withMessages(['akun_coa_id' => 'Akun tidak tersedia. Muat ulang halaman.']);
                }
                $source = $accounts->get($data['akun_coa_id']);
                $journal = app(CoaTransactionService::class);
                $reference = $data['no_referensi'] ?? 'TOPUP-BTM-'.Str::uuid();
                $debit = $journal->recordTransaction(
                    $bank->nama_akun, (float) $data['nominal'], 0,
                    $data['tanggal'], $reference, 'Top Up Kas Batam', $data['keterangan'], $bank->id
                );
                $credit = $journal->recordTransaction(
                    $source->nama_akun, 0, (float) $data['nominal'],
                    $data['tanggal'], $reference, 'Top Up Kas Batam', $data['memo'] ?? $data['keterangan'], $source->id
                );
                if (! $debit || ! $credit) {
                    throw new \RuntimeException('Jurnal debit atau kredit top up gagal disimpan.');
                }
                $metadata = ['nomor_accurate' => $data['nomor_accurate'] ?? null, 'memo' => $data['memo'] ?? null];
                $debit->update([...$metadata, 'akun_coa_id' => $source->id, 'paired_transaction_id' => $credit->id]);
                $credit->update([...$metadata, 'akun_coa_id' => $bank->id, 'paired_transaction_id' => $debit->id]);
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Top up gagal disimpan. Jurnal dan saldo kedua akun tidak diubah. Silakan coba kembali.');
        }

        return back()->with('success', 'Top-Up Saldo berhasil dicatat ke jurnal debit dan kredit '.$this->reportLabel.'!');
    }

    private function isTopupTransaction(CoaTransaction $transaction): bool
    {
        return $transaction->jenis_transaksi === 'Top Up Kas Batam'
            || ($transaction->jenis_transaksi === 'Debit'
                && (float) $transaction->debit > 0 && (float) $transaction->kredit === 0.0
                && ! $transaction->paired_transaction_id
                && ($transaction->akun_coa_id || preg_match('/top[\s-]*up/i', (string) $transaction->keterangan))
                && $transaction->keterangan !== 'Penyesuaian Saldo Sebelum Periode');
    }

    public function destroyTopup(Request $request, $id)
    {
        // Check the actual username: super-admin gates and only.kiky also allow admin.
        abort_unless(strtolower((string) $request->user()?->username) === 'kiky', 403, 'Hanya user kiky yang dapat menghapus top up.');
        $bank = $this->account();
        abort_unless($bank, 404);
        $transaction = CoaTransaction::where('coa_id', $bank->id)->findOrFail($id);
        abort_unless($this->isTopupTransaction($transaction), 422, 'Transaksi ini bukan top up Kas Batam.');

        try {
            DB::transaction(function () use ($transaction, $bank) {
                $pair = $transaction->jenis_transaksi === 'Top Up Kas Batam'
                    ? CoaTransaction::find($transaction->paired_transaction_id) : null;
                if ($transaction->jenis_transaksi === 'Top Up Kas Batam' && ! $pair) {
                    throw ValidationException::withMessages(['topup' => 'Pasangan jurnal top up tidak ditemukan. Penghapusan dibatalkan.']);
                }
                $accounts = Coa::whereIn('id', [$bank->id, $pair?->coa_id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $entries = CoaTransaction::whereIn('id', [$transaction->id, $pair?->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $entry = $entries->get($transaction->id);
                if (! $entry || $entry->coa_id !== $bank->id || ! $this->isTopupTransaction($entry)) {
                    throw ValidationException::withMessages(['topup' => 'Transaksi telah berubah. Muat ulang laporan.']);
                }
                if ($entry->jenis_transaksi === 'Top Up Kas Batam') {
                    $counterpart = $entries->get($entry->paired_transaction_id);
                    if ($accounts->count() !== 2 || ! $counterpart
                        || $counterpart->paired_transaction_id !== $entry->id
                        || $counterpart->jenis_transaksi !== 'Top Up Kas Batam'
                        || $entry->debit !== $counterpart->kredit || $entry->kredit !== $counterpart->debit) {
                        throw ValidationException::withMessages(['topup' => 'Pasangan jurnal top up tidak seimbang. Penghapusan dibatalkan.']);
                    }
                    foreach ($entries as $journal) {
                        $account = $accounts->get($journal->coa_id);
                        $account->saldo = (float) $account->saldo - (float) $journal->debit + (float) $journal->kredit;
                        $account->save();
                    }
                }
                // Legacy single-entry top-ups never updated master COA balances.
                // Removing their ledger entry updates report balances without reversing an unapplied master balance change.
                foreach ($entries as $journal) {
                    $journal->delete();
                }
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Top up gagal dihapus. Jurnal dan saldo tidak diubah.');
        }

        return back()->with('success', 'Top up Kas Batam berhasil dihapus dan saldo terkait telah disesuaikan.');
    }
}
