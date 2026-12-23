<?php

namespace Tests\Feature;

use App\Services\LastDocumentNumbers;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportLastDocumentNumbersTest extends TestCase
{
    public function test_export_distinguishes_latest_from_largest_and_preserves_database_and_text(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_order')->nullable();
            $t->string('no_rekening')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('nomor_terakhir', function (Blueprint $t) {
            $t->id();
            $t->string('modul');
            $t->integer('nomor_terakhir');
        });
        Schema::create('unkeyed', function (Blueprint $t) {
            $t->string('nomor_bukti');
        });
        Schema::create('test_codes', function (Blueprint $t) {
            $t->id();
            $t->string('kode');
        });
        DB::table('orders')->insert([
            ['id' => 1, 'nomor_order' => 'ODS1126000099', 'no_rekening' => 'SECRET', 'deleted_at' => now()],
            ['id' => 2, 'nomor_order' => 'ODS1226000009', 'no_rekening' => null, 'deleted_at' => null],
            ['id' => 3, 'nomor_order' => 'ODS1226000002', 'no_rekening' => null, 'deleted_at' => null],
            ['id' => 4, 'nomor_order' => null, 'no_rekening' => null, 'deleted_at' => null],
        ]);
        DB::table('nomor_terakhir')->insert(['modul' => 'ODS', 'nomor_terakhir' => 205]);
        DB::table('test_codes')->insert([['kode' => '000123'], ['kode' => '=1+1']]);
        $before = DB::table('orders')->get()->toJson();
        $service = new LastDocumentNumbers;
        $data = $service->collect();
        $order = collect($data['summary'])->first(fn ($r) => $r[1] === 'orders');
        $this->assertSame('ODS1226000002', $order[3]);
        $this->assertSame('3', $order[7]);
        $period = collect($data['patterns'])->first(fn ($r) => $r[2] === 'ODS1226######');
        $this->assertSame('ODS1226000009', $period[4]);
        $this->assertSame('000009', $period[5]);
        $this->assertCount(2, array_filter($data['patterns'], fn ($r) => $r[0] === 'orders'));
        $this->assertFalse($service->isNumberColumn('no_rekening'));
        $this->assertFalse($service->isNumberColumn('nomor_ktp'));
        $this->assertGreaterThan(0, $service->compareDigits('999999999999999999999999', '99999999999999999999999'));
        $this->assertNotContains('no_rekening', array_column($data['inventory'], 2));
        $this->assertSame('-', collect($data['inventory'])->first(fn ($r) => $r[1] === 'unkeyed')[3]);
        $path = storage_path('app/exports/test-nomor-'.bin2hex(random_bytes(6)).'.xlsx');
        try {
            $this->assertSame(0, Artisan::call('nomor:export-terakhir', ['--output' => $path]));
            $book = IOFactory::load($path);
            $this->assertSame(5, $book->getSheetCount());
            $sheet = $book->getSheetByName('Terakhir per kolom');
            $found = false;
            foreach ($sheet->getRowIterator(2) as $row) {
                if ($sheet->getCell('B'.$row->getRowIndex())->getValue() === 'test_codes') {
                    $cell = $sheet->getCell('D'.$row->getRowIndex());
                    $this->assertSame('=1+1', $cell->getValue());
                    $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
                    $found = true;
                }
            }
            $this->assertTrue($found);
            $book->disconnectWorksheets();
            $this->assertSame(1, Artisan::call('nomor:export-terakhir', ['--output' => $path]));
            $this->assertSame($before, DB::table('orders')->get()->toJson());
            $this->assertSame(205, DB::table('nomor_terakhir')->value('nomor_terakhir'));
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}
