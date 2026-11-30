<?php

namespace Tests\Unit;

use App\Services\BpjsStoppedEmployee;
use PHPUnit\Framework\TestCase;

class BpjsStoppedEmployeeTest extends TestCase
{
    public function test_special_case_preserves_components_and_manual_allowances_after_termination(): void
    {
        foreach ([true, 1, '1'] as $special) {
            $detail = [
                'snapshot_karyawan' => ['tanggal_berhenti' => '2017-08-31', 'is_special_case' => $special],
                'bpjs_kesehatan' => 229195.2, 'jht_biaya' => 100000, 'allowance_jkn' => 500,
                'ringkasan_bpjs' => ['jkn' => 500],
            ];
            $this->assertSame($detail, BpjsStoppedEmployee::apply($detail));
            $detail['snapshot_karyawan']['is_special_case'] = false;
            $zero = BpjsStoppedEmployee::apply($detail);
            $this->assertSame(0, $zero['bpjs_kesehatan']);
            $this->assertSame(0, $zero['jht_biaya']);
            $this->assertSame(0, $zero['allowance_jkn']);
        }
    }
}
