<?php

namespace Tests\Unit;

use App\Services\AdmsAttendanceClassifier;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AdmsAttendanceClassifierTest extends TestCase
{
    public function test_source_selection_is_preserved_at_every_hour(): void
    {
        $classifier = new AdmsAttendanceClassifier;
        foreach (['05:00', '07:00', '09:50', '14:00', '18:00', '19:00', '23:00'] as $clock) {
            $at = Carbon::parse('2026-12-17 '.$clock, 'Asia/Jakarta');
            $this->assertSame('Masuk', $classifier->resolve('1653', $at, 0));
            $this->assertSame('Pulang', $classifier->resolve('1653', $at, 1));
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
        $this->assertSame('Masuk', (new AdmsAttendanceClassifier)->resolve('1653', $time, 0));
        $this->assertSame('2026-12-17 21:00:00 UTC', $time->format('Y-m-d H:i:s e'));
    }
}
