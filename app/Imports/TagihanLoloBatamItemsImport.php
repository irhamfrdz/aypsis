<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class TagihanLoloBatamItemsImport implements WithHeadingRow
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
            if (count($items) >= 1000) {
                throw ValidationException::withMessages(['file_excel' => 'Maksimal 1.000 rincian per upload.']);
            }
            $data = array_intersect_key($row, array_flip([
                'nomor_kontainer', 'size', 'tipe_kontainer', 'tanggal_lolo', 'kegiatan',
                'tarif', 'jumlah', 'nomor_surat_jalan', 'keterangan',
            ]));
            foreach ($data as $key => $value) {
                $data[$key] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
            }
            foreach (['nomor_kontainer', 'tipe_kontainer'] as $key) {
                if (isset($data[$key])) {
                    $data[$key] = strtoupper((string) $data[$key]);
                }
            }
            if (isset($data['size'])) {
                $data['size'] = (string) $data['size'];
            }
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
                'nomor_kontainer' => 'required|string|max:255',
                'size' => 'nullable|in:20,40,45',
                'tipe_kontainer' => 'nullable|in:FULL,EMPTY',
                'tanggal_lolo' => 'nullable|date_format:Y-m-d',
                'kegiatan' => 'nullable|string|max:255',
                'tarif' => 'required|numeric|min:0|max:999999999|decimal:0,2',
                'jumlah' => 'required|integer|min:1|max:1000',
                'nomor_surat_jalan' => 'nullable|string|max:255',
                'keterangan' => 'nullable|string|max:10000',
            ]);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['file_excel' => "Baris {$line}: ".$validator->errors()->first()]);
            }
            $item = $validator->validated();
            $item['sumber_data'] = 'manual';
            $item['total'] = (int) round((float) $item['tarif'] * 100) * (int) $item['jumlah'] / 100;
            $items[] = $item;
        }
        if ($items === []) {
            throw ValidationException::withMessages(['file_excel' => 'File tidak berisi rincian LOLO.']);
        }

        return $items;
    }
}
