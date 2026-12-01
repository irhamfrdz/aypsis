<?php

namespace Tests\Unit;

use App\Services\BpjsPranotaScope;
use PHPUnit\Framework\TestCase;

class BpjsPranotaScopeTest extends TestCase
{
    public function test_jkn_excludes_jamsostek_and_keeps_both_jkn_columns(): void
    {
        $detail = BpjsPranotaScope::apply([
            'snapshot_karyawan' => ['jenis_pranota' => 'jkn'],
            'bpjs_kesehatan' => 100, 'bpjs_ketenagakerjaan' => 50,
            'jht_biaya' => 200, 'noncrew_jkk_tunjangan' => 30,
            'ringkasan_bpjs' => ['jkn' => 100, 'ppu' => 20],
        ]);
        $this->assertSame(100, $detail['bpjs_kesehatan']);
        $this->assertSame(50, $detail['bpjs_ketenagakerjaan']);
        $this->assertSame(0, $detail['jht_biaya']);
        $this->assertSame(0, $detail['noncrew_jkk_tunjangan']);
        $this->assertSame(0, $detail['ringkasan_bpjs']['ppu']);
    }

    public function test_jamsostek_excludes_jkn_and_legacy_details_remain_unchanged(): void
    {
        $legacy = ['bpjs_kesehatan' => 100, 'jht_biaya' => 200];
        $this->assertSame($legacy, BpjsPranotaScope::apply($legacy));
        $scoped = BpjsPranotaScope::apply($legacy + ['snapshot_karyawan' => ['jenis_pranota' => 'jamsostek']]);
        $this->assertSame(0, $scoped['bpjs_kesehatan']);
        $this->assertSame(200, $scoped['jht_biaya']);
    }
}
