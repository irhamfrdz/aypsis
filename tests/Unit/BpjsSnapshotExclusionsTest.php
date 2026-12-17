<?php

namespace Tests\Unit;

use App\Services\BpjsSnapshotExclusions;
use PHPUnit\Framework\TestCase;

class BpjsSnapshotExclusionsTest extends TestCase
{
    public function test_additions_use_latest_exclusions_while_saved_employees_and_rates_keep_their_snapshot(): void
    {
        $snapshot = [['id' => 19, 'diskon_nilai' => 50, 'diskon_pengecualian' => ['Karyawan_1', 'Karyawan_3']]];
        $masters = [['id' => 19, 'diskon_nilai' => 75, 'diskon_pengecualian' => ['Karyawan_2', 'Karyawan_1816']]];
        $result = BpjsSnapshotExclusions::forNewEmployees($snapshot, $masters, ['Karyawan_1', 'Karyawan_2']);

        $this->assertSame(['Karyawan_1', 'Karyawan_1816'], $result[0]['diskon_pengecualian']);
        $this->assertSame(50, $result[0]['diskon_nilai']);
        $this->assertSame($snapshot, BpjsSnapshotExclusions::forNewEmployees($snapshot, [], []));
        $this->assertSame(['Karyawan_1', 'Karyawan_3'], $snapshot[0]['diskon_pengecualian']);
    }
}
