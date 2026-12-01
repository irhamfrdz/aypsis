<?php

namespace App\Services;

use App\Models\SuratJalanBongkaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardDriverService
{
    public function bongkaran(Carbon $date)
    {
        return SuratJalanBongkaran::with(['uangJalan' => fn ($q) => $q->where('status', 'lunas'), 'uangJalanBongkarans', 'tandaTerima'])
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->whereDate('tanggal_surat_jalan', '<=', $date)
            ->where(function ($q) {
                $q->whereHas('uangJalan', fn ($uj) => $uj->where('status', 'lunas'))
                    ->orWhere(function ($legacy) {
                        $legacy->whereDoesntHave('uangJalan')
                            ->whereHas('uangJalanBongkarans', fn ($uj) => $uj->where('status', 'lunas'));
                    });
            })->get()->each(function ($sj) {
                $payment = $sj->uangJalan ?? $sj->uangJalanBongkarans->where('status', 'lunas')->sortBy('tanggal_uang_jalan')->first();
                $sj->setRelation('uangJalan', $payment);
                $sj->setAttribute('no_surat_jalan', $sj->nomor_surat_jalan);
                $sj->setAttribute('dashboard_bongkaran', true);
            });
    }

    public function completed($sj, Carbon $date): bool
    {
        return $sj->tandaTerima
            && in_array($sj->tandaTerima->status, ['approved', 'completed'], true)
            && $sj->tandaTerima->created_at->toDateString() <= $date->toDateString();
    }

    public function mutasi(Carbon $date)
    {
        $regular = DB::table('uang_jalans as uj')->join('surat_jalans as sj', 'sj.id', '=', 'uj.surat_jalan_id')
            ->whereNull('uj.deleted_at')->whereNotIn('sj.status', ['cancelled', 'draft'])
            ->where('sj.status_pembayaran_uang_jalan', 'dibayar')->whereDate('sj.tanggal_surat_jalan', '<=', $date)
            ->select('sj.supir', 'uj.tanggal_uang_jalan as date', 'uj.jumlah_total as amount')
            ->selectSub(DB::table('tanda_terimas as tt')->selectRaw('MIN(tt.created_at)')
                ->whereColumn('tt.surat_jalan_id', 'sj.id')->where('tt.approval_pelabuhan_status', 'approved'), 'settled_at')->get();
        $bongkarans = $this->bongkaran($date);
        $allUnified = DB::table('uang_jalans')->whereIn('surat_jalan_bongkaran_id', $bongkarans->pluck('id'))
            ->whereNull('deleted_at')->get()->groupBy('surat_jalan_bongkaran_id');
        foreach ($bongkarans as $sj) {
            $unified = $allUnified->get($sj->id, collect());
            $payments = $unified->isNotEmpty() ? $unified->where('status', 'lunas') : $sj->uangJalanBongkarans->where('status', 'lunas');
            foreach ($payments as $payment) {
                $regular->push((object) [
                    'supir' => $sj->supir, 'date' => Carbon::parse($payment->tanggal_uang_jalan)->toDateString(),
                    'amount' => $payment->jumlah_total,
                    'settled_at' => $this->completed($sj, $date) ? $sj->tandaTerima->created_at->toDateTimeString() : null,
                ]);
            }
        }
        $day = $date->toDateString();

        return $regular->groupBy('supir')->map(function ($rows, $supir) use ($day) {
            $oldest = $rows->filter(fn ($row) => ! $row->settled_at || substr($row->settled_at, 0, 10) > $day)->min('date');
            $result = (object) ['supir' => $supir, 'total_debit' => 0, 'total_kredit' => 0, 'debit_sebelumnya' => 0, 'kredit_sebelumnya' => 0];
            if (! $oldest) {
                return $result;
            }
            foreach ($rows as $row) {
                $paymentDay = substr($row->date, 0, 10);
                if ($paymentDay < substr($oldest, 0, 10) || $paymentDay > $day) {
                    continue;
                }
                $result->total_debit += (float) $row->amount;
                if ($paymentDay < $day) $result->debit_sebelumnya += (float) $row->amount;
                if ($row->settled_at && substr($row->settled_at, 0, 10) <= $day) {
                    $result->total_kredit += (float) $row->amount;
                    if ($paymentDay < $day && substr($row->settled_at, 0, 10) < $day) $result->kredit_sebelumnya += (float) $row->amount;
                }
            }

            return $result;
        });
    }
}
