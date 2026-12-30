<?php

namespace Tests\Feature;

use App\Http\Controllers\InvoiceAtbController;
use App\Models\InvoiceAtb;
use App\Models\HistoryKontainer;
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
        (require database_path('migrations/2026_12_04_140000_add_keterangan_to_invoice_atb_items.php'))->up();
        Schema::create('gudangs', function (Blueprint $table) {
            $table->id(); $table->string('nama_gudang'); $table->string('status');
        });
        foreach (['kontainers', 'stock_kontainers'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id(); $table->string('nomor_seri_gabungan'); $table->unsignedBigInteger('gudangs_id')->nullable(); $table->timestamps();
            });
        }
        Schema::create('history_kontainers', function (Blueprint $table) {
            $table->id(); $table->string('nomor_kontainer'); $table->string('tipe_kontainer');
            $table->string('jenis_kegiatan'); $table->date('tanggal_kegiatan');
            $table->unsignedBigInteger('asal_gudang_id')->nullable(); $table->unsignedBigInteger('gudang_id')->nullable();
            $table->text('keterangan')->nullable(); $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_04_130000_link_container_history_to_invoice_atbs.php'))->up();
        DB::table('gudangs')->insert([
            ['id' => 23, 'nama_gudang' => 'Gudang Pelabuhan Pinang', 'status' => 'aktif'],
            ['id' => 42, 'nama_gudang' => 'Depo Tanjung PInang', 'status' => 'aktif'],
        ]);
        foreach (['kontainers', 'stock_kontainers'] as $name) {
            DB::table($name)->insert(['nomor_seri_gabungan' => 'AYPU1234567', 'gudangs_id' => 23]);
        }
        HistoryKontainer::create([
            'nomor_kontainer' => 'AYPU1234567', 'tipe_kontainer' => 'kontainer', 'jenis_kegiatan' => 'Masuk',
            'tanggal_kegiatan' => '2026-12-01', 'gudang_id' => 23,
        ]);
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

    public function test_delivery_terminal_saves_all_containers_at_twenty_thousand_and_can_be_edited_and_printed(): void
    {
        $containers = array_map(fn ($index) => 'TEST'.str_pad($index, 7, '0', STR_PAD_LEFT), range(1, 55));
        DB::table('manifests')->insert(array_map(fn ($container) => [
            'nama_kapal' => 'KM UJI', 'no_voyage' => 'V3', 'nomor_kontainer' => $container,
        ], $containers));
        $controller = app(InvoiceAtbController::class);
        $payload = [
            'jenis_biaya' => 'delivery_terminal', 'nama_kapal' => 'km uji', 'no_voyage' => 'v3',
            'tanggal_transaksi' => '2026-12-30', 'penerima' => 'Terminal',
            'items' => array_map(fn ($container) => ['nomor_kontainer' => $container, 'harga_satuan' => '20000'], $containers),
        ];
        $response = $controller->store(Request::create('/', 'POST', $payload));
        $this->assertSame(route('invoice-atb.create'), $response->getTargetUrl());
        $invoice = InvoiceAtb::with('items')->sole();
        $this->assertSame('delivery_terminal', $invoice->jenis_biaya);
        $this->assertSame('KM UJI', $invoice->nama_kapal);
        $this->assertSame('V3', $invoice->no_voyage);
        $this->assertSame('1100000.00', $invoice->total);
        $this->assertCount(55, $invoice->items);
        $this->assertSame($containers, $invoice->items->pluck('nomor_kontainer')->all());
        foreach ($invoice->items as $item) {
            $this->assertSame('20000.00', $item->harga_satuan);
            $this->assertSame('20000.00', $item->subtotal);
            $this->assertSame('1.00', $item->jumlah);
        }
        $edit = $controller->edit($invoice);
        $this->assertSame('invoice-atb.form', $edit->name());
        $this->assertStringContainsString('Rincian Biaya Delivery Terminal per Kontainer', view('invoice-atb._buruh-items', $edit->getData())->render());
        $printed = $controller->print($invoice)->render();
        $this->assertStringContainsString('Biaya Delivery Terminal', $printed);
        $this->assertStringContainsString($containers[54], $printed);
        $payload['items'][0]['harga_satuan'] = '30000';
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $this->assertSame('1110000.00', $invoice->fresh()->total);
        $this->assertCount(55, $invoice->fresh()->items);
        $this->assertSame('30000.00', $invoice->fresh()->items->first()->harga_satuan);
    }

    public function test_forklift_saves_ship_manifest_description_and_cost_and_can_be_edited_and_printed(): void
    {
        $controller = app(InvoiceAtbController::class);
        $this->assertNotEmpty($controller->create(Request::create('/', 'GET', ['jenis_biaya' => 'forklift']))->getData()['buruhVoyages']);
        $payload = [
            'jenis_biaya' => 'forklift', 'nama_kapal' => 'KM UJI', 'no_voyage' => 'V1', 'tanggal_transaksi' => '2026-12-04',
            'items' => [['manifest_id' => 1, 'keterangan' => 'Bongkar barang forklift', 'harga_satuan' => 150000, 'jumlah' => 99]],
        ];
        $controller->store(Request::create('/', 'POST', $payload));
        $invoice = InvoiceAtb::with('items')->sole();
        $this->assertSame('KM UJI', $invoice->nama_kapal);
        $this->assertSame('V1', $invoice->no_voyage);
        $this->assertSame('150000.00', $invoice->total);
        $this->assertSame('BL-001', $invoice->items[0]->nomor_bl);
        $this->assertSame('AYPU1234567', $invoice->items[0]->nomor_kontainer);
        $this->assertSame('Bongkar barang forklift', $invoice->items[0]->keterangan);
        $this->assertSame('1.00', $invoice->items[0]->jumlah);
        $this->assertSame(0, HistoryKontainer::where('invoice_atb_id', $invoice->id)->count());
        $this->assertStringContainsString('Bongkar barang forklift', $controller->print($invoice)->render());
        $payload['items'] = [['manifest_id' => 2, 'keterangan' => 'Pindah barang', 'harga_satuan' => 200000]];
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $invoice->refresh()->load('items');
        $this->assertSame('BL-CARGO', $invoice->items[0]->nomor_bl);
        $this->assertSame('Pindah barang', $invoice->items[0]->keterangan);
        $this->assertSame('200000.00', $invoice->total);
        $payload['items'][0]['manifest_id'] = 3;
        $this->expectException(ValidationException::class);
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
    }

    public function test_tally_saves_ship_voyage_bl_and_container_with_quantity_and_unit_price(): void
    {
        $controller = app(InvoiceAtbController::class);
        $view = $controller->create(Request::create('/', 'GET', ['jenis_biaya' => 'tally']));
        $this->assertNotEmpty($view->getData()['buruhVoyages']);
        $payload = [
            'jenis_biaya' => 'tally', 'nama_kapal' => 'km uji', 'no_voyage' => 'v1', 'tanggal_transaksi' => '2026-12-04',
            'items' => [
                ['manifest_id' => 1, 'jumlah' => '2.50', 'satuan' => 'Ton', 'harga_satuan' => 100, 'nomor_bl' => 'PALSU'],
                ['manifest_id' => 2, 'jumlah' => 3, 'satuan' => 'Dokumen', 'harga_satuan' => 200],
            ],
        ];
        $controller->store(Request::create('/', 'POST', $payload));
        $invoice = InvoiceAtb::with('items')->sole();
        $this->assertSame('KM UJI', $invoice->nama_kapal);
        $this->assertSame('V1', $invoice->no_voyage);
        $this->assertSame('850.00', $invoice->total);
        $this->assertSame('BL-001', $invoice->items[0]->nomor_bl);
        $this->assertSame('AYPU1234567', $invoice->items[0]->nomor_kontainer);
        $this->assertSame('2.50', $invoice->items[0]->jumlah);
        $this->assertSame('Ton', $invoice->items[0]->satuan);
        $this->assertNull($invoice->items[0]->tanggal_kirim);
        $this->assertSame(0, HistoryKontainer::where('invoice_atb_id', $invoice->id)->count());
        $html = $controller->print($invoice)->render();
        foreach (['KM UJI', 'V1', 'BL-001', 'AYPU1234567', '850,00'] as $value) {
            $this->assertStringContainsString($value, $html);
        }
        $payload['items'] = [['manifest_id' => 2, 'jumlah' => 2, 'satuan' => 'BL', 'harga_satuan' => 300]];
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $invoice->refresh()->load('items');
        $this->assertCount(1, $invoice->items);
        $this->assertSame('BL-CARGO', $invoice->items[0]->nomor_bl);
        $this->assertSame('600.00', $invoice->total);
    }

    public function test_tally_rejects_bl_and_containers_from_other_voyages(): void
    {
        $payload = [
            'jenis_biaya' => 'tally', 'nama_kapal' => 'KM UJI', 'no_voyage' => 'V1', 'tanggal_transaksi' => '2026-12-04',
            'items' => [['manifest_id' => 3, 'jumlah' => 1, 'harga_satuan' => 100]],
        ];
        $this->expectException(ValidationException::class);
        app(InvoiceAtbController::class)->store(Request::create('/', 'POST', $payload));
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
        $movement = HistoryKontainer::where('invoice_atb_id', $invoice->id)->sole();
        $this->assertSame('2026-12-03', $movement->tanggal_kegiatan->format('Y-m-d'));
        $this->assertEquals(23, $movement->asal_gudang_id);
        $this->assertEquals(42, $movement->gudang_id);
        $this->assertStringContainsString($invoice->nomor_invoice, $movement->keterangan);
        $this->assertEquals(42, DB::table('kontainers')->value('gudangs_id'));
        $this->assertEquals(42, DB::table('stock_kontainers')->value('gudangs_id'));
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
        $this->assertSame(0, HistoryKontainer::where('invoice_atb_id', $invoice->id)->count());
        $this->assertEquals(23, DB::table('kontainers')->value('gudangs_id'));
        $this->assertEquals(23, DB::table('stock_kontainers')->value('gudangs_id'));
    }

    public function test_repeated_details_and_edits_do_not_duplicate_history_and_deletion_restores_location(): void
    {
        $controller = app(InvoiceAtbController::class);
        $payload = $this->payload();
        $payload['items'] = [$payload['items'][0], $payload['items'][0]];
        $controller->store(Request::create('/', 'POST', $payload));
        $invoice = InvoiceAtb::sole();
        $movement = HistoryKontainer::where('invoice_atb_id', $invoice->id)->sole();
        $payload['items'][0]['harga_satuan'] = 100;
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $this->assertSame($movement->id, HistoryKontainer::where('invoice_atb_id', $invoice->id)->sole()->id);
        $payload['items'][0]['tanggal_kirim'] = '2026-12-05';
        $payload['items'] = [$payload['items'][0]];
        $controller->update(Request::create('/', 'PUT', $payload), $invoice);
        $this->assertSame('2026-12-05', HistoryKontainer::where('invoice_atb_id', $invoice->id)->sole()->tanggal_kegiatan->format('Y-m-d'));
        $controller->destroy($invoice);
        $this->assertSame(1, HistoryKontainer::count());
        $this->assertEquals(23, DB::table('kontainers')->value('gudangs_id'));
        $this->assertEquals(23, DB::table('stock_kontainers')->value('gudangs_id'));
    }

    public function test_backdated_delivery_does_not_override_a_more_recent_movement(): void
    {
        HistoryKontainer::create([
            'nomor_kontainer' => 'AYPU1234567', 'tipe_kontainer' => 'kontainer', 'jenis_kegiatan' => 'Masuk',
            'tanggal_kegiatan' => '2026-12-10', 'gudang_id' => 23,
        ]);
        app(InvoiceAtbController::class)->store(Request::create('/', 'POST', $this->payload()));
        $this->assertEquals(42, HistoryKontainer::whereNotNull('invoice_atb_id')->sole()->gudang_id);
        $this->assertEquals(23, DB::table('kontainers')->value('gudangs_id'));
        $this->assertEquals(23, DB::table('stock_kontainers')->value('gudangs_id'));
    }

    public function test_missing_depot_rolls_back_the_invoice_and_cargo_only_needs_no_container_movement(): void
    {
        DB::table('gudangs')->where('id', 42)->update(['status' => 'nonaktif']);
        try {
            app(InvoiceAtbController::class)->store(Request::create('/', 'POST', $this->payload()));
            $this->fail('An unavailable destination must roll back the invoice.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }
        $this->assertSame(0, InvoiceAtb::count());
        $this->assertSame(0, DB::table('invoice_atb_items')->count());
        $this->assertSame(1, HistoryKontainer::count());
        $this->assertEquals(23, DB::table('kontainers')->value('gudangs_id'));
        $payload = $this->payload();
        $payload['items'] = [$payload['items'][1]];
        app(InvoiceAtbController::class)->store(Request::create('/', 'POST', $payload));
        $this->assertSame(1, InvoiceAtb::count());
        $this->assertSame(1, HistoryKontainer::count());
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
