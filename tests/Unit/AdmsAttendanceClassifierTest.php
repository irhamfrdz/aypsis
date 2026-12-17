<?php

namespace Tests\Unit;

use App\Services\AdmsAttendanceClassifier;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AdmsAttendanceClassifierTest extends TestCase
{
    public function test_punches_are_classified_by_local_time_without_any_previous_attendance(): void
    {
        $classifier = new AdmsAttendanceClassifier;
        foreach ([
            '00:00:00' => 'lembur_pulang',
            '04:00:00' => 'lembur_pulang',
            '05:00:00' => 'lembur_pulang',
            '05:59:59' => 'lembur_pulang',
            '06:00:00' => 'Masuk',
            '09:00:00' => 'Masuk',
            '11:59:59' => 'Masuk',
            '12:00:00' => 'Pulang',
            '16:00:00' => 'Pulang',
            '17:59:59' => 'Pulang',
            '18:00:00' => 'lembur_masuk',
            '23:59:59' => 'lembur_masuk',
        ] as $clock => $expected) {
            $time = Carbon::parse('2026-12-17 '.$clock, 'Asia/Jakarta');
            foreach ([0, 1] as $state) {
                $this->assertSame($expected, $classifier->resolve('1653', $time, $state), $clock);
                $this->assertSame($expected, $classifier->resolve('other', $time, $state));
            }
        }
    }

    public function test_explicit_break_and_overtime_buttons_are_preserved(): void
    {
        $classifier = new AdmsAttendanceClassifier;
        foreach ([2 => 'istirahat_keluar', 3 => 'istirahat_masuk', 4 => 'lembur_masuk', 5 => 'lembur_pulang'] as $state => $expected) {
            $this->assertSame($expected, $classifier->resolve('1653', Carbon::parse('2026-12-17 16:00:00', 'Asia/Jakarta'), $state));
        }
    }

    public function test_timezone_conversion_does_not_change_the_original_scan_time(): void
    {
        $time = Carbon::parse('2026-12-17 21:00:00', 'UTC');
        $this->assertSame('lembur_pulang', (new AdmsAttendanceClassifier)->resolve('1653', $time, 0));
        $this->assertSame('2026-12-17 21:00:00 UTC', $time->format('Y-m-d H:i:s e'));
    }
}
