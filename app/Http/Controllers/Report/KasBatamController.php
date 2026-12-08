<?php

namespace App\Http\Controllers\Report;

use App\Models\Coa;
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
}
