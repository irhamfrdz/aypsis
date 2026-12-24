<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Models\Gudang;
use App\Models\MasterKapal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PalkaPaymentInfo
{
    public static function detailRules(): array
    {
        return [
            'palka_qty' => 'exclude_unless:jenis_aktivitas,Pembayaran Pengantaran Palka|nullable|numeric|decimal:0,3|min:0.001|max:999999999.999',
            'palka_ke_area' => 'exclude_unless:jenis_aktivitas,Pembayaran Pengantaran Palka|exclude_unless:jenis_barang_palka,GENERAL|required|string|max:255',
            'palka_gudang_id' => 'exclude_unless:jenis_aktivitas,Pembayaran Pengantaran Palka|exclude_if:jenis_barang_palka,GENERAL|nullable|integer|exists:gudangs,id',
            'palka_details' => 'exclude_unless:jenis_aktivitas,Pembayaran Pengantaran Palka|nullable|array|max:100',
            'palka_details.*' => 'array:tanggal,jenis_barang_palka,palka_qty,no_kartu_ob,lokasi,palka_supir_id,palka_kapal_id,palka_gudang_id,palka_ke_area,keterangan',
            'palka_details.*.palka_qty' => 'nullable|numeric|decimal:0,3|min:0.001|max:999999999.999',
            'palka_details.*.palka_ke_area' => 'exclude_unless:palka_details.*.jenis_barang_palka,GENERAL|required|string|max:255',
            'palka_details.*.palka_gudang_id' => 'exclude_if:palka_details.*.jenis_barang_palka,GENERAL|nullable|integer|exists:gudangs,id',
            'palka_details.*.tanggal' => 'required|date',
            'palka_details.*.jenis_barang_palka' => 'required|in:PALKA,GENERAL',
            'palka_details.*.no_kartu_ob' => 'nullable|string|max:100',
            'palka_details.*.lokasi' => 'required|in:jakarta,batam',
            'palka_details.*.palka_supir_id' => 'required|integer|exists:karyawans,id',
            'palka_details.*.palka_kapal_id' => 'required|integer|exists:master_kapals,id',
            'palka_details.*.keterangan' => 'required|string',
        ];
    }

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
            'palkaWarehouses' => Gudang::orderBy('nama_gudang')->get(['id', 'nama_gudang', 'lokasi']),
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
        $general = ($data['jenis_barang_palka'] ?? null) === 'GENERAL';
        $data['palka_gudang_id'] = $general ? null : ($data['palka_gudang_id'] ?? null);
        $data['palka_ke_area'] = $general ? ($data['palka_ke_area'] ?? null) : null;
        $data['palka_plat'] = DB::table('mobils')->where('karyawan_id', $data['palka_supir_id'])
            ->orderBy('nomor_polisi')->pluck('nomor_polisi')->filter()->unique()->implode(', ');

        $details = [];
        foreach ($data['palka_details'] ?? [] as $index => $detail) {
            try {
                $prepared = self::prepare(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka'] + $detail);
            } catch (ValidationException $exception) {
                $errors = [];
                foreach ($exception->errors() as $field => $messages) {
                    $errors["palka_details.$index.$field"] = $messages;
                }
                throw ValidationException::withMessages($errors);
            }
            unset($prepared['jenis_aktivitas'], $prepared['palka_details']);
            $details[] = $prepared;
        }
        $data['palka_details'] = $details;

        return $data;
    }
}
