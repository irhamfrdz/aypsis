<?php

namespace App\Exports;

use App\Models\Karyawan;
use App\Models\PranotaPuml;
use App\Models\UangMakan;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class PranotaPumlExport extends DefaultValueBinder implements FromArray, WithColumnFormatting, WithCustomValueBinder, WithEvents, WithTitle
{
    protected PranotaPuml $puml;

    protected array $rows = [];

    protected int $dataRowCount = 0;

    // Totals computed in array() for use in registerEvents()
    protected float $sumHadir = 0;

    protected float $sumLemburCount = 0;

    protected float $sumTotalLembur = 0;

    protected float $sumTotalUm = 0;

    protected float $sumPotTerlambat = 0;

    protected float $sumPotUtang = 0;

    protected float $sumPotBpjs = 0;

    protected float $sumPotPph = 0;

    protected float $sumTerima = 0;

    public function __construct(PranotaPuml $puml)
    {
        $this->puml = $puml;
    }

    public function title(): string
    {
        return 'PUML '.$this->puml->nomor_pranota;
    }

    /**
     * Force NIK (col C) and No REK (col E) as text strings to preserve leading zeros
     * and suppress Excel's "number stored as text" warning triangle.
     */
    public function bindValue(Cell $cell, $value)
    {
        if (in_array($cell->getColumn(), ['C', 'E']) && $cell->getRow() >= 6) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            $cell->getIgnoredErrors()->setNumberStoredAsText(true);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnFormats(): array
    {
        return [
            'C' => NumberFormat::FORMAT_TEXT,
            'E' => NumberFormat::FORMAT_TEXT,
            'G' => '#,##0',
            'I' => '#,##0',
            'J' => '#,##0',
            'K' => '#,##0',
            'L' => '#,##0',
            'M' => '#,##0',
            'N' => '#,##0',
            'O' => '#,##0',
        ];
    }

    public function array(): array
    {
        $puml = $this->puml->load([
            'uangMakans.details.karyawan',
            'lemburs.karyawans.karyawan',
            'potongans',
            'creator.karyawan',
        ]);

        // ── Potongan map ──────────────────────────────────────────────
        $potonganMap = [];
        foreach ($puml->potongans as $pot) {
            $tipe = class_basename($pot->tipe_karyawan ?: Karyawan::class);
            $potonganMap[$tipe.'_'.$pot->karyawan_id] = $pot;
        }

        // ── Build karyawan rekap ──────────────────────────────────────
        $karyawanRekap = [];

        // From uang makan
        foreach ($puml->uangMakans as $um) {
            foreach ($um->details as $d) {
                $tipe = class_basename($d->tipe_karyawan ?: Karyawan::class);
                $kid = $tipe.'_'.$d->karyawan_id;
                $pot = $potonganMap[$kid] ?? null;

                $kar = $d->karyawan;
                if (! $kar && $d->karyawan_id) {
                    $kar = Karyawan::find($d->karyawan_id);
                }

                $hadir = (float) ($d->kehadiran ?? 0);
                $nominalAwal = (float) ($d->nominal_awal ?? 0);
                $rate = ($hadir > 0 && $nominalAwal > 0) ? round($nominalAwal / $hadir) : 0;
                $totalAkhir = (float) ($d->total_akhir ?? 0);

                if ($rate == 0 && $kar && ! empty($kar->nominal_uang_makan)) {
                    $rate = (float) $kar->nominal_uang_makan;
                }
                if ($rate == 0 && $d->karyawan_id) {
                    $latestUm = UangMakan::where('karyawan_id', $d->karyawan_id)->latest('tanggal')->first();
                    if ($latestUm && $latestUm->nominal > 0) {
                        $rate = (float) $latestUm->nominal;
                    }
                }
                if ($hadir == 0 && $totalAkhir > 0 && $rate > 0) {
                    $hadir = round($totalAkhir / $rate);
                }

                if (! isset($karyawanRekap[$kid])) {
                    $karyawanRekap[$kid] = [
                        'karyawan' => $kar,
                        'hadir' => $hadir,
                        'nominal_per_hari' => $rate,
                        'total_uang_makan' => $totalAkhir,
                        'total_lembur' => 0,
                        'pot_terlambat' => $pot ? (float) ($pot->pot_terlambat ?? 0) : 0,
                        'pot_utang' => $pot ? (float) ($pot->pot_utang ?? 0) : 0,
                        'pot_bpjs' => $pot ? (float) ($pot->pot_bpjs ?? 0) : 0,
                        'pot_pph' => $pot ? (float) ($pot->pot_pph ?? 0) : 0,
                    ];
                } else {
                    $karyawanRekap[$kid]['hadir'] += $hadir;
                    $karyawanRekap[$kid]['total_uang_makan'] += $totalAkhir;
                    if ($rate > 0) {
                        $karyawanRekap[$kid]['nominal_per_hari'] = $rate;
                    }
                }
            }
        }

        // From lembur
        foreach ($puml->lemburs as $lm) {
            foreach ($lm->karyawans as $d) {
                $kid = 'Karyawan_'.$d->karyawan_id;
                $pot = $potonganMap[$kid] ?? null;

                $kar = $d->karyawan;
                if (! $kar && $d->karyawan_id) {
                    $kar = Karyawan::find($d->karyawan_id);
                }

                if (! isset($karyawanRekap[$kid])) {
                    $rate = ($kar && ! empty($kar->nominal_uang_makan)) ? (float) $kar->nominal_uang_makan : 0;
                    if ($rate == 0 && $d->karyawan_id) {
                        $latestUm = UangMakan::where('karyawan_id', $d->karyawan_id)->latest('tanggal')->first();
                        if ($latestUm && $latestUm->nominal > 0) {
                            $rate = (float) $latestUm->nominal;
                        }
                    }

                    $karyawanRekap[$kid] = [
                        'karyawan' => $kar,
                        'hadir' => 0,
                        'nominal_per_hari' => $rate,
                        'total_uang_makan' => 0,
                        'total_lembur' => (float) ($d->total_akhir ?? 0),
                        'pot_terlambat' => $pot ? (float) ($pot->pot_terlambat ?? 0) : 0,
                        'pot_utang' => $pot ? (float) ($pot->pot_utang ?? 0) : 0,
                        'pot_bpjs' => $pot ? (float) ($pot->pot_bpjs ?? 0) : 0,
                        'pot_pph' => $pot ? (float) ($pot->pot_pph ?? 0) : 0,
                    ];
                } else {
                    $karyawanRekap[$kid]['total_lembur'] += (float) ($d->total_akhir ?? 0);
                }
            }
        }

        // ── Periode string ───────────────────────────────────────────
        if ($puml->periode_start && $puml->periode_end) {
            $periodeStr = 'TGL '.$puml->periode_start->format('d/m/Y').' S/D '.$puml->periode_end->format('d/m/Y');
        } elseif ($puml->tanggal_pranota) {
            $periodeStr = 'TGL '.$puml->tanggal_pranota->format('d/m/Y');
        } else {
            $periodeStr = '-';
        }

        // ── Creator name ──────────────────────────────────────────────
        $creatorName = '-';
        if ($puml->creator) {
            $user = $puml->creator;
            if ($user->karyawan) {
                $creatorName = strtoupper(trim($user->karyawan->nama_lengkap ?? $user->username));
            } else {
                $creatorName = strtoupper(trim($user->username ?? '-'));
            }
        }

        // ── Tanggal pranota formatted ─────────────────────────────────
        $tanggalFormatted = '';
        if ($puml->tanggal_pranota) {
            $bulanIndo = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $tgl = $puml->tanggal_pranota;
            $tanggalFormatted = 'JAKARTA, '.$tgl->day.' '.$bulanIndo[(int) $tgl->month].' '.$tgl->year;
        }

        // ── Build rows ────────────────────────────────────────────────
        $rows = [];

        // Row 1: Blank
        $rows[] = array_fill(0, 15, '');
        // Row 2: Title (merged in AfterSheet)
        $rows[] = array_merge(['PERINCIAN UANG MAKAN'], array_fill(0, 14, ''));
        // Row 3: Periode (merged in AfterSheet)
        $rows[] = array_merge(['PERIODE '.$periodeStr], array_fill(0, 14, ''));
        // Row 4: Nomor PUML (merged in AfterSheet)
        $rows[] = array_merge(['NOMOR PUML: '.$puml->nomor_pranota], array_fill(0, 14, ''));

        // Row 5: Column header
        $rows[] = [
            'DEPARTEMEN',
            'NO',
            'NIK',
            'NAMA',
            'No REK',
            'HADIR',
            'RP/HARI',
            'LEMBUR',
            "TOTAL\nLEMBUR",
            "TOTAL\nUANG\nMAKAN",
            "POT\nTERLAMBAT",
            "POT\nUTANG",
            "POT\nBPJS",
            "POT\nPPH",
            'TERIMA',
        ];

        // Rows 6+: Data
        $no = 1;
        $sumHadir = $sumLemburCount = $sumTotalLembur = $sumTotalUm = $sumPotTerlambat = $sumPotUtang = $sumPotBpjs = $sumPotPph = $sumTerima = 0.0;

        foreach ($karyawanRekap as $data) {
            $kar = $data['karyawan'];
            $nik = $kar ? trim((string) ($kar->nik ?? '')) : '';
            $nama = $kar ? strtoupper(trim((string) ($kar->nama_lengkap ?? ''))) : '-';
            $departemen = $kar ? strtoupper(trim((string) ($kar->departemen ?? ''))) : '';
            $noRek = $kar ? trim((string) ($kar->akun_bank ?: ($kar->no_rekening ?? ''))) : '';

            $hadir = $data['hadir'] > 0 ? (int) $data['hadir'] : null;
            $rpHari = $data['nominal_per_hari'] > 0 ? (float) $data['nominal_per_hari'] : null;
            $lemburFlag = $data['total_lembur'] > 0 ? 1 : null;
            $totalLembur = $data['total_lembur'] > 0 ? (float) $data['total_lembur'] : null;
            $totalUangMakan = $data['total_uang_makan'] > 0 ? (float) $data['total_uang_makan'] : null;
            $potTerlambat = $data['pot_terlambat'] != 0 ? (float) $data['pot_terlambat'] : null;
            $potUtang = $data['pot_utang'] != 0 ? (float) $data['pot_utang'] : null;
            $potBpjs = $data['pot_bpjs'] != 0 ? (float) $data['pot_bpjs'] : null;

            $potPph = $data['pot_pph'] != 0 ? (float) $data['pot_pph'] : null;

            $terima = max(0, (float) (
                $data['total_uang_makan']
                + $data['total_lembur']
                - $data['pot_terlambat']
                - $data['pot_utang']
                - $data['pot_bpjs']
                - $data['pot_pph']
            ));

            // Accumulate totals
            $sumHadir += (float) ($hadir ?? 0);
            $sumLemburCount += (float) ($lemburFlag ?? 0);
            $sumTotalLembur += (float) ($totalLembur ?? 0);
            $sumTotalUm += (float) ($totalUangMakan ?? 0);
            $sumPotTerlambat += (float) ($potTerlambat ?? 0);
            $sumPotUtang += (float) ($potUtang ?? 0);
            $sumPotBpjs += (float) ($potBpjs ?? 0);
            $sumPotPph += (float) ($potPph ?? 0);
            $sumTerima += $terima;

            $rows[] = [
                $departemen,
                $no++,
                $nik,
                $nama,
                $noRek,
                $hadir,
                $rpHari,
                $lemburFlag,
                $totalLembur,
                $totalUangMakan,
                $potTerlambat,
                $potUtang,
                $potBpjs,
                $potPph,
                $terima,
            ];
        }

        // TOTAL row (row after last data)
        $rows[] = [
            '',
            '',
            '',
            'TOTAL',
            '',
            $sumHadir > 0 ? (int) $sumHadir : null,
            null,
            $sumLemburCount > 0 ? (int) $sumLemburCount : null,
            $sumTotalLembur > 0 ? $sumTotalLembur : null,
            $sumTotalUm > 0 ? $sumTotalUm : null,
            $sumPotTerlambat != 0 ? $sumPotTerlambat : null,
            $sumPotUtang != 0 ? $sumPotUtang : null,
            $sumPotBpjs != 0 ? $sumPotBpjs : null,
            $sumPotPph != 0 ? $sumPotPph : null,
            $sumTerima,
        ];

        // 2 blank spacer rows
        $rows[] = array_fill(0, 15, '');
        $rows[] = array_fill(0, 15, '');

        // Footer: kota & tanggal, then nama pembuat
        $rows[] = ['', '', '', '', '', '', '', '', $tanggalFormatted, '', '', '', '', '', ''];
        $rows[] = ['', '', '', '', '', '', '', '', $creatorName, '', '', '', '', '', ''];

        // Store counters for AfterSheet
        $this->dataRowCount = count($karyawanRekap);
        $this->sumHadir = $sumHadir;
        $this->sumLemburCount = $sumLemburCount;
        $this->sumTotalLembur = $sumTotalLembur;
        $this->sumTotalUm = $sumTotalUm;
        $this->sumPotTerlambat = $sumPotTerlambat;
        $this->sumPotUtang = $sumPotUtang;
        $this->sumPotBpjs = $sumPotBpjs;
        $this->sumPotPph = $sumPotPph;
        $this->sumTerima = $sumTerima;
        $this->rows = $rows;

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $dataLast = 5 + $this->dataRowCount; // last data row (row 5 = header)
                $totalRow = $dataLast + 1;            // TOTAL row
                $footerKota = $totalRow + 3;         // 2 spacers then footer
                $footerNama = $footerKota + 1;

                // ── Column widths ──────────────────────────────────────
                $sheet->getColumnDimension('A')->setWidth(26);
                $sheet->getColumnDimension('B')->setWidth(6);
                $sheet->getColumnDimension('C')->setWidth(13);
                $sheet->getColumnDimension('D')->setWidth(40);
                $sheet->getColumnDimension('E')->setWidth(22);
                $sheet->getColumnDimension('F')->setWidth(9);
                $sheet->getColumnDimension('G')->setWidth(16);
                $sheet->getColumnDimension('H')->setWidth(11);
                $sheet->getColumnDimension('I')->setWidth(18);
                $sheet->getColumnDimension('J')->setWidth(20);
                $sheet->getColumnDimension('K')->setWidth(18);
                $sheet->getColumnDimension('L')->setWidth(18);
                $sheet->getColumnDimension('M')->setWidth(18);
                $sheet->getColumnDimension('N')->setWidth(18);
                $sheet->getColumnDimension('O')->setWidth(19);

                // ── Title / Periode (rows 2 & 3) ──────────────────────
                $sheet->mergeCells('A2:O2');
                $sheet->mergeCells('A3:O3');
                $sheet->mergeCells('A4:O4');
                $sheet->getStyle('A4')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'name' => 'Calibri'],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(4)->setRowHeight(23);

                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 14, 'name' => 'Calibri'],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12, 'name' => 'Calibri'],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // ── Column header (row 5) ─────────────────────────────
                $sheet->getRowDimension(5)->setRowHeight(64);
                $sheet->getStyle('A5:O5')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 12,
                        'name' => 'Calibri',
                        'color' => ['argb' => 'FF000000'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FFFFFF00'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['argb' => 'FF000000'],
                        ],
                    ],
                ]);

                if ($this->dataRowCount > 0) {
                    // AutoFilter hanya sampai data (exclude total row)
                    $sheet->setAutoFilter("A5:O{$dataLast}");

                    // ── Data rows (6 .. dataLast) ─────────────────────
                    $sheet->getStyle("A6:O{$dataLast}")->applyFromArray([
                        'font' => ['size' => 12, 'name' => 'Calibri'],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FF000000'],
                            ],
                        ],
                    ]);

                    for ($r = 6; $r <= $dataLast; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(27);
                    }

                    // Currency: G, I, J, K, L, M, N, O (data rows)
                    foreach (['G', 'I', 'J', 'K', 'L', 'M', 'N', 'O'] as $col) {
                        $sheet->getStyle("{$col}6:{$col}{$dataLast}")
                            ->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle("{$col}6:{$col}{$dataLast}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                            ->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // Text format: C (NIK), E (No REK)
                    foreach (['C', 'E'] as $col) {
                        $sheet->getStyle("{$col}6:{$col}{$dataLast}")
                            ->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                    }

                    // Suppress Excel green warning triangle for numbers stored as text
                    for ($r = 6; $r <= $dataLast; $r++) {
                        $sheet->getCell("C{$r}")->getIgnoredErrors()->setNumberStoredAsText(true);
                        $sheet->getCell("E{$r}")->getIgnoredErrors()->setNumberStoredAsText(true);
                    }

                    // Left: A (Departemen), D (Nama), E (No REK)
                    foreach (['A', 'D', 'E'] as $col) {
                        $sheet->getStyle("{$col}6:{$col}{$dataLast}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                            ->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // Center: B, C, F, H
                    foreach (['B', 'C', 'F', 'H'] as $col) {
                        $sheet->getStyle("{$col}6:{$col}{$dataLast}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // ── TOTAL row ─────────────────────────────────────
                    $sheet->getRowDimension($totalRow)->setRowHeight(28);
                    $sheet->getStyle("A{$totalRow}:O{$totalRow}")->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'size' => 12,
                            'name' => 'Calibri',
                            'color' => ['argb' => 'FF000000'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FFFFFF00'], // yellow same as header
                        ],
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color' => ['argb' => 'FF000000'],
                            ],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                    ]);

                    // Merge A-C for "TOTAL" label text in column D
                    $sheet->mergeCells("A{$totalRow}:C{$totalRow}");
                    $sheet->getStyle("D{$totalRow}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Currency format for TOTAL row numeric columns
                    foreach (['F', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'] as $col) {
                        $sheet->getStyle("{$col}{$totalRow}")
                            ->getNumberFormat()->setFormatCode('#,##0');
                        $sheet->getStyle("{$col}{$totalRow}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                            ->setVertical(Alignment::VERTICAL_CENTER);
                    }

                    // ── Footer rows ───────────────────────────────────
                    // Merge I:O for kota/tanggal and nama
                    $sheet->mergeCells("I{$footerKota}:O{$footerKota}");
                    $sheet->mergeCells("I{$footerNama}:O{$footerNama}");

                    foreach ([$footerKota, $footerNama] as $fr) {
                        $sheet->getStyle("I{$fr}")->applyFromArray([
                            'font' => ['bold' => true, 'size' => 12, 'name' => 'Calibri'],
                            'alignment' => [
                                'horizontal' => Alignment::HORIZONTAL_CENTER,
                                'vertical' => Alignment::VERTICAL_CENTER,
                            ],
                        ]);
                        $sheet->getRowDimension($fr)->setRowHeight(23);
                    }
                }
            },
        ];
    }
}
