<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\MasterKapal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PalkaPaymentInfo
{
    public static function drivers()
    {
        return Karyawan::whereNull('tanggal_berhenti')->where(function ($query) {
            $query->whereRaw("UPPER(TRIM(divisi)) IN ('SUPIR', 'DRIVER')")
                ->orWhereRaw("UPPER(TRIM(pekerjaan)) IN ('SUPIR', 'DRIVER')");
        });
    }

    public static function formData(): array
    {
        $plates = DB::table('mobils')->whereNotNull('karyawan_id')->orderBy('nomor_polisi')
            ->get(['karyawan_id', 'nomor_polisi'])->groupBy('karyawan_id');

        return [
            'palkaDrivers' => self::drivers()->orderBy('nama_lengkap')->get(['id', 'nama_lengkap', 'nik'])
                ->map(fn ($driver) => [
                    'id' => $driver->id, 'nama' => $driver->nama_lengkap, 'nik' => $driver->nik,
                    'plat' => $plates->get($driver->id, collect())->pluck('nomor_polisi')->filter()->unique()->implode(', '),
                ]),
            'palkaShips' => MasterKapal::orderBy('nama_kapal')->get(['id', 'nama_kapal']),
        ];
    }

    public static function prepare(array $data): array
    {
        if (($data['jenis_aktivitas'] ?? null) !== 'Pembayaran Pengantaran Palka') {
            return $data;
        }
        if (! self::drivers()->whereKey($data['palka_supir_id'])->exists()) {
            throw ValidationException::withMessages(['palka_supir_id' => 'Pilih supir aktif yang terdaftar.']);
        }
        if (! MasterKapal::whereKey($data['palka_kapal_id'])->exists()) {
            throw ValidationException::withMessages(['palka_kapal_id' => 'Kapal tidak ditemukan.']);
        }
        $data['palka_plat'] = DB::table('mobils')->where('karyawan_id', $data['palka_supir_id'])
            ->orderBy('nomor_polisi')->pluck('nomor_polisi')->filter()->unique()->implode(', ');

        return $data;
    }
}
