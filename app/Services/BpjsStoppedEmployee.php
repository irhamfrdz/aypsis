<?php

namespace App\Services;

class BpjsStoppedEmployee
{
    public static function apply(array $detail): array
    {
        if (empty($detail['snapshot_karyawan']['tanggal_berhenti'])
            || in_array($detail['snapshot_karyawan']['is_special_case'] ?? false, [true, 1, '1'], true)) {
            return $detail;
        }

        foreach (['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'jht_biaya', 'jht_hutang',
            'jkk_tunjangan', 'jkk_hutang', 'jkm_tunjangan', 'bpu_jkk_tunjangan', 'bpu_jkm',
            'noncrew_jht_biaya', 'noncrew_jht_hutang', 'noncrew_jkk_tunjangan',
            'noncrew_jkm_tunjangan', 'jp_biaya', 'jp_hutang'] as $field) {
            $detail[$field] = 0;
        }
        $detail['ringkasan_bpjs'] = array_fill_keys(['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'], 0);
        foreach ($detail['ringkasan_bpjs'] as $key => $value) {
            $detail['allowance_'.$key] = 0;
        }
        unset($detail['rincian_bpjs']);

        return $detail;
    }
}
