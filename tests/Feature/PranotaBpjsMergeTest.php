<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaBpjsController;
use App\Models\PranotaBpjsHeader;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PranotaBpjsMergeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_08_28_112737_create_pranota_bpjs_headers_table.php'))->up();
        (require database_path('migrations/2026_08_28_112738_create_pranota_bpjs_details_table.php'))->up();
        (require database_path('migrations/2026_10_30_100000_add_snapshots_to_pranota_bpjs_tables.php'))->up();
        Schema::table('pranota_bpjs_details', function (Blueprint $table) {
            $table->string('tipe_karyawan');
            $table->string('no_voucher')->nullable();
            $table->json('tunjangan_manual')->nullable();
        });
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('cabang_bpjs')->nullable();
        });
        foreach (['pembayaran_pranota_bpjs_items', 'pembayaran_pranota_bpjs_parts'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pranota_bpjs_header_id');
            });
        }
    }

    private function source(int $employee): PranotaBpjsHeader
    {
        $header = PranotaBpjsHeader::create([
            'nomor_pranota' => 'SOURCE-'.$employee, 'tanggal_pranota' => '2026-12-01',
            'periode_bulan' => 12, 'periode_tahun' => 2026, 'status' => 'draft',
            'snapshot_rumus' => [['nilai' => 4]],
        ]);
        $header->details()->create([
            'karyawan_id' => $employee, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'bpjs_kesehatan' => 100.25, 'bpjs_ketenagakerjaan' => 50.10, 'total' => 150.35,
            'snapshot_bpjs' => ['karyawan' => ['nama_lengkap' => 'Lama '.$employee]],
            'tunjangan_manual' => ['ppu' => 50.10], 'no_voucher' => 'V-'.$employee,
        ]);

        return $header;
    }

    public function test_selection_includes_all_statuses_and_paid_sources_beyond_first_page(): void
    {
        foreach (range(1, 12) as $employee) {
            $this->source($employee);
        }
        PranotaBpjsHeader::where('nomor_pranota', 'SOURCE-2')->update(['status' => 'paid']);
        foreach (['pembayaran_pranota_bpjs_items' => 3, 'pembayaran_pranota_bpjs_parts' => 4] as $table => $id) {
            DB::table($table)->insert(['pranota_bpjs_header_id' => $id]);
        }
        $empty = $this->source(13);
        $empty->details()->delete();
        $archived = $this->source(14);
        $archived->delete();
        $view = (new PranotaBpjsController)->mergeSelection();
        $this->assertSame('pranota-bpjs.merge', $view->name());
        $numbers = $view->getData()['pranotas']->pluck('nomor_pranota')->all();
        $this->assertCount(12, $numbers);
        foreach ([2, 3, 4] as $included) {
            $this->assertContains('SOURCE-'.$included, $numbers);
        }
        $this->assertContains('SOURCE-1', $numbers);
        $this->assertContains('SOURCE-12', $numbers);
        foreach ([13, 14] as $excluded) {
            $this->assertNotContains('SOURCE-'.$excluded, $numbers);
        }
    }

    private function merge(array $ids)
    {
        return (new PranotaBpjsController)->merge(Request::create('/', 'POST', ['pranota_ids' => $ids]));
    }

    public function test_merge_downloads_template_excel_for_all_statuses_without_changing_sources(): void
    {
        $ids = [];
        foreach (['draft', 'unpaid', 'paid', 'approved'] as $index => $status) {
            $header = $this->source($index + 1);
            $header->update(['status' => $status, 'periode_bulan' => $index + 1]);
            // Repeated employees and existing payments must not prevent an export.
            $header->details()->update(['karyawan_id' => 1]);
            DB::table('pembayaran_pranota_bpjs_items')->insert(['pranota_bpjs_header_id' => $header->id]);
            DB::table('pembayaran_pranota_bpjs_parts')->insert(['pranota_bpjs_header_id' => $header->id]);
            $ids[] = $header->id;
        }
        $beforeHeaders = DB::table('pranota_bpjs_headers')->orderBy('id')->get()->toJson();
        $beforeDetails = DB::table('pranota_bpjs_details')->orderBy('id')->get()->toJson();
        $response = $this->merge($ids);
        $path = $response->getFile()->getPathname();
        try {
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $book->getSheetByName('Rincian BPJS');
            $this->assertNotNull($sheet);
            $this->assertSame('NIK. KARY.', $sheet->getCell('B1')->getValue());
            foreach (range(1, 4) as $index) {
                $this->assertSame('Lama '.$index, $sheet->getCell('C'.($index + 1))->getValue());
            }
            $this->assertSame('A1:BI5', $sheet->getAutoFilter()->getRange());
            $this->assertStringContainsString('GABUNGAN_', $response->headers->get('Content-Disposition'));
            $book->disconnectWorksheets();
        } finally {
            unlink($path);
        }
        $this->assertSame($beforeHeaders, DB::table('pranota_bpjs_headers')->orderBy('id')->get()->toJson());
        $this->assertSame($beforeDetails, DB::table('pranota_bpjs_details')->orderBy('id')->get()->toJson());
        $this->assertSame(4, DB::table('pembayaran_pranota_bpjs_items')->count());
        $this->assertSame(4, DB::table('pembayaran_pranota_bpjs_parts')->count());
    }

    public function test_invalid_selections_leave_sources_untouched(): void
    {
        $a = $this->source(1);
        $b = $this->source(2);
        foreach ([[$a->id, 999], [$a->id], [$a->id, $a->id]] as $ids) {
            try {
                $this->merge($ids);
                $this->fail('Invalid selection accepted.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
                $this->assertSame(2, PranotaBpjsHeader::count());
                $this->assertSame(2, DB::table('pranota_bpjs_details')->count());
            }
        }
        $b->details()->delete();
        $this->expectException(ValidationException::class);
        $this->merge([$a->id, $b->id]);
    }
}
