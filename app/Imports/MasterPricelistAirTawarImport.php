<?php

namespace App\Imports;

use App\Models\MasterPricelistAirTawar;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MasterPricelistAirTawarImport implements SkipsEmptyRows, ToModel, WithHeadingRow
{
    use RemembersRowNumber;

    private $successCount = 0;

    private $errors = [];

    public function model(array $row)
    {
        $namaAgen = trim((string) $this->getRowValue($row, ['nama_agen', 'agen', 'nama']));
        $hargaRaw = $this->getRowValue($row, ['harga', 'price', 'biaya']);
        $keterangan = trim((string) $this->getRowValue($row, ['keterangan', 'note', 'notes']));
        $lokasi = $this->normalizeLokasi($this->getRowValue($row, ['lokasi', 'location']));
        $harga = $this->cleanNumber($hargaRaw);

        if ($namaAgen === '' || $harga <= 0) {
            $this->errors[] = "Baris {$this->getRowNumber()}: Nama agen dan harga lebih dari nol wajib diisi.";

            return null;
        }

        $existing = MasterPricelistAirTawar::where('nama_agen', $namaAgen)
            ->where('lokasi', $lokasi)
            ->where(function ($query) use ($keterangan) {
                $query->where('keterangan', $keterangan);
                if ($keterangan === '') {
                    $query->orWhereNull('keterangan');
                }
            })->first();

        if ($existing) {
            $existing->update(['harga' => $harga]);
            $this->successCount++;

            return null;
        }

        $this->successCount++;

        return new MasterPricelistAirTawar([
            'nama_agen' => $namaAgen,
            'harga' => $harga,
            'keterangan' => $keterangan,
            'lokasi' => $lokasi,
        ]);
    }

    private function getRowValue(array $row, array $possibleKeys)
    {
        foreach ($possibleKeys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return '';
    }

    private function cleanNumber($value)
    {
        if ($value === null || $value === '') {
            return 0;
        }
        // Remove Rp, dots, commas, spaces
        $cleaned = preg_replace('/[^\d,.-]/', '', (string) $value);
        // Handle comma as decimal separator
        $cleaned = str_replace(',', '.', $cleaned);

        return (float) $cleaned;
    }

    private function normalizeLokasi($value)
    {
        $val = trim(strtolower((string) $value));
        if (in_array(ucfirst($val), ['Jakarta', 'Batam', 'Pinang'])) {
            return ucfirst($val);
        }

        // default
        return 'Jakarta';
    }

    public function getSuccessCount()
    {
        return $this->successCount;
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
