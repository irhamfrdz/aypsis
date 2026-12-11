<?php

namespace Tests\Feature;

use App\Http\Controllers\TagihanLoloBatamV2Controller;
use App\Models\TagihanLoloBatamV2;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TagihanLoloBatamV2Test extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('pekerjaan')->nullable();
            $table->date('tanggal_berhenti')->nullable();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description');
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_10_000001_create_tagihan_lolo_batam_v2_tables.php'))->up();
        (require database_path('migrations/2026_12_10_000002_remove_kapal_voyage_from_tagihan_lolo_batam_v2.php'))->up();
        (require database_path('migrations/2026_12_10_000003_automate_tagihan_lolo_batam_v2_numbering.php'))->up();
        (require database_path('migrations/2026_12_11_130000_add_operator_to_tagihan_lolo_batam_v2_items.php'))->up();
    }

    private function payload(): array
    {
        return [
            'nomor_tagihan' => 'MANUAL-001', 'tanggal_tagihan' => '2026-12-10', 'vendor' => 'Vendor Batam',
            'items' => [[
                'nomor_kontainer' => 'abcd1234567', 'size' => '20', 'tanggal_lolo' => '2026-12-09',
                'kegiatan' => 'Lift On', 'tarif' => '125000.25', 'jumlah' => 3,
                'total' => 1, 'tagihan_id' => 999,
            ]],
            'total_tagihan' => 1,
            'kapal' => 'Ignored legacy ship', 'voyage' => 'Ignored legacy voyage',
        ];
    }

    private function request(array $data): Request
    {
        $request = Request::create('/', 'POST', $data);
        $user = new User;
        $user->id = 7;
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    public function test_manual_bill_lifecycle_uses_server_totals_and_separate_tables(): void
    {
        $controller = app(TagihanLoloBatamV2Controller::class);
        $controller->store($this->request($this->payload()));
        $tagihan = TagihanLoloBatamV2::firstOrFail();
        $this->assertSame('375000.75', $tagihan->total_tagihan);
        $this->assertSame('ABCD1234567', $tagihan->items->first()->nomor_kontainer);
        $this->assertSame($tagihan->id, $tagihan->items->first()->tagihan_id);
        $this->assertSame(7, $tagihan->created_by);
        $this->assertFalse(Schema::hasTable('tagihan_lolo_batams'));
        $this->assertFalse(Schema::hasColumn('tagihan_lolo_batam_v2', 'kapal'));
        $this->assertFalse(Schema::hasColumn('tagihan_lolo_batam_v2', 'voyage'));
        $this->assertFalse(Schema::hasColumn('tagihan_lolo_batam_v2', 'vendor'));
        $this->assertSame('LB2-202612-000001', $tagihan->nomor_tagihan);
        $list = $controller->index(Request::create('/', 'GET', ['search' => $tagihan->nomor_tagihan]));
        $this->assertSame(1, $list->getData()['tagihans']->total());

        $data = $this->payload();
        $data['items'][0]['tarif'] = '0.10';
        $data['items'][0]['jumlah'] = 7;
        $controller->update($this->request($data), $tagihan);
        $this->assertSame('0.70', $tagihan->fresh()->total_tagihan);
        $this->assertSame('LB2-202612-000001', $tagihan->fresh()->nomor_tagihan);
        $this->assertSame(1, $tagihan->items()->count());
        $this->assertSame('tagihan-lolo-batam-v2.print', $controller->print($tagihan)->name());
        $html = $controller->print($tagihan)->render();
        $this->assertStringContainsString('LB2-202612-000001', $html);
        $this->assertStringContainsString('0,70', $html);
        $controller->destroy($tagihan);
        $this->assertDatabaseCount('tagihan_lolo_batam_v2', 0);
        $this->assertDatabaseCount('tagihan_lolo_batam_v2_items', 0);
    }

    public function test_bill_can_be_saved_without_kegiatan(): void
    {
        $data = $this->payload();
        unset($data['items'][0]['kegiatan']);
        $data['items'][0]['tarif'] = 1800;

        app(TagihanLoloBatamV2Controller::class)->store($this->request($data));

        $tagihan = TagihanLoloBatamV2::firstOrFail();
        $this->assertSame('LOLO', $tagihan->items->first()->kegiatan);
        $this->assertSame('5400.00', $tagihan->total_tagihan);
    }

    public function test_operator_is_saved_per_item_and_can_be_changed(): void
    {
        $firstId = DB::table('karyawans')->insertGetId(['nama_lengkap' => 'Operator Pertama', 'pekerjaan' => 'OPERATOR FORKLIFT']);
        $secondId = DB::table('karyawans')->insertGetId(['nama_lengkap' => 'Operator Kedua', 'pekerjaan' => 'OPERATOR CRANE / ALAT BERAT']);
        $data = $this->payload();
        $data['items'][0]['operator_karyawan_id'] = $firstId;
        $data['items'][0]['operator'] = 'Nama palsu';
        $controller = app(TagihanLoloBatamV2Controller::class);
        $controller->store($this->request($data));
        $tagihan = TagihanLoloBatamV2::firstOrFail();
        $this->assertSame($firstId, $tagihan->items->first()->operator_karyawan_id);
        $this->assertSame('Operator Pertama', $tagihan->items->first()->operator);
        $this->assertStringContainsString('Operator Pertama', $controller->print($tagihan)->render());
        $data['items'][0]['operator_karyawan_id'] = $secondId;
        $controller->update($this->request($data), $tagihan);
        $this->assertSame('Operator Kedua', $tagihan->fresh()->items->first()->operator);
    }

    public function test_unknown_operator_is_rejected(): void
    {
        $data = $this->payload();
        $data['items'][0]['operator_karyawan_id'] = 999;
        $this->expectException(ValidationException::class);
        app(TagihanLoloBatamV2Controller::class)->store($this->request($data));
    }

    private function importExcel(array $rows)
    {
        $path = tempnam(sys_get_temp_dir(), 'lolo-v2-');
        try {
            $sheet = new Spreadsheet;
            $sheet->getActiveSheet()->fromArray(array_merge([
                ['nomor_kontainer', 'size', 'tanggal_lolo', 'operator_karyawan_id', 'tarif', 'jumlah'],
            ], $rows));
            (new Xlsx($sheet))->save($path);
            $sheet->disconnectWorksheets();
            $request = Request::create('/', 'POST', [], [], [
                'file_excel' => new UploadedFile($path, 'rincian.xlsx', null, null, true),
            ]);

            return app(TagihanLoloBatamV2Controller::class)->importItems($request)->getData(true);
        } finally {
            if (is_file($path)) unlink($path);
        }
    }

    public function test_excel_fills_create_form_without_saving_a_bill(): void
    {
        $operatorId = DB::table('karyawans')->insertGetId(['nama_lengkap' => 'Operator Excel', 'pekerjaan' => 'OPERATOR FORKLIFT']);
        $result = $this->importExcel([
            ['abcd1234567', '20', '2026-12-11', $operatorId, null, null],
            ['EFGH7654321', '40', 46367, null, 2000.25, 2],
        ]);
        $this->assertCount(2, $result['items']);
        $this->assertSame('ABCD1234567', $result['items'][0]['nomor_kontainer']);
        $this->assertSame(1800, $result['items'][0]['tarif']);
        $this->assertSame(1, $result['items'][0]['jumlah']);
        $this->assertSame('Operator Excel', $result['items'][0]['operator']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $result['items'][1]['tanggal_lolo']);
        $this->assertDatabaseCount('tagihan_lolo_batam_v2', 0);

        $payload = $this->payload();
        $payload['items'] = $result['items'];
        app(TagihanLoloBatamV2Controller::class)->store($this->request($payload));
        $bill = TagihanLoloBatamV2::firstOrFail();
        $this->assertSame('5800.50', $bill->total_tagihan);
        $this->assertSame('Operator Excel', $bill->items->first()->operator);
    }

    public function test_excel_invalid_rows_are_rejected_with_line_number(): void
    {
        try {
            $this->importExcel([
                ['ABCD1234567', '20', '2026-12-11', null, 1800, 1],
                ['EFGH7654321', '20', '2026-12-11', null, -1, 1],
            ]);
            $this->fail('Expected invalid Excel to be rejected.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Baris 3', $exception->errors()['file_excel'][0]);
        }
        $this->assertDatabaseCount('tagihan_lolo_batam_v2_items', 0);
    }

    public function test_excel_routes_require_create_permission(): void
    {
        foreach (['template', 'import'] as $action) {
            $route = app('router')->getRoutes()->getByName('tagihan-lolo-batam-v2.items.'.$action);
            $this->assertContains('can:tagihan-lolo-batam-v2-create', $route->gatherMiddleware());
        }
        $this->assertNull(app('router')->getRoutes()->getByName('tagihan-lolo-batam.items.import'));
    }

    public function test_negative_rates_and_empty_details_are_rejected(): void
    {
        $controller = app(TagihanLoloBatamV2Controller::class);
        foreach (['negative', 'empty'] as $case) {
            $data = $this->payload();
            if ($case === 'negative') {
                $data['items'][0]['tarif'] = -1;
            } else {
                $data['items'] = [];
            }
            try {
                $controller->store($this->request($data));
                $this->fail('Invalid input was accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($case === 'negative' ? 'items.0.tarif' : 'items', $e->errors());
            }
        }
        $this->assertDatabaseCount('tagihan_lolo_batam_v2', 0);
    }

    public function test_numbers_are_automatic_increment_monthly_and_are_not_reused_after_deletion(): void
    {
        $controller = app(TagihanLoloBatamV2Controller::class);
        $data = $this->payload();
        unset($data['nomor_tagihan'], $data['vendor']);
        $controller->store($this->request($data));
        $first = TagihanLoloBatamV2::firstOrFail();
        $controller->store($this->request($data));
        $second = TagihanLoloBatamV2::latest('id')->firstOrFail();
        $this->assertSame('LB2-202612-000001', $first->nomor_tagihan);
        $this->assertSame('LB2-202612-000002', $second->nomor_tagihan);
        $controller->destroy($second);
        $controller->store($this->request($data));
        $this->assertSame('LB2-202612-000003', TagihanLoloBatamV2::latest('id')->firstOrFail()->nomor_tagihan);
        $data['tanggal_tagihan'] = '2027-01-01';
        $controller->store($this->request($data));
        $this->assertSame('LB2-202701-000001', TagihanLoloBatamV2::latest('id')->firstOrFail()->nomor_tagihan);
        $controller->update($this->request($data + ['nomor_tagihan' => 'FORGED']), $first);
        $this->assertSame('LB2-202612-000001', $first->fresh()->nomor_tagihan);
    }

    public function test_numbering_skips_existing_numbers_and_preserves_legacy_bills(): void
    {
        $legacy = TagihanLoloBatamV2::create([
            'nomor_tagihan' => 'LB2-202612-000001', 'tanggal_tagihan' => '2026-12-10', 'total_tagihan' => 0,
        ]);
        app(TagihanLoloBatamV2Controller::class)->store($this->request($this->payload()));
        $this->assertSame('LB2-202612-000002', TagihanLoloBatamV2::latest('id')->firstOrFail()->nomor_tagihan);
        $this->assertSame('LB2-202612-000001', $legacy->fresh()->nomor_tagihan);
    }

    public function test_every_route_has_its_own_permission(): void
    {
        foreach (['index' => 'view', 'show' => 'view', 'create' => 'create', 'store' => 'create', 'edit' => 'update', 'update' => 'update', 'destroy' => 'delete', 'print' => 'print'] as $route => $permission) {
            $registered = app('router')->getRoutes()->getByName('tagihan-lolo-batam-v2.'.$route);
            $this->assertNotNull($registered);
            $this->assertContains('can:tagihan-lolo-batam-v2-'.$permission, $registered->gatherMiddleware());
        }
        $this->assertDatabaseHas('permissions', ['name' => 'tagihan-lolo-batam-v2-create']);
    }

    public function test_container_search_combines_both_masters_and_removes_duplicate_numbers(): void
    {
        foreach (['kontainers', 'stock_kontainers'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('nomor_seri_gabungan')->nullable();
                $table->string('ukuran')->nullable();
            });
        }
        DB::table('kontainers')->insert([
            ['nomor_seri_gabungan' => 'ABCD1234567', 'ukuran' => '20'],
            ['nomor_seri_gabungan' => '', 'ukuran' => null],
        ]);
        DB::table('stock_kontainers')->insert([
            ['nomor_seri_gabungan' => 'ABCD1234567', 'ukuran' => '20'],
            ['nomor_seri_gabungan' => 'STOK7654321', 'ukuran' => '40ft'],
        ]);
        $controller = app(TagihanLoloBatamV2Controller::class);
        $all = $controller->searchKontainers(Request::create('/', 'GET'))->getData(true);
        $this->assertSame(['ABCD1234567', 'STOK7654321'], array_column($all['results'], 'id'));
        $this->assertFalse($all['pagination']['more']);
        $filtered = $controller->searchKontainers(Request::create('/', 'GET', ['q' => '7654']))->getData(true);
        $this->assertCount(1, $filtered['results']);
        $this->assertSame('STOK7654321', $filtered['results'][0]['id']);
        $this->assertSame('40ft', $filtered['results'][0]['ukuran']);
        for ($i = 1; $i <= 35; $i++) {
            DB::table('kontainers')->insert(['nomor_seri_gabungan' => 'PAGE'.str_pad((string) $i, 7, '0', STR_PAD_LEFT), 'ukuran' => '20']);
        }
        $page = $controller->searchKontainers(Request::create('/', 'GET'))->getData(true);
        $this->assertCount(30, $page['results']);
        $this->assertTrue($page['pagination']['more']);
        $route = app('router')->getRoutes()->getByName('tagihan-lolo-batam-v2.kontainers');
        $this->assertContains('can:tagihan-lolo-batam-v2-view', $route->gatherMiddleware());
    }
}
