<?php

namespace App\Services;

class BpjsPranotaScope
{
    public static function apply(array $detail): array
    {
        $jenis = $detail['snapshot_karyawan']['jenis_pranota'] ?? null;
        $fields = match ($jenis) {
            'jkn' => ['jht_biaya', 'jht_hutang', 'jkk_tunjangan', 'jkk_hutang', 'jkm_tunjangan', 'bpu_jkk_tunjangan', 'bpu_jkm', 'noncrew_jht_biaya', 'noncrew_jht_hutang', 'noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan', 'jp_biaya', 'jp_hutang'],
            'jamsostek' => ['bpjs_kesehatan', 'bpjs_ketenagakerjaan'],
            default => [],
        };
        foreach ($fields as $field) {
            $detail[$field] = 0;
        }
        $keys = match ($jenis) {
            'jkn' => ['ppu', 'bpu', 'kary_jht', 'non_kary'],
            'jamsostek' => ['jkn', 'kary_jkn'],
            default => [],
        };
        foreach ($keys as $key) {
            $detail['ringkasan_bpjs'][$key] = 0;
            $detail['allowance_'.$key] = 0;
        }

        return $detail;
    }
}
