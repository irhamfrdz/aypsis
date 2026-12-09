<?php

// Run from the project root; default is read-only. Add --apply to save exact matches.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\StockAmprahan;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

$file = $argv[1] ?? 'Stock_Amprahan_20261208_165402 BENAR Rev01.xlsx';
$apply = in_array('--apply', $argv, true);
$normalize = fn ($value) => mb_strtoupper(preg_replace('/\s+/u', ' ', trim((string) $value)));
$proof = fn ($value) => $normalize($value) === '-' ? '' : $normalize($value);
$number = fn ($value) => round((float) str_replace(',', '', (string) $value), 3);
$key = fn ($name, $receipt, $date) => json_encode([$normalize($name), $proof($receipt), $date]);
$categories = [];
foreach (StockAmprahan::KATEGORI_UTAMA as $category) {
    $categories[$normalize($category)] = $category;
}
$rows = IOFactory::load($file)->getSheet(0)->toArray(null, false, false, false);
$header = array_shift($rows);
$required = [1 => 'NO. BUKTI', 2 => 'TANGGAL', 3 => 'KATEGORI UTAMA', 4 => 'JENIS TRANSAKSI', 5 => 'NAMA BARANG', 6 => 'MASTER/TYPE (SUBKATEGORI)', 7 => 'TIPE', 8 => 'LOKASI', 9 => 'SATUAN', 10 => 'STOCK AWAL', 13 => 'HARGA SATUAN'];
foreach ($required as $index => $title) {
    if ($normalize($header[$index] ?? '') !== $title) {
        throw new RuntimeException('Unexpected source column: '.$title);
    }
}
$stocks = StockAmprahan::with('masterNamaBarangAmprahan')->get();
$groups = $stocks->groupBy(fn ($stock) => $key($stock->nama_barang, $stock->nomor_bukti, ($stock->tanggal_beli ?? $stock->created_at)?->format('Y-m-d')));
$plans = [];
$issues = [];
$blocked = [];
$matchedRows = 0;
foreach ($rows as $index => $row) {
    $line = $index + 2;
    $date = DateTimeImmutable::createFromFormat('!d/m/Y', trim((string) ($row[2] ?? '')));
    $type = $normalize($row[4] ?? '');
    $type = $type === 'PERBAIKAN/JASA' ? 'JASA PERBAIKAN' : $type;
    $category = $categories[$normalize($row[3] ?? '')] ?? null;
    $error = null;
    if (! $date || $date->format('d/m/Y') !== trim((string) $row[2]) || ! $category || ! in_array($type, ['OPERASIONAL', 'PEMBELIAN BARANG', 'JASA PERBAIKAN'], true)) {
        $error = 'Tanggal, jenis transaksi, atau kategori tidak valid';
        $candidates = collect();
    } else {
        $candidates = $groups->get($key($row[5], $row[1], $date->format('Y-m-d')), collect());
        if ($candidates->count() > 1) {
            // Additional source fields distinguish repeated names on the same receipt/date.
            $candidates = $candidates->filter(fn ($stock) =>
                $normalize($stock->lokasi) === $normalize($row[8])
                && $normalize($stock->satuan) === $normalize($row[9])
                && $normalize($stock->type_amprahan) === $normalize($row[7])
                && $normalize($stock->masterNamaBarangAmprahan?->nama_barang ?? '-') === $normalize($row[6])
                && abs((float) $stock->harga_satuan - $number($row[13])) < 0.005
                && abs((float) $stock->jumlah - $number($row[10])) < 0.0005);
        }
        if ($candidates->count() !== 1) {
            $error = $candidates->isEmpty() ? 'Tidak ada kecocokan pasti' : 'Masih cocok dengan beberapa stok';
            foreach ($candidates as $candidate) {
                $blocked[$candidate->id] = true;
            }
        }
    }
    if ($error) {
        $issues[] = [$line, $row[5] ?? '', $row[1] ?? '', $row[2] ?? '', $error, $candidates->pluck('id')->implode(',')];
        continue;
    }
    $stock = $candidates->first();
    $values = ['jenis_transaksi' => $type, 'kategori_utama' => $category];
    if (isset($plans[$stock->id]) && $plans[$stock->id]['values'] !== $values) {
        $blocked[$stock->id] = true;
        $issues[] = [$line, $row[5], $row[1], $row[2], 'Nilai berbeda untuk ID stok yang sama; baris sebelumnya '.$plans[$stock->id]['row'], $stock->id];
        continue;
    }
    $plans[$stock->id] = ['stock' => $stock, 'values' => $values, 'row' => $line];
    $matchedRows++;
}
$plans = array_filter($plans, fn ($plan) => ! isset($blocked[$plan['stock']->id]));
$changes = array_filter($plans, fn ($plan) => $plan['stock']->jenis_transaksi !== $plan['values']['jenis_transaksi'] || $plan['stock']->kategori_utama !== $plan['values']['kategori_utama']);
$dir = storage_path('app/private/stock-classification-'.date('Ymd-His').($apply ? '-apply' : '-preview'));
if (! mkdir($dir, 0777, true) && ! is_dir($dir)) {
    throw new RuntimeException('Cannot create report directory');
}
$report = fopen($dir.'/unresolved.csv', 'w');
fputcsv($report, ['Baris Excel', 'Nama Barang', 'No Bukti', 'Tanggal', 'Alasan', 'ID kandidat']);
foreach ($issues as $issue) {
    fputcsv($report, $issue);
}
fclose($report);
$backup = [];
foreach ($changes as $id => $plan) {
    $backup[] = ['id' => $id, 'source_row' => $plan['row'], 'before' => $plan['stock']->getAttributes(), 'after' => $plan['values']];
}
if (file_put_contents($dir.'/changes.json', json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
    throw new RuntimeException('Cannot write backup');
}
if ($apply) {
    DB::transaction(function () use ($changes) {
        foreach ($changes as $id => $plan) {
            $current = StockAmprahan::lockForUpdate()->findOrFail($id);
            if ($current->getAttributes() !== $plan['stock']->getAttributes()) {
                throw new RuntimeException('Stock changed during analysis: '.$id.'; transaction rolled back');
            }
            $current->fill($plan['values'])->save();
        }
    });
}
echo json_encode(['mode' => $apply ? 'applied' : 'preview', 'source_rows' => count($rows), 'matched_source_rows' => $matchedRows, 'unique_matched_stocks' => count($plans), 'changed_stocks' => count($changes), 'unresolved_rows' => count($issues), 'reports' => $dir], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
