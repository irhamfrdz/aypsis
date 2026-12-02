<?php

namespace App\Services;

class ReportAssetKapalGroupingService
{
    public function group(array $section): array
    {
        $groups = [
            'mesin' => ['title' => 'Mesin & Kelistrikan'],
            'keselamatan' => ['title' => 'Alat Keselamatan Pelayaran'],
            'navigasi' => ['title' => 'Navigasi, Komunikasi, Buku & Peta Laut'],
            'suku_cadang' => ['title' => 'Suku Cadang & Perlengkapan Teknis'],
            'akomodasi' => ['title' => 'Alat Kerja, Rumah Tangga, Dapur & Akomodasi ABK'],
            'lainnya' => ['title' => 'Asset Lainnya'],
        ];
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $source) {
            $classified = $section[$source]->filter(fn ($item) => $this->isAssetItem($source, $item))->groupBy(function ($item) use ($source) {
                $text = match ($source) {
                    'assets' => [$item->nama_asset, $item->kategori, $item->spesifikasi, $item->keterangan],
                    'amprahans' => [$item->stockAmprahan?->nama_barang, $item->stockAmprahan?->type_barang,
                        $item->stockAmprahan?->keterangan, $item->keterangan],
                    'bans' => [$item->namaStockBan?->nama, $item->keterangan],
                    'pembayarans' => [$item->keterangan, ...collect($item->akun_details ?? [])->pluck('memo')->all()],
                };

                $description = implode(' ', array_filter($text));

                $itemName = match ($source) {
                    'assets' => $item->nama_asset,
                    'amprahans' => $item->stockAmprahan?->nama_barang,
                    'bans' => $item->namaStockBan?->nama,
                    default => $description,
                };
                if ($this->isWorkAndAccommodation((string) $itemName)
                    && ! $this->isSafetyEquipment((string) $itemName)
                    && ! $this->isNavigationEquipment((string) $itemName)) return 'akomodasi';

                if ($source === 'assets' && in_array(mb_strtolower(trim((string) $item->kategori)), ['buku', 'peta'], true)) {
                    return 'navigasi';
                }

                $primary = match ($source) {
                    'assets' => $item->nama_asset,
                    'amprahans' => $item->stockAmprahan?->nama_barang,
                    'bans' => $item->namaStockBan?->nama,
                    default => $description,
                };
                // A named component or tool keeps its category despite incidental remarks.
                if ($this->isSafetyEquipment((string) $primary)) return 'keselamatan';
                if ($source === 'assets' && mb_strtolower(trim((string) $item->kategori)) === 'keselamatan') return 'keselamatan';
                if ($this->isNavigationEquipment((string) $primary)) return 'navigasi';
                if ($this->isWorkAndAccommodation((string) $primary)) return 'akomodasi';
                if ($this->isSparePart((string) $primary)) return 'suku_cadang';

                return $this->isSafetyEquipment($description) ? 'keselamatan'
                    : ($this->isNavigationEquipment($description) ? 'navigasi'
                        : ($this->isSparePart($description) ? 'suku_cadang'
                            : ($this->isMachinery($description) ? 'mesin' : 'lainnya')));
            });
            foreach (array_keys($groups) as $key) {
                $groups[$key][$source] = $classified->get($key, collect())->values();
            }
        }

