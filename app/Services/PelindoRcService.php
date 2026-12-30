<?php

namespace App\Services;

use App\Models\Manifest;
use App\Models\PricelistPelindo;
use Illuminate\Validation\ValidationException;

class PelindoRcService
{
    public function usesActivities(string $voyage, string $lokasi): bool
    {
        $voyage = strtoupper($voyage);

        return $lokasi === 'Jakarta' || ($lokasi === 'Tanjung Pinang'
            && (str_contains($voyage, 'JP') || str_contains($voyage, 'PJ')));
    }

    public function activities(string $voyage, string $lokasi): array
    {
        if (! $this->usesActivities($voyage, $lokasi)) {
            return [];
        }

        return PricelistPelindo::aktif()->where('lokasi', $lokasi)->orderBy('id')->get()
            ->filter(fn ($price) => ($lokasi === 'Jakarta' && in_array(strtolower(trim((string) $price->status_kontainer)), ['full', 'empty'], true)) || in_array(strtolower(trim($price->kegiatan)), [
                'lolo', 'lift off', 'lift on', 'lolo depo', 'masa 1', 'masa 1a', 'masa 1b', 'masa 2', 'masa 3', 'pas pelabuhan', 'haulage', 'stuffing mekanik', 'stripping non mekanik', 'stripping mekanik',
            ], true))
            ->reject(fn ($price) => $lokasi === 'Tanjung Pinang' && str_contains(strtoupper($voyage), 'PJ')
                && strtolower(trim($price->kegiatan)) === 'masa 2')
            ->reject(fn ($price) => $lokasi === 'Tanjung Pinang' && ! str_contains(strtoupper($voyage), 'JP')
                && strtolower(trim($price->kegiatan)) === 'stripping non mekanik')
            ->values()->map(fn ($price) => [
                'id' => $price->id, 'kegiatan' => $price->kegiatan, 'ukuran' => $price->ukuran,
                'status_kontainer' => $price->status_kontainer, 'tarif' => $price->tarif,
            ])->all();
    }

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
        $activityMode = $this->usesActivities($voyage, $lokasi);
        $activityPrices = collect($this->activities($voyage, $lokasi));
        $containers = [];
        foreach ($manifests as $manifest) {
            if (strtolower(trim((string) $manifest->tipe_kontainer)) === 'cargo') {
                continue;
            }
            $size = preg_match('/(?:^|\D)(20|40)(?:\D|$)/', (string) $manifest->size_kontainer, $match) ? $match[1] : null;
            // LCL rows describe goods inside a loaded container. A commodity
            // such as "Dus kosong" does not mean the container itself is empty.
            $isLcl = strtolower(trim((string) $manifest->tipe_kontainer)) === 'lcl';
            $status = ! $isLcl && preg_match('/EMPTY|KOSONG/i', (string) $manifest->nama_barang) ? 'empty' : 'full';
            $matches = $prices->filter(fn ($price) => preg_replace('/\D/', '', (string) $price->ukuran) === $size
                && strtolower($price->status_kontainer) === $status);
            $hasActivities = $activityPrices->contains(fn ($price) => preg_replace('/\D/', '', (string) $price['ukuran']) === $size
                && in_array(strtolower(trim((string) $price['status_kontainer'])), ['full', 'empty'], true));
            foreach (preg_split('/[,;\r\n]+/', (string) $manifest->nomor_kontainer) as $number) {
                $number = strtoupper(trim($number));
                if (! preg_match('/^[A-Z]{4}\d{7}$/', $number)) {
                    continue;
                }
                $candidate = [
                    'nomor_kontainer' => $number, 'size' => $size, 'status_kontainer' => $status,
                    'pricelist_id' => $matches->count() === 1 ? $matches->first()->id : null,
                    'tarif' => $matches->count() === 1 ? $matches->first()->tarif : null,
                    'error' => ($activityMode ? $hasActivities : $matches->count() === 1) ? null : ($activityMode
                        ? 'Tidak ada tarif kegiatan RC aktif untuk ukuran kontainer ini.'
                        : "Tarif $tier $lokasi harus tersedia tepat satu sesuai ukuran dan status kontainer."),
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

    public function quote(string $kapal, string $voyage, array $selected, string $lokasi = 'Jakarta', array $activities = [], array $days = []): array
    {
        if (count($selected) !== count(array_unique($selected))) {
            throw ValidationException::withMessages(['rc' => 'Kontainer RC tidak boleh dipilih lebih dari sekali dalam satu kapal/voyage.']);
        }
        $available = collect($this->containers($kapal, $voyage, $lokasi))->keyBy('nomor_kontainer');
        $totalCents = 0;
        $lines = [];
        $activityMode = $this->usesActivities($voyage, $lokasi);
        $prices = collect($this->activities($voyage, $lokasi))->keyBy('id');
        foreach ($selected as $number) {
            $container = $available->get($number);
            if (! $container || $container['error']) {
                throw ValidationException::withMessages(['rc' => $container['error'] ?? 'Kontainer RC harus berasal dari manifest kapal dan voyage yang dipilih.']);
            }
            if ($activityMode) {
                $ids = $activities[$number] ?? [];
                if (! is_array($ids) || ! count($ids) || count($ids) !== count(array_unique($ids))) {
                    throw ValidationException::withMessages(['rc' => 'Pilih minimal satu kegiatan RC per kontainer tanpa duplikasi.']);
                }
                foreach ($ids as $id) {
                    $price = $prices->get($id);
                    if (! $price || preg_replace('/\D/', '', (string) $price['ukuran']) !== $container['size']
                        || ! in_array(strtolower(trim((string) $price['status_kontainer'])), ['full', 'empty'], true)) {
                        throw ValidationException::withMessages(['rc' => 'Kegiatan RC harus sesuai pricelist aktif, ukuran, dan status kontainer.']);
                    }
                    $quantity = 1;
                    $tier = strtolower(trim($price['kegiatan']));
                    if (in_array($tier, ['masa 2', 'masa 3'], true)) {
                        $quantity = $days[$number][$id] ?? 1;
                        if (filter_var($quantity, FILTER_VALIDATE_INT) === false || $quantity < 1 || $quantity > 4294967295) {
                            throw ValidationException::withMessages(['rc' => "Jumlah hari $tier harus berupa bilangan bulat minimal 1."]);
                        }
                        $quantity = (int) $quantity;
                    }
                    $cents = (int) round((float) $price['tarif'] * 100) * $quantity;
                    if ($cents < 0 || $cents > 999999999999900 - $totalCents) {
                        throw ValidationException::withMessages(['rc' => 'Total biaya RC melebihi batas nominal.']);
                    }
                    $totalCents += $cents;
                    $lines[] = [
                        'nama_kapal' => $kapal, 'no_voyage' => $voyage, 'jenis_tagihan' => 'RC', 'lokasi' => $lokasi,
                        'status_kontainer' => $price['status_kontainer'], 'ukuran' => $container['size'],
                        'jumlah' => $quantity, 'biaya' => number_format($cents / 100, 2, '.', ''),
                        'rc' => ['nomor_kontainer' => $number, 'pricelist_id' => $price['id'], 'sumber_tarif' => $price['kegiatan'], 'hari' => $quantity, 'tarif' => $price['tarif']],
                    ];
                }
                continue;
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
