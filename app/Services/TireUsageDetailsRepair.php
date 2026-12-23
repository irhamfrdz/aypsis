<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TireUsageDetailsRepair
{
    public const FIELDS = ['nama_ban', 'merk', 'ukuran', 'nomor_seri', 'nomor_bukti_pakai', 'penerima_id', 'penerima_name', 'unit_name', 'keterangan'];

    private function label(string $table, mixed $id, string $field): mixed
    {
        return $id && Schema::hasTable($table) ? DB::table($table)->where('id', $id)->value($field) : null;
    }

    public function resolve(TireCycleAudit $audit, object $history, array $candidates): array
    {
        foreach ($candidates as &$candidate) {
            $v = &$candidate['values'];
            $v['nama_ban'] = $this->label('nama_stock_bans', $v['nama_stock_ban_id'] ?? null, 'nama');
            $receiverId = $history->penerima_id ?? ($v['penerima_id'] ?? null);
            $v['penerima_name'] = $this->label('karyawans', $receiverId, 'nama_lengkap') ?: ($v['penerima_manual'] ?? null);
            if (! empty($history->penerima_id) && ! empty($v['penerima_id']) && (string) $history->penerima_id !== (string) $v['penerima_id']) {
                $candidate['field_conflicts']['penerima_name'] = true;
            }
            $v['unit_name'] = ! empty($v['mobil_id'])
                ? ($this->label('mobils', $v['mobil_id'], 'nomor_polisi') ?: $this->label('mobils', $v['mobil_id'], 'no_kir'))
                : $this->label('alat_berats', $v['alat_berat_id'] ?? null, 'nama');
            unset($v);
        }
        unset($candidate);
        $proposed = [];
        $unresolved = [];
        foreach (self::FIELDS as $field) {
            if (trim((string) ($history->$field ?? '')) !== '') {
                continue;
            }
            $probe = clone $history;
            $probe->nomor_seri = null;
            $projected = [];
            foreach ($candidates as $candidate) {
                $candidate['values']['nomor_seri'] = isset($candidate['values'][$field]) ? (string) $candidate['values'][$field] : null;
                $candidate['serial_conflict'] = $candidate['field_conflicts'][$field] ?? false;
                $projected[] = $candidate;
            }
            $result = $audit->resolveSerial($probe, $projected);
            if ($result['status'] === 'repairable') {
                $value = $result['proposed']['nomor_seri'];
                if ($field === 'penerima_id' && (! ctype_digit($value) || (int) $value < 1)) {
                    $unresolved[$field] = 'Invalid receiver ID';

                    continue;
                }
                $proposed[$field] = $field === 'penerima_id' ? (int) $value : $value;
            } else {
                $unresolved[$field] = $result['reason'] ?? 'No evidence';
            }
        }

        return ['status' => $proposed !== [] ? 'repairable' : ($unresolved !== [] ? 'unresolved' : 'unchanged'), 'proposed' => $proposed, 'unresolved_fields' => $unresolved];
    }
}
