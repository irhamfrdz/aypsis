<?php

namespace Tests\Feature;

use App\Models\InvoiceAtb;
use App\Models\InvoiceAtbItem;
use Tests\TestCase;

class InvoiceAtbPelindoPrintTest extends TestCase
{
    public function test_print_uses_saved_rc_days_rates_and_totals_and_escapes_notes(): void
    {
        $invoice = new InvoiceAtb([
            'nomor_invoice' => 'IATB-UJI', 'jenis_biaya' => 'pelindo',
            'tanggal_transaksi' => '2026-12-04', 'total' => 40000,
            'catatan' => '<script>alert(1)</script>',
            'pelindo_data' => [
                'calculated' => ['pelindo_biaya_admin_nota' => 10000, 'pelindo_biaya_kebersihan' => 0],
                'details' => [[
                    'nama_kapal' => 'KM UJI', 'no_voyage' => 'V001JP', 'lokasi' => 'Tanjung Pinang',
                    'jenis_tagihan' => 'RC', 'jumlah' => 3, 'biaya' => '30000.00',
                    'ukuran' => '20', 'status_kontainer' => 'full',
                    'rc' => ['nomor_kontainer' => 'AYPU1234567', 'sumber_tarif' => 'masa 2', 'hari' => 3, 'tarif' => '10000.00'],
                ]],
            ],
        ]);
        $html = view('invoice-atb.print-pelindo', compact('invoice'))->render();
        foreach (['TAGIHAN PELINDO', 'KM UJI', 'V001JP', 'AYPU1234567', '3 hari', '10.000,00', '30.000,00', '40.000,00'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('90.000,00', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_print_supports_invoices_without_saved_pelindo_details(): void
    {
        $invoice = new InvoiceAtb(['nomor_invoice' => 'IATB-LAMA', 'total' => 25000]);
        $invoice->setRelation('items', collect([new InvoiceAtbItem([
            'uraian' => 'Tagihan Pelindo lama', 'jumlah' => 1, 'harga_satuan' => 25000, 'subtotal' => 25000,
        ])]));
        $html = view('invoice-atb.print-pelindo', compact('invoice'))->render();
        $this->assertStringContainsString('Tagihan Pelindo lama', $html);
        $this->assertStringContainsString('25.000,00', $html);
    }

    public function test_print_shows_masa_three_as_days_without_multiplying_total_twice(): void
    {
        $invoice = new InvoiceAtb([
            'nomor_invoice' => 'IATB-MASA3', 'jenis_biaya' => 'pelindo', 'total' => 60000,
            'pelindo_data' => [
                'calculated' => [],
                'details' => [[
                    'nama_kapal' => 'KM UJI', 'no_voyage' => 'V001JP', 'lokasi' => 'Tanjung Pinang',
                    'jenis_tagihan' => 'RC', 'jumlah' => 3, 'biaya' => '60000.00',
                    'ukuran' => '40', 'status_kontainer' => 'full',
                    'rc' => ['nomor_kontainer' => 'AYPU1234567', 'sumber_tarif' => 'masa 3', 'hari' => 3, 'tarif' => '20000.00'],
                ]],
            ],
        ]);
        $html = view('invoice-atb.print-pelindo', compact('invoice'))->render();
        foreach (['masa 3', '3 hari', '20.000,00', '60.000,00'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('180.000,00', $html);
    }
}
