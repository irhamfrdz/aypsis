<?php

namespace App\Console\Commands;

use App\Services\LastDocumentNumbers;
use Illuminate\Console\Command;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportLastDocumentNumbers extends Command
{
    protected $signature = 'nomor:export-terakhir {--output= : New .xlsx file path; default storage/app/exports} {--memory-limit=512M : Memory budget for this export process}';

    protected $description = 'Export last recorded document numbers, sequence patterns and counters without updating database';

    public function handle(LastDocumentNumbers $service): int
    {
        $memory = (string) $this->option('memory-limit');
        if (! preg_match('/^(?:-1|[1-9][0-9]*[KMG]?)$/i', $memory)) {
            $this->error('Invalid memory limit; example: 512M or 1G.');

            return self::FAILURE;
        }
        ini_set('memory_limit', $memory);
        $path = $this->option('output') ?: storage_path('app/exports/nomor-terakhir-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.xlsx');
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xlsx' || file_exists($path)) {
            $this->error('Output must be a new .xlsx file. Existing files are not overwritten.');

            return self::FAILURE;
        }
        if (! is_dir(dirname($path)) && ! mkdir(dirname($path), 0755, true) && ! is_dir(dirname($path))) {
            $this->error('Cannot create output directory.');

            return self::FAILURE;
        }
        $this->info('Scanning database numbering columns (read-only)...');
        $data = $service->collect();
        $this->info('Numbered columns: '.count($data['summary']).'; patterns: '.count($data['patterns']));
        $book = new Spreadsheet;
        $book->removeSheetByIndex(0);
        $sheets = [
            'Petunjuk' => [['Keterangan', 'Nilai'],
                ['Waktu ekspor', now()->toDateTimeString()],
                ['Terakhir dicatat', 'Baris dengan ID terbesar (fallback created_at); bukan nomor urut terbesar.'],
                ['Urut terbesar', 'Dibandingkan hanya dalam pola digit/awalan yang sama; bukan prediksi nomor berikutnya.'],
                ['Periode ODS', 'ODS + MMYY + enam digit urutan dipisah per MMYY.'],
                ['Pola lainnya', 'Kelompok digit terakhir dipisahkan menurut awalan, akhiran, dan panjang digit; periode menyatu tanpa pemisah belum tentu dikenali.'],
                ['Cakupan', 'Semua tabel dengan kolom nomor_*, no_*, kode_*, kode, number, *_number. Nama menu merupakan label turunan nama tabel; termasuk kolom referensi.'],
                ['Pengecualian', 'Nomor identitas/kontak/rekening/BPJS dikecualikan. Kolom dengan nama di luar konvensi tidak otomatis terdeteksi.'],
                ['Data terhapus', 'Soft-deleted turut dihitung; data yang sudah dihapus permanen tidak tersedia.'],
                ['Counter', 'Nilai counter disajikan terpisah; tidak selalu sama dengan dokumen terakhir. Tidak ada counter yang dinaikkan.'],
                ['Konsistensi', 'Jalankan saat input transaksi dihentikan atau pada salinan database agar hasil antar tabel konsisten.'],
            ],
            'Terakhir per kolom' => array_merge([['Menu (label tabel)', 'Tabel', 'Kolom', 'Nomor terakhir dicatat', 'Urut berdasarkan', 'ID / waktu terakhir', 'Created at', 'Jumlah nomor terisi']], $data['summary']),
            'Urutan per pola' => array_merge([['Tabel', 'Kolom', 'Pola', 'Terakhir dicatat', 'Nomor urut terbesar', 'Angka urut terbesar', 'ID / waktu terakhir', 'Jumlah']], $data['patterns']),
            'Counter penomoran' => array_merge([['Tabel', 'ID', 'Modul / kode', 'Nama', 'Counter tersimpan', 'Keterangan', 'Updated at']], $data['counters']),
            'Inventaris kolom' => array_merge([['Menu (label tabel)', 'Tabel', 'Kolom', 'Urut berdasarkan', 'Status']], $data['inventory']),
        ];
        foreach ($sheets as $title => $rows) {
            $sheet = $book->createSheet();
            $sheet->setTitle($title);
            foreach ($rows as $r => $values) {
                foreach (array_values($values) as $c => $value) {
                    // Explicit text preserves leading zeroes and prevents formulas.
                    $sheet->setCellValueExplicit([$c + 1, $r + 1], (string) $value, DataType::TYPE_STRING);
                }
            }
            $sheet->getStyle('1:1')->getFont()->setBold(true);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
            foreach (range('A', 'H') as $column) {
                $sheet->getColumnDimension($column)->setWidth(28);
            }
        }
        try {
            (new Xlsx($book))->save($path);
        } finally {
            $book->disconnectWorksheets();
        }
        $this->info('Excel: '.$path);
        $this->info('Numbered columns: '.count($data['summary']).'; patterns: '.count($data['patterns']));

        return self::SUCCESS;
    }
}
