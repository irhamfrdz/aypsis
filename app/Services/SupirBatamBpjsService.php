<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\KaryawanTidakTetap;
use App\Models\PranotaBpjsDetail;
use Illuminate\Support\Collection;

class SupirBatamBpjsService
{
    public function forSalary(\App\Models\GajiSupirBatam $salary, bool $checkOnly = false): array
    {
        $source = $this->latestForEmployees(collect([$salary->karyawan]))[$salary->karyawan_id]
            ?? ['amount' => 0, 'detail_id' => null, 'number' => null];
        if (! $checkOnly && $salary->status_pembayaran === 'PAID' && $salary->bpjs_paid !== null) {
            return array_merge($source, ['amount' => (float) $salary->bpjs_paid, 'saved' => true]);
        }
        $date = $salary->tanggal_mulai ?? $salary->tanggal_selesai;
        $blocked = false;
        if ($date) {
            // Reserve deductions in pending pranotas too, so two batches cannot charge the same cycle.
            $sameBatch = $salary->pranotaItem
                ? \App\Models\PranotaGajiSupirBatamItem::where('pranota_id', $salary->pranotaItem->pranota_id)->pluck('gaji_supir_batam_id')->all()
                : [];
            $blocked = \App\Models\GajiSupirBatam::where('karyawan_id', $salary->karyawan_id)
                ->where('id', '!=', $salary->id ?? 0)
                ->whereNotIn('id', $sameBatch)
                ->where('status_pembayaran', '!=', 'CANCELLED')
                ->whereBetween('tanggal_mulai', [$date->copy()->subDays(27)->toDateString(), $date->copy()->addDays(27)->toDateString()])
                ->where(function ($query) {
                    $query->where(function ($paid) {
                        $paid->where('status_pembayaran', 'PAID')->where('bpjs_paid', '>', 0);
                    })->orWhereHas('pranotaItem', fn ($item) => $item->where('bpjs', '>', 0));
                })->exists();
        }
        return array_merge($source, [
            'amount' => $blocked ? 0 : (float) ($salary->bpjs_override ?? $source['amount']),
            'blocked' => $blocked, 'saved' => false,
            'reason' => $blocked ? 'BPJS sudah dibayar atau dialokasikan pada periode berdekatan. Potongan berikutnya berjarak minimal 28 hari.' : null,
        ]);
    }

    public function latestForEmployees(Collection $employees): array
    {
        $employees = $employees->filter()->unique('id');
        if ($employees->isEmpty()) {
            return [];
        }
        $niks = $employees->pluck('nik')->filter()->values()->all();
        $permanentIds = $employees->filter(fn ($employee) => $employee instanceof Karyawan)->pluck('id')->all();
        $snapshotNiks = array_unique(array_merge($niks, $employees
            ->filter(fn ($employee) => $employee instanceof Karyawan)
            ->flatMap(fn ($employee) => Karyawan::nikAliases((string) $employee->nik))->all()));
        $details = PranotaBpjsDetail::with(['karyawan', 'header'])
            ->join('pranota_bpjs_headers as headers', 'headers.id', '=', 'pranota_bpjs_details.pranota_bpjs_header_id')
            ->whereNull('headers.deleted_at')
            ->where(function ($query) use ($niks, $permanentIds, $snapshotNiks) {
                $query->whereIn('snapshot_bpjs->karyawan->nik', $snapshotNiks)
                    ->orWhere(fn ($linked) => $linked->where('pranota_bpjs_details.tipe_karyawan', Karyawan::class)
                        ->whereIn('pranota_bpjs_details.karyawan_id', $permanentIds))
                    ->orWhereHasMorph('karyawan', [Karyawan::class, KaryawanTidakTetap::class], fn ($employee) => $employee->whereIn('nik', $niks));
            })
            ->orderByDesc('headers.tanggal_pranota')->orderByDesc('headers.id')
            ->orderByDesc('pranota_bpjs_details.id')
            ->select('pranota_bpjs_details.*')->get();

        $byIdentity = [];
        $byPermanentId = [];
        foreach ($details as $detail) {
            $employee = $detail->karyawan_pranota;
            $key = $this->identity($employee?->nik, $employee?->nama_lengkap);
            // Only this component is JHT 2% (Hutang); the legacy column combines other debts.
            $source = [
                'amount' => round((float) ($detail->rincian_bpjs['noncrew_jht_hutang'] ?? 0), 2),
                'detail_id' => $detail->id,
                'number' => $detail->header->nomor_pranota,
            ];
            if ($detail->tipe_karyawan === Karyawan::class) {
                $byPermanentId[$detail->karyawan_id] ??= $source;
            }
            if ($key !== null) {
                $byIdentity[$key] ??= $source;
            }
        }

        return $employees->mapWithKeys(fn ($employee) => [
            $employee->id => ($employee instanceof Karyawan ? ($byPermanentId[$employee->id] ?? null) : null)
                ?? $byIdentity[$this->identity($employee->nik, $employee->nama_lengkap) ?? '']
                ?? ['amount' => 0, 'detail_id' => null, 'number' => null],
        ])->all();
    }

    private function identity(?string $nik, ?string $name): ?string
    {
        $nik = trim((string) $nik);
        $name = mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $name)));

        return $nik !== '' && $name !== '' ? json_encode([$nik, $name]) : null;
    }
}
