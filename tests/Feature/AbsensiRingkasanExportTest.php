<?php

namespace Tests\Feature;

use App\Exports\AbsensiRingkasanExport;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AbsensiRingkasanExportTest extends TestCase
{
    public function test_workbook_has_only_summary_columns_with_numeric_totals_and_safe_names(): void
    {
        $export = new AbsensiRingkasanExport([(object) ['id' => 1, 'nama_lengkap' => '=DINDA']], [
            1 => ['total_masuk' => 239, 'sakit' => 2, 'izin' => 3, 'cuti' => 0, 'alpha' => 61],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'absensi-summary-');
        try {
            file_put_contents($path, Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX));
            $workbook = IOFactory::load($path);
            $sheet = $workbook->getActiveSheet();
            $this->assertSame('G', $sheet->getHighestColumn());
            $this->assertSame(2, $sheet->getHighestDataRow());
            $this->assertSame($export->headings(), $sheet->rangeToArray('A1:G1')[0]);
            $this->assertSame('=DINDA', $sheet->getCell('A2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('A2')->getDataType());
            $this->assertEquals([239, 66, 2, 3, 0, 61], $sheet->rangeToArray('B2:G2', null, false, false)[0]);
            foreach (range('B', 'G') as $column) {
                $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell($column.'2')->getDataType());
            }
            $workbook->disconnectWorksheets();
        } finally {
            unlink($path);
        }
    }
}
