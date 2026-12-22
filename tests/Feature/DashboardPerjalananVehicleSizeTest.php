<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardPerjalananKendaraanController;
use App\Services\RitSuratJalanService;
use App\Services\VehicleAmprahanUsageService;
use App\Services\VehicleTireReplacementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardPerjalananVehicleSizeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mobils', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_polisi');
            $table->string('ukuran_tractor_head')->nullable();
            $table->unsignedBigInteger('karyawan_id')->nullable();
        });
        Schema::create('gps_daily_distances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mobil_id');
            $table->date('date');
            $table->decimal('distance_km', 12, 3);
            $table->unsignedInteger('point_count');
            $table->unsignedInteger('idle_seconds')->nullable();
        });

        foreach (['panjang', ' PANJANG ', 'pendek', null, 'lainnya'] as $index => $size) {
            DB::table('mobils')->insert([
                'id' => $index + 1,
                'nomor_polisi' => 'UNIT'.($index + 1),
                'ukuran_tractor_head' => $size,
            ]);
            DB::table('gps_daily_distances')->insert([
                'mobil_id' => $index + 1,
                'date' => $index === 2 ? '2026-11-02' : '2026-11-01',
                'distance_km' => [100, 50, 900, 20, 10][$index],
                'point_count' => 2,
                'idle_seconds' => 60,
            ]);
        }

        $this->mock(VehicleAmprahanUsageService::class)->shouldReceive('forVehicles')->andReturn(collect());
        $this->mock(VehicleTireReplacementService::class)->shouldReceive('summarize')->andReturn(collect());
        $this->mock(\App\Services\VehiclePaymentUsageService::class)->shouldReceive('forVehicles')->andReturn(collect());
        $this->mock(\App\Services\VehicleObCountService::class)->shouldReceive('forVehicles')->andReturn(collect());
    }

    public static function vehicleSizeCases(): array
    {
        return [
            'existing combined view' => [[], [3, 1, 2, 4, 5], 1080, 2],
            'long units only' => [['ukuran' => 'panjang'], [1, 2], 150, 1],
            'short units only' => [['ukuran' => 'pendek'], [3], 900, 1],
            'unclassified retained' => [['ukuran' => 'belum_diisi'], [4, 5], 30, 1],
            'search within group' => [['ukuran' => 'panjang', 'search' => 'UNIT2'], [2], 50, 1],
            'empty group search' => [['ukuran' => 'panjang', 'search' => 'UNIT3'], [], 0, 0],
        ];
    }

    public function test_vehicle_with_expenses_but_no_gps_is_visible_and_excluded_from_gps_rankings(): void
    {
        DB::table('mobils')->insert(['id' => 47, 'nomor_polisi' => 'BP8928YU', 'ukuran_tractor_head' => 'panjang']);
        $this->mock(VehicleAmprahanUsageService::class)->shouldReceive('forVehicles')->andReturn(collect([
            47 => collect([[
                'nama_barang' => 'AIR AKI', 'biaya' => 240000, 'tanggal' => '2026-11-17',
                'type_barang' => null, 'posisi' => 'Kendaraan', 'jumlah' => 8,
                'satuan' => 'BOTOL', 'nomor_bukti' => '18039', 'keterangan' => 'BP8928YU',
            ]]),
        ]));
        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('whereNotNull', 'where', 'selectRaw', 'groupBy')->andReturnSelf();
        $query->shouldReceive('get')->andReturn(collect());
        $rit = Mockery::mock(RitSuratJalanService::class);
        $rit->shouldReceive('regular', 'bongkaran')->andReturn($query);

        $request = Request::create('/', 'GET', [
            'tanggal_dari' => '2026-01-01', 'tanggal_sampai' => '2026-12-22',
            'search' => 'BP 8928 YU', 'ukuran' => 'panjang', 'tab' => 'detail',
        ]);
        $view = app(DashboardPerjalananKendaraanController::class)->index($request, $rit);
        $data = $view->getData();
        $this->assertSame([47], $data['vehicleStats']->pluck('mobil_id')->all());
        $row = $data['vehicleStats']->first();
        $this->assertSame(0, $row->days_with_data);
        $this->assertEquals(240000, $row->amprahan_usages->sum('biaya'));
        $this->assertSame(1, $row->vehicle_expense_count);
        $this->assertEmpty($data['rankings']['total_km']['rows']);
        $this->assertEmpty($data['dailyTotals']);
        $this->assertEquals(0, $data['totalDistance']);
        $this->assertSame('detail', $data['activeTab']);

        $this->app->instance('request', $request);
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $panel = $document->getElementById('vehicle-detail-panel');
        $this->assertFalse($panel->hasAttribute('hidden'));
        $this->assertTrue($document->getElementById('vehicle-ranking-panel')->hasAttribute('hidden'));
        $this->assertStringContainsString('AIR AKI', $panel->textContent);
        $this->assertStringContainsString('240.000', $panel->textContent);
        parse_str(parse_url($document->getElementById('vehicle-detail-tab')->getAttribute('href'), PHP_URL_QUERY), $tabQuery);
        $this->assertSame('detail', $tabQuery['tab']);
        $this->assertSame('BP 8928 YU', $tabQuery['search']);
        $this->assertSame('2026-01-01', $tabQuery['tanggal_dari']);
        $this->assertSame('2026-12-22', $tabQuery['tanggal_sampai']);
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('.//details[@open]', $panel)->length);
    }

    #[DataProvider('vehicleSizeCases')]
    public function test_group_applies_to_units_rankings_and_daily_totals(array $filters, array $ids, int $distance, int $days): void
    {
        $query = Mockery::mock(Builder::class);
        $query->shouldReceive('whereNotNull', 'where', 'selectRaw', 'groupBy')->andReturnSelf();
        $query->shouldReceive('get')->andReturn(collect());
        $rit = Mockery::mock(RitSuratJalanService::class);
        $rit->shouldReceive('regular', 'bongkaran')->andReturn($query);

        $request = Request::create('/', 'GET', $filters + [
            'tanggal_dari' => '2026-11-01',
            'tanggal_sampai' => '2026-11-02',
        ]);
        $data = app(DashboardPerjalananKendaraanController::class)->index($request, $rit)->getData();

        $this->assertSame($ids, $data['vehicleStats']->pluck('mobil_id')->all());
        $this->assertEquals($distance, $data['totalDistance']);
        $this->assertEquals($distance, $data['dailyTotals']->sum('total_km'));
        $this->assertCount($days, $data['dailyTotals']);
        $this->assertSame(array_map(fn ($id) => 'UNIT'.$id, $ids), $data['rankings']['total_km']['rows']->pluck('vehicle')->all());
        $this->assertSame($ids ? range(1, count($ids)) : [], $data['rankings']['total_km']['rows']->pluck('rank')->all());
    }
}
