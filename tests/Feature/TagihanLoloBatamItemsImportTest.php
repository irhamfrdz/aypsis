<?php

namespace Tests\Feature;

use App\Http\Controllers\TagihanLoloBatamController;
use App\Models\TagihanLoloBatam;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TagihanLoloBatamItemsImportTest extends TestCase
{
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        foreach ([
            '2026_10_01_000004_create_tagihan_lolo_batams_table.php',
            '2026_10_01_000005_add_operator_fields_to_tagihan_lolo_batams_table.php',
            '2026_11_21_000001_add_tanggal_lolo_to_tagihan_lolo_batam_items_table.php',
            '2026_11_21_000002_add_tanggal_lolo_list_to_tagihan_lolo_batam_items_table.php',
        ] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        parent::tearDown();
    }

    private function bill(): TagihanLoloBatam
    {
        return TagihanLoloBatam::withoutEvents(fn () => TagihanLoloBatam::create([
            'nomor_tagihan' => 'IMPORT-001', 'tanggal_tagihan' => '2026-12-11',
            'tipe_operator' => 'VENDOR', 'operator' => 'Depo Test', 'total_tagihan' => 100,
        ]));
    }

    private function request(array $rows): Request
    {
        $path = tempnam(sys_get_temp_dir(), 'lolo-import-');
        $this->files[] = $path;
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray(array_merge([
            ['nomor_kontainer', 'size', 'tipe_kontainer', 'tanggal_lolo', 'kegiatan', 'tarif', 'jumlah'],
        ], $rows));
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        return Request::create('/', 'POST', [], [], [
            'file_excel' => new UploadedFile($path, 'rincian.xlsx', null, null, true),
        ]);
    }

    public function test_excel_appends_items_and_recalculates_total(): void
    {
        $bill = $this->bill();
        $bill->items()->create(['nomor_kontainer' => 'EXISTING', 'tarif' => 100, 'jumlah' => 1, 'total' => 100]);
        $request = $this->request([
            ['abcd1234567', '20', 'FULL', '2026-12-11', 'Lift On', 1800.25, 2],
            ['EFGH7654321', '40', 'EMPTY', 46367, 'Lift Off', 2000, 1],
        ]);
        TagihanLoloBatam::withoutEvents(fn () => app(TagihanLoloBatamController::class)->importItems($request, $bill));
        $this->assertSame(3, $bill->items()->count());
        $this->assertSame('5700.50', $bill->fresh()->total_tagihan);
        $item = $bill->items()->where('nomor_kontainer', 'ABCD1234567')->firstOrFail();
        $this->assertSame('manual', $item->sumber_data);
        $this->assertSame('Depo Test', $item->operator);
        $this->assertSame('VENDOR', $item->tipe_operator);
        $this->assertSame('2026-12-11', $item->tanggal_lolo->format('Y-m-d'));
    }

    public function test_invalid_row_does_not_save_any_items(): void
    {
        $bill = $this->bill();
        try {
            app(TagihanLoloBatamController::class)->importItems($this->request([
                ['ABCD1234567', '20', 'FULL', '2026-12-11', 'LOLO', 1800, 1],
                ['EFGH7654321', '20', 'FULL', '2026-12-11', 'LOLO', -1, 1],
            ]), $bill);
            $this->fail('Expected row validation to fail.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Baris 3', $exception->errors()['file_excel'][0]);
        }
        $this->assertSame(0, $bill->items()->count());
        $this->assertSame('100.00', $bill->fresh()->total_tagihan);
    }

    public function test_upload_routes_require_update_permission(): void
    {
        foreach (['template', 'import'] as $action) {
            $route = app('router')->getRoutes()->getByName('tagihan-lolo-batam.items.'.$action);
            $this->assertContains('can:tagihan-lolo-batam-update', $route->gatherMiddleware());
        }
    }
}
