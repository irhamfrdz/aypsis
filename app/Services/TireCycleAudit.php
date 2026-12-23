<?php

namespace App\Services;

class TireCycleAudit
{
    /** Replay backwards so unchanged fields can be recovered from later old_values.
     * Current stock is an anchor; every intervening audited change is undone.
     */
    public function candidates(iterable $logs, array $current = []): array
    {
        $logs = is_array($logs) ? $logs : iterator_to_array($logs);
        $state = $current;
        $candidates = [];
        if (($current['status'] ?? null) === 'Terpakai') {
            $candidates[] = ['audit_id' => null, 'basis' => 'current_active_usage', 'values' => $current];
        }
        foreach (array_reverse($logs) as $log) {
            if (! in_array($log->action, ['created', 'updated', 'deleted'], true)) {
                continue;
            }
            $old = is_array($log->old_values) ? $log->old_values : [];
            $new = is_array($log->new_values) ? $log->new_values : [];
            $after = array_replace($state, $new);
            $before = array_replace($after, $old);
            // A newly introduced value has no proven value before this event.
            foreach (array_diff_key($new, $old) as $field => $value) {
                unset($before[$field]);
            }
            if ($log->action === 'created') {
                $before = [];
            }
            if (($before['status'] ?? null) === 'Terpakai' && (($after['status'] ?? null) !== 'Terpakai' || $log->action === 'deleted')) {
                $candidates[] = ['audit_id' => $log->id, 'basis' => 'before_return', 'values' => $before];
            }
            if (($after['status'] ?? null) === 'Terpakai' && ($before['status'] ?? null) !== 'Terpakai' && $log->action !== 'deleted') {
                $candidates[] = ['audit_id' => $log->id, 'basis' => 'usage_started', 'values' => $after];
            }
            $state = $before;
        }

        // The beginning of the stream may prove fields absent at its end, too.
        // Merge both directions at the same audit event, never across usages.
        $state = [];
        foreach ($logs as $log) {
            if (! in_array($log->action, ['created', 'updated', 'deleted'], true)) {
                continue;
            }
            $old = is_array($log->old_values) ? $log->old_values : [];
            $new = is_array($log->new_values) ? $log->new_values : [];
            $before = array_replace($state, $old);
            $after = $log->action === 'created' ? $new : array_replace($before, $new);
            foreach ($candidates as &$candidate) {
                if ($candidate['audit_id'] !== $log->id) {
                    continue;
                }
                $forward = $candidate['basis'] === 'before_return' ? $before : $after;
                foreach (array_intersect_key($forward, $candidate['values']) as $field => $value) {
                    if ($value !== null && $candidate['values'][$field] !== null
                        && (string) $value !== (string) $candidate['values'][$field]) {
                        $candidate['field_conflicts'][$field] = true;
                    }
                }
                if (isset($forward['nomor_seri'], $candidate['values']['nomor_seri'])
                    && trim($forward['nomor_seri']) !== trim($candidate['values']['nomor_seri'])) {
                    $candidate['serial_conflict'] = true;
                }
                foreach (['kondisi', 'jumlah_masak'] as $field) {
                    if (isset($forward[$field], $candidate['values'][$field])
                        && strtolower((string) $forward[$field]) !== strtolower((string) $candidate['values'][$field])) {
                        $candidate['conflict'] = true;
                    }
                }
                $candidate['values'] = array_replace($forward, $candidate['values']);
            }
            unset($candidate);
            $state = $log->action === 'deleted' ? [] : $after;
        }

        return $candidates;
    }

    public function date(mixed $value): string
    {
        if (! $value) {
            return '';
        }

        // Audit JSON serializes date casts in UTC; the application uses Jakarta.
        return \Carbon\CarbonImmutable::parse($value, 'Asia/Jakarta')->setTimezone('Asia/Jakarta')->toDateString();
    }

