<?php

namespace App\Services;

class ReportAssetKapalGroupingService
{
    public function group(array $section): array
    {
        $groups = [
            'mesin' => ['title' => 'Mesin & Kelistrikan'],
            'lainnya' => ['title' => 'Barang & Aktivitas Lainnya'],
        ];
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $source) {
            [$machines, $others] = $section[$source]->partition(function ($item) use ($source) {
                $text = match ($source) {
                    'assets' => [$item->nama_asset, $item->kategori, $item->spesifikasi, $item->keterangan],
                    'amprahans' => [$item->stockAmprahan?->nama_barang, $item->stockAmprahan?->type_barang,
                        $item->stockAmprahan?->keterangan, $item->keterangan],
                    'bans' => [$item->namaStockBan?->nama, $item->keterangan],
                    'pembayarans' => [$item->keterangan, ...collect($item->akun_details ?? [])->pluck('memo')->all()],
                };

                return $this->isMachinery(implode(' ', array_filter($text)));
            });
            $groups['mesin'][$source] = $machines->values();
            $groups['lainnya'][$source] = $others->values();
        }

        return array_values($groups);
    }

    public function isMachinery(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(main engine|auxiliary engine|engine|mesin|genset|gen set|generator|panel listrik|panel kelistrikan|panel elektrik|panel electrical|switchboard|kelistrikan|elektrik|electrical|pompa|pump|ballast|bilga|bilge|gearbox|gear box|shaft|propeller|baling baling|bailing bailing|kemudi|rudder|steering|alternator|dinamo|dynamo|motor listrik|electric motor|starter|aki|accu|battery|baterai|trafo|transformator|transformer|inverter|rectifier|kabel listrik|circuit breaker|mcb|mccb|contactor|kontaktor|relay|solenoid|avr|turbocharger|injector|injektor|piston|crankshaft|camshaft|impeller|kompresor|compressor|heat exchanger|oil cooler|fuel filter|filter solar|filter oli|filter bahan bakar)\b/u', $text) === 1;
    }
}
