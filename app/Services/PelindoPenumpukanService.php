<?php

namespace App\Services;

use App\Models\Gudang;
use App\Models\HistoryKontainer;
use App\Models\NaikKapal;
use App\Models\Manifest;
use App\Models\PricelistPelindo;
use Illuminate\Validation\ValidationException;

class PelindoPenumpukanService
{
    public function containers(string $kapal, string $voyage, string $lokasi = 'Jakarta'): array
    {
        if ($lokasi === 'Tanjung Pinang') {
            if (stripos($voyage, 'JP') === false) {
                throw ValidationException::withMessages(['penumpukan' => 'Penumpukan Tanjung Pinang memerlukan voyage yang mengandung JP.']);
            }

            return $this->pinangContainers($kapal, $voyage);
        }
        $normalizeShip = static fn (string $name): string => strtoupper(trim(preg_replace('/\s+/', ' ', str_replace('.', '', $name))));
        $shipments = NaikKapal::where('no_voyage', $voyage)
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(nama_kapal), '.', ''), '  ', ' ')) = ?", [$normalizeShip($kapal)])
            ->orderBy('id')->get(['id', 'nomor_kontainer', 'size_kontainer', 'tipe_kontainer', 'jenis_barang'])
            ->filter(fn ($row) => preg_match('/^[A-Z]{4}\d{7}$/', strtoupper(trim((string) $row->nomor_kontainer))))
            ->unique(fn ($row) => strtoupper(trim($row->nomor_kontainer)))->values();
        $cyId = Gudang::whereRaw('UPPER(TRIM(nama_gudang)) = ?', ['CY SUNKEL'])->value('id');
        $onBoardId = Gudang::whereRaw('UPPER(TRIM(nama_gudang)) = ?', ['ON BOARD'])->value('id');
        if (! $cyId || ! $onBoardId) {
            return ['containers' => [], 'total_naik_kapal' => $shipments->count(), 'message' => 'Master gudang CY SUNKEL atau ON BOARD belum tersedia.'];
        }
        $numbers = $shipments->map(fn ($row) => strtoupper(trim($row->nomor_kontainer)));
        $histories = HistoryKontainer::whereIn('nomor_kontainer', $numbers)
            ->orderBy('tanggal_kegiatan')->orderBy('created_at')->orderBy('id')->get()->groupBy('nomor_kontainer');
        $containers = [];
        foreach ($shipments as $shipment) {
            $number = strtoupper(trim($shipment->nomor_kontainer));
            $arrival = null;
            foreach ($histories->get($number, collect()) as $history) {
                if ((int) $history->gudang_id === (int) $cyId) {
                    // Repeated updates within the same CY stay must not restart its date.
                    $arrival ??= $history;

                    continue;
                }
                $description = (string) $history->keterangan;
                $matchesVoyage = preg_match('/\bVoyage:\s*'.preg_quote($voyage, '/').'(?![A-Za-z0-9])/i', $description);
                $matchesShip = preg_match('/(?:ke Kapal|Kapal):\s*(.*?)\.\s*Voyage:/i', $description, $matches)
                    && $normalizeShip($matches[1]) === $normalizeShip($kapal);
                if ($arrival && (int) $history->gudang_id === (int) $onBoardId && $matchesVoyage && $matchesShip) {
                    $containers[] = [
                        'naik_kapal_id' => $shipment->id,
                        'nomor_kontainer' => $number,
                        'size' => $shipment->size_kontainer,
                        'status_kontainer' => preg_match('/EMPTY|KOSONG/i', (string) $shipment->jenis_barang) ? 'empty' : 'full',
                        'tanggal_masuk' => $arrival->tanggal_kegiatan->toDateString(),
                        'tanggal_naik_kapal' => $history->tanggal_kegiatan->toDateString(),
                        'lama_hari' => (int) $arrival->tanggal_kegiatan->diffInDays($history->tanggal_kegiatan) + 1,
                        'history_masuk_id' => $arrival->id,
                        'history_naik_kapal_id' => $history->id,
                    ];
                    break;
                }
                // An intervening movement ends this CY stay, including a previous voyage.
                $arrival = null;
            }
        }

        return ['containers' => $containers, 'total_naik_kapal' => $shipments->count()];
    }

    private function pinangContainers(string $kapal, string $voyage): array
    {
        $normalizeShip = static fn (string $name): string => strtoupper(trim(preg_replace('/\s+/', ' ', str_replace('.', '', $name))));
        $shipments = Manifest::where('no_voyage', $voyage)
            ->whereRaw("UPPER(REPLACE(REPLACE(TRIM(nama_kapal), '.', ''), '  ', ' ')) = ?", [$normalizeShip($kapal)])
            ->orderBy('id')->get(['id', 'nomor_kontainer', 'size_kontainer', 'tipe_kontainer', 'nama_barang']);
        $portId = Gudang::whereRaw('LOWER(TRIM(nama_gudang)) = ?', ['gudang pelabuhan pinang'])->value('id');
        $customerId = Gudang::whereRaw('LOWER(TRIM(nama_gudang)) = ?', ['gudang customer tanjung pinang'])->value('id');
        if (! $portId || ! $customerId) {
            return ['containers' => [], 'total_naik_kapal' => 0, 'message' => 'Master Gudang Pelabuhan Pinang atau Gudang Customer Tanjung Pinang belum tersedia.'];
        }
        $byNumber = [];
        foreach ($shipments as $shipment) {
            if (strtolower(trim((string) $shipment->tipe_kontainer)) === 'cargo') {
                continue;
            }
            foreach (preg_split('/[,;\r\n]+/', (string) $shipment->nomor_kontainer) as $number) {
                $number = strtoupper(trim($number));
                if (preg_match('/^[A-Z]{4}\d{7}$/', $number)) {
                    if (isset($byNumber[$number])) {
                        $previous = $byNumber[$number];
                        $sameSize = preg_replace('/\D/', '', (string) $previous->size_kontainer) === preg_replace('/\D/', '', (string) $shipment->size_kontainer);
                        $sameStatus = (bool) preg_match('/EMPTY|KOSONG/i', (string) $previous->nama_barang) === (bool) preg_match('/EMPTY|KOSONG/i', (string) $shipment->nama_barang);
                        if (! $sameSize || ! $sameStatus) {
                            throw ValidationException::withMessages(['penumpukan' => "Ukuran/status kontainer {$number} berbeda antar baris manifest. Periksa data manifest."]);
                        }
                    }
                    $byNumber[$number] ??= $shipment;
                }
            }
        }
        $histories = HistoryKontainer::whereIn('nomor_kontainer', array_keys($byNumber))
            ->orderBy('tanggal_kegiatan')->orderBy('created_at')->orderBy('id')->get()->groupBy('nomor_kontainer');
        $containers = [];
        foreach ($byNumber as $number => $shipment) {
            $arrival = null;
            foreach ($histories->get($number, collect()) as $history) {
                if ((int) $history->gudang_id === (int) $portId) {
                    $description = (string) $history->keterangan;
                    $matchesVoyage = preg_match('/\bVoyage:\s*'.preg_quote($voyage, '/').'(?![A-Za-z0-9])/i', $description);
                    $matchesShip = preg_match('/Kapal:\s*(.*?)\.\s*Voyage:/i', $description, $match)
                        && $normalizeShip($match[1]) === $normalizeShip($kapal);
                    if ($matchesVoyage && $matchesShip) {
                        $arrival ??= $history;
                    } elseif (stripos($description, 'Voyage:') !== false) {
                        $arrival = null;
                    }

                    continue;
                }
                if ($arrival && (int) $history->gudang_id === (int) $customerId) {
                    $containers[] = [
                        'naik_kapal_id' => null, 'manifest_id' => $shipment->id,
                        'nomor_kontainer' => $number, 'size' => $shipment->size_kontainer,
                        'status_kontainer' => preg_match('/EMPTY|KOSONG/i', (string) $shipment->nama_barang) ? 'empty' : 'full',
                        'tanggal_masuk' => $arrival->tanggal_kegiatan->toDateString(),
                        'tanggal_naik_kapal' => $history->tanggal_kegiatan->toDateString(),
                        'lama_hari' => (int) $arrival->tanggal_kegiatan->diffInDays($history->tanggal_kegiatan) + 1,
                        'history_masuk_id' => $arrival->id, 'history_naik_kapal_id' => $history->id,
                    ];
                    break;
                }
                $arrival = null;
            }
        }

        return ['containers' => $containers, 'total_naik_kapal' => count($byNumber),
            'message' => count($containers).' kontainer dari Gudang Pelabuhan Pinang ke Gudang Customer Tanjung Pinang. Tanggal masuk dan selesai ikut dihitung.'];
    }

    public function quote(string $kapal, string $voyage, string $lokasi = 'Jakarta'): array
    {
        if (! in_array($lokasi, ['Jakarta', 'Tanjung Pinang'], true)) {
            throw ValidationException::withMessages(['penumpukan' => 'Lokasi penumpukan tidak didukung.']);
        }
        $firstTier = $lokasi === 'Tanjung Pinang' ? 'masa 1' : 'masa 1b';
        $result = $this->containers($kapal, $voyage, $lokasi);
        $prices = PricelistPelindo::aktif()->where('lokasi', $lokasi)
            ->whereRaw('LOWER(TRIM(kegiatan)) IN (?, ?)', [$firstTier, 'masa 2'])->get();
        $totalCents = 0;
        $lines = [];
        foreach ($result['containers'] as &$container) {
            if (! preg_match('/(?:^|\D)(20|40)(?:\D|$)/', (string) $container['size'], $size)) {
                throw ValidationException::withMessages(['penumpukan' => 'Ukuran kontainer '.$container['nomor_kontainer'].' tidak dikenali.']);
            }
            $container['hari_masa_1b'] = min(5, $container['lama_hari']);
            $container['hari_masa_2'] = max(0, $container['lama_hari'] - 5);
            $container['biaya_cents'] = 0;
            foreach ([$firstTier => 'hari_masa_1b', 'masa 2' => 'hari_masa_2'] as $tier => $dayKey) {
                $matches = $prices->filter(fn ($price) => strtolower(trim($price->kegiatan)) === $tier
                    && preg_replace('/\D/', '', (string) $price->ukuran) === $size[1]
                    && strtolower($price->status_kontainer) === $container['status_kontainer']);
                if ($matches->count() !== 1) {
                    throw ValidationException::withMessages(['penumpukan' => "Tarif aktif $tier $lokasi {$size[1]}ft {$container['status_kontainer']} harus tersedia tepat satu."]);
                }
                $price = $matches->first();
                $rateCents = (int) round((float) $price->tarif * 100);
                $days = $container[$dayKey];
                if ($rateCents < 0 || $days > 4294967295 || ($days > 0 && $rateCents > intdiv(999999999999900, $days))) {
                    throw ValidationException::withMessages(['penumpukan' => 'Biaya penumpukan melebihi batas nominal.']);
                }
                $lineCents = $rateCents * $days;
                if ($lineCents > 999999999999900 - $totalCents) {
                    throw ValidationException::withMessages(['penumpukan' => 'Total penumpukan melebihi batas nominal.']);
                }
                $totalCents += $lineCents;
                $container['biaya_cents'] += $lineCents;
                $container[$tier === $firstTier ? 'tarif_masa_1b' : 'tarif_masa_2'] = $price->tarif;
                if ($days > 0) {
                    $lines[] = [
                        'nama_kapal' => $kapal, 'no_voyage' => $voyage, 'jenis_tagihan' => 'Penumpukan',
                        'lokasi' => $lokasi, 'status_kontainer' => $container['status_kontainer'],
                        'ukuran' => $size[1], 'jumlah' => $days, 'biaya' => $price->tarif,
                        'penumpukan' => [
                            'nomor_kontainer' => $container['nomor_kontainer'], 'naik_kapal_id' => $container['naik_kapal_id'],
                            'history_masuk_id' => $container['history_masuk_id'], 'history_naik_kapal_id' => $container['history_naik_kapal_id'],
                            'tanggal_masuk' => $container['tanggal_masuk'], 'tanggal_naik_kapal' => $container['tanggal_naik_kapal'],
                            'lama_hari' => $container['lama_hari'], 'masa' => $tier, 'pricelist_id' => $price->id,
                            'hari_gratis' => 0, 'batas_masa_1b' => 5,
                            'lokasi' => $lokasi,
                            'manifest_id' => $container['manifest_id'] ?? null,
                            'tanggal_selesai' => $container['tanggal_naik_kapal'],
                            'gudang_awal' => $lokasi === 'Tanjung Pinang' ? 'Gudang Pelabuhan Pinang' : 'CY SUNKEL',
                            'gudang_akhir' => $lokasi === 'Tanjung Pinang' ? 'Gudang Customer Tanjung Pinang' : 'ON BOARD',
                        ],
                    ];
                }
            }
        }
        unset($container);

        return array_merge($result, ['total_cents' => $totalCents, 'lines' => $lines, 'lokasi' => $lokasi,
            'masa_pertama' => $firstTier,
            'label_masuk' => $lokasi === 'Tanjung Pinang' ? 'Masuk Pelabuhan Pinang' : 'Masuk CY SUNKEL',
            'label_selesai' => $lokasi === 'Tanjung Pinang' ? 'Masuk Customer Tanjung Pinang' : 'Naik Kapal']);
    }
}
