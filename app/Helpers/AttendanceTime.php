<?php

namespace App\Helpers;

use Carbon\Carbon;
use DateTimeInterface;

class AttendanceTime
{
    public static function normalize(string|DateTimeInterface $time, string $type): Carbon
    {
        // Grace periods belong to schedule evaluation, never to the stored timestamp.
        return Carbon::parse($time);
    }
}
