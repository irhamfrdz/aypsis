<?php

namespace Tests\Unit;

use App\Services\AmprahanCategoryService;
use PHPUnit\Framework\TestCase;

class AmprahanCategoryTest extends TestCase
{
    public function test_service_names_take_precedence_and_ambiguous_names_remain_unclassified(): void
    {
        foreach ([
            'BAN WINDFORCE 295/80R' => 'ban-velg',
            'BAN DALAM LWS 1000.20' => 'ban-velg',
            'TAMBAL BAN' => 'jasa-perbaikan',
            'BONGKAR PASANG BAN' => 'jasa-perbaikan',
            'LAMPU LOADING' => 'kelistrikan',
            'SOCKET KABEL JANTAN + BETINA' => 'kelistrikan',
            'FILTER OLI' => 'mesin-filter',
            'OLI MESIN' => 'oli-pelumas',
            'BARANG TIDAK DIKENAL' => null,
        ] as $name => $category) {
            $this->assertSame($category, AmprahanCategoryService::suggest($name), $name);
        }
    }
}
