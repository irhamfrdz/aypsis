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

    public function test_all_sources_are_partitioned_without_losing_or_duplicating_records(): void
    {
        $section = [
            'assets' => collect([
                (object) ['nama_asset' => 'Genset', 'kategori' => null, 'spesifikasi' => null, 'keterangan' => null],
                (object) ['nama_asset' => 'Life Jacket', 'kategori' => null, 'spesifikasi' => null, 'keterangan' => null],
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
                (object) ['keterangan' => null, 'akun_details' => [['memo' => 'Servis gearbox']]],
                (object) ['keterangan' => 'Pembayaran makan', 'akun_details' => []],
            ]),
        ];
        [$machinery, $others] = (new ReportAssetKapalGroupingService)->group($section);
        $this->assertSame('Mesin & Kelistrikan', $machinery['title']);
        foreach ($section as $source => $records) {
            $this->assertSame([$records[0]], $machinery[$source]->all());
            $this->assertSame([$records[1]], $others[$source]->all());
        }
    }
}
