<?php

namespace App\Helpers;

use App\Models\Karyawan;

class AttendanceNik
{
    /** Convert the A-prefixed employee NIK back to its fingerprint machine PIN. */
    public static function machinePin(string $nik): string
    {
        $pin = trim($nik);
        if (preg_match(Karyawan::NIK_PATTERN, strtoupper($pin))) {
            $pin = substr($pin, 1);
        }

        return ltrim($pin, '0') ?: '0';
    }

    public static function resolve(string $raw, ?array $employees = null): string
    {
        $nik = trim($raw);
        if (is_numeric($nik)) {
            $nik = str_pad($nik, 4, '0', STR_PAD_LEFT);
        }

        $aliases = Karyawan::nikAliases($nik);
        if (count($aliases) === 1) {
            return $nik;
        }

        $employees ??= Karyawan::whereIn('nik', $aliases)->pluck('id', 'nik')->all();
        foreach ($aliases as $alias) {
            if (isset($employees[$alias])) {
                return $alias;
            }
        }

        return $nik;
    }
}
