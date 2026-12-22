<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AbsensiRingkasanExport extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles
{
    private array $rows = [];

    public function __construct(iterable $karyawans, array $rekapData)
    {
        foreach ($karyawans as $karyawan) {
            $stats = $rekapData[$karyawan->id] ?? [];
            $sakit = (int) ($stats['sakit'] ?? 0);
            $izin = (int) ($stats['izin'] ?? 0);
            $cuti = (int) ($stats['cuti'] ?? 0);
            $alpha = (int) ($stats['alpha'] ?? 0);
            $this->rows[] = [
                $karyawan->nama_lengkap,
                (int) ($stats['total_masuk'] ?? 0),
                $sakit + $izin + $cuti + $alpha,
                $sakit, $izin, $cuti, $alpha,
            ];
        }
    }

    public function headings(): array
    {
        return ['Nama Karyawan', 'Total Hadir', 'Total Ketidakhadiran', 'Total Sakit', 'Total Izin', 'Total Cuti', 'Total Alpha'];
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function bindValue(Cell $cell, $value)
    {
        if ($cell->getColumn() === 'A') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('B2');
        $sheet->setAutoFilter('A1:G'.$sheet->getHighestRow());
        $sheet->getStyle('B2:G'.max(2, $sheet->getHighestRow()))->getNumberFormat()->setFormatCode('0');

        return [1 => ['font' => ['bold' => true]]];
    }
}