    public function resolve(object $history, array $candidates): array
    {
        $direct = array_values(array_filter($candidates, fn ($candidate) => ! empty($history->audit_log_id) && $candidate['audit_id'] === (int) $history->audit_log_id));
        if ($direct !== []) {
            $candidates = $direct;
        }
        $matches = [];
        foreach ($candidates as $candidate) {
            $v = $candidate['values'];
            $date = $v['tanggal_digunakan'] ?? $v['tanggal_keluar'] ?? '';
            $exactAudit = ! empty($history->audit_log_id) && ($candidate['audit_id'] ?? null) === (int) $history->audit_log_id;
            $legacyUtcDate = false;
            foreach (['tanggal_digunakan', 'tanggal_keluar'] as $field) {
                if ($exactAudit && ! empty($v[$field]) && $this->date($v[$field]) === $this->date($date)
                    && substr((string) $v[$field], 0, 10) === $this->date($history->tanggal_digunakan)) {
                    $legacyUtcDate = true;
                }
            }
            if ((! $legacyUtcDate && $this->date($date) !== $this->date($history->tanggal_digunakan))
                || (string) ($v['mobil_id'] ?? '') !== (string) $history->mobil_id
                || (string) ($v['alat_berat_id'] ?? '') !== (string) $history->alat_berat_id) {
                continue;
            }
            // A date/unit can be reused across retreads: never guess between cycles.
            if ($candidate['conflict'] ?? false) {
                return ['status' => 'unresolved', 'reason' => 'Audit chain has conflicting values'];
            }
            $condition = strtolower(trim($v['kondisi'] ?? ''));
            $cycle = $v['jumlah_masak'] ?? null;
            if ($condition === '' || $cycle === null || filter_var($cycle, FILTER_VALIDATE_INT) === false || (int) $cycle < 0) {
                return ['status' => 'unresolved', 'reason' => 'Incomplete audit snapshot'];
            }
            $values = ['kondisi' => $condition, 'jumlah_masak' => (int) $cycle];
            if ($legacyUtcDate && $this->date($date) !== $this->date($history->tanggal_digunakan)) {
                $values['tanggal_digunakan'] = $this->date($date);
            }
            $matches[] = $values;
        }
        $unique = array_values(array_unique(array_map('json_encode', $matches)));
        if (count($unique) !== 1) {
            return ['status' => 'unresolved', 'reason' => count($unique) ? 'Conflicting cycles on same date/unit' : 'No matching audit evidence'];
        }
        $proposed = json_decode($unique[0], true);
        if (($history->kondisi !== null && strtolower($history->kondisi) !== $proposed['kondisi'])
            || ($history->jumlah_masak !== null && (int) $history->jumlah_masak !== $proposed['jumlah_masak'])) {
            return ['status' => 'unresolved', 'reason' => 'Stored cycle conflicts with audit evidence'];
        }

        return ['status' => $history->kondisi !== null && $history->jumlah_masak !== null && ! isset($proposed['tanggal_digunakan']) ? 'unchanged' : 'repairable', 'proposed' => $proposed];
    }

    public function resolveSerial(object $history, array $candidates): array
    {
        if (trim($history->nomor_seri ?? '') !== '') {
            return ['status' => 'unchanged'];
        }
        $direct = array_values(array_filter($candidates, fn ($c) => ! empty($history->audit_log_id) && ($c['audit_id'] ?? null) === (int) $history->audit_log_id));
        $matches = [];
        foreach ($direct ?: $candidates as $c) {
            $v = $c['values'];
            $date = $v['tanggal_digunakan'] ?? $v['tanggal_keluar'] ?? '';
            $dateMatches = $this->date($date) === $this->date($history->tanggal_digunakan);
            // Accept legacy UTC truncation only with the same audit event.
            if ($direct !== []) {
                foreach (['tanggal_digunakan', 'tanggal_keluar'] as $field) {
                    if (! empty($v[$field]) && $this->date($v[$field]) === $this->date($date)
                        && substr((string) $v[$field], 0, 10) === $this->date($history->tanggal_digunakan)) {
                        $dateMatches = true;
                    }
                }
            }
            if (! $dateMatches || (string) ($v['mobil_id'] ?? '') !== (string) $history->mobil_id
                || (string) ($v['alat_berat_id'] ?? '') !== (string) $history->alat_berat_id) {
                continue;
            }
            if (($c['serial_conflict'] ?? false) || ($c['conflict'] ?? false) || trim($v['nomor_seri'] ?? '') === '') {
                return ['status' => 'unresolved', 'reason' => 'Incomplete or conflicting serial evidence'];
            }
            $matches[] = trim($v['nomor_seri']);
        }
        $matches = array_values(array_unique($matches));

        return count($matches) === 1
            ? ['status' => 'repairable', 'proposed' => ['nomor_seri' => $matches[0]]]
            : ['status' => 'unresolved', 'reason' => 'Missing or ambiguous usage/serial evidence'];
    }
}
