<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class RekapPerbaikanKontainerExport extends StringValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStrictNullComparison, WithCustomValueBinder
{
    public function __construct(private string $nomorKontainer, private Collection $riwayat) {}

    public function bindValue(Cell $cell, $value)
    {
        if (is_int($value) || is_float($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function headings(): array
    {
        return ['No', 'No. Kontainer', 'No. Perbaikan', 'Pranota', 'Tanggal Pranota', 'Bengkel', 'Keterangan', 'Estimasi', 'Biaya Riil', 'Biaya Cat', 'Status'];
    }

    public function collection(): Collection
    {
        $rows = $this->riwayat->values()->map(fn ($item, $index) => [
            $index + 1, $this->nomorKontainer, $item->no_perbaikan ?? '-',
            $item->nomor_pranota ?? 'Belum ada pranota',
            isset($item->tanggal_pranota) ? \Carbon\Carbon::parse($item->tanggal_pranota)->format('d/m/Y') : '-',
            $item->bengkel ?? '-', $item->keterangan_kerusakan ?? '-',
            (float) ($item->estimasi_biaya ?? 0), (float) ($item->biaya_riil ?? 0),
            (float) ($item->biaya_cat ?? 0), ucfirst($item->status ?? 'Proses'),
        ]);
        $rows->push(['', '', '', '', '', '', 'TOTAL KESELURUHAN',
            (float) $this->riwayat->sum('estimasi_biaya'), (float) $this->riwayat->sum('biaya_riil'),
            (float) $this->riwayat->sum('biaya_cat'), '',
        ]);

        return $rows;
    }

    public function columnFormats(): array
    {
        return array_fill_keys(['H', 'I', 'J'], '"Rp "#,##0');
    }
}
