<?php

namespace Tests\Feature;

use App\Models\MasterRumusBpjs;
use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class BpjsFormulaDisplayTest extends TestCase
{
    public function test_jamsostek_discount_control_targets_all_records_in_each_shared_row(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1, 'username' => 'admin']));
        $records = collect(['CREW', 'KANTOR', 'TRANSFER'])->flatMap(function ($type, $index) {
            return collect(['BPU A', 'BPU B'])->map(fn ($group, $offset) => (new MasterRumusBpjs)->forceFill([
                'id' => $index * 2 + $offset + 1, 'jenis' => 'jamsostek', 'group_name' => $group,
                'tipe' => $type, 'diskon_status' => 'ada', 'diskon_tipe' => 'persen', 'diskon_nilai' => 50,
            ]));
        });
        $source = file_get_contents(resource_path('views/master/rumus-bpjs/index.blade.php'));
        $start = strrpos(substr($source, 0, strpos($source, '$groupRows =')), '@php');
        $end = strpos($source, '<div id="createModal"');
        $html = Blade::render(substr($source, $start, $end - $start), ['rumusJkn' => collect(), 'rumusJamsostek' => $records]);

        $this->assertSame(2, substr_count($html, 'id="diskon-cell-'));
        $this->assertStringContainsString("handleTableDiskonStatusChange(this, '1,2')", $html);
        $this->assertStringContainsString("handleTableDiskonStatusChange(this, '3,4,5,6')", $html);
        $this->assertStringContainsString("handleTableDiskonValueChange(this, '3,4,5,6')", $html);
        $this->assertStringContainsString("handleTableDiskonTipeChange(this, '3,4,5,6')", $html);
        foreach (['1,2', '3,4,5,6'] as $ids) {
            $this->assertStringContainsString('data-ids="'.$ids.'"', $html);
            $this->assertStringContainsString('name="ids" value="'.$ids.'"', $html);
        }
        $this->assertStringNotContainsString('Pengaturan per tipe', $html);
    }

    public function test_shared_formula_renders_once_with_shared_edit_and_delete_targets(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1, 'username' => 'admin']));
        $types = ['TUNAI', 'HARIAN', 'KANTOR', 'NON KARY-UMKM KIS', 'LAPANGAN', 'TRANSFER'];
        $records = collect($types)->map(fn ($type, $index) => (new MasterRumusBpjs)->forceFill([
            'id' => $index + 1, 'jenis' => 'jkn', 'group_name' => 'JKN-KIS', 'tipe' => $type,
            'tunjangan_persen' => '4.00', 'hutang_persen' => '1.00', 'biaya_persen' => '0',
        ]));
        $source = file_get_contents(resource_path('views/master/rumus-bpjs/index.blade.php'));
        $start = strrpos(substr($source, 0, strpos($source, '$groupRows =')), '@php');
        $end = strpos($source, '<div id="createModal"');
        $source = substr($source, $start, $end - $start);
        $html = Blade::render($source, ['rumusJkn' => $records, 'rumusJamsostek' => collect()]);

        $this->assertSame(1, substr_count($html, '4.00%'));
        $this->assertStringContainsString(implode(', ', $types), $html);
        $this->assertStringContainsString('data-ids="1,2,3,4,5,6"', $html);
        $this->assertStringContainsString('name="ids" value="1,2,3,4,5,6"', $html);
        $this->assertStringContainsString('data-shared="1"', $html);
        $this->assertStringNotContainsString('Pengaturan per tipe', $html);
    }
}
