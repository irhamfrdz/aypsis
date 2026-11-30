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
}
