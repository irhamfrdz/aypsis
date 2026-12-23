<?php

namespace Tests\Unit;

use App\Services\TireCycleAudit;
use PHPUnit\Framework\TestCase;

class TireCycleAuditTest extends TestCase
{
    public function test_serial_repair_rejects_ambiguity_and_preserves_existing_values(): void
    {
        $audit = new TireCycleAudit;
        $history = $this->history('2026-01-01');
        $history->nomor_seri = null;
        $c = ['values' => ['mobil_id' => 1, 'tanggal_digunakan' => '2026-01-01', 'nomor_seri' => 'A']];
        $this->assertSame('unresolved', $audit->resolveSerial($history, [])['status']);
        $this->assertSame(['nomor_seri' => 'A'], $audit->resolveSerial($history, [$c])['proposed']);
        $other = $c;
        $other['values']['nomor_seri'] = 'B';
        $this->assertSame('unresolved', $audit->resolveSerial($history, [$c, $other])['status']);
        $other['values']['nomor_seri'] = null;
        $this->assertSame('unresolved', $audit->resolveSerial($history, [$c, $other])['status']);
        $history->nomor_seri = 'EXISTING';
        $this->assertSame('unchanged', $audit->resolveSerial($history, [$c])['status']);
    }

    private function history(string $date): object
    {
        return (object) ['tanggal_digunakan' => $date, 'mobil_id' => 1, 'alat_berat_id' => null, 'kondisi' => null, 'jumlah_masak' => null];
    }

    public function test_original_usage_does_not_inherit_later_retread(): void
    {
        $audit = new TireCycleAudit;
        $logs = [
            (object) ['id' => 1, 'action' => 'created', 'old_values' => null, 'new_values' => ['status' => 'Terpakai', 'kondisi' => 'baru', 'jumlah_masak' => 0, 'mobil_id' => 1, 'tanggal_digunakan' => '2026-01-01']],
            (object) ['id' => 2, 'action' => 'updated', 'old_values' => ['status' => 'Terpakai', 'kondisi' => 'baru', 'jumlah_masak' => 0], 'new_values' => ['status' => 'Sedang Dimasak', 'kondisi' => 'kanisir', 'jumlah_masak' => 1]],
            (object) ['id' => 3, 'action' => 'updated', 'old_values' => ['status' => 'Sedang Dimasak', 'tanggal_digunakan' => '2026-01-01'], 'new_values' => ['status' => 'Terpakai', 'tanggal_digunakan' => '2026-02-01']],
        ];
        $candidates = $audit->candidates($logs);
        $this->assertSame(['kondisi' => 'baru', 'jumlah_masak' => 0], $audit->resolve($this->history('2026-01-01'), $candidates)['proposed']);
        $this->assertSame(['kondisi' => 'kanisir', 'jumlah_masak' => 1], $audit->resolve($this->history('2026-02-01'), $candidates)['proposed']);
    }

    public function test_missing_or_conflicting_evidence_is_not_guessed(): void
    {
        $audit = new TireCycleAudit;
        $history = $this->history('2026-01-01');
        $this->assertSame('unresolved', $audit->resolve($history, [])['status']);
        $values = ['mobil_id' => 1, 'tanggal_digunakan' => '2026-01-01', 'kondisi' => 'baru', 'jumlah_masak' => 0];
        $this->assertSame('unresolved', $audit->resolve($history, [
            ['values' => $values],
            ['values' => array_replace($values, ['kondisi' => 'kanisir', 'jumlah_masak' => 1])],
        ])['status']);
        $history->kondisi = 'kanisir';
        $this->assertSame('unresolved', $audit->resolve($history, [['values' => $values]])['status']);
    }

    public function test_reverse_replay_undoes_later_retread_and_recovers_unchanged_fields(): void
    {
        $audit = new TireCycleAudit;
        $logs = [
            (object) ['id' => 1, 'action' => 'updated', 'old_values' => ['status' => 'Stok'], 'new_values' => ['status' => 'Terpakai', 'mobil_id' => 1, 'tanggal_digunakan' => '2026-01-01']],
            (object) ['id' => 2, 'action' => 'updated', 'old_values' => ['status' => 'Terpakai'], 'new_values' => ['status' => 'Stok']],
            (object) ['id' => 3, 'action' => 'updated', 'old_values' => ['kondisi' => 'asli', 'jumlah_masak' => 0], 'new_values' => ['kondisi' => 'kanisir', 'jumlah_masak' => 1]],
        ];
        $candidates = $audit->candidates($logs, ['status' => 'Stok', 'kondisi' => 'kanisir', 'jumlah_masak' => 1]);
        $this->assertSame(['kondisi' => 'asli', 'jumlah_masak' => 0], $audit->resolve($this->history('2026-01-01'), $candidates)['proposed']);
    }

    public function test_utc_date_repair_requires_exact_audit_reference(): void
    {
        $audit = new TireCycleAudit;
        $history = $this->history('2026-04-17');
        $candidate = ['audit_id' => 5, 'values' => ['mobil_id' => 1, 'tanggal_digunakan' => '2026-04-18', 'tanggal_keluar' => '2026-04-17T17:00:00.000000Z', 'kondisi' => 'kanisir', 'jumlah_masak' => 1]];
        $this->assertSame('unresolved', $audit->resolve($history, [$candidate])['status']);
        $history->audit_log_id = 5;
        $result = $audit->resolve($history, [$candidate]);
        $this->assertSame('2026-04-18', $result['proposed']['tanggal_digunakan']);
        foreach ($result['proposed'] as $key => $value) {
            $history->$key = $value;
        }
        $this->assertSame('unchanged', $audit->resolve($history, [$candidate])['status']);
    }

    public function test_kanisir_purchased_with_zero_local_retreads_is_not_assumed_original(): void
    {
        $audit = new TireCycleAudit;
        $values = ['status' => 'Terpakai', 'mobil_id' => 1, 'tanggal_digunakan' => '2026-01-01', 'kondisi' => 'kanisir', 'jumlah_masak' => 0];
        $this->assertSame(['kondisi' => 'kanisir', 'jumlah_masak' => 0], $audit->resolve($this->history('2026-01-01'), $audit->candidates([], $values))['proposed']);
    }
}
