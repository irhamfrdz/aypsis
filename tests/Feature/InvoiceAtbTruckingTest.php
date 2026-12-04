<?php

namespace Tests\Feature;

use App\Http\Controllers\InvoiceAtbController;
use App\Models\InvoiceAtb;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvoiceAtbTruckingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('no_voyage');
            $table->string('nomor_bl')->nullable();
            $table->string('nomor_kontainer')->nullable();
        });
        Schema::create('invoice_atbs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_invoice');
            $table->string('jenis_biaya');
            $table->string('nama_kapal')->nullable();
            $table->string('no_voyage')->nullable();
            $table->date('tanggal_transaksi');
            $table->string('penerima')->nullable();
            $table->string('referensi')->nullable();
            $table->text('catatan')->nullable();
            $table->json('pelindo_data')->nullable();
            $table->unsignedBigInteger('pranota_atb_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status');
            $table->decimal('total', 15, 2);
            $table->timestamps();
        });
        Schema::create('invoice_atb_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_atb_id');
            $table->string('uraian');
            $table->decimal('jumlah', 12, 2);
            $table->string('satuan');
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_04_120000_add_trucking_fields_to_invoice_atb_items.php'))->up();
        DB::table('manifests')->insert([
            ['id' => 1, 'nama_kapal' => 'KM. UJI', 'no_voyage' => ' v1 ', 'nomor_bl' => 'BL-001', 'nomor_kontainer' => 'AYPU1234567'],
            ['id' => 2, 'nama_kapal' => 'KM UJI', 'no_voyage' => 'V1', 'nomor_bl' => 'BL-CARGO', 'nomor_kontainer' => null],
            ['id' => 3, 'nama_kapal' => 'KM UJI', 'no_voyage' => 'V2', 'nomor_bl' => 'BL-OTHER', 'nomor_kontainer' => 'OTHER'],
            ['id' => 4, 'nama_kapal' => 'KM LAIN', 'no_voyage' => 'V1', 'nomor_bl' => 'BL-SHIP', 'nomor_kontainer' => 'OTHER'],
            ['id' => 5, 'nama_kapal' => 'KM UJI', 'no_voyage' => 'V1', 'nomor_bl' => null, 'nomor_kontainer' => null],
        ]);
    }

    private function payload(): array
    {
        return [
            'jenis_biaya' => 'trucking', 'nama_kapal' => 'km uji', 'no_voyage' => 'v1', 'tanggal_transaksi' => '2026-12-04',
            'items' => [
                ['manifest_id' => 1, 'tanggal_kirim' => '2026-12-03', 'harga_satuan' => '150000.25', 'jumlah' => 99, 'nomor_bl' => 'PALSU'],
                ['manifest_id' => 2, 'tanggal_kirim' => '2026-12-04', 'harga_satuan' => '200000.50'],
            ],
        ];
    }

    public function test_ship_and_voyage_limit_available_bl_and_containers(): void
    {
        $controller = app(InvoiceAtbController::class);
        $response = $controller->truckingManifests(Request::create('/', 'GET', ['nama_kapal' => 'km uji', 'no_voyage' => 'v1']));
        $this->assertEqualsCanonicalizing([1, 2], array_column($response->getData(true), 'id'));
        $view = $controller->create(Request::create('/', 'GET', ['jenis_biaya' => 'trucking']));
        $this->assertNotEmpty($view->getData()['buruhVoyages']);
    }

    public function test_create_update_and_print_preserve_trucking_fields_and_calculate_each_delivery_once(): void
    {
        $controller = app(InvoiceAtbController::class);
        $response = $controller->store(Request::create('/', 'POST', $this->payload()));
        $this->assertSame(route('invoice-atb.create'), $response->getTargetUrl());
        $invoice = InvoiceAtb::with('items')->sole();
        $this->assertSame('KM UJI', $invoice->nama_kapal);
        $this->assertSame('V1', $invoice->no_voyage);
        $this->assertSame('350000.75', $invoice->total);
        $this->assertSame('BL-001', $invoice->items[0]->nomor_bl);
        $this->assertSame('AYPU1234567', $invoice->items[0]->nomor_kontainer);
        $this->assertSame('1.00', $invoice->items[0]->jumlah);
        $this->assertSame('2026-12-03', $invoice->items[0]->tanggal_kirim->format('Y-m-d'));
        DB::table('manifests')->where('id', 1)->update(['nomor_bl' => 'BL-CHANGED']);
        $html = $controller->print($invoice)->render();
        $this->assertStringContainsString('BL-001', $html);
        $this->assertStringNotContainsString('BL-CHANGED', $html);
        $this->assertStringContainsString('03/12/2026', $html);
        $this->assertStringContainsString('350.000,75', $html);

        $payload = $this->payload();
        $payload['items'] = [['manifest_id' => 2, 'tanggal_kirim' => '2026-12-05', 'harga_satuan' => 300000]];
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $invoice->refresh()->load('items');
        $this->assertCount(1, $invoice->items);
        $this->assertSame('300000.00', $invoice->total);
        $this->assertSame('2026-12-05', $invoice->items[0]->tanggal_kirim->format('Y-m-d'));
        $this->assertSame('BL-CARGO', $invoice->items[0]->nomor_bl);
    }

    public function test_invalid_manifest_dates_and_prices_cannot_be_saved(): void
    {
        $cases = [
            ['manifest_id' => 3], ['manifest_id' => 4], ['manifest_id' => 5], ['manifest_id' => 999],
            ['tanggal_kirim' => ''], ['tanggal_kirim' => '2026-02-30'], ['harga_satuan' => -1],
        ];
        foreach ($cases as $change) {
            $payload = $this->payload();
            $payload['items'] = [array_replace($payload['items'][0], $change)];
            try {
                app(InvoiceAtbController::class)->store(Request::create('/', 'POST', $payload));
                $this->fail('Invalid trucking details must be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('items.0.'.array_key_first($change), $e->errors());
            }
        }
        $this->assertSame(0, InvoiceAtb::count());
    }
}
