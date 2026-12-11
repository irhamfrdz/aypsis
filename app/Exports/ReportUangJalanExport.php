<?php

namespace App\Exports;

use App\Models\Karyawan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportUangJalanExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles
{
    protected $uangJalans;

    protected $startDate;

    protected $endDate;

    protected $adjustmentsByUjId;

    protected $adjustmentRowIndices = [];

    public function __construct($uangJalans, $startDate, $endDate, $adjustmentsByUjId = null)
    {
        $this->uangJalans = $uangJalans;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->adjustmentsByUjId = $adjustmentsByUjId ?? collect();
    }

    public function array(): array
    {
        $rows = [];
        $index = 0;
        $dataRowStart = 5; // headings take rows 1-4, data starts at row 5
        $normalize = fn ($value) => preg_replace('/[^\pL\pN]/u', '', mb_strtolower(trim((string) $value)));
        $karyawansByName = collect();
        if ($this->uangJalans->isNotEmpty()) {
            foreach (Karyawan::query()->get(['nama_lengkap', 'nama_panggilan', 'nik', 'plat']) as $karyawan) {
                if (! filled($karyawan->nik)) {
                    continue;
                }
                foreach (['nama_lengkap', 'nama_panggilan'] as $field) {
                    $key = $normalize($karyawan->{$field});
                    if ($key !== '') {
                        $karyawansByName[$key] = ($karyawansByName[$key] ?? collect())->push($karyawan);
                    }
                }
            }
        }

        foreach ($this->uangJalans as $uj) {
            $index++;

            $standalonePayment = $uj->_standalone_payment ?? null;
            $relatedSJ = $uj->suratJalan ?? $uj->suratJalanBongkaran;
            $typeLabel = $uj->_report_type ?? ($standalonePayment ? 'Aktivitas Lain' : ($uj->surat_jalan_id ? 'Muat' : ($uj->surat_jalan_bongkaran_id ? 'Bongkar' : '-')));
            $sjNumber = $uj->suratJalan ? $uj->suratJalan->no_surat_jalan : ($uj->suratJalanBongkaran ? $uj->suratJalanBongkaran->nomor_surat_jalan : '-');
            $supir = $relatedSJ->supir ?? '-';
            $plat = $relatedSJ->no_plat ?? '-';
            $nik = $relatedSJ->supirKaryawan->nik ?? '-';
            if ($plat === '-' || trim((string) $plat) === '') {
                $plat = $relatedSJ->supirKaryawan->plat ?? '-';
                if (! $plat || $plat === '-') {
                    $plateCandidates = ($karyawansByName[$normalize($supir)] ?? collect())->unique('nik')->filter(fn ($karyawan) => filled($karyawan->plat));
                    if ($plateCandidates->count() === 1) {
                        $plat = $plateCandidates->first()->plat;
                    }
                }
            }
            if ($nik === '-') {
                $candidates = ($karyawansByName[$normalize($supir)] ?? collect())->unique('nik');
                if ($candidates->count() > 1) {
                    $plateMatches = $candidates->filter(fn ($karyawan) => $normalize($karyawan->plat) !== '' && $normalize($karyawan->plat) === $normalize($plat));
                    if ($plateMatches->count() === 1) {
                        $candidates = $plateMatches;
                    }
                }
                if ($candidates->count() === 1) {
                    $nik = (string) $candidates->first()->nik;
                }
            }
            $tujuanAmbil = $relatedSJ->tujuan_pengambilan ?? '-';
            $namaBarang = $relatedSJ->jenis_barang ?? '-';
            if ($uj->_report_kontainer ?? null) {
                $namaBarang .= ' / '.$uj->_report_kontainer;
            }

            $pembayaran = $uj->pranotaUangJalan->flatMap->pembayaranPranotaUangJalans->sortByDesc('tanggal_pembayaran')->first();
            $noBukti = $uj->_report_nomor_bukti ?? ($standalonePayment ? ($standalonePayment->nomor_accurate ?: '-') : ($pembayaran ? $pembayaran->nomor_accurate : '-'));

            $lainLain = ($uj->jumlah_mel ?? 0) + ($uj->jumlah_pelancar ?? 0) + ($uj->jumlah_kawalan ?? 0) + ($uj->jumlah_parkir ?? 0);

            // Calculate total adjustment
            $ujAdjs = $this->adjustmentsByUjId[$uj->id] ?? collect();
            $ujAdjTotal = 0;
            foreach ($ujAdjs as $adj) {
                $nominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));
                $jenisPeny = strtolower($adj->jenis_penyesuaian ?? '');
                if ($jenisPeny === 'penambahan') {
                    $ujAdjTotal += $nominal;
                } else {
                    $ujAdjTotal -= $nominal;
                }
            }

            $rows[] = [
                $index,
                Date::dateTimeToExcel($uj->tanggal_uang_jalan),
                $uj->nomor_uang_jalan,
                $noBukti,
                $sjNumber,
                $typeLabel,
                $namaBarang,
                $tujuanAmbil,
                $supir,
                $nik,
                $plat,
                (float) ($uj->jumlah_uang_jalan ?? 0),
                (float) ($uj->jumlah_mel ?? 0),
                (float) ($uj->jumlah_pelancar ?? 0),
                (float) ($uj->jumlah_kawalan ?? 0),
                (float) ($uj->jumlah_parkir ?? 0),
                (float) $lainLain,
                $ujAdjTotal != 0 ? (float) $ujAdjTotal : 0,
                (float) ($uj->jumlah_total ?? 0),
                $uj->_report_note ?? ($standalonePayment ? ($standalonePayment->keterangan ?: 'Pembayaran Aktivitas Lain') : ''), // Keterangan Adj.
                $uj->createdBy->name ?? '-',
            ];

            // Add adjustment sub-rows
            if ($ujAdjs instanceof \Traversable || is_array($ujAdjs)) {
                foreach ($ujAdjs as $adj) {
                    $adjNominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));
                    $adjJenis = strtolower($adj->jenis_penyesuaian ?? '');
                    $isPembatalan = (($adj->_source_type ?? null) === 'pembatalan');
                    $isPenambahan = ! $isPembatalan && ($adjJenis === 'penambahan');
                    $adjDate = $adj->tanggal_invoice ?? ($adj->tanggal ?? null);
                    $adjNomorInvoice = $adj->nomor_invoice ?? ($adj->nomor ?? '-');
                    $adjNomorBukti = $adj->_resolved_nomor_bukti ?? '-';
                    $adjLabel = $isPembatalan ? 'Pengembalian Uang Jalan (Pembatalan SJ)' : ucfirst($adj->jenis_penyesuaian ?? 'Adjustment');

                    $displayNominal = $isPenambahan ? $adjNominal : -$adjNominal;
                    $adjPenerima = trim((string) ($adj->penerima ?? ''));
                    $adjNamaPenerima = $adjPenerima !== '' ? $adjPenerima : $supir;
                    $candidates = ($karyawansByName[$normalize($adjNamaPenerima)] ?? collect())->unique('nik');
                    if ($candidates->count() > 1 && $normalize($supir) !== '') {
                        $driverMatches = $candidates->filter(fn ($karyawan) => $normalize($karyawan->nama_panggilan) === $normalize($supir));
                        if ($driverMatches->count() === 1) {
                            $candidates = $driverMatches;
                        }
                    }
                    if ($candidates->count() > 1 && $normalize($plat) !== '') {
                        $plateMatches = $candidates->filter(fn ($karyawan) => $normalize($karyawan->plat) === $normalize($plat));
                        if ($plateMatches->count() === 1) {
                            $candidates = $plateMatches;
                        }
                    }
                    $adjNik = $candidates->count() === 1 ? (string) $candidates->first()->nik
                        : ($candidates->isEmpty() && $normalize($adjNamaPenerima) === $normalize($supir) ? $nik : '-');

                    $rows[] = [
                        '',  // No
                        $adjDate ? Date::dateTimeToExcel(\Carbon\Carbon::parse($adjDate)) : '-', // Tanggal
                        $adjNomorInvoice, // Nomor UJ -> shows invoice number
                        $adjNomorBukti, // No. Bukti (Accurate)
                        '', // No. Surat Jalan
                        '', // Tipe
                        '', // Nama Barang
                        '', // Tujuan Ambil
                        $isPenambahan ? $adjNamaPenerima : '', // Nama penerima penambahan
                        $isPenambahan ? $adjNik : '', // NIK penerima jika sesuai supir surat jalan
                        '', // Plat Nomor
                        '', // Uang Jalan
                        '', // Mel
                        '', // Pelancar
                        '', // Kawalan
                        '', // Parkir
                        '', // Total Lain-lain
                        (float) $displayNominal, // Adj. UJ
                        (float) $displayNominal, // GRAND TOTAL adjustment row
                        $adjLabel, // Keterangan Adj.
                        '', // Dibuat Oleh
                    ];

                    // Track adjustment row index for styling
                    $this->adjustmentRowIndices[] = $dataRowStart + count($rows) - 1;
                }
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            ['REPORT RINCIAN UANG JALAN'],
            ['Periode: '.$this->startDate->format('d/m/Y').' s/d '.$this->endDate->format('d/m/Y')],
            [''],
            [
                'No',
                'Tanggal',
                'Nomor UJ / Pranota',
                'No. Bukti (Accurate)',
                'No. Surat Jalan',
                'Tipe',
                'Nama Barang',
                'Tujuan Ambil',
                'Supir',
                'NIK',
                'Plat Nomor',
                'Uang Jalan (Nominal)',
                'Mel',
                'Pelancar',
                'Kawalan',
                'Parkir',
                'Total Lain-lain',
                'Adj. Uang Jalan',
                'GRAND TOTAL',
                'Keterangan Adj.',
                'Dibuat Oleh',
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_DATE_DDMMYYYY,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = 'U'; // 21 columns = A-U
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->mergeCells("A2:{$lastCol}2");

        $lastRow = $sheet->getHighestRow();

        $styles = [
            1 => ['font' => ['bold' => true, 'size' => 16]],
            2 => ['font' => ['bold' => true]],
            4 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'B45309'], // Amber 700
                ],
            ],
            "A1:{$lastCol}{$lastRow}" => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ],
        ];

        // Style adjustment rows with light background
        foreach ($this->adjustmentRowIndices as $rowIdx) {
            $sheet->getStyle("A{$rowIdx}:{$lastCol}{$rowIdx}")->applyFromArray([
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FEF3C7'], // Light amber/yellow
                ],
                'font' => [
                    'italic' => true,
                    'size' => 9,
                ],
            ]);
        }

        return $styles;
    }
}
