<?php

namespace Tests\Unit;

use App\Services\ReportAssetKapalGroupingService;
use PHPUnit\Framework\TestCase;

class ReportAssetKapalGroupingTest extends TestCase
{
    public function test_machinery_names_and_related_parts_are_recognized_without_matching_unrelated_words(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['Main Engine', 'GENSET', 'Panel Listrik', 'Pompa Ballast', 'pompa bilga', 'pompa solar',
            'gearbox', 'as bailing-bailing (shaft propeller)', 'kemudi', 'baling-baling',
            'Suku cadang mesin', 'Servis alternator', 'Kabel listrik', 'Filter oli', 'Bilge pump'] as $name) {
            $this->assertTrue($service->isMachinery($name), $name);
        }
        foreach (['Ban luar', 'Peta navigasi', 'Life Jacket', 'Pembayaran solar', 'Buku panduan', 'Parkir'] as $name) {
            $this->assertFalse($service->isMachinery($name), $name);
        }
    }

    public function test_safety_equipment_names_and_variants_are_recognized(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['Tabung oksigen', 'Tabung nitrogen/CO2', 'APAR', 'Selang & nozel pemadam',
            'Parasut roket', 'Red hand flare', 'Isyarat asap (smoke signal)', 'Inflatable liferaft',
            'Sekoci', 'Lifejacket', 'Life Jacket', 'Lifebouy', 'Lifebuoy', 'Life buoy', 'SCBA',
            'Servis pompa pemadam', 'EPIRB', 'Keselamatan', 'Tabung CO 2'] as $name) {
            $this->assertTrue($service->isSafetyEquipment($name), $name);
        }
        foreach (['Genset', 'Pompa ballast', 'Tabung solar', 'Ban luar', 'Panel listrik', 'Kapal aparatur'] as $name) {
            $this->assertFalse($service->isSafetyEquipment($name), $name);
        }
    }

    public function test_safety_is_grouped_once_from_all_sources_including_fire_pump(): void
    {
        $section = [
            'assets' => collect([(object) ['nama_asset' => 'Lifejacket', 'kategori' => null, 'spesifikasi' => null, 'keterangan' => null]]),
            'amprahans' => collect([(object) ['stockAmprahan' => (object) ['nama_barang' => 'Pompa pemadam', 'type_barang' => null, 'keterangan' => null], 'keterangan' => null]]),
            'bans' => collect([(object) ['namaStockBan' => (object) ['nama' => 'Tabung oksigen'], 'keterangan' => null]]),
            'pembayarans' => collect([(object) ['keterangan' => null, 'akun_details' => [['memo' => 'Pembelian inflatable liferaft']]]]),
        ];
        [$machinery, $safety, $navigation, $spares, $accommodation, $others] = (new ReportAssetKapalGroupingService)->group($section);
        $this->assertSame('Alat Keselamatan Pelayaran', $safety['title']);
        foreach ($section as $source => $records) {
            $this->assertSame($records->all(), $safety[$source]->all());
            $this->assertTrue($machinery[$source]->isEmpty());
            $this->assertTrue($others[$source]->isEmpty());
        }
    }

    public function test_operational_costs_and_consumables_are_not_assets(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['ONGKOS PERAHU', 'Ongkos angkut genset', 'Jasa servis pompa', 'Sewa genset',
            'Pembelian oli mesin', 'Pembelian solar', 'Isi ulang APAR', 'Pembayaran makan', 'Barang tidak jelas'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
            $this->assertFalse($service->isAssetItem('pembayarans', (object) ['keterangan' => $name]), $name);
        }
        foreach (['Main engine', 'Pompa solar', 'Filter oli', 'Lifejacket', 'Lemari', 'GPS'] as $name) {
            $this->assertTrue($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
        $this->assertFalse($service->isAssetItem('pembayarans', (object) ['keterangan' => 'Servis gearbox']));
        $this->assertTrue($service->isAssetItem('pembayarans', (object) ['keterangan' => 'Pembelian gearbox']));
        $section = ['assets' => collect(), 'bans' => collect(), 'pembayarans' => collect(),
            'amprahans' => collect([(object) ['stockAmprahan' => (object) ['nama_barang' => 'ONGKOS PERAHU']]])];
        foreach ($service->group($section) as $group) {
            $this->assertTrue($group['amprahans']->isEmpty());
        }
    }

    public function test_missing_equipment_found_in_database_is_included_but_costs_and_fluids_stay_excluded(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['WATERPUMP', 'WATERPUMP 6D14', 'WATERPUMP OLI 6D22', 'POWER SUPPLY GPAKEY 30A',
            'KOMPRESSOR SULING', 'STEKER LISTRIK', 'STOP KONTAK LUBANG 3', 'SAKLAR ON-OFF',
            'TERMINAL BLOCK TB (15A 12POLE)', 'TERMINAL LISTRIK', 'AVO METER DIGITAL',
            'TACHOMETER LCD DIGITAL LASER PHOTO', 'THERMOMETER OIL', 'NOZZLE TIP SANYO JAPAN C1-18046-10-130',
            'PLUNGER & BARREL', 'BEARING 6008 FAG', 'VANBELT A-40', 'OIL SEAL TC 22X40X10',
            'LAMPU SOROT', 'BALL VALVE 3/4IN', 'TURBO NEW 4LF', 'ALAT SOLDER'] as $name) {
            $item = (object) ['stockAmprahan' => (object) ['nama_barang' => $name]];
            $this->assertTrue($service->isAssetItem('amprahans', $item), $name);
            $this->assertTrue($service->isMachinery($name), $name);
        }
        foreach (['AIR AKI MERAH', 'AIR ACCU BIRU', 'OLI TURBO 68', 'GREASE BEARING',
            'TIMAH SOLDER', 'ONGKOS PERAHU', 'SERVICE WATERPUMP YANMAR'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_safety_equipment_found_during_audit_is_included_without_refills_or_stickers(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['FIRE BLANKET COKLAT 1MX50MTR', 'SMOKE DETECTOR ASENWARE', 'TANGGA PANDU',
            'HELM SAFETY + TALI DAGU', 'KACAMATA SAFETY', 'SAFETY BELT', 'DAY SIGNAL BALL UKURAN 610X1200 CM',
            'LINE THROWING', 'MAN OVER BOARD', 'PARACHUTE SIGNAL', 'FIREMAN OUTFIT', 'BAJU TAHAN API',
            'TABUNG BA CADANGAN', 'BOTOL SCUBA', 'CO2 PORTABLE', 'ASCOTHERM', 'P3K'] as $name) {
            $this->assertTrue($service->isSafetyEquipment($name), $name);
            $this->assertTrue($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
        foreach (['ISI ULANG TABUNG OKSIGEN', 'OKSIGEN', 'STIKER SAFETY', 'REGULATOR OKSIGEN'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_navigation_items_are_included_and_separated_from_machinery(): void
    {
        $service = new ReportAssetKapalGroupingService;
        foreach (['Radio Marine', 'HT Marine', 'GPS', 'RADAR', 'AIS', 'Deck Log Book', 'Engine Log Book',
            'ALMANAK NAUTIKA TAHUN 2021', 'DAFTAR PASANG SURUT', 'Peta Laut', 'GMDSS VHF DSC',
            'NAVTEX', 'GYRO COMPASS', 'ECHOSOUNDER', 'HAND TALKY', 'INDONESIA. LAUT JAWA'] as $name) {
            $item = (object) ['stockAmprahan' => (object) ['nama_barang' => $name,
                'type_barang' => null, 'keterangan' => null], 'keterangan' => null];
            $this->assertTrue($service->isAssetItem('amprahans', $item), $name);
            $groups = $service->group(['assets' => collect(), 'amprahans' => collect([$item]),
                'bans' => collect(), 'pembayarans' => collect()]);
            $this->assertSame([$item], $groups[2]['amprahans']->all(), $name);
            $this->assertTrue($groups[0]['amprahans']->isEmpty(), $name);
        }
        $this->assertFalse($service->isAssetItem('amprahans', (object) [
            'stockAmprahan' => (object) ['nama_barang' => 'JASA SERVICE RADIO MARINE'],
        ]));
        $this->assertFalse($service->isNavigationEquipment('ONGKOS PERAHU'));
        $this->assertFalse($service->isNavigationEquipment('RADIATOR'));
        $this->assertFalse($service->isNavigationEquipment('BAUT MUR BAJA 88 M12X1.75X40 HT+NH'));
    }

    public function test_navigation_audit_findings_are_grouped_correctly(): void
    {
        $service = new ReportAssetKapalGroupingService;
        $assets = collect([
            ['INDONESIA. JAWA BAGIAN BARAT', 'Peta'],
            ['INDONESIA. JAWA BAGIAN TENGAH', 'Peta'],
            ['MARPOL 73/78 CONSILIDATED EDITION 2002', 'Buku'],
            ['SOLAS TRAINING MANUAL TAHUN 2003', 'Buku'],
            ['SOPEP', 'Buku'],
            ['FORM FILE SISTEM MANAJEMEN KESELAMATAN (SMC)', 'Buku'],
            ['MODUL MANAJEMEN KESELAMATAN INTERNATIONAL EDISI III', 'Buku'],
        ])->map(fn ($row) => (object) ['nama_asset' => $row[0], 'kategori' => $row[1], 'spesifikasi' => null, 'keterangan' => null]);
        $amprahans = collect(['HT BERLIN FM-UV82', 'HT BERLIN FM-UV82 DUALBAND',
            'MISTAR JAJAR PETA 600 MM', 'MISTAR SEGITIGA BAHARI 300 MM', 'BAROMETER',
            'TUKER TAMBAH ICOM MARINE M36'])->map(fn ($name) => (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name, 'type_barang' => null, 'keterangan' => null],
                'keterangan' => null,
            ]);
        $groups = $service->group(['assets' => $assets, 'amprahans' => $amprahans,
            'bans' => collect(), 'pembayarans' => collect()]);
        $this->assertSame($assets->all(), $groups[2]['assets']->all());
        $this->assertSame($amprahans->all(), $groups[2]['amprahans']->all());
        $this->assertTrue($groups[1]['assets']->isEmpty());
        foreach (['SERVICE RADIO ICOM M200', 'FOTOCOPY PETA'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_spare_parts_are_separated_from_complete_machines_and_safety_equipment(): void
    {
        $service = new ReportAssetKapalGroupingService;
        $names = ['FILTER OLI', 'FILTER UDARA', 'NOZEL INJEKTOR', 'NOZZLE TIP SANYO',
            'IMPELAR', 'IMPELLER POMPA SANYO', 'VANBELT A-40', 'V-BELT', 'PAKING',
            'GASKET + BEARING KIT', 'PACKING OLI', 'OIL SEAL', 'ORING', 'RING PISTON', 'KLEP POMPA'];
        $items = collect($names)->map(fn ($name) => (object) [
            'stockAmprahan' => (object) ['nama_barang' => $name, 'type_barang' => null, 'keterangan' => null], 'keterangan' => null,
        ]);
        $groups = $service->group(['assets' => collect(), 'amprahans' => $items,
            'bans' => collect(), 'pembayarans' => collect()]);
        $this->assertSame('Suku Cadang & Perlengkapan Teknis', $groups[3]['title']);
        $this->assertSame($items->reject(fn ($item) => $service->isWorkAndAccommodation($item->stockAmprahan->nama_barang))->values()->all(), $groups[3]['amprahans']->all());
        $this->assertTrue($groups[0]['amprahans']->isEmpty());
        foreach (['GENSET', 'MAIN ENGINE', 'POMPA BALLAST', 'LIFEJACKET'] as $name) {
            $this->assertFalse($service->isSparePart($name), $name);
        }
        foreach (['ONGKOS PASANG GASKET', 'GREASE BEARING'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_audited_parts_and_tools_keep_their_category_despite_machine_remarks(): void
    {
        $service = new ReportAssetKapalGroupingService;
        $items = collect(['KLEM SELANG UKURAN 2 INCI', 'RING TEMBAGA CYLINDER COVER', 'CYL LINER 6HAL',
            'SEAL HYDROLIK 80X150X12MM', 'SEALDUST 80MM', 'STEAM SEAL 6HAL', 'GLANDPACKING ASBESTOS',
            'FLEXIBLE HOSE 6IN', 'PIPA NOZLE 6MM', 'SELANG BBM 1/4IN', 'HOSE OLI LURUS 2 INCI',
            'PIPA OLI TURBO', 'KUNCI RING PAS 24', 'KUNCI INGGRIS', 'KUNCI L SET', 'KUNCI SHOCK 19',
            'OBENG MIN PLUS', 'TANG KOMBINASI', 'ALAT SOLDER'])->map(fn ($name) => (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name, 'type_barang' => null, 'keterangan' => null],
                'keterangan' => 'Untuk mesin genset dan ruang radio',
            ]);
        $groups = $service->group(['assets' => collect(), 'amprahans' => $items,
            'bans' => collect(), 'pembayarans' => collect()]);
        $this->assertSame($items->reject(fn ($item) => $service->isWorkAndAccommodation($item->stockAmprahan->nama_barang))->values()->all(), $groups[3]['amprahans']->all());
        $this->assertTrue($groups[0]['amprahans']->isEmpty());
        $this->assertTrue($groups[2]['amprahans']->isEmpty());
        foreach (['GREASE BEARING', 'TIMAH SOLDER', 'OLI TURBO 68', 'SERVICE HOSE',
            'ONGKOS PASANG SEAL', 'ISI ULANG FILTER', 'SEALENT PUTIH', 'SEALTAPE'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_tools_and_accommodation_take_priority_over_machine_and_spare_categories(): void
    {
        $service = new ReportAssetKapalGroupingService;
        $items = collect(['Kasur', 'Bantal', 'Sprei', 'Lemari', 'AC', 'Kipas angin', 'Wajan', 'Panci',
            'Kompor', 'Tabung LPG', 'Regulator LPG', 'Kulkas', 'Freezer', 'Dispenser', 'Rice cooker',
            'Mesin las', 'Garinda', 'Gerinda tangan', 'Mesin bor', 'Dongkrak', 'Takel', 'Kunci ring pas'])
            ->map(fn ($name) => (object) ['stockAmprahan' => (object) ['nama_barang' => $name,
                'type_barang' => null, 'keterangan' => null], 'keterangan' => null]);
        $groups = $service->group(['assets' => collect(), 'amprahans' => $items, 'bans' => collect(), 'pembayarans' => collect()]);
        $this->assertSame($items->all(), $groups[4]['amprahans']->all());
        foreach (['Isi ulang LPG', 'ONGKOS PERAHU', 'Jasa servis AC'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) ['stockAmprahan' => (object) ['nama_barang' => $name]]));
        }
    }

    public function test_dining_utensils_and_missing_tools_are_not_mistaken_for_operating_costs(): void
    {
        $service = new ReportAssetKapalGroupingService;
        $items = collect(['PIRING MAKAN', 'SENDOK MAKAN', 'GARPU MAKAN', 'GELAS MINUM', 'MANGKOK MAKAN',
            'CENTONG NASI', 'DANDANG NASI', 'TOPLES BESAR', 'CORONG PLASTIK KECIL',
            'SIKAT LANTAI GAGANG PANJANG', 'SIKAT WC', 'JAM DINDING', 'METERAN 7.5M',
            'MATA SHOCK 30MM BINTANG', 'TANGGA LIPAT BAJA RINGAN', 'KUNCI FILTER TIPE BELT', 'KUNCI 19'])
            ->map(fn ($name) => (object) ['stockAmprahan' => (object) [
                'nama_barang' => $name, 'type_barang' => null, 'keterangan' => null,
            ], 'keterangan' => 'Untuk ruang radio dan mesin']);
        $assets = collect([(object) ['nama_asset' => 'JAM DINDING', 'kategori' => 'Navigasi',
            'spesifikasi' => null, 'keterangan' => null]]);
        $groups = $service->group(['assets' => $assets, 'amprahans' => $items, 'bans' => collect(), 'pembayarans' => collect()]);
        $this->assertSame($items->all(), $groups[4]['amprahans']->all());
        $this->assertSame($assets->all(), $groups[4]['assets']->all());
        $this->assertTrue($groups[2]['amprahans']->isEmpty());
        foreach (['BIAYA MAKAN ABK', 'PEMBELIAN MAKAN DAN MINUM', 'ONGKOS ANGKUT PIRING MAKAN',
            'ISI ULANG GAS LPG', 'CLING PEMBERSIH KACA', 'KAWAT LAS RD3.2', 'SERVICE MESIN GERINDA'] as $name) {
            $this->assertFalse($service->isAssetItem('amprahans', (object) [
                'stockAmprahan' => (object) ['nama_barang' => $name],
            ]), $name);
        }
    }

    public function test_all_sources_are_partitioned_without_losing_or_duplicating_records(): void
    {
        $section = [
            'assets' => collect([
                (object) ['nama_asset' => 'Genset', 'kategori' => null, 'spesifikasi' => null, 'keterangan' => null],
                (object) ['nama_asset' => 'Meja', 'kategori' => null, 'spesifikasi' => null, 'keterangan' => null],
            ]),
            'amprahans' => collect([
                (object) ['stockAmprahan' => (object) ['nama_barang' => 'Pompa Solar', 'type_barang' => null, 'keterangan' => null], 'keterangan' => null],
                (object) ['stockAmprahan' => null, 'keterangan' => 'Perlengkapan dapur'],
            ]),
            'bans' => collect([
                (object) ['namaStockBan' => (object) ['nama' => 'Generator'], 'keterangan' => null],
                (object) ['namaStockBan' => (object) ['nama' => 'Ban luar'], 'keterangan' => null],
            ]),
            'pembayarans' => collect([
                (object) ['keterangan' => null, 'akun_details' => [['memo' => 'Pembelian gearbox']]],
                (object) ['keterangan' => 'Pembayaran makan', 'akun_details' => []],
            ]),
        ];
        [$machinery, $safety, $navigation, $spares, $accommodation, $others] = (new ReportAssetKapalGroupingService)->group($section);
        $this->assertSame('Mesin & Kelistrikan', $machinery['title']);
        foreach ($section as $source => $records) {
            $this->assertSame([$records[0]], $machinery[$source]->all());
            $this->assertSame($source === 'bans' ? [$records[1]] : [], $others[$source]->all());
            $this->assertTrue($safety[$source]->isEmpty());
        }
    }
}
