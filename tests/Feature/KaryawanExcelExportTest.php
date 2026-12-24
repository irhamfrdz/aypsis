<?php

namespace Tests\Feature;

use App\Http\Controllers\KaryawanController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class KaryawanExcelExportTest extends TestCase
{
    public function test_xlsx_preserves_nik_and_identifiers_and_supports_excel_formulas(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'tanggal_berhenti', 'ktp', 'no_hp', 'akun_bank', 'grup', 'divisi', 'pekerjaan'] as $column) {
                $table->text($column)->nullable();
            }
        });
        DB::table('karyawans')->insert([
            ['nik' => 'A0133', 'nama_lengkap' => '=1+1', 'ktp' => '0012345678901234', 'no_hp' => '081234567890', 'akun_bank' => '000123', 'grup' => '["A:Utama"]', 'divisi' => 'ABK'],
            ['nik' => 'A0134', 'nama_lengkap' => 'Lainnya', 'ktp' => null, 'no_hp' => null, 'akun_bank' => null, 'grup' => null, 'divisi' => 'ADMIN'],
        ]);
        $response = app(KaryawanController::class)->exportExcel(Request::create('/', 'GET', ['abk_only' => 1]));
        $this->assertSame('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
        ob_start();
        try {
            $response->sendContent();
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = tempnam(sys_get_temp_dir(), 'karyawan-xlsx-');
        try {
            file_put_contents($path, $contents);
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame(2, $sheet->getHighestRow());
            $this->assertSame('A0133', $sheet->getCell('A2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
            $this->assertSame('0012345678901234', $sheet->getCell('F2')->getValue());
            $this->assertSame('081234567890', $sheet->getCell('R2')->getValue());
            $this->assertSame('000123', $sheet->getCell('AG2')->getValue());
            $this->assertSame('A (Utama)', $sheet->getCell('AS2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('C2')->getDataType());
            $sheet->setCellValue('AU2', '=LEFT(A2,1)');
            $sheet->setCellValue('AV2', '=RIGHT(A2,5)');
            $sheet->setCellValue('AW2', '=LEN(A2)');
            $this->assertSame('A', $sheet->getCell('AU2')->getCalculatedValue());
            $this->assertSame('A0133', $sheet->getCell('AV2')->getCalculatedValue());
            $this->assertEquals(5, $sheet->getCell('AW2')->getCalculatedValue());
            $this->assertSame('A0133', DB::table('karyawans')->where('id', 1)->value('nik'));
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }
}
