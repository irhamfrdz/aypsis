<?php

namespace App\Http\Controllers;

use App\Models\StockAmprahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockAmprahanTransactionController extends Controller
{
    private const TYPES = ['OPERASIONAL', 'PEMBELIAN BARANG', 'JASA PERBAIKAN'];

    private function stocks()
    {
        $query = StockAmprahan::query();
        $user = auth()->user();
        if ($user && $user->karyawan && strtoupper($user->karyawan->cabang ?? '') === 'BATAM'
            && ! $user->hasRole('Super Admin') && ! $user->hasRole('Admin')) {
            $query->where('lokasi', 'like', '%BATAM%');
        }

        return $query;
    }

    public function template()
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Jenis Transaksi');
        $sheet->fromArray(['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI', 'NAMA TOKO', 'ID STOK', 'HARGA SATUAN', 'TIPE', 'LOKASI', 'SATUAN'], null, 'A1');
        $reference = $book->createSheet();
        $reference->setTitle('Daftar Kategori');
        foreach (StockAmprahan::KATEGORI_UTAMA as $index => $category) {
            $reference->setCellValue('A'.($index + 1), $category);
        }
        $reference->getColumnDimension('A')->setWidth(45);
        $book->addNamedRange(new NamedRange('KategoriUtama', $reference, '$A$1:$A$'.count(StockAmprahan::KATEGORI_UTAMA)));
        // Leave item names blank for users to enter their own mapping.
        for ($i = 2; $i <= 1001; $i++) {
            $validation = $sheet->getCell('B'.$i)->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST)->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)
                ->setErrorTitle('Jenis transaksi tidak valid')->setError('Pilih jenis transaksi dari daftar.')
                ->setFormula1('"'.implode(',', self::TYPES).'"');
            $categoryValidation = $sheet->getCell('C'.$i)->getDataValidation();
            $categoryValidation->setType(DataValidation::TYPE_LIST)->setErrorStyle(DataValidation::STYLE_STOP)
                ->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)
                ->setErrorTitle('Kategori tidak valid')->setError('Pilih kategori utama dari daftar.')
                ->setFormula1('=KategoriUtama');
        }
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(65);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(45);
        $sheet->getColumnDimension('D')->setWidth(25);
        $sheet->getColumnDimension('E')->setWidth(22);
        $sheet->getColumnDimension('F')->setWidth(40);
        foreach (['G', 'H', 'I', 'J', 'K'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(24);
        }
        $sheet->getStyle('D2:D1001')->getNumberFormat()->setFormatCode('@');
        $sheet->getStyle('E2:E1001')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:K1001');
        $instructions = $book->createSheet();
        $instructions->setTitle('Petunjuk');
        $instructions->fromArray([
            ['PETUNJUK'],
            ['Isi NAMA BARANG sendiri sesuai nama stok, lalu pilih JENIS TRANSAKSI dan/atau KATEGORI UTAMA menggunakan dropdown.'],
            ['Dropdown tersedia untuk 1000 baris isian (baris 2 sampai 1001).'],
            ['Nama barang dan nomor bukti dicocokkan utuh, tanpa membedakan huruf besar/kecil dan spasi berlebih.'],
            ['Isi TANGGAL BELI (YYYY-MM-DD atau DD/MM/YYYY). Pencocokan memakai nama barang dan tanggal beli. NO BUKTI dan NAMA TOKO kosong atau - tidak membatasi pencocokan; jika diisi harus sesuai data stok.'],
            ['Kolom jenis transaksi atau kategori kosong tidak mengubah nilai lama. Kombinasi identitas tidak ditemukan atau data tidak valid membatalkan seluruh upload.'],
            ['ID STOK, HARGA SATUAN, TIPE, LOKASI, SATUAN opsional untuk membedakan transaksi. ID STOK bukan nomor urut No pada export.'],
            ['Beberapa stok yang cocok diperbarui bersama jika nilai tujuan sama. Jika nilai berbeda, baris paling bawah dipakai untuk stok yang cocok.'],
            ['NO BUKTI panjang wajib disimpan sebagai Text dan diketik ulang jika Excel sudah mengubah digitnya.'],
            ['Jangan mengubah judul kolom. Hapus baris yang tidak ingin diperbarui.'],
        ]);
        $instructions->getColumnDimension('A')->setWidth(110);
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
            $book->disconnectWorksheets();
        }, 'Template_Jenis_Transaksi_Stock.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public static function normalizeName($name): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $name)));
    }

    private static function normalizeProof($value): string
    {
        $proof = self::normalizeName($value);

        return $proof === '-' ? '' : $proof;
    }

    private static function parseDate($value): ?string
    {
        if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 2958465) {
            return Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, trim((string) $value));
            if ($date && $date->format($format) === trim((string) $value)) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    public function import(Request $request)
    {
        $request->validate(['file_jenis_transaksi' => 'required|file|mimes:xlsx,xls|max:5120']);
        try {
            $reader = IOFactory::createReaderForFile($request->file('file_jenis_transaksi')->getRealPath());
            $reader->setReadDataOnly(true);
            $book = $reader->load($request->file('file_jenis_transaksi')->getRealPath());
            $rows = $book->getSheet(0)->toArray(null, false, false, false);
            $book->disconnectWorksheets();
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['file_jenis_transaksi' => 'File Excel tidak dapat dibaca. Gunakan template yang disediakan.']);
        }
        $fail = function ($message) {
            throw ValidationException::withMessages(['file_jenis_transaksi' => $message]);
        };
        $header = array_shift($rows);
        $expected = ['NAMA BARANG', 'JENIS TRANSAKSI', 'KATEGORI UTAMA', 'NO BUKTI', 'TANGGAL BELI'];
        $aliases = ['NO. BUKTI' => 'NO BUKTI', 'NOMOR BUKTI' => 'NO BUKTI', 'TANGGAL' => 'TANGGAL BELI', 'VENDOR/TOKO' => 'NAMA TOKO', 'VENDOR' => 'NAMA TOKO', 'NAMA TOKO (VENDOR)' => 'NAMA TOKO', 'ID STOCK' => 'ID STOK'];
        $optional = ['NAMA TOKO', 'ID STOK', 'HARGA SATUAN', 'TIPE', 'LOKASI', 'SATUAN'];
        $columns = [];
        foreach ($header ?? [] as $index => $label) {
            $label = self::normalizeName($label);
            $label = $aliases[$label] ?? $label;
            if (in_array($label, [...$expected, ...$optional], true)) {
                if (isset($columns[$label])) {
                    $fail("Baris 1: kolom {$label} muncul lebih dari satu kali.");
                }
                $columns[$label] = $index;
            }
        }
        foreach ($expected as $label) {
            if (! isset($columns[$label])) {
                $fail("Baris 1: kolom {$label} tidak ditemukan. Gunakan template atau file export Stock Amprahan.");
            }
        }
        $columnLetters = [];
        foreach ($expected as $index => $label) {
            $columnLetters[chr(65 + $index)] = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($columns[$label] + 1);
        }
        $hasVendor = isset($columns['NAMA TOKO']);
        $expected = [...$expected, ...$optional];
        $rows = array_map(function ($row) use ($expected, $columns) {
            return array_map(fn ($label) => isset($columns[$label]) ? ($row[$columns[$label]] ?? null) : null, $expected);
        }, $rows);
        $categories = [];
        foreach (StockAmprahan::KATEGORI_UTAMA as $category) {
            $categories[self::normalizeName($category)] = $category;
        }
        $mapping = [];
        $errors = [];
        $sourceRows = [];
        $fieldRows = [];
        $conflicts = 0;
        $numericProofRows = [];
        foreach ($rows as $index => $row) {
            $type = self::normalizeName($row[1] ?? '');
            if ($type === 'PERBAIKAN/JASA') {
                $type = 'JASA PERBAIKAN';
            }
            $category = self::normalizeName($row[2] ?? '');
            if ($type === '' && $category === '') {
                continue;
            }
            $name = self::normalizeName($row[0] ?? '');
            $line = $index + 2;
            $context = "Baris {$line}, nama barang \"".trim((string) ($row[0] ?? ''))."\"";
            $rawProof = $row[3] ?? '';
            $isLongNumericProof = (is_int($rawProof) || is_float($rawProof)) && abs((float) $rawProof) >= 1e15;
            $proof = $isLongNumericProof ? sprintf('%.0f', $rawProof) : self::normalizeProof($rawProof);
            $date = self::parseDate($row[4] ?? null);
            $context .= ', No Bukti "'.trim((string) ($row[3] ?? '')).'", Tanggal "'.trim((string) ($row[4] ?? '')).'"';
            $invalid = false;
            if (preg_match('/^\d+(?:\.\d+)?E[+]\d+$/i', $proof)) {
                $errors[] = "{$context}, kolom {$columnLetters['D']} (NO BUKTI): nomor panjang tersimpan sebagai angka/notasi ilmiah. Ubah sel menjadi Text lalu ketik ulang nomor bukti asli; digit yang hilang tidak dapat dipulihkan otomatis.";
                $invalid = true;
            }
            if ($row[6] !== null && trim((string) $row[6]) !== '' && ! preg_match('/^[1-9][0-9]*$/', (string) $row[6])) {
                $errors[] = "{$context}: ID STOK harus bilangan bulat positif, bukan nomor urut export.";
                $invalid = true;
            }
            $price = null;
            if ($row[7] !== null && trim((string) $row[7]) !== '') {
                $rawPrice = str_replace(',', '', trim((string) $row[7]));
                if (! is_numeric($rawPrice) || (float) $rawPrice < 0) {
                    $errors[] = "{$context}: HARGA SATUAN tidak valid. Gunakan angka, contoh 550000.";
                    $invalid = true;
                } else {
                    $price = (float) $rawPrice;
                }
            }
            if ($date === null) {
                $errors[] = "{$context}, kolom {$columnLetters['E']} (TANGGAL BELI): wajib diisi dengan tanggal valid (YYYY-MM-DD atau tanggal Excel).";
                $invalid = true;
            }
            if ($name === '') {
                $errors[] = "{$context}, kolom {$columnLetters['A']} (NAMA BARANG): wajib diisi.";
                $invalid = true;
            }
            if ($type !== '' && ! in_array($type, self::TYPES, true)) {
                $errors[] = "{$context}, kolom {$columnLetters['B']} (JENIS TRANSAKSI): nilai \"{$type}\" tidak valid. Pilih OPERASIONAL, PEMBELIAN BARANG, atau JASA PERBAIKAN.";
                $invalid = true;
            }
            if ($category !== '' && ! isset($categories[$category])) {
                $errors[] = "{$context}, kolom {$columnLetters['C']} (KATEGORI UTAMA): nilai \"{$category}\" tidak valid. Gunakan pilihan dropdown pada template.";
                $invalid = true;
            }
            if ($invalid) {
                continue;
            }
            $vendor = $hasVendor ? self::normalizeProof($row[5] ?? '') : null;
            $context .= $hasVendor ? ', Nama Toko \"'.($row[5] ?? '').'\"' : '';
            $filters = [
                'id' => trim((string) $row[6]) === '' ? null : (int) $row[6],
                'harga_satuan' => $price,
                'type_amprahan' => trim((string) $row[8]) === '' ? null : self::normalizeProof($row[8]),
                'lokasi' => trim((string) $row[9]) === '' ? null : self::normalizeProof($row[9]),
                'satuan' => trim((string) $row[10]) === '' ? null : self::normalizeProof($row[10]),
            ];
            $name = json_encode([$name, $proof, $date, $vendor, $filters], JSON_UNESCAPED_UNICODE);
            $sourceRows[$name][] = $line;
            if ($isLongNumericProof) {
                $numericProofRows[$name][] = $line;
            }
            $values = [];
            if ($type !== '') {
                $values['jenis_transaksi'] = $type;
            }
            if ($category !== '') {
                $values['kategori_utama'] = $categories[$category];
            }
            foreach ($values as $field => $value) {
                if (isset($mapping[$name][$field]) && $mapping[$name][$field] !== $value) {
                    $conflicts++;
                }
                $mapping[$name][$field] = $value;
                $fieldRows[$name][$field] = $line;
            }
        }
        if (! $mapping && ! $errors) {
            $fail('Tidak ada jenis transaksi atau kategori utama yang diisi.');
        }
        $count = DB::transaction(function () use ($mapping, $sourceRows, $errors, $columnLetters, $numericProofRows, $fieldRows, &$conflicts) {
            $baseGroups = $this->stocks()->with('vendorAmprahan')->lockForUpdate()->get(['id', 'nama_barang', 'nomor_bukti', 'tanggal_beli', 'vendor_amprahan_id', 'jenis_transaksi', 'kategori_utama', 'created_at', 'harga_satuan', 'type_amprahan', 'lokasi', 'satuan'])
                ->groupBy(fn ($stock) => json_encode([self::normalizeName($stock->nama_barang), ($stock->tanggal_beli ?? $stock->created_at)?->format('Y-m-d')], JSON_UNESCAPED_UNICODE));
            $groups = collect();
            foreach ($mapping as $name => $values) {
                [$itemName, $proof, $date, $vendor, $filters] = json_decode($name, true);
                $baseKey = json_encode([$itemName, $date], JSON_UNESCAPED_UNICODE);
                $candidates = $baseGroups->get($baseKey, collect());
                if ($proof !== '') {
                    $candidates = $candidates->filter(fn ($stock) => self::normalizeProof($stock->nomor_bukti) === $proof);
                }
                if ($vendor !== null && $vendor !== '') {
                    $candidates = $candidates->filter(fn ($stock) => self::normalizeProof($stock->vendorAmprahan?->nama_toko) === $vendor);
                }
                foreach ($filters as $field => $filter) {
                    if ($filter === null) {
                        continue;
                    }
                    $candidates = $candidates->filter(function ($stock) use ($field, $filter) {
                        return match ($field) {
                            'id' => $stock->id === $filter,
                            'harga_satuan' => abs((float) $stock->harga_satuan - $filter) < 0.005,
                            default => self::normalizeProof($stock->{$field}) === $filter,
                        };
                    });
                }
                $groups->put($name, $candidates);
                if ($candidates->isEmpty()) {
                    $lines = implode(', ', $sourceRows[$name]);
                    if (isset($numericProofRows[$name])) {
                        $errors[] = 'Baris '.$lines.', kolom '.$columnLetters['D'].' (NO BUKTI): nomor angka panjang terbaca sebagai '.$proof.' tetapi tidak cocok persis dengan identitas stok. Excel mungkin mengubah digit; periksa nomor asli, ubah sel menjadi Text, lalu ketik ulang. Sistem tidak menebak nomor bukti.';
                        continue;
                    }
                    $errors[] = 'Baris '.$lines.', kolom '.implode('/', [$columnLetters['A'], $columnLetters['D'], $columnLetters['E']]).': kombinasi NAMA BARANG, NO BUKTI, TANGGAL BELI, NAMA TOKO '.$name.' tidak ditemukan dalam stok yang dapat Anda akses.';
                }
            }
            // Resolve each field using its last nonblank Excel row, including overlapping targets.
            $updates = [];
            $updateRows = [];
            foreach ($mapping as $key => $values) {
                foreach ($groups->get($key) as $stock) {
                    foreach ($values as $field => $value) {
                        $line = $fieldRows[$key][$field];
                        if (isset($updates[$stock->id][$field]) && $updates[$stock->id][$field] !== $value) {
                            $conflicts++;
                        }
                        if (! isset($updateRows[$stock->id][$field]) || $line > $updateRows[$stock->id][$field]) {
                            $updates[$stock->id][$field] = $value;
                            $updateRows[$stock->id][$field] = $line;
                        }
                    }
                }
            }
            if ($errors) {
                throw ValidationException::withMessages(['file_jenis_transaksi' => $errors]);
            }
            $count = 0;
            $saved = [];
            foreach ($groups as $candidates) {
                foreach ($candidates as $stock) {
                    if (isset($saved[$stock->id])) {
                        continue;
                    }
                    $saved[$stock->id] = true;
                    $stock->fill($updates[$stock->id]);
                    if ($stock->isDirty()) {
                        $stock->updated_by = auth()->id();
                        $stock->save();
                        $count++;
                    }
                }
            }

            return $count;
        });

        $message = "Jenis transaksi / kategori utama berhasil diperbarui pada {$count} data stok.";
        if ($conflicts > 0) {
            $message .= " {$conflicts} perbedaan nilai diloloskan menggunakan isian terakhir (baris paling bawah) untuk stok yang cocok.";
        }

        return redirect()->route('stock-amprahan.index')->with('success', $message);
    }
}
