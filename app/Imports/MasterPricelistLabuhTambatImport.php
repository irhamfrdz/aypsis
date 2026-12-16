<?php

namespace App\Imports;

use App\Models\MasterPricelistLabuhTambat;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\RemembersRowNumber;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class MasterPricelistLabuhTambatImport implements SkipsEmptyRows, ToModel, WithHeadingRow
{
    use RemembersRowNumber;

    public const HEADINGS = ['nama_agen', 'nama_kapal', 'harga', 'lokasi', 'keterangan', 'is_active'];

    public int $created = 0;

    public int $skipped = 0;

    public function model(array $row): ?MasterPricelistLabuhTambat
    {
        $data = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $row);
        $data['lokasi'] = ucfirst(strtolower((string) ($data['lokasi'] ?? '')));
        if (strtoupper((string) ($data['nama_kapal'] ?? '')) === 'SEMUA KAPAL') {
            $data['nama_kapal'] = 'SEMUA KAPAL';
        }
        if (($data['is_active'] ?? '') === '') {
            $data['is_active'] = true;
        }

        $validator = Validator::make($data, [
            'nama_agen' => 'required|string|max:255',
            'nama_kapal' => 'required|string|max:255',
            'harga' => 'required|numeric|min:0|max:9999999999999.99|decimal:0,2',
            'lokasi' => 'required|in:Jakarta,Batam,Pinang',
            'keterangan' => 'nullable|string',
            'is_active' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            $columns = implode(', ', array_keys($validator->errors()->messages()));
            throw ValidationException::withMessages([
                'file' => "Baris {$this->getRowNumber()}: periksa kolom {$columns}.",
            ]);
        }

        $validated = $validator->validated();
        $description = $validated['keterangan'] ?? null;
        $description = $description === '' ? null : $description;
        $existing = MasterPricelistLabuhTambat::where('nama_agen', $validated['nama_agen'])
            ->where('nama_kapal', $validated['nama_kapal'])
            ->where('lokasi', $validated['lokasi'])
            ->where(function ($query) use ($description) {
                $query->where('keterangan', $description);
                if ($description === null) {
                    $query->orWhere('keterangan', '');
                }
            })->exists();

        if ($existing) {
            $this->skipped++;

            return null;
        }

        $validated['keterangan'] = $description;
        $this->created++;

        return new MasterPricelistLabuhTambat($validated);
    }
}
