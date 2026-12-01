<?php

namespace Tests\Unit;

use App\Helpers\VoyageHelper;
use PHPUnit\Framework\TestCase;

class VoyageHelperTest extends TestCase
{
    public function test_matches_manifest_order_with_newest_year_first_and_dock_last(): void
    {
        $this->assertSame(
            ['SR20PJ26', 'SR19BJ26', 'SR17BJ26', 'SR02PJ26', 'SR17BJ25', 'DOCK'],
            VoyageHelper::newestFirst(['SR02PJ26', 'SR17BJ25', 'dock', 'SR19BJ26', 'SR17BJ26', 'SR20PJ26', 'AYP 0004632', ' sr17bj26 ', ''])
        );
    }
}
