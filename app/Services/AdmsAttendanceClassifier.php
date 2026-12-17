<?php

namespace App\Services;

use App\Helpers\AttendanceEventType;
use Carbon\CarbonInterface;

class AdmsAttendanceClassifier
{
    public function resolve(string $nik, CarbonInterface $time, int $state): string
    {
        $type = AttendanceEventType::fromMachineCode($state) ?? 'Masuk';
        // Preserve explicit break and overtime selections on the machine.
        if (! in_array($state, [0, 1], true)) {
            return $type;
        }

        // Classify each punch independently. Missing earlier scans must stay missing.
        // The early-morning window includes the general 05:00 overtime checkout.
        $hour = $time->copy()->setTimezone('Asia/Jakarta')->hour;

        return match (true) {
            $hour < 6 => 'lembur_pulang',
            $hour < 12 => 'Masuk',
            $hour < 18 => 'Pulang',
            default => 'lembur_masuk',
        };
    }
}
