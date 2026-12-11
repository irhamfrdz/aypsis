<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class TagihanLoloBatamV2ItemsImport implements WithHeadingRow
{
    public function items(Collection $rows): array
    {
        $items = [];
        foreach ($rows as $index => $row) {
            $row = $row->toArray();
            if (collect($row)->every(fn ($value) => $value === null || trim((string) $value) === '')) {
                continue;
            }
            $line = $index + 2;
            if (count($items) >= 100) {
                throw ValidationException::withMessages(['file_excel' => 'Maksimal 100 rincian per upload.']);
            }
            $data = array_intersect_key($row, array_flip(['nomor_kontainer', 'size', 'tanggal_lolo', 'operator_karyawan_id', 'tarif', 'jumlah']));
            foreach ($data as $key => $value) {
                $data[$key] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
            }
            if (isset($data['nomor_kontainer'])) {
                $data['nomor_kontainer'] = strtoupper((string) $data['nomor_kontainer']);
            }
            if (isset($data['size'])) {
                $data['size'] = (string) $data['size'];
            }
            $data['tarif'] = $data['tarif'] ?? 1800;
            $data['jumlah'] = $data['jumlah'] ?? 1;
            if (isset($data['tanggal_lolo'])) {
                try {
                    $value = $data['tanggal_lolo'];
                    $date = is_numeric($value)
                        ? Date::excelToDateTimeObject((float) $value)->format('Y-m-d')
                        : Carbon::createFromFormat('!Y-m-d', (string) $value)->format('Y-m-d');
                    if (! is_numeric($value) && $date !== $value) {
                        throw new \InvalidArgumentException;
                    }
                    $data['tanggal_lolo'] = $date;
                } catch (\Throwable) {
                    throw ValidationException::withMessages(['file_excel' => "Baris {$line}: tanggal_lolo harus berupa tanggal Excel atau YYYY-MM-DD."]);
                }
            }
            $validator = Validator::make($data, [
                'nomor_kontainer' => 'required|string|max:100',
                'size' => 'nullable|in:20,40,45',
                'tanggal_lolo' => 'required|date_format:Y-m-d',
                'operator_karyawan_id' => 'nullable|integer|exists:karyawans,id',
                'tarif' => 'required|numeric|min:0|max:999999999|decimal:0,2',
                'jumlah' => 'required|integer|min:1|max:1000',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['file_excel' => "Baris {$line}: ".$validator->errors()->first()]);
            }
            $items[] = $validator->validated();
        }
        if ($items === []) {
            throw ValidationException::withMessages(['file_excel' => 'File tidak berisi rincian LOLO.']);
        }

        return $items;
    }
}
