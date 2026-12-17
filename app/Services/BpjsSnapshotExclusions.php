<?php

namespace App\Services;

class BpjsSnapshotExclusions
{
    public static function forNewEmployees(array $snapshot, array $masters, array $savedEmployees): array
    {
        $masters = array_column($masters, null, 'id');

        return array_map(function (array $formula) use ($masters, $savedEmployees) {
            $master = $masters[$formula['id'] ?? 0] ?? null;
            if ($master === null) {
                return $formula;
            }

            // Saved participants retain their historical exclusions; additions use the master.
            $historical = array_intersect($formula['diskon_pengecualian'] ?? [], $savedEmployees);
            $latest = array_diff($master['diskon_pengecualian'] ?? [], $savedEmployees);
            $formula['diskon_pengecualian'] = array_values(array_unique(array_merge($historical, $latest)));

            return $formula;
        }, $snapshot);
    }
}
