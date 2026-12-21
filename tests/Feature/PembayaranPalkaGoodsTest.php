<?php

namespace Tests\Feature;

use App\Models\PembayaranAktivitasLain;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PembayaranPalkaGoodsTest extends TestCase
{
    public function test_palka_requires_one_of_the_two_goods_in_both_save_actions(): void
    {
        $source = file_get_contents(app_path('Http/Controllers/PembayaranAktivitasLainController.php'));
        preg_match_all("/'jenis_barang_palka' => '([^']+)'/", $source, $matches);
        $this->assertCount(2, $matches[1]);
        foreach ($matches[1] as $rule) {
            foreach (['PALKA', 'GENERAL'] as $goods) {
                $this->assertFalse(Validator::make(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'jenis_barang_palka' => $goods], ['jenis_barang_palka' => $rule])->fails());
            }
            foreach ([null, 'LAINNYA'] as $goods) {
                $this->assertTrue(Validator::make(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'jenis_barang_palka' => $goods], ['jenis_barang_palka' => $rule])->fails());
            }
            $this->assertSame([], Validator::make(['jenis_aktivitas' => 'Pembayaran Kapal', 'jenis_barang_palka' => 'PALKA'], ['jenis_barang_palka' => $rule])->validated());
        }
    }

    public function test_edit_form_keeps_selected_goods_and_other_activities_disable_the_field(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $payment = (new PembayaranAktivitasLain)->forceFill(['jenis_aktivitas' => 'Pembayaran Pengantaran Palka', 'jenis_barang_palka' => 'GENERAL']);
        $html = view('pembayaran-aktivitas-lain._barang-palka', compact('payment'))->render();
        $this->assertStringContainsString('value="GENERAL" selected', $html);
        $this->assertStringNotContainsString(' disabled', $html);
        $html = view('pembayaran-aktivitas-lain._barang-palka', ['payment' => null])->render();
        $this->assertStringContainsString(' disabled', $html);
    }
}
