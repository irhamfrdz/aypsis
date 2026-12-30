<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\PranotaBpjsDetail;
use App\Models\PremiAbk;
use Illuminate\Validation\ValidationException;

class PremiAbkBpjsService
{
    public function attributes(Karyawan $employee, string $date, bool $active, ?PremiAbk $existing = null): array
    {
        if (! $active) {
            return ['bpjs_tk_aktif' => false, 'potongan_bpjs_tk' => '0.00', 'bpjs_tk_snapshot' => null];
        }
        if ($existing?->bpjs_tk_aktif && (int) $existing->karyawan_id === (int) $employee->id
            && $existing->tanggal->format('Y-m-d') === $date) {
            return $existing->only(['bpjs_tk_aktif', 'potongan_bpjs_tk', 'bpjs_tk_snapshot']);
        }

        $master = app(PremiAbkMasterBpjs::class)->quote($employee, $date);
        if ($master !== null) {
            if ($master['amount'] <= 0) {
                throw ValidationException::withMessages(['bpjs_tk_aktif' => 'Rumus BPJS TK karyawan tidak memiliki potongan tanggungan karyawan.']);
            }
            return ['bpjs_tk_aktif' => true, 'potongan_bpjs_tk' => number_format($master['amount'], 2, '.', ''),
                'bpjs_tk_snapshot' => $master['snapshot']];
        }

        $detail = PranotaBpjsDetail::with('header')
            ->join('pranota_bpjs_headers as headers', 'headers.id', '=', 'pranota_bpjs_details.pranota_bpjs_header_id')
            ->whereNull('headers.deleted_at')->whereDate('headers.tanggal_pranota', '<=', $date)
            ->where('pranota_bpjs_details.tipe_karyawan', Karyawan::class)
            ->where('pranota_bpjs_details.karyawan_id', $employee->id)
            ->orderByDesc('headers.tanggal_pranota')->orderByDesc('headers.id')->orderByDesc('pranota_bpjs_details.id')
            ->select('pranota_bpjs_details.*')->first();
        $amount = $detail ? round($detail->summaryBurden('kary_jht'), 2) : 0;
        if ($amount <= 0) {
            throw ValidationException::withMessages(['bpjs_tk_aktif' => 'Potongan BPJS TK '.$employee->nama_lengkap.' belum tersedia. Periksa DPP, grup, tipe, dan Master Rumus BPJS atau pranota BPJS tanggungan karyawan.']);
        }

        return [
            'bpjs_tk_aktif' => true, 'potongan_bpjs_tk' => number_format($amount, 2, '.', ''),
            'bpjs_tk_snapshot' => ['pranota_detail_id' => $detail->id, 'nomor_pranota' => $detail->header->nomor_pranota,
                'tanggal_pranota' => $detail->header->tanggal_pranota->format('Y-m-d'), 'nominal' => $amount],
        ];
    }
}
