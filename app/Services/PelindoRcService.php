<?php

namespace App\Services;

use App\Models\Manifest;
use App\Models\PricelistPelindo;
use Illuminate\Validation\ValidationException;

class PelindoRcService
{
    public function containers(string $kapal, string $voyage, string $lokasi = 'Jakarta'): array
    {
        if (! in_array($lokasi, ['Jakarta', 'Tanjung Pinang'], true)) {
            throw ValidationException::withMessages(['rc' => 'Lokasi RC tidak didukung.']);
        }
        $tier = $lokasi === 'Tanjung Pinang' ? 'masa 1' : 'masa 1b';
        $ship = strtoupper(trim(preg_replace('/\s+/', ' ', str_replace('.', '', $kapal))));
        $manifests = Manifest::where('no_voyage', $voyage)
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(nama_kapal), '.', ''), '  ', ' ')) = ?", [$ship])
            ->orderBy('id')->get(['nomor_kontainer', 'size_kontainer', 'tipe_kontainer', 'nama_barang']);
        $prices = PricelistPelindo::aktif()->where('lokasi', $lokasi)
            ->whereRaw('LOWER(TRIM(kegiatan)) = ?', [$tier])->get();
        $containers = [];
        foreach ($manifests as $manifest) {
            if (strtolower(trim((string) $manifest->tipe_kontainer)) === 'cargo') {
                continue;
            }
            $size = preg_match('/(?:^|\D)(20|40)(?:\D|$)/', (string) $manifest->size_kontainer, $match) ? $match[1] : null;
            $status = preg_match('/EMPTY|KOSONG/i', (string) $manifest->nama_barang) ? 'empty' : 'full';
            $matches = $prices->filter(fn ($price) => preg_replace('/\D/', '', (string) $price->ukuran) === $size
                && strtolower($price->status_kontainer) === $status);
            foreach (preg_split('/[,;\r\n]+/', (string) $manifest->nomor_kontainer) as $number) {
                $number = strtoupper(trim($number));
                if (! preg_match('/^[A-Z]{4}\d{7}$/', $number)) {
                    continue;
                }
                $candidate = [
                    'nomor_kontainer' => $number, 'size' => $size, 'status_kontainer' => $status,
                    'pricelist_id' => $matches->count() === 1 ? $matches->first()->id : null,
                    'tarif' => $matches->count() === 1 ? $matches->first()->tarif : null,
                    'error' => $matches->count() === 1 ? null : "Tarif $tier $lokasi harus tersedia tepat satu sesuai ukuran dan status kontainer.",
                ];
                if (isset($containers[$number]) && ($containers[$number]['size'] !== $size || $containers[$number]['status_kontainer'] !== $status)) {
                    $candidate['error'] = 'Ukuran/status kontainer berbeda antar baris manifest. Periksa data manifest.';
                } elseif (isset($containers[$number])) {
                    continue;
                }
                $containers[$number] = $candidate;
            }
        }
        ksort($containers);

        return array_values($containers);
    }

    public function quote(string $kapal, string $voyage, array $selected, string $lokasi = 'Jakarta'): array
    {
        if (count($selected) !== count(array_unique($selected))) {
            throw ValidationException::withMessages(['rc' => 'Kontainer RC tidak boleh dipilih lebih dari sekali dalam satu kapal/voyage.']);
        }
        $available = collect($this->containers($kapal, $voyage, $lokasi))->keyBy('nomor_kontainer');
        $totalCents = 0;
        $lines = [];
        foreach ($selected as $number) {
            $container = $available->get($number);
            if (! $container || $container['error']) {
                throw ValidationException::withMessages(['rc' => $container['error'] ?? 'Kontainer RC harus berasal dari manifest kapal dan voyage yang dipilih.']);
            }
            $cents = (int) round((float) $container['tarif'] * 100);
            if ($cents < 0 || $cents > 999999999999900 - $totalCents) {
                throw ValidationException::withMessages(['rc' => 'Total biaya RC melebihi batas nominal.']);
            }
            $totalCents += $cents;
            $lines[] = [
                'nama_kapal' => $kapal, 'no_voyage' => $voyage, 'jenis_tagihan' => 'RC', 'lokasi' => $lokasi,
                'status_kontainer' => $container['status_kontainer'], 'ukuran' => $container['size'],
                'jumlah' => 1, 'biaya' => $container['tarif'],
                'rc' => ['nomor_kontainer' => $number, 'pricelist_id' => $container['pricelist_id'], 'sumber_tarif' => $lokasi === 'Tanjung Pinang' ? 'masa 1' : 'masa 1b'],
            ];
        }

        return ['total_cents' => $totalCents, 'lines' => $lines];
    }
}
