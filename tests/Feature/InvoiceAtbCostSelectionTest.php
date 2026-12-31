<?php

namespace Tests\Feature;

use App\Http\Controllers\InvoiceAtbController;
use App\Models\InvoiceAtb;
use App\Services\CoaTransactionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceAtbCostSelectionTest extends TestCase
{
    public function test_stripping_uses_containers_from_the_selected_ship_and_voyage(): void
    {
        Schema::create('manifests', function (Blueprint $table) {
            $table->id(); $table->string('nama_kapal'); $table->string('no_voyage'); $table->string('nomor_kontainer');
        });
        try {
            DB::table('manifests')->insert([
                ['nama_kapal' => 'TEST', 'no_voyage' => 'V1', 'nomor_kontainer' => 'ABCD1234567'],
                ['nama_kapal' => 'TEST', 'no_voyage' => 'V2', 'nomor_kontainer' => 'OTHER1234567'],
            ]);
            $controller = new InvoiceAtbController;
            $request = Request::create('/', 'POST', [
                'jenis_biaya' => 'stripping', 'nama_kapal' => 'test', 'no_voyage' => 'v1',
                'tanggal_transaksi' => '2026-12-31',
                'items' => [['nomor_kontainer' => 'abcd-1234567', 'harga_satuan' => '25000']],
            ]);
            $method = new \ReflectionMethod($controller, 'validated');
            $data = $method->invoke($controller, $request);
            $this->assertSame('TEST', $data['nama_kapal']);
            $this->assertSame('V1', $data['no_voyage']);
            $this->assertSame('ABCD1234567', $data['items'][0]['nomor_kontainer']);
            $this->assertSame('ABCD1234567', $data['items'][0]['uraian']);
            $this->assertSame('Kontainer', $data['items'][0]['satuan']);
            $this->assertSame(1, $data['items'][0]['jumlah']);
            $request->merge(['items' => [['nomor_kontainer' => 'OTHER1234567', 'harga_satuan' => 25000]]]);
            $this->expectException(\Illuminate\Validation\ValidationException::class);
            $method->invoke($controller, $request);
        } finally {
            Schema::dropIfExists('manifests');
        }
    }

    public function test_delivery_terminal_accepts_all_voyage_containers_and_rejects_other_voyages(): void
    {
        Schema::create('manifests', function (Blueprint $table) {
            $table->id(); $table->string('nama_kapal'); $table->string('no_voyage'); $table->string('nomor_kontainer');
        });
        try {
            $containers = array_map(fn ($index) => 'ABCD'.str_pad($index, 7, '0', STR_PAD_LEFT), range(1, 55));
            DB::table('manifests')->insert(array_map(fn ($container) => [
                'nama_kapal' => 'TEST', 'no_voyage' => 'V1', 'nomor_kontainer' => $container,
            ], $containers));
            DB::table('manifests')->insert(['nama_kapal' => 'TEST', 'no_voyage' => 'V2', 'nomor_kontainer' => 'OTHER1234567']);
            $controller = new InvoiceAtbController;
            $options = $controller->buruhContainers(Request::create('/', 'GET', ['nama_kapal' => 'test', 'no_voyage' => 'v1']));
            $this->assertSame($containers, $options->getData(true));
            $request = Request::create('/', 'POST', [
                'jenis_biaya' => 'delivery_terminal', 'nama_kapal' => 'test', 'no_voyage' => 'v1',
                'tanggal_transaksi' => '2026-12-30',
                'items' => array_map(fn ($container) => ['nomor_kontainer' => $container, 'harga_satuan' => '25000'], $containers),
            ]);
            $method = new \ReflectionMethod($controller, 'validated');
            $data = $method->invoke($controller, $request);
            $this->assertCount(55, $data['items']);
            $this->assertSame('TEST', $data['nama_kapal']);
            $this->assertSame('V1', $data['no_voyage']);
            $this->assertSame($containers[0], $data['items'][0]['nomor_kontainer']);
            $this->assertSame($containers[0], $data['items'][0]['uraian']);
            $this->assertSame(1, $data['items'][0]['jumlah']);
            $this->assertSame('Kontainer', $data['items'][0]['satuan']);
            foreach ([$containers[0], 'OTHER1234567'] as $invalid) {
                $request->merge(['items' => [
                    ['nomor_kontainer' => $containers[0], 'harga_satuan' => 100],
                    ['nomor_kontainer' => $invalid, 'harga_satuan' => 100],
                ]]);
                try {
                    $method->invoke($controller, $request);
                    $this->fail('Duplicate containers or containers from another voyage must be rejected.');
                } catch (\Illuminate\Validation\ValidationException $e) {
                    $this->assertArrayHasKey('items.1.nomor_kontainer', $e->errors());
                }
            }
        } finally {
            Schema::dropIfExists('manifests');
        }
    }

    public function test_pranota_total_comes_from_invoices_and_duplicate_submission_is_rejected(): void
    {
        Schema::create('invoice_atbs', function (Blueprint $table) {
            $table->id(); $table->string('nomor_invoice'); $table->decimal('total', 15, 2);
            $table->string('status'); $table->unsignedBigInteger('pranota_atb_id')->nullable(); $table->timestamps();
        });
        Schema::create('pranota_atbs', function (Blueprint $table) {
            $table->id(); $table->string('nomor_pranota')->unique(); $table->date('tanggal');
            $table->text('catatan')->nullable(); $table->decimal('total', 15, 2); $table->string('status');
            $table->unsignedBigInteger('created_by')->nullable(); $table->timestamps();
        });
        try {
            \Illuminate\Support\Facades\DB::table('invoice_atbs')->insert([
                ['id' => 1, 'nomor_invoice' => 'IATB-1', 'total' => '100.25', 'status' => 'terbit'],
                ['id' => 2, 'nomor_invoice' => 'IATB-2', 'total' => '200.50', 'status' => 'terbit'],
            ]);
            $controller = new InvoiceAtbController;
            $request = Request::create('/', 'POST', ['invoice_ids' => [1, 2], 'tanggal' => '2026-12-03', 'total' => 1]);
            $controller->storePranota($request);
            $pranota = \App\Models\PranotaAtb::sole();
            $this->assertSame('300.75', $pranota->total);
            $this->assertSame('belum_dibayar', $pranota->status);
            $this->assertSame(2, InvoiceAtb::where('pranota_atb_id', $pranota->id)->count());
            try {
                $controller->storePranota($request);
                $this->fail('Invoices already in a pranota must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('invoice_ids', $e->errors());
            }
            $this->assertSame(1, \App\Models\PranotaAtb::count());
        } finally {
            Schema::dropIfExists('invoice_atbs');
            Schema::dropIfExists('pranota_atbs');
        }
    }

    public function test_repair_units_keep_mobile_and_heavy_equipment_ids_separate(): void
    {
        Schema::create('mobils', function (Blueprint $table) { $table->id(); $table->string('kode_no'); $table->string('nomor_polisi'); });
        Schema::create('alat_berats', function (Blueprint $table) { $table->id(); $table->string('kode_alat'); $table->string('nama'); });
        try {
            \Illuminate\Support\Facades\DB::table('mobils')->insert(['id' => 1, 'kode_no' => 'M1', 'nomor_polisi' => 'B1234']);
            \Illuminate\Support\Facades\DB::table('alat_berats')->insert(['id' => 1, 'kode_alat' => 'A1', 'nama' => 'Forklift']);
            $request = Request::create('/', 'POST', ['items' => [
                ['unit' => 'mobil:1', 'harga_satuan' => 100000, 'catatan_perbaikan' => 'Ganti oli'],
                ['unit' => 'alat_berat:1', 'harga_satuan' => 200000],
            ]]);
            $method = new \ReflectionMethod(InvoiceAtbController::class, 'prepareRepairInvoice');
            $controller = new InvoiceAtbController;
            $method->invoke($controller, $request);
            $this->assertSame(1, $request->input('items.0.mobil_id'));
            $this->assertSame('Ganti oli', $request->input('items.0.catatan_perbaikan'));
            $this->assertNull($request->input('items.0.alat_berat_id'));
            $this->assertSame(1, $request->input('items.1.alat_berat_id'));
            $this->assertStringContainsString('Forklift', $request->input('items.1.uraian'));
            $request->merge(['items' => [['unit' => 'mobil:999', 'harga_satuan' => 100]]]);
            try {
                $method->invoke($controller, $request);
                $this->fail('Unknown unit must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('items.0.unit', $e->errors());
            }
        } finally {
            Schema::dropIfExists('mobils');
            Schema::dropIfExists('alat_berats');
        }
    }

    public function test_salary_uses_employee_name_and_rejects_duplicate_employees(): void
    {
        Schema::create('karyawan_tidak_tetaps', function (Blueprint $table) {
            $table->id(); $table->string('nama_lengkap');
        });
        try {
            \Illuminate\Support\Facades\DB::table('karyawan_tidak_tetaps')->insert(['id' => 1, 'nama_lengkap' => 'Karyawan Test']);
            $request = Request::create('/', 'POST', ['items' => [
                ['karyawan_tidak_tetap_id' => 1, 'harga_satuan' => '5000000', 'jumlah' => 10, 'uraian' => 'Nama palsu'],
            ]]);
            $controller = new InvoiceAtbController;
            $method = new \ReflectionMethod($controller, 'prepareSalaryInvoice');
            $method->invoke($controller, $request);
            $this->assertSame('Karyawan Test', $request->input('items.0.uraian'));
            $this->assertSame(1, $request->input('items.0.jumlah'));
            $this->assertSame(1, $request->input('items.0.karyawan_tidak_tetap_id'));
            $request->merge(['items' => [
                ['karyawan_tidak_tetap_id' => 1, 'harga_satuan' => 100],
                ['karyawan_tidak_tetap_id' => 1, 'harga_satuan' => 200],
            ]]);
            try {
                $method->invoke($controller, $request);
                $this->fail('Duplicate employees must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('items.1.karyawan_tidak_tetap_id', $e->errors());
            }
        } finally {
            Schema::dropIfExists('karyawan_tidak_tetaps');
        }
    }

    public function test_labor_container_must_match_ship_and_voyage_and_quantity_is_one(): void
    {
        Schema::create('manifests', function (Blueprint $table) {
            $table->id(); $table->string('nama_kapal'); $table->string('no_voyage'); $table->string('nomor_kontainer');
        });
        try {
            \Illuminate\Support\Facades\DB::table('manifests')->insert([
                ['nama_kapal' => 'T.E.S.T', 'no_voyage' => ' v1 ', 'nomor_kontainer' => 'abcd 123-4567'],
                ['nama_kapal' => 'TEST', 'no_voyage' => 'V2', 'nomor_kontainer' => 'OTHER123456'],
            ]);
            $controller = new InvoiceAtbController;
            $method = new \ReflectionMethod($controller, 'prepareBuruhInvoice');
            $request = Request::create('/', 'POST', ['nama_kapal' => 'TEST', 'no_voyage' => 'V1',
                'items' => [['nomor_kontainer' => 'ab cd-1234567', 'harga_satuan' => '250000', 'jumlah' => 99]],
            ]);
            $method->invoke($controller, $request);
            $this->assertSame(1, $request->input('items.0.jumlah'));
            $this->assertSame('ABCD1234567', $request->input('items.0.uraian'));
            $options = $controller->buruhContainers(Request::create('/', 'GET', ['nama_kapal' => 'test', 'no_voyage' => 'v1']));
            $this->assertSame(['ABCD1234567'], $options->getData(true));
            $request->merge(['items' => [['nomor_kontainer' => 'ABCD1234567', 'harga_satuan' => 100], ['nomor_kontainer' => 'abcd 123-4567', 'harga_satuan' => 100]]]);
            try {
                $method->invoke($controller, $request);
                $this->fail('Duplicate normalized containers must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('items.1.nomor_kontainer', $e->errors());
            }
            $request->merge(['items' => [['nomor_kontainer' => 'OTHER123456', 'harga_satuan' => 100]]]);
            try {
                $method->invoke($controller, $request);
                $this->fail('Container from another voyage must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey('items.0.nomor_kontainer', $e->errors());
            }
        } finally {
            Schema::dropIfExists('manifests');
        }
    }

    public function test_invoice_validates_without_accounts_and_ignores_submitted_account_fields(): void
    {
        $request = Request::create('/invoice-atb', 'POST', [
            'jenis_biaya' => 'komisi', 'tanggal_transaksi' => '2026-12-03',
            'status' => 'draft', 'penerima' => 'PT Penerima',
            'items' => [['uraian' => 'Buruh', 'jumlah' => 1, 'harga_satuan' => 10000]],
            'akun_kas_id' => 999, 'akun_lawan_id' => 998, 'arus_kas' => 'keluar',
        ]);
        $controller = new InvoiceAtbController;
        $data = (new \ReflectionMethod($controller, 'validated'))->invoke($controller, $request);
        $this->assertSame('terbit', $data['status']);
        $this->assertSame('PT Penerima', $data['penerima']);
        foreach (['akun_kas_id', 'akun_lawan_id', 'arus_kas'] as $field) {
            $this->assertArrayNotHasKey($field, $data);
        }
    }

    public function test_new_pelindo_section_renders_without_saved_palka_or_ppn(): void
    {
        $html = view('biaya-kapal.create._section-pelindo', [
            'biayaKapal' => (object) [],
            'pelindoManifestVoyages' => collect(),
            'pelindoJenisTagihanOptions' => collect(),
            'pelindoLokasiOptions' => collect(),
            'errors' => new \Illuminate\Support\ViewErrorBag,
        ])->render();

        $this->assertStringContainsString('id="pelindo_jumlah_palka"', $html);
        $this->assertStringContainsString('id="pelindo_ppn_active"', $html);
    }

    public function test_pelindo_uses_server_quote_instead_of_submitted_invoice_price(): void
    {
        $this->mock(\App\Http\Controllers\BiayaKapalController::class, function ($mock) {
            $mock->shouldReceive('preparePelindoSections')->once()
                ->withArgs(fn ($request, $input, $force) => $force === true && $input['pelindo_biaya_admin_nota'] === '10000')
                ->andReturn([['nominal' => '125000.00', 'nama_kapal' => ['TEST']], [['biaya' => '100000.00']]]);
        });
        $request = Request::create('/invoice-atb', 'POST', [
            'pelindo_sections' => [['kapal' => 'TEST']],
            'pelindo_biaya_admin_nota' => '10.000',
            'items' => [['harga_satuan' => 1]],
        ]);
        $controller = new InvoiceAtbController;
        (new \ReflectionMethod($controller, 'preparePelindoInvoice'))->invoke($controller, $request);
        $this->assertSame('125000.00', $request->input('items.0.harga_satuan'));
        $this->assertSame('100000.00', $request->attributes->get('pelindo_data')['details'][0]['biaya']);
    }

    public function test_create_starts_with_cost_cards_and_invalid_values_cannot_skip_selection(): void
    {
        $controller = new InvoiceAtbController;
        foreach ([[], ['jenis_biaya' => 'unknown'], ['jenis_biaya' => ['pelindo']]] as $query) {
            $view = $controller->create(Request::create('/invoice-atb/create', 'GET', $query));
            $this->assertSame('invoice-atb.pilih-jenis', $view->name());
            $this->assertCount(13, $view->getData()['jenisBiayaOptions']);
            $this->assertSame('Biaya Stripping', $view->getData()['jenisBiayaOptions']['stripping']);
            $this->assertSame('Biaya Delivery Terminal', $view->getData()['jenisBiayaOptions']['delivery_terminal']);
            $this->assertSame('Biaya Forklift', $view->getData()['jenisBiayaOptions']['forklift']);
        }
    }

    public function test_each_cost_card_opens_form_with_selected_cost(): void
    {
        $this->mock(\App\Http\Controllers\BiayaKapalController::class, function ($mock) {
            $mock->shouldReceive('pelindoFormData')->once()->andReturn([]);
        });
        Schema::create('manifests', function (Blueprint $table) { $table->id(); $table->string('nama_kapal'); $table->string('no_voyage'); });
        Schema::create('karyawan_tidak_tetaps', function (Blueprint $table) { $table->id(); $table->string('nik'); $table->string('nama_lengkap'); });
        Schema::create('mobils', function (Blueprint $table) { $table->id(); $table->string('kode_no'); $table->string('nomor_polisi'); });
        Schema::create('alat_berats', function (Blueprint $table) { $table->id(); $table->string('kode_alat'); $table->string('nama'); });
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_akun');
            $table->string('nama_akun');
            $table->string('nomor_akun');
        });

        try {
            $controller = new InvoiceAtbController;
            foreach (array_keys(InvoiceAtb::JENIS_BIAYA) as $key) {
                $view = $controller->create(Request::create('/invoice-atb/create', 'GET', ['jenis_biaya' => $key]));
                $this->assertSame('invoice-atb.form', $view->name());
                $this->assertSame($key, $view->getData()['invoice']->jenis_biaya);
            }
        } finally {
            Schema::dropIfExists('karyawan_tidak_tetaps');
            Schema::dropIfExists('mobils');
            Schema::dropIfExists('alat_berats');
            Schema::dropIfExists('akun_coa');
            Schema::dropIfExists('manifests');
        }
    }
}
