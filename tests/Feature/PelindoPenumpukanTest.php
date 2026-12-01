<?php

namespace Tests\Feature;

use App\Services\PelindoPenumpukanService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PelindoPenumpukanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gudang');
        });
        Schema::create('naik_kapal', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('no_voyage');
            $table->string('nomor_kontainer');
            $table->string('size_kontainer')->nullable();
            $table->string('tipe_kontainer')->nullable();
            $table->string('jenis_barang')->nullable();
        });
        Schema::create('history_kontainers', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kontainer');
            $table->unsignedBigInteger('gudang_id');
            $table->date('tanggal_kegiatan');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
        DB::table('gudangs')->insert([
            ['id' => 4, 'nama_gudang' => 'CY SUNKEL'],
            ['id' => 15, 'nama_gudang' => 'ON BOARD'],
        ]);
        Schema::create('pricelist_pelindos', function (Blueprint $table) {
            $table->id();
            $table->string('kegiatan');
            $table->string('lokasi');
            $table->string('ukuran')->nullable();
            $table->string('status_kontainer')->nullable();
            $table->decimal('tarif', 15, 2);
            $table->string('status');
        });
        foreach ([['20', 'full', 7650, 15300], ['20', 'empty', 3850, 7700], ['40', 'full', 15250, 30500], ['40', 'empty', 7650, 15300]] as [$size, $status, $first, $second]) {
            foreach (['masa 1b' => $first, 'masa 2' => $second] as $tier => $rate) {
                DB::table('pricelist_pelindos')->insert([
                    'kegiatan' => $tier, 'lokasi' => 'Jakarta', 'ukuran' => $size,
                    'status_kontainer' => $status, 'tarif' => $rate, 'status' => 'aktif',
                ]);
            }
        }
    }

    private function shipment(string $number, string $ship = 'KM. ALKEN PESONA', string $voyage = 'AS21JB26'): void
    {
        DB::table('naik_kapal')->insert([
            'nama_kapal' => $ship, 'no_voyage' => $voyage,
            'nomor_kontainer' => $number, 'size_kontainer' => '20ft', 'tipe_kontainer' => 'fcl',
        ]);
    }

    private function movement(string $number, int $warehouse, string $date, ?string $description = null): void
    {
        DB::table('history_kontainers')->insert([
            'nomor_kontainer' => $number, 'gudang_id' => $warehouse,
            'tanggal_kegiatan' => $date, 'keterangan' => $description,
            'created_at' => $date.' 08:00:00', 'updated_at' => $date.' 08:00:00',
        ]);
    }

    private function pinangData(): void
    {
        DB::table('gudangs')->insert([
            ['id' => 23, 'nama_gudang' => 'Gudang Pelabuhan Pinang'],
            ['id' => 24, 'nama_gudang' => 'Gudang Customer Tanjung Pinang'],
        ]);
        if (! Schema::hasTable('manifests')) {
            Schema::create('manifests', function (Blueprint $table) {
                $table->id();
                $table->string('nama_kapal'); $table->string('no_voyage');
                $table->string('nomor_kontainer')->nullable(); $table->string('size_kontainer')->nullable();
                $table->string('tipe_kontainer')->nullable(); $table->string('nama_barang')->nullable();
            });
        }
        DB::table('manifests')->insert([
            'nama_kapal' => 'KM ALKEN PESONA', 'no_voyage' => 'AS21JP26',
            'nomor_kontainer' => 'AYPU1234567', 'size_kontainer' => '20ft',
            'tipe_kontainer' => 'FCL', 'nama_barang' => 'SEMEN',
        ]);
        foreach (['masa 1' => 10000, 'masa 2' => 20000] as $tier => $rate) {
            DB::table('pricelist_pelindos')->insert([
                'kegiatan' => $tier, 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20',
                'status_kontainer' => 'full', 'tarif' => $rate, 'status' => 'aktif',
            ]);
        }
        $this->movement('AYPU1234567', 23, '2026-11-01', 'OB TL Bongkar dari Kapal: KM. ALKEN PESONA. Voyage: AS21JP26');
        $this->movement('AYPU1234567', 24, '2026-11-07', 'Dooring masuk Gudang Customer Tanjung Pinang');
    }

    public function test_pinang_uses_port_to_customer_dates_and_local_masa_one_and_two(): void
    {
        $this->pinangData();
        DB::table('manifests')->insert([
            'nama_kapal' => 'KM ALKEN PESONA', 'no_voyage' => 'AS21JP26',
            'nomor_kontainer' => 'AYPU1234567', 'size_kontainer' => '20ft',
            'tipe_kontainer' => 'LCL', 'nama_barang' => 'SEMEN',
        ]);
        $quote = app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang');
        $this->assertCount(1, $quote['containers']);
        $this->assertSame(9000000, $quote['total_cents']);
        $this->assertSame(7, $quote['containers'][0]['lama_hari']);
        $this->assertSame(5, $quote['containers'][0]['hari_masa_1b']);
        $this->assertSame(2, $quote['containers'][0]['hari_masa_2']);
        $this->assertSame('masa 1', $quote['lines'][0]['penumpukan']['masa']);
        $this->assertSame('Tanjung Pinang', $quote['lines'][0]['lokasi']);
        $this->assertSame('Gudang Customer Tanjung Pinang', $quote['lines'][0]['penumpukan']['gudang_akhir']);
        $this->assertNotNull($quote['lines'][0]['penumpukan']['manifest_id']);
    }

    public function test_pinang_requires_matching_arrival_voyage_and_ship_and_completed_movement(): void
    {
        $this->pinangData();
        foreach ([
            'OB TL Bongkar dari Kapal: KM ALKEN PESONA. Voyage: AS21JP260',
            'OB TL Bongkar dari Kapal: KM OTHER. Voyage: AS21JP26',
        ] as $description) {
            DB::table('history_kontainers')->where('gudang_id', 23)->update(['keterangan' => $description]);
            $this->assertCount(0, app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang')['containers']);
        }
        DB::table('history_kontainers')->where('gudang_id', 23)->update(['keterangan' => 'Kapal: KM ALKEN PESONA. Voyage: AS21JP26']);
        DB::table('history_kontainers')->where('gudang_id', 24)->delete();
        $this->assertCount(0, app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang')['containers']);
    }

    public function test_pinang_same_day_and_repeated_port_updates_keep_first_arrival(): void
    {
        $this->pinangData();
        $this->movement('AYPU1234567', 23, '2026-11-02', 'Koreksi data gudang');
        $service = app(PelindoPenumpukanService::class);
        $this->assertSame('2026-11-01', $service->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang')['containers'][0]['tanggal_masuk']);
        DB::table('history_kontainers')->where('gudang_id', 23)->whereDate('tanggal_kegiatan', '2026-11-02')->delete();
        DB::table('history_kontainers')->where('gudang_id', 24)->update(['tanggal_kegiatan' => '2026-11-01']);
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang');
        $this->assertSame(1, $quote['containers'][0]['lama_hari']);
        $this->assertSame(1000000, $quote['total_cents']);
    }

    public function test_pinang_missing_local_rate_does_not_use_jakarta_rate(): void
    {
        $this->pinangData();
        DB::table('pricelist_pelindos')->where('lokasi', 'Tanjung Pinang')->where('kegiatan', 'masa 2')->delete();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang');
    }

    public function test_pinang_uses_empty_forty_foot_rates(): void
    {
        $this->pinangData();
        DB::table('manifests')->update(['size_kontainer' => '40ft', 'nama_barang' => 'EMPTY']);
        foreach (['masa 1' => 15000, 'masa 2' => 25000] as $tier => $rate) {
            DB::table('pricelist_pelindos')->insert([
                'kegiatan' => $tier, 'lokasi' => 'Tanjung Pinang', 'ukuran' => '40',
                'status_kontainer' => 'empty', 'tarif' => $rate, 'status' => 'aktif',
            ]);
        }
        $quote = app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang');
        $this->assertSame(12500000, $quote['total_cents']);
        $this->assertSame('empty', $quote['lines'][0]['status_kontainer']);
        $this->assertSame('40', $quote['lines'][0]['ukuran']);
    }

    public function test_pinang_rejects_inconsistent_container_size_in_manifest(): void
    {
        $this->pinangData();
        DB::table('manifests')->insert([
            'nama_kapal' => 'KM ALKEN PESONA', 'no_voyage' => 'AS21JP26',
            'nomor_kontainer' => 'AYPU1234567', 'size_kontainer' => '40ft',
            'tipe_kontainer' => 'FCL', 'nama_barang' => 'SEMEN',
        ]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JP26', 'Tanjung Pinang');
    }

    public function test_pinang_rejects_non_jp_voyage(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JB26', 'Tanjung Pinang');
    }

    public function test_lists_unique_voyage_containers_from_cy_to_actual_boarding(): void
    {
        $this->shipment('AYPU1234567');
        $this->shipment('AYPU1234567');
        $this->shipment('CARGO');
        $this->shipment('AYPU7654321', 'KM OTHER');
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 4, '2026-11-02');
        $this->movement('AYPU1234567', 15, '2026-11-04', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');
        $this->movement('AYPU1234567', 10, '2026-11-06');
        $result = app(PelindoPenumpukanService::class)->containers('KM ALKEN PESONA', 'AS21JB26');

        $this->assertSame(1, $result['total_naik_kapal']);
        $this->assertCount(1, $result['containers']);
        $this->assertSame('2026-11-01', $result['containers'][0]['tanggal_masuk']);
        $this->assertSame('2026-11-04', $result['containers'][0]['tanggal_naik_kapal']);
        $this->assertSame(4, $result['containers'][0]['lama_hari']);
    }

    public function test_excludes_other_voyages_intervening_warehouses_and_missing_history(): void
    {
        foreach (['AYPU1234567', 'AYPU2345678', 'AYPU3456789'] as $number) {
            $this->shipment($number);
        }
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 15, '2026-11-02', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB260');
        $this->movement('AYPU2345678', 4, '2026-11-01');
        $this->movement('AYPU2345678', 3, '2026-11-02');
        $this->movement('AYPU2345678', 15, '2026-11-04', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');

        $this->assertSame([], app(PelindoPenumpukanService::class)->containers('KM ALKEN PESONA', 'AS21JB26')['containers']);
    }

    public function test_reentry_uses_current_stay_and_same_day_counts_as_one_day(): void
    {
        $this->shipment('AYPU1234567');
        $this->movement('AYPU1234567', 4, '2026-10-01');
        $this->movement('AYPU1234567', 15, '2026-10-02', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS20JB26');
        $this->movement('AYPU1234567', 4, '2026-11-04');
        $this->movement('AYPU1234567', 15, '2026-11-04', 'Masuk via OB Muat ke Kapal: KM. ALKEN PESONA. Voyage: AS21JB26');
        $result = app(PelindoPenumpukanService::class)->containers('KM ALKEN PESONA', 'AS21JB26');

        $this->assertSame('2026-11-04', $result['containers'][0]['tanggal_masuk']);
        $this->assertSame(1, $result['containers'][0]['lama_hari']);
    }

    public function test_first_five_days_use_masa_1b_and_day_six_uses_masa_2_without_free_days(): void
    {
        $this->shipment('AYPU1234567');
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 15, '2026-11-05', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');
        $service = app(PelindoPenumpukanService::class);
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JB26');
        $this->assertSame(5 * 7650 * 100, $quote['total_cents']);
        $this->assertCount(1, $quote['lines']);
        $this->assertSame(5, $quote['containers'][0]['hari_masa_1b']);
        $this->assertSame(0, $quote['containers'][0]['hari_masa_2']);

        DB::table('history_kontainers')->where('gudang_id', 15)->update(['tanggal_kegiatan' => '2026-11-06']);
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JB26');
        $this->assertSame((5 * 7650 + 15300) * 100, $quote['total_cents']);
        $this->assertCount(2, $quote['lines']);
        $this->assertSame(1, $quote['containers'][0]['hari_masa_2']);
        $this->assertSame(0, $quote['lines'][0]['penumpukan']['hari_gratis']);
    }

    public function test_uses_correct_size_and_empty_status_rates(): void
    {
        $this->shipment('AYPU1234567');
        DB::table('naik_kapal')->update(['size_kontainer' => '40ft', 'jenis_barang' => 'EMPTY']);
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 15, '2026-11-07', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');
        $quote = app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JB26');
        $this->assertSame((5 * 7650 + 2 * 15300) * 100, $quote['total_cents']);
        $this->assertSame('empty', $quote['lines'][0]['status_kontainer']);
        $this->assertSame('40', $quote['lines'][0]['ukuran']);
    }

    public function test_missing_tariffs_are_rejected(): void
    {
        $this->shipment('AYPU1234567');
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 15, '2026-11-07', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');
        DB::table('pricelist_pelindos')->where('kegiatan', 'masa 2')->delete();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(PelindoPenumpukanService::class)->quote('KM ALKEN PESONA', 'AS21JB26');
    }

    public function test_server_calculates_total_and_persists_auditable_tier_snapshots(): void
    {
        Schema::create('klasifikasi_biayas', function (Blueprint $table) {
            $table->id(); $table->string('kode'); $table->string('nama');
        });
        Schema::create('manifests', function (Blueprint $table) {
            $table->id(); $table->string('nama_kapal'); $table->string('no_voyage');
        });
        Schema::create('biaya_kapal_pelindos', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('biaya_kapal_id');
            $table->string('nama_kapal'); $table->string('no_voyage'); $table->string('jenis_tagihan');
            $table->string('lokasi'); $table->string('status_kontainer'); $table->string('ukuran')->nullable();
            $table->decimal('jumlah', 15, 3); $table->decimal('biaya', 15, 2); $table->timestamps();
        });
        $migration = require database_path('migrations/2026_11_30_160000_add_penumpukan_to_biaya_kapal_pelindos_table.php');
        $migration->up();
        DB::table('klasifikasi_biayas')->insert(['kode' => 'PEL', 'nama' => 'Tagihan Pelindo']);
        DB::table('manifests')->insert(['nama_kapal' => 'KM ALKEN PESONA', 'no_voyage' => 'AS21JB26']);
        $dermaga = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Dermaga', 'lokasi' => 'Jakarta', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 70000, 'status' => 'aktif',
        ]);
        DB::table('pricelist_pelindos')->insert(['kegiatan' => 'Kebersihan', 'lokasi' => 'Jakarta', 'tarif' => 525, 'status' => 'aktif']);
        $this->shipment('AYPU1234567');
        $this->movement('AYPU1234567', 4, '2026-11-01');
        $this->movement('AYPU1234567', 15, '2026-11-07', 'Masuk via OB Muat ke Kapal: KM ALKEN PESONA. Voyage: AS21JB26');
        $sections = [[
            'kapal' => 'KM ALKEN PESONA', 'voyage' => 'AS21JB26', 'penumpukan' => 1,
            'tagihans' => [['jenis_tagihan' => 'Dermaga', 'lokasi' => 'Jakarta', 'barangs' => [['barang' => $dermaga, 'jumlah' => 1]]]],
        ]];
        $request = \Illuminate\Http\Request::create('/', 'POST', ['pelindo_sections' => $sections, 'nominal' => 1]);
        $method = new \ReflectionMethod(\App\Http\Controllers\BiayaKapalController::class, 'preparePelindoSections');
        [$validated, $details] = $method->invoke(app(\App\Http\Controllers\BiayaKapalController::class), $request, ['jenis_biaya' => 'PEL', 'pelindo_sections' => $sections]);
        $this->assertSame('149375.00', $validated['nominal']);
        $this->assertCount(3, $details);
        foreach ($details as $detail) {
            \App\Models\BiayaKapalPelindo::create(['biaya_kapal_id' => 1] + $detail);
        }
        $stored = \App\Models\BiayaKapalPelindo::where('jenis_tagihan', 'Penumpukan')->get();
        $this->assertCount(2, $stored);
        $this->assertSame('AYPU1234567', $stored[0]->penumpukan['nomor_kontainer']);
        $this->assertSame('masa 1b', $stored[0]->penumpukan['masa']);
        $this->assertSame('masa 2', $stored[1]->penumpukan['masa']);
        $this->assertSame(68850.0, $stored->sum(fn ($line) => (float) $line->biaya * (float) $line->jumlah));
        $migration->down();
        $this->assertFalse(Schema::hasColumn('biaya_kapal_pelindos', 'penumpukan'));
    }
    public function test_server_recalculates_and_persists_pinang_penumpukan(): void
    {
        Schema::create('klasifikasi_biayas', function (Blueprint $table) {
            $table->id(); $table->string('kode'); $table->string('nama');
        });
        Schema::create('manifests', function (Blueprint $table) {
            $table->id(); $table->string('nama_kapal'); $table->string('no_voyage');
            $table->string('nomor_kontainer')->nullable(); $table->string('size_kontainer')->nullable();
            $table->string('tipe_kontainer')->nullable(); $table->string('nama_barang')->nullable();
        });
        Schema::create('biaya_kapal_pelindos', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('biaya_kapal_id');
            $table->string('nama_kapal'); $table->string('no_voyage'); $table->string('jenis_tagihan');
            $table->string('lokasi'); $table->string('status_kontainer'); $table->string('ukuran')->nullable();
            $table->decimal('jumlah', 15, 3); $table->decimal('biaya', 15, 2); $table->timestamps();
        });
        $migration = require database_path('migrations/2026_11_30_160000_add_penumpukan_to_biaya_kapal_pelindos_table.php');
        $migration->up();
        DB::table('klasifikasi_biayas')->insert(['kode' => 'PEL', 'nama' => 'Tagihan Pelindo']);
        DB::table('manifests')->insert(['nama_kapal' => 'KM ALKEN PESONA', 'no_voyage' => 'AS21JP26']);
        $dermaga = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Dermaga', 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 70000, 'status' => 'aktif',
        ]);
        DB::table('pricelist_pelindos')->insert(['kegiatan' => 'Kebersihan', 'lokasi' => 'Tanjung Pinang', 'tarif' => 525, 'status' => 'aktif']);
        $this->shipment('AYPU1234567');
        $this->pinangData();
        $sections = [[
            'kapal' => 'KM ALKEN PESONA', 'voyage' => 'AS21JP26', 'penumpukan' => 1,
            'tagihans' => [['jenis_tagihan' => 'Dermaga', 'lokasi' => 'Tanjung Pinang', 'barangs' => [['barang' => $dermaga, 'jumlah' => 1]]]],
        ]];
        $request = \Illuminate\Http\Request::create('/', 'POST', ['pelindo_sections' => $sections, 'nominal' => 1]);
        $method = new \ReflectionMethod(\App\Http\Controllers\BiayaKapalController::class, 'preparePelindoSections');
        [$validated, $details] = $method->invoke(app(\App\Http\Controllers\BiayaKapalController::class), $request, ['jenis_biaya' => 'PEL', 'pelindo_sections' => $sections]);
        $this->assertSame('170525.00', $validated['nominal']);
        $this->assertCount(3, $details);
        foreach ($details as $detail) {
            \App\Models\BiayaKapalPelindo::create(['biaya_kapal_id' => 1] + $detail);
        }
        $stored = \App\Models\BiayaKapalPelindo::where('jenis_tagihan', 'Penumpukan')->get();
        $this->assertCount(2, $stored);
        $this->assertSame('AYPU1234567', $stored[0]->penumpukan['nomor_kontainer']);
        $this->assertSame('masa 1', $stored[0]->penumpukan['masa']);
        $this->assertSame('masa 2', $stored[1]->penumpukan['masa']);
        $this->assertSame(90000.0, $stored->sum(fn ($line) => (float) $line->biaya * (float) $line->jumlah));
        $migration->down();
        $this->assertFalse(Schema::hasColumn('biaya_kapal_pelindos', 'penumpukan'));
    }
}
