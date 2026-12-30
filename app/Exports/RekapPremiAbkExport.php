<?php

namespace App\Exports;

use App\Models\RekapPremiAbk;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class RekapPremiAbkExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStyles
{
    private int $number = 0;

    public function __construct(private RekapPremiAbk $rekap) {}

    public function query()
    {
        return $this->rekap->premis()->orderBy('id');
    }

    public function headings(): array
    {
        return ['No.', 'Nomor Rekap', 'Tanggal Rekap', 'Nama ABK', 'NIK', 'Bagian', 'Kapal', 'Nomor KBJ', 'Tanggal Premi', 'Masa (Bulan)', 'Premi Bruto (Rp)', 'Keterangan', 'Status BPJS TK', 'Potongan BPJS TK (Rp)', 'Premi Bersih (Rp)', 'Sumber Potongan BPJS TK'];
    }

    public function map($premi): array
    {
        return [
            ++$this->number, $this->rekap->id, $this->rekap->tanggal->format('d/m/Y'),
            $premi->nama_abk, $premi->nik, $premi->bagian, $premi->nama_kapal,
            $premi->no_kbj, $premi->tanggal->format('d/m/Y'), (int) $premi->masa,
            (float) $premi->jumlah, $premi->keterangan ?? '',
            $premi->bpjs_tk_aktif ? 'Aktif' : 'Nonaktif', (float) $premi->potongan_bpjs_tk, $premi->jumlah_bersih,
            $premi->bpjs_tk_snapshot['label'] ?? $premi->bpjs_tk_snapshot['nomor_pranota'] ?? '',
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        // Keep identifiers intact and user-entered text out of Excel formulas.
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return ['K' => '#,##0.00', 'N' => '#,##0.00', 'O' => '#,##0.00'];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:P'.$sheet->getHighestRow());
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)
            ->setRowsToRepeatAtTopByStartAndEnd(1, 1);

        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2563EB']]]];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $lastDetail = $sheet->getHighestRow();
            $totalRow = $lastDetail + 1;
            $sheet->setCellValue('J'.$totalRow, 'Total Premi');
            $sheet->getCell('K'.$totalRow)->setValueExplicit($lastDetail > 1 ? '=SUM(K2:K'.$lastDetail.')' : '=0', DataType::TYPE_FORMULA);
            foreach (['N', 'O'] as $column) {
                $sheet->getCell($column.$totalRow)->setValueExplicit($lastDetail > 1 ? '=SUM('.$column.'2:'.$column.$lastDetail.')' : '=0', DataType::TYPE_FORMULA);
            }
            $sheet->getStyle('J'.$totalRow.':O'.$totalRow)->getFont()->setBold(true);
        }];
    }
}
