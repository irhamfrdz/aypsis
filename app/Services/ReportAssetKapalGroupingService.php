<?php

namespace App\Services;

class ReportAssetKapalGroupingService
{
    public function group(array $section): array
    {
        $groups = [
            'mesin' => ['title' => 'Mesin & Kelistrikan'],
            'keselamatan' => ['title' => 'Alat Keselamatan Pelayaran'],
            'lainnya' => ['title' => 'Barang & Aktivitas Lainnya'],
        ];
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $source) {
            $classified = $section[$source]->groupBy(function ($item) use ($source) {
                $text = match ($source) {
                    'assets' => [$item->nama_asset, $item->kategori, $item->spesifikasi, $item->keterangan],
                    'amprahans' => [$item->stockAmprahan?->nama_barang, $item->stockAmprahan?->type_barang,
                        $item->stockAmprahan?->keterangan, $item->keterangan],
                    'bans' => [$item->namaStockBan?->nama, $item->keterangan],
                    'pembayarans' => [$item->keterangan, ...collect($item->akun_details ?? [])->pluck('memo')->all()],
                };

                $description = implode(' ', array_filter($text));

                return $this->isSafetyEquipment($description) ? 'keselamatan'
                    : ($this->isMachinery($description) ? 'mesin' : 'lainnya');
            });
            foreach (array_keys($groups) as $key) {
                $groups[$key][$source] = $classified->get($key, collect())->values();
            }
        }

        return array_values($groups);
    }

    public function isSafetyEquipment(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(keselamatan|life ?jacket|life ?buoy|life ?bouy|life ?raft|life ?boat|inflatable liferaft|sekoci|pelampung|apar|alat pemadam api|pemadam|fire extinguisher|fire hose|fire nozzle|fire fighting|firefighting|fire pump|fire hydrant|hydrant|hidran|tabung (oksigen|oxygen|nitrogen|co2)|oxygen cylinder|nitrogen cylinder|co2 cylinder|tabung co 2|parasut roket|parachute rocket|rocket parachute|red hand flare|hand flare|isyarat asap|smoke signal|smoke float|pyrotechnic|piroteknik|immersion suit|thermal protective aid|breathing apparatus|scba|ee bd|eebd|epirb|sart|rescue boat|rescue ring)\b/u', $text) === 1;
    }

    public function isMachinery(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(main engine|auxiliary engine|engine|mesin|genset|gen set|generator|panel listrik|panel kelistrikan|panel elektrik|panel electrical|switchboard|kelistrikan|elektrik|electrical|pompa|pump|ballast|bilga|bilge|gearbox|gear box|shaft|propeller|baling baling|bailing bailing|kemudi|rudder|steering|alternator|dinamo|dynamo|motor listrik|electric motor|starter|aki|accu|battery|baterai|trafo|transformator|transformer|inverter|rectifier|kabel listrik|circuit breaker|mcb|mccb|contactor|kontaktor|relay|solenoid|avr|turbocharger|injector|injektor|piston|crankshaft|camshaft|impeller|kompresor|compressor|heat exchanger|oil cooler|fuel filter|filter solar|filter oli|filter bahan bakar)\b/u', $text) === 1;
    }
}
