<?php

namespace App\Services;

use App\Helpers\AttendanceEventType;
use Carbon\CarbonInterface;

class AdmsAttendanceClassifier
{
    public function resolve(string $nik, CarbonInterface $time, int $state): string
    {
        return AttendanceEventType::fromMachineCode($state) ?? 'Masuk';
    }
}
