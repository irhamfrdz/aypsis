<?php

namespace App\Exports;

use App\Models\MasterKartuBensinBatam;
use App\Services\KartuBensinBatamHistoryService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class KartuBensinBatamHistorySheet extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithCustomStartCell, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(private MasterKartuBensinBatam $card, private int $index) {}

    public function collection()
    {
        $histories = $this->card->histories()->with('createdBy.karyawan')->latest()->orderByDesc('id')->get();
        app(KartuBensinBatamHistoryService::class)->attachLegacyTransactions($this->card, $histories);

        return $histories;
    }

    public function title(): string
    {
        $number = str_replace(['\\', '/', '?', '*', ':', '[', ']', "'"], '-', $this->card->nomor_kartu);

        return mb_substr($this->index.'-'.$number, 0, 31);
    }

    public function startCell(): string
    {
        return 'A6';
    }

    public function headings(): array
    {
        return ['Tanggal & Waktu', 'No. Transaksi', 'Pranota', 'Biaya Admin', 'Total Pranota', 'Tipe Aksi', 'Nominal', 'Saldo Sebelum', 'Saldo Sesudah', 'Keterangan', 'Diinput Oleh'];
    }

    public function map($log): array
    {
        return [
            $log->tanggal ? Date::dateTimeToExcel($log->tanggal) : null,
            $log->nomor_transaksi ?? $log->legacy_nomor_transaksi ?? '-',
            $log->nomor_pranota ?: '-',
            $log->nomor_pranota ? (float) $log->biaya_admin : null,
            $log->nomor_pranota ? (float) $log->nominal + (float) $log->biaya_admin : null,
            $log->tipe === 'bertambah' ? 'Bertambah' : 'Berkurang',
            ($log->tipe === 'bertambah' ? 1 : -1) * (float) $log->nominal,
            (float) $log->saldo_sebelum, (float) $log->saldo_sesudah,
            $log->keterangan ?? '-', $log->createdBy?->name ?? 'System',
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        // Preserve long card/transaction numbers and keep text out of formula cells.
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return ['A' => 'dd/mm/yyyy hh:mm', 'D' => '#,##0.00', 'E' => '#,##0.00', 'G' => '+#,##0.00;-#,##0.00;0.00', 'H' => '#,##0.00', 'I' => '#,##0.00'];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'RIWAYAT KARTU BENSIN BATAM');
        foreach ([
            'A2' => 'Nomor Kartu', 'B2' => (string) $this->card->nomor_kartu,
            'D2' => 'Nama Kartu', 'E2' => $this->card->nama_kartu,
            'A3' => 'Provider', 'B3' => $this->card->provider,
            'D3' => 'Kendaraan', 'E3' => $this->card->mobil?->nomor_polisi ?? '-',
            'A4' => 'Status', 'B4' => $this->card->status === 'aktif' ? 'Aktif' : 'Tidak Aktif',
            'D4' => 'Saldo Saat Ini',
        ] as $cell => $value) {
            $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
        }
        $sheet->setCellValue('E4', (float) $this->card->saldo);
        $sheet->getStyle('E4')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->freezePane('A7');
        $sheet->setAutoFilter('A6:K'.$sheet->getHighestRow());
        $sheet->getColumnDimension('J')->setAutoSize(false)->setWidth(55);
        $sheet->getStyle('J7:J'.max(7, $sheet->getHighestRow()))->getAlignment()->setWrapText(true);

        return [1 => ['font' => ['bold' => true, 'size' => 14]], 6 => [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']],
        ]];
    }
}
