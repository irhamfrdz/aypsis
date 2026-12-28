<?php

namespace Tests\Feature;

use App\Http\Controllers\ObAntarGudangController;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ObAntarGudangKgsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', fn (...$values) => implode('', $values));

        Schema::create('gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gudang');
        });
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('plat')->nullable();
        });
        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karyawan_id')->nullable();
            $table->string('nomor_polisi')->nullable();
        });
        foreach (['stock_kontainers', 'kontainers'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('nomor_seri_gabungan');
                $table->string('awalan_kontainer')->nullable();
                $table->string('nomor_seri_kontainer')->nullable();
                $table->string('ukuran');
                $table->unsignedBigInteger('gudangs_id')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('history_kontainers', function (Blueprint $table) {
            $table->id();
            foreach (['nomor_kontainer', 'tipe_kontainer', 'jenis_kegiatan', 'keterangan'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('tanggal_kegiatan');
            foreach (['asal_gudang_id', 'gudang_id', 'created_by'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('master_pricelist_ob_antar_gudang', function (Blueprint $table) {
            $table->id();
            $table->string('size_kontainer');
            $table->string('status_service');
            $table->string('status_kontainer')->nullable();
            $table->unsignedBigInteger('gudang_tujuan_id')->nullable();
            $table->decimal('biaya', 15, 2);
        });
        Schema::create('tagihan_ob', function (Blueprint $table) {
            $table->id();
            foreach (['kapal', 'voyage', 'kegiatan', 'nomor_kontainer', 'nomor_kontainer_kedua',
                'size_kontainer', 'nama_supir', 'nomor_polisi', 'status_kontainer', 'barang', 'keterangan'] as $column) {
                $table->string($column)->nullable();
            }
            $table->date('tanggal_ob');
            foreach (['mobil_id', 'surat_jalan_id', 'created_by'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['is_combo', 'is_ckls_mobil_panjang', 'is_zona_mobil_panjang',
                'is_sekalian_antar', 'is_langsung_antar'] as $column) {
                $table->boolean($column)->default(false);
            }
            $table->decimal('biaya', 15, 2);
            $table->timestamps();
        });

        DB::table('gudangs')->insert([
            ['id' => 1, 'nama_gudang' => 'DEPO KGS'],
            ['id' => 2, 'nama_gudang' => 'Depo ZONA'],
            ['id' => 3, 'nama_gudang' => 'CY SUNKEL'],
        ]);
        DB::table('karyawans')->insert(['id' => 1, 'nama_lengkap' => 'SUPIR TEST']);
        DB::table('stock_kontainers')->insert([
            ['id' => 1, 'nomor_seri_gabungan' => 'AYPU0000001', 'ukuran' => '20', 'gudangs_id' => 1],
            ['id' => 2, 'nomor_seri_gabungan' => 'AYPU0000002', 'ukuran' => '20', 'gudangs_id' => 1],
        ]);
        DB::table('master_pricelist_ob_antar_gudang')->insert([
            ['id' => 28, 'size_kontainer' => '20ft', 'status_service' => 'non_service', 'status_kontainer' => 'full', 'gudang_tujuan_id' => 1, 'biaya' => 200000],
            ['id' => 29, 'size_kontainer' => '40ft', 'status_service' => 'non_service', 'status_kontainer' => 'full', 'gudang_tujuan_id' => 1, 'biaya' => 400000],
            ['id' => 9, 'size_kontainer' => '20ft', 'status_service' => 'non_service', 'status_kontainer' => 'full', 'gudang_tujuan_id' => 2, 'biaya' => 200000],
            ['id' => 4, 'size_kontainer' => '20ft', 'status_service' => 'service', 'status_kontainer' => null, 'gudang_tujuan_id' => null, 'biaya' => 75000],
        ]);
        $user = new User;
        $user->setRawAttributes(['id' => 99, 'username' => 'penguji']);
        $this->actingAs($user);
    }

    public static function tariffCases(): array
    {
        return [
            'KGS uses its own pricelist, ignoring posted nominal' => [[], 200000, false],
            'KGS origin mobil panjang uses 40ft total' => [['is_zona_mobil_panjang' => 1, 'pricelist_id' => null, 'combo_kontainer' => 'stock:2'], 400000, true],
            'ZONA mobil panjang retained' => [['gudang_id' => 2, 'is_zona_mobil_panjang' => 1, 'pricelist_id' => null, 'combo_kontainer' => 'stock:2'], 300000, true],
            'KGS destination combo without service' => [['gudang_id' => 3, 'gudang_tujuan_id' => 1, 'is_combo' => 1, 'combo_kontainer' => 'stock:2'], 300000, true],
            'KGS sekalian antar follows ZONA' => [['is_sekalian_antar' => 1, 'pricelist_id' => null], 50000, false],
            'ZONA regular tariff retained' => [['gudang_id' => 2, 'pricelist_id' => 9], 200000, false],
            'ZONA destination combo retained' => [['gudang_id' => 3, 'gudang_tujuan_id' => 2, 'pricelist_id' => 9, 'is_combo' => 1, 'combo_kontainer' => 'stock:2'], 300000, true],
            'generic service combo retained' => [['gudang_id' => 3, 'status_service' => 'service', 'status_kontainer' => null, 'pricelist_id' => 4, 'is_combo' => 1, 'combo_kontainer' => 'stock:2'], 75000, true],
        ];
    }

    #[DataProvider('tariffCases')]
    public function test_tariff_and_paired_container_movement(array $overrides, int $expected, bool $paired): void
    {
        $response = $this->store($overrides);
        $this->assertArrayHasKey('success', $response->getSession()->all());
        $this->assertDatabaseCount('tagihan_ob', 1);
        $this->assertDatabaseHas('tagihan_ob', [
            'nomor_kontainer' => 'AYPU0000001',
            'nomor_kontainer_kedua' => $paired ? 'AYPU0000002' : null,
            'biaya' => $expected,
        ]);
        $destination = $overrides['gudang_tujuan_id'] ?? 3;
        $this->assertDatabaseHas('stock_kontainers', ['id' => 1, 'gudangs_id' => $destination]);
        $this->assertDatabaseCount('history_kontainers', $paired ? 2 : 1);
        if ($paired) {
            $this->assertDatabaseHas('stock_kontainers', ['id' => 2, 'gudangs_id' => $destination]);
        }
    }

    public function test_kgs_origin_rejects_a_zona_pricelist(): void
    {
        $response = $this->store(['pricelist_id' => 9]);
        $this->assertArrayHasKey('error', $response->getSession()->all());
        $this->assertDatabaseCount('tagihan_ob', 0);
        $this->assertDatabaseCount('history_kontainers', 0);
    }

    public function test_kgs_long_vehicle_reads_the_current_40ft_price(): void
    {
        DB::table('master_pricelist_ob_antar_gudang')->where('id', 29)->update(['biaya' => 450000]);
        $response = $this->store(['is_zona_mobil_panjang' => 1, 'pricelist_id' => null, 'combo_kontainer' => 'stock:2']);
        $this->assertArrayHasKey('success', $response->getSession()->all());
        $this->assertDatabaseHas('tagihan_ob', ['biaya' => 450000]);
    }

    public function test_missing_kgs_40ft_price_does_not_create_a_bill_or_move_containers(): void
    {
        DB::table('master_pricelist_ob_antar_gudang')->where('id', 29)->delete();
        $response = $this->store(['is_zona_mobil_panjang' => 1, 'pricelist_id' => null, 'combo_kontainer' => 'stock:2']);
        $this->assertArrayHasKey('error', $response->getSession()->all());
        $this->assertDatabaseCount('tagihan_ob', 0);
        $this->assertDatabaseCount('history_kontainers', 0);
        $this->assertDatabaseHas('stock_kontainers', ['id' => 1, 'gudangs_id' => 1]);
    }

    private function store(array $overrides)
    {
        $request = Request::create('/ob-antar-gudang', 'POST', array_replace([
            'tanggal_ob' => '2026-12-21', 'nomor_kontainer' => 'AYPU0000001',
            'ukuran' => '20', 'nama_supir' => 'SUPIR TEST', 'pricelist_id' => 28,
            'status_service' => 'non_service', 'status_kontainer' => 'full',
            'nominal' => 1, 'gudang_id' => 1, 'gudang_tujuan_id' => 3, 'source' => 'stock',
        ], $overrides));
        $request->setLaravelSession(app('session')->driver());

        // Isolate the pricing/movement workflow from unrelated audit and stock observers.
        return Model::withoutEvents(fn () => app(ObAntarGudangController::class)->storeTagihan($request));
    }
}