        return array_values($groups);
    }

    public function isAssetItem(string $source, object $item): bool
    {
        // Eligibility uses the item name, not generic categories or incidental remarks.
        $name = match ($source) {
            'assets' => $item->nama_asset ?? '',
            'amprahans' => $item->stockAmprahan?->nama_barang ?? '',
            'bans' => $item->namaStockBan?->nama ?? '',
            'pembayarans' => implode(' ', array_filter([
                $item->keterangan ?? '',
                ...collect($item->akun_details ?? [])->pluck('memo')->all(),
            ])),
            default => '',
        };
        $name = mb_strtolower($name);
        $name = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name));
        $costName = preg_replace('/\b(piring|sendok|garpu|mangkok|mangkuk) makan\b|\bgelas minum\b/u', 'peralatan dapur', $name);
        if ($name === '' || preg_match('/\b(ongkos|ongkir|jasa|servis|service|sewa|angkut|angkutan|transportasi|upah|gaji|honor|tiket|parkir|tol|makan|minum|konsumsi|akomodasi|bongkar muat|retribusi|pelunasan hutang|biaya operasional)\b/u', $costName)) {
            return false;
        }
        if (preg_match('/\b(air (aki|accu)|battery (water|fluid)|timah solder|isi ulang|refill)\b/u', $name)) {
            return false;
        }
        // Consumables do not become assets just because they mention an engine or pump.
        if (preg_match('/\b(isi ulang|refill|bahan bakar|bbm|bensin|pelumas|oli|grease|gemuk|cat|thinner|majun|deterjen|sabun|air minum)\b/u', $name)
            && ! preg_match('/\b(filter|pompa|pump|waterpump|seal|cooler|tangki|tank|thermometer|termometer|gasket|paking|packing|selang|hose|pipa)\b/u', $name)) {
            return false;
        }
        if (preg_match('/^(pembelian |beli |pembayaran )?(solar|gas|oksigen|nitrogen|co2)( liter| ltr| kg| tabung)?$/u', $name)) {
            return false;
        }
        if ($source === 'assets') {
            return true;
        }
        if ($source === 'pembayarans' && ! preg_match('/\b(pembelian|beli|pengadaan)\b/u', $name)) {
            return false;
        }

        return $this->isWorkAndAccommodation($name) || $this->isSparePart($name) || $this->isMachinery($name) || $this->isSafetyEquipment($name) || $this->isNavigationEquipment($name)
            || preg_match('/\b(meja|kursi|lemari|ranjang|kasur|kulkas|freezer|dispenser|kompor|oven|televisi|tv|komputer|laptop|printer|monitor|ac|air conditioner|kipas|radar|gps|ais|kompas|radio|vhf|echo sounder|teropong|jangkar|anchor|winch|crane|derek|rantai jangkar|tangki|tank|tool ?box|kunci pas|kunci ring|bor|gerinda|mesin las|ban luar|ban dalam|pulley)\b/u', $name) === 1;
    }

    public function isWorkAndAccommodation(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(centong|dandang|toples|corong plastik|gilesan papan cuci|sikat (lantai|wc)|jam dinding|meteran|mata shock|tangga lipat|kunci filter|kunci [0-9]+|kasur|bantal|guling|sprei|seprei|selimut|ranjang|tempat tidur|lemari|meja|kursi|ac|air conditioner|kipas|exhaust fan|wajan|panci|kompor|tabung (lpg|elpiji)|regulator (lpg|gas)|kulkas|freezer|dispenser|rice cooker|magic com|magic jar|penanak nasi|mesin cuci|setrika|oven|ketel|teko|termos|baskom|ember|gayung|piring|mangkok|mangkuk|gelas|sendok|garpu|pisau|talenan|sutil|sapu|pel lantai|wiper lantai|tempat sampah|mesin las|gerinda|garinda|bor|dongkrak|takel|trakel|trackel|chain block|kunci (ring|pas|inggris|l|sok|shock|t|y|pipa|gagang|mata|tang)|gagang (kunci|ratchet)|sambungan kunci|obeng|tang (jepit|kombinasi|lancip|potong|snapring|las)|alat solder|stang las|stang blender|cutting torch|palu|gergaji|tool ?box)\b/u', $text) === 1
            && ! preg_match('/\b(mata bor|mata gerinda|arang gerinda|arang mesin|batu gerinda|carbon brush|kabel las)\b/u', $text);
    }

    public function isSparePart(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(klem selang|ring tembaga|ring plat|ring per|ring m20|ring tw|ring saher|cyl liner|cylinder liner|liner|seal|sealdust|steam seal|glandpacking|nozle|selang|flexible hose|hose|hoser|pipa|elbow|reducer socket|sambungan pipa|ass drat|pin control spring|seat spring|spring lla|kunci (ring|pas|inggris|l|shock|sok|pipa|t|y|gagang|mata|tang)|gagang (kunci|ratchet)|sambungan kunci|obeng|tang (jepit|kombinasi|lancip|potong|snapring|las)|alat solder|stang las|stang blender|cutting torch|kampas brake|suku cadang|spare ?parts?|filter|saringan|nozzle|nozel|nosel|injektor|injector|impeller|impelar|impeler|vanbelt|v belt|fan belt|paking|packing|gasket|bearing|bantalan|oil seal|oli seal|seal oli|mechanical seal|o ring|oring|snap ?ring|plunger|barrel|barel|piston|pison|klep|valve|per klep|per pompa|ring gearbox|roing gearbox|gear set|pinion|vinion|kopling|coupling|ko pel|kopel|pulley|baut|mur|nepel|nipple|flange|bushing|brushing|karet kopel|repair ?kit|reparikit|repa rikit|carbon brush|arang (gerinda|mesin)|kapasitor|capacitor|capasitor|sekring|fuse|skun|sekun)\b/u', $text) === 1;
    }

    public function isNavigationEquipment(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(barometer|ht berlin|icom marine|mistar jajar peta|mistar segitiga bahari|solas|marpol|sopep|sistem manajemen keselamatan|modul manajemen keselamatan|navigasi|navigation|komunikasi|radio|ht marine|ht marines|hand ?talky|hand ?talkie|handy ?talky|handy ?talkie|walkie talkie|vhf|uhf|gmdss|gps|radar|ais|navtex|ssb|kompas|compass|gyro|echosounder|echo sounder|anemometer|anemoscope|clinometer|aldis|teropong|binoculars?|binocullar|intercom|telepon|antena|antenna|telegrafh?|transponder|deck log ?book|engine log ?book|log ?book|buku log|jurnal (mesin|dek|deck)|almanak|almanac|daftar pasang surut|tidal (stream|tables?)|peta laut|peta pelayaran|peta navigasi|nautical chart|katalog peta|kepanduan bahari|daftar suar|daftar stasiun radio|international code of signals?)\b/u', $text) === 1
            || preg_match('/\bindonesia\b.*\b(laut|selat|pantai|pelabuhan|pulau|alur)\b/u', $text) === 1;
    }

    public function isSafetyEquipment(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(fire blanket|smoke detector|fire detector|fire alarm|day signal ball|line throwing|man over board|man over boat|parachute signal|fireman outfit|baju tahan api|tabung ba|botol scuba|co2 portable|ascotherm|helm safety|kacamata safety|safety belt|safety harness|tali safety|tangga pandu|p3k|keselamatan|life ?jacket|life ?buoy|life ?bouy|life ?raft|life ?boat|inflatable liferaft|sekoci|pelampung|apar|alat pemadam api|pemadam|fire extinguisher|fire hose|fire nozzle|fire fighting|firefighting|fire pump|fire hydrant|hydrant|hidran|tabung (oksigen|oxygen|nitrogen|co2)|oxygen cylinder|nitrogen cylinder|co2 cylinder|tabung co 2|parasut roket|parachute rocket|rocket parachute|red hand flare|hand flare|isyarat asap|smoke signal|smoke float|pyrotechnic|piroteknik|immersion suit|thermal protective aid|breathing apparatus|scba|ee bd|eebd|epirb|sart|rescue boat|rescue ring)\b/u', $text) === 1;
    }

    public function isMachinery(string $text): bool
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return preg_match('/\b(waterpump|power supply|power suply|kompressor|compresor|compressore|steker listrik|steker|stop kontak|saklar|sakelar|switch|terminal listrik|terminal block|terminal lubang|terminal tr10|avo meter|avometer|multimeter|tachometer|thermometer|termometer|alat solder|nozzle|plunger|barrel|barel|bearing|vanbelt|v belt|oil seal|seal oli|ball valve|valve yanmar|turbo|lampu|flood light|working lamp|kapasitor|capacitor|capasitor|main engine|auxiliary engine|engine|mesin|genset|gen set|generator|panel listrik|panel kelistrikan|panel elektrik|panel electrical|switchboard|kelistrikan|elektrik|electrical|pompa|pump|ballast|bilga|bilge|gearbox|gear box|shaft|propeller|baling baling|bailing bailing|kemudi|rudder|steering|alternator|dinamo|dynamo|motor listrik|electric motor|starter|aki|accu|battery|baterai|trafo|transformator|transformer|inverter|rectifier|kabel listrik|circuit breaker|mcb|mccb|contactor|kontaktor|relay|solenoid|avr|turbocharger|injector|injektor|piston|crankshaft|camshaft|impeller|kompresor|compressor|heat exchanger|oil cooler|fuel filter|filter solar|filter oli|filter bahan bakar)\b/u', $text) === 1;
    }
}
