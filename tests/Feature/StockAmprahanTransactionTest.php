<?php

namespace Tests\Feature;

use App\Http\Controllers\StockAmprahanTransactionController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StockAmprahanTransactionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('vendor_amprahans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_toko');
        });
        Schema::create('stock_amprahans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vendor_amprahan_id')->nullable();
            $table->decimal('harga_satuan', 15, 2)->nullable();
            $table->string('type_amprahan')->nullable();
            $table->string('lokasi')->nullable();
            $table->string('satuan')->nullable();
            $table->string('nama_barang');
            $table->string('nomor_bukti');
            $table->date('tanggal_beli');
            $table->string('jenis_transaksi')->nullable();
            $table->string('kategori_utama')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        DB::table('stock_amprahans')->insert([
            ['nama_barang' => 'Oli Mesin', 'nomor_bukti' => 'B-001', 'tanggal_beli' => '2026-12-09', 'jenis_transaksi' => null],
            ['nama_barang' => 'OLI  MESIN', 'nomor_bukti' => 'B-002', 'tanggal_beli' => '2026-12-10', 'jenis_transaksi' => 'OPERASIONAL'],
        ]);
    }

    private function upload(array $rows, ?array $header = null)
    {
        $path = tempnam(sys_get_temp_dir(), 'stock-test');
        try {
            $book = new Spreadsheet;
            $book->getActiveSheet()->fromArray(array_merge([$header ?? ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI']], $header ? $rows : array_map(fn ($row) => array_replace(['', '', '', 'B-001', '2026-12-09'], $row), $rows)));
            (new Xlsx($book))->save($path);
            $book->disconnectWorksheets();
            $request = Request::create('/', 'POST', [], [], [
                'file_jenis_transaksi' => new UploadedFile($path, 'template.xlsx', null, null, true),
            ]);

            return app(StockAmprahanTransactionController::class)->import($request);
        } finally {
            @unlink($path);
        }
    }

    public function test_updates_all_matching_names_and_skips_blank_types(): void
    {
        $this->upload([[' oli mesin ', 'PEMBELIAN BARANG'], ['Tidak Ada', '']]);
        $this->assertSame(1, DB::table('stock_amprahans')->where('jenis_transaksi', 'PEMBELIAN BARANG')->count());
    }

    public function test_unknown_name_prevents_all_updates(): void
    {
        try {
            $this->upload([['Oli Mesin', 'JASA PERBAIKAN'], ['Tidak Ada', 'OPERASIONAL']]);
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('file_jenis_transaksi', $e->errors());
            $this->assertSame(0, DB::table('stock_amprahans')->where('jenis_transaksi', 'JASA PERBAIKAN')->count());
        }
    }

    public function test_last_row_wins_for_conflicting_duplicate_names(): void
    {
        $this->upload([['Oli Mesin', 'OPERASIONAL'], ['oli mesin', 'JASA PERBAIKAN']]);
        $this->assertSame('JASA PERBAIKAN', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
    }

    public function test_rejects_invalid_transaction_type(): void
    {
        $this->expectException(ValidationException::class);
        $this->upload([['Oli Mesin', 'LAINNYA']]);
    }
    public function test_category_only_update_preserves_existing_transaction_type(): void
    {
        $this->upload([['Oli Mesin', '', 'Bahan Habis Pakai & Pelumas']]);
        $this->assertSame(1, DB::table('stock_amprahans')->where('kategori_utama', 'Bahan Habis Pakai & Pelumas')->count());
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 2)->value('jenis_transaksi'));
    }

    public function test_updates_both_fields(): void
    {
        $this->upload([['Oli Mesin', 'PEMBELIAN BARANG', 'Bahan Habis Pakai & Pelumas']]);
        $this->assertSame(1, DB::table('stock_amprahans')->where('jenis_transaksi', 'PEMBELIAN BARANG')->where('kategori_utama', 'Bahan Habis Pakai & Pelumas')->count());
    }

    public function test_invalid_category_prevents_updates(): void
    {
        $this->expectException(ValidationException::class);
        $this->upload([['Oli Mesin', 'OPERASIONAL', 'Tidak Valid']]);
    }

    public function test_reports_all_errors_with_excel_rows_and_columns_without_updates(): void
    {
        try {
            $this->upload([
                ['Oli Mesin', 'PEMBELIAN BARANG', ''],
                ['Salah Jenis', 'INVALID', ''],
                ['Salah Kategori', '', 'INVALID'],
                ['Tidak Ada', 'OPERASIONAL', ''],
            ]);
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $messages = $e->errors()['file_jenis_transaksi'];
            $this->assertCount(3, $messages);
            $this->assertStringContainsString('Baris 3', $messages[0]);
            $this->assertStringContainsString('kolom B', $messages[0]);
            $this->assertStringContainsString('Baris 4', $messages[1]);
            $this->assertStringContainsString('kolom C', $messages[1]);
            $this->assertStringContainsString('Baris 5', $messages[2]);
            $this->assertStringContainsString('kolom A/D/E', $messages[2]);
            $this->assertSame(0, DB::table('stock_amprahans')->where('jenis_transaksi', 'PEMBELIAN BARANG')->count());
        }
    }

    public function test_same_name_with_different_proof_and_date_can_have_different_values(): void
    {
        $this->upload([
            ['Oli Mesin', 'PEMBELIAN BARANG', 'Bahan Habis Pakai & Pelumas', 'B-001', '2026-12-09'],
            ['Oli Mesin', 'OPERASIONAL', 'Mesin & Peralatan', 'B-002', '2026-12-10'],
        ]);
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->assertSame('Mesin & Peralatan', DB::table('stock_amprahans')->where('id', 2)->value('kategori_utama'));
    }

    public function test_wrong_proof_prevents_updates(): void
    {
        $this->expectException(ValidationException::class);
        $this->upload([['Oli Mesin', 'OPERASIONAL', '', 'WRONG', '2026-12-09']]);
    }

    public function test_invalid_date_is_reported(): void
    {
        try {
            $this->upload([['Oli Mesin', 'OPERASIONAL', '', 'B-001', '2026-02-30']]);
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('kolom E', $e->errors()['file_jenis_transaksi'][0]);
        }
    }

    public function test_excel_date_is_supported(): void
    {
        $serial = \PhpOffice\PhpSpreadsheet\Shared\Date::PHPToExcel(new \DateTime('2026-12-09'));
        $this->upload([['Oli Mesin', 'PEMBELIAN BARANG', '', 'B-001', $serial]]);
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
    }

    public function test_multiple_matching_stocks_are_updated_when_values_agree(): void
    {
        DB::table('stock_amprahans')->insert(['nama_barang' => 'Oli Mesin', 'nomor_bukti' => 'B-001', 'tanggal_beli' => '2026-12-09']);
        $this->upload([['Oli Mesin', 'PEMBELIAN BARANG']]);
        $this->assertSame(2, DB::table('stock_amprahans')->where('jenis_transaksi', 'PEMBELIAN BARANG')->count());
    }

    public function test_blank_and_dash_proofs_do_not_restrict_matching(): void
    {
        DB::table('stock_amprahans')->insert(['nama_barang' => 'Oli Mesin', 'nomor_bukti' => '', 'tanggal_beli' => '2026-12-09']);
        $this->upload([
            ['Oli Mesin', 'OPERASIONAL', '', '-', '2026-12-09'],
            ['Oli Mesin', 'PEMBELIAN BARANG', '', 'B-001', '2026-12-09'],
        ]);
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 3)->value('jenis_transaksi'));
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->upload([['Oli Mesin', 'JASA PERBAIKAN', '', '', '2026-12-09']]);
        $this->assertSame('JASA PERBAIKAN', DB::table('stock_amprahans')->where('id', 3)->value('jenis_transaksi'));
        $this->assertSame('JASA PERBAIKAN', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 2)->value('jenis_transaksi'));
    }

    public function test_blank_proof_and_vendor_match_stock_with_existing_values(): void
    {
        DB::table('vendor_amprahans')->insert(['id' => 1, 'nama_toko' => 'Toko A']);
        DB::table('stock_amprahans')->where('id', 1)->update(['vendor_amprahan_id' => 1]);
        foreach (['', '-'] as $blank) {
            $this->upload([['Oli Mesin', 'PEMBELIAN BARANG', 'Mesin & Peralatan', $blank, '2026-12-09', $blank]],
                ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'NAMA TOKO']);
            $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
            $this->assertSame('Mesin & Peralatan', DB::table('stock_amprahans')->where('id', 1)->value('kategori_utama'));
            $this->assertSame('B-001', DB::table('stock_amprahans')->where('id', 1)->value('nomor_bukti'));
            DB::table('stock_amprahans')->where('id', 1)->update(['jenis_transaksi' => null]);
        }
    }

    public function test_export_headers_and_repair_alias_are_supported(): void
    {
        $this->upload([
            [1, 'B-001', '09/12/2026', 'Mesin & Peralatan', 'Perbaikan/Jasa', 'Oli Mesin'],
        ], ['No', 'No. Bukti', 'Tanggal', 'Kategori Utama', 'Jenis Transaksi', 'Nama Barang']);
        $this->assertSame('JASA PERBAIKAN', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->assertSame('Mesin & Peralatan', DB::table('stock_amprahans')->where('id', 1)->value('kategori_utama'));
    }

    public function test_vendor_distinguishes_same_name_proof_and_date(): void
    {
        DB::table('vendor_amprahans')->insert([['id' => 1, 'nama_toko' => 'Toko A'], ['id' => 2, 'nama_toko' => 'Toko B']]);
        DB::table('stock_amprahans')->where('id', 1)->update(['vendor_amprahan_id' => 1]);
        DB::table('stock_amprahans')->insert(['nama_barang' => 'Oli Mesin', 'nomor_bukti' => 'B-001', 'tanggal_beli' => '2026-12-09', 'vendor_amprahan_id' => 2]);
        $this->upload([
            ['Oli Mesin', 'OPERASIONAL', 'Mesin & Peralatan', 'B-001', '2026-12-09', ' toko  a '],
            ['Oli Mesin', 'PEMBELIAN BARANG', 'Bahan Habis Pakai & Pelumas', 'B-001', '2026-12-09', 'Toko B'],
        ], ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'NAMA TOKO']);
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 3)->value('jenis_transaksi'));
    }

    public function test_wrong_vendor_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->upload([['Oli Mesin', 'OPERASIONAL', '', 'B-001', '2026-12-09', 'Tidak Ada']],
            ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'NAMA TOKO']);
    }

    public function test_price_distinguishes_identical_names_and_dates(): void
    {
        DB::table('stock_amprahans')->where('id', 1)->update(['harga_satuan' => 500000]);
        DB::table('stock_amprahans')->insert(['nama_barang' => 'Oli Mesin', 'nomor_bukti' => 'B-001', 'tanggal_beli' => '2026-12-09', 'harga_satuan' => 550000]);
        $this->upload([
            ['Oli Mesin', 'OPERASIONAL', '', 'B-001', '2026-12-09', 500000],
            ['Oli Mesin', 'PEMBELIAN BARANG', '', 'B-001', '2026-12-09', 550000],
        ], ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'HARGA SATUAN']);
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 3)->value('jenis_transaksi'));
    }

    public function test_last_row_wins_for_overlapping_targets(): void
    {
        $this->upload([
            ['Oli Mesin', 'OPERASIONAL', '', 'B-001', '2026-12-09', ''],
            ['Oli Mesin', 'PEMBELIAN BARANG', '', 'B-001', '2026-12-09', 1],
        ], ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'ID STOK']);
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
    }

    public function test_numeric_long_proof_is_reported_without_guessing(): void
    {
        try {
            $this->upload([['Oli Mesin', 'OPERASIONAL', '', 5.866432124064577e17, '2026-12-09']]);
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Text', $e->errors()['file_jenis_transaksi'][0]);
        }
    }

    public function test_dash_type_matches_null_database_type(): void
    {
        $this->upload([['Oli Mesin', 'OPERASIONAL', '', 'B-001', '2026-12-09', '-']],
            ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'TIPE']);
        $this->assertSame('OPERASIONAL', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
    }

    public function test_export_preserves_long_proof_as_text(): void
    {
        $book = new Spreadsheet;
        $cell = $book->getActiveSheet()->getCell('B2');
        (new \App\Exports\StockAmprahanExport)->bindValue($cell, '586643212406457714');
        $this->assertSame('586643212406457714', $cell->getValue());
        $this->assertSame('s', $cell->getDataType());
    }

    public function test_template_is_blank_and_contains_matching_columns(): void
    {
        $response = app(StockAmprahanTransactionController::class)->template();
        ob_start();
        $response->sendContent();
        $bytes = ob_get_clean();
        $path = tempnam(sys_get_temp_dir(), 'stock-template');
        try {
            file_put_contents($path, $bytes);
            $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
            $sheet = $book->getSheet(0);
            $this->assertSame('NAMA TOKO', $sheet->getCell('F1')->getValue());
            $this->assertSame('ID STOK', $sheet->getCell('G1')->getValue());
            $this->assertNull($sheet->getCell('A2')->getValue());
            $this->assertSame('@', $sheet->getStyle('D2')->getNumberFormat()->getFormatCode());
            $this->assertSame('list', $sheet->getCell('C2')->getDataValidation()->getType());
            $book->disconnectWorksheets();
        } finally {
            @unlink($path);
        }
    }

    public function test_exact_long_numeric_proof_is_accepted(): void
    {
        DB::table('stock_amprahans')->where('id', 1)->update(['nomor_bukti' => '3958500000726969']);
        $this->upload([['Oli Mesin', 'PEMBELIAN BARANG', '', 3958500000726969, '2026-12-09']]);
        $this->assertSame('PEMBELIAN BARANG', DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
    }

    public function test_rounded_long_numeric_proof_cannot_update_original_receipt(): void
    {
        DB::table('stock_amprahans')->where('id', 1)->update(['nomor_bukti' => '586643212406457714']);
        try {
            $this->upload([['Oli Mesin', 'PEMBELIAN BARANG', '', 5.866432124064577e17, '2026-12-09']]);
            $this->fail('Expected validation error');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak cocok persis', $e->errors()['file_jenis_transaksi'][0]);
            $this->assertNull(DB::table('stock_amprahans')->where('id', 1)->value('jenis_transaksi'));
        }
    }

}
