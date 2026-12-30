<?php

namespace Tests\Feature;

use App\Services\PelindoRcService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PelindoRcTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('no_voyage');
            $table->string('nomor_kontainer');
            $table->string('size_kontainer')->nullable();
            $table->string('tipe_kontainer')->nullable();
            $table->string('nama_barang')->nullable();
        });
        Schema::create('pricelist_pelindos', function (Blueprint $table) {
            $table->id();
            $table->string('kegiatan');
            $table->string('lokasi');
            $table->string('ukuran')->nullable();
            $table->string('status_kontainer')->nullable();
            $table->decimal('tarif', 15, 2);
            $table->string('status');
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
        foreach ([['20', 'full', 7650], ['20', 'empty', 3850], ['40', 'full', 15250], ['40', 'empty', 7650]] as [$size, $status, $tarif]) {
            DB::table('pricelist_pelindos')->insert([
                'kegiatan' => 'masa 1b', 'lokasi' => 'Jakarta', 'ukuran' => $size,
                'status_kontainer' => $status, 'tarif' => $tarif, 'status' => 'aktif',
            ]);
        }
        foreach ([['AYPU1234567', '20ft', 'BARANG'], ['AYPU2345678', '20ft', 'EMPTY'], ['AYPU3456789', '40ft', 'BARANG'], ['AYPU4567890', '40ft', 'EMPTY']] as [$number, $size, $name]) {
            $this->manifest($number, $size, $name);
        }
    }

    private function manifest(string $number, string $size = '20ft', string $name = 'BARANG', string $ship = 'KM. ALKEN PESONA', string $voyage = 'AS21JB26'): void
    {
        DB::table('manifests')->insert([
            'nama_kapal' => $ship, 'no_voyage' => $voyage, 'nomor_kontainer' => $number,
            'size_kontainer' => $size, 'tipe_kontainer' => 'fcl', 'nama_barang' => $name,
        ]);
    }

    public function test_lcl_empty_packaging_is_not_treated_as_an_empty_container(): void
    {
        foreach (['Keramik, Keramik', 'Lampu Dinding', 'Mak Ludes', 'Makaroni', 'Sambal Saos, Dus kosong @10pcs'] as $goods) {
            DB::table('manifests')->insert([
                'nama_kapal' => 'KM. SUMBER ABADI 178', 'no_voyage' => 'SA14JP26',
                'nomor_kontainer' => 'AYPU0112500', 'size_kontainer' => '20ft',
                'tipe_kontainer' => 'LCL', 'nama_barang' => $goods,
            ]);
        }

        $service = app(PelindoRcService::class);
        $containers = $service->containers('KM SUMBER ABADI 178', 'SA14JP26', 'Jakarta');
        $this->assertCount(1, $containers);
        $this->assertSame('AYPU0112500', $containers[0]['nomor_kontainer']);
        $this->assertSame('full', $containers[0]['status_kontainer']);
        $this->assertNull($containers[0]['error']);
        $fullPrice = DB::table('pricelist_pelindos')->where('ukuran', '20')->where('status_kontainer', 'full')->value('id');
        $quote = $service->quote('KM SUMBER ABADI 178', 'SA14JP26', ['AYPU0112500'], 'Jakarta', ['AYPU0112500' => [$fullPrice]]);
        $this->assertCount(1, $quote['lines']);
        $this->assertSame(765000, $quote['total_cents']);
    }

    public function test_jakarta_lists_all_active_container_activities_and_bills_selected_days(): void
    {
        $ids = [];
        foreach ([['Lift On', 'full', 10000], ['Masa 2', 'empty', 2000], ['Stripping Non Mekanik', 'full', 3000]] as [$activity, $status, $rate]) {
            $ids[] = DB::table('pricelist_pelindos')->insertGetId([
                'kegiatan' => $activity, 'lokasi' => 'Jakarta', 'ukuran' => '20',
                'status_kontainer' => $status, 'tarif' => $rate, 'status' => 'aktif',
            ]);
        }
        $service = app(PelindoRcService::class);
        foreach (['AS21JB26', 'AS20PJ26'] as $voyage) {
            $this->assertTrue($service->usesActivities($voyage, 'Jakarta'));
            $this->assertEmpty(array_diff($ids, array_column($service->activities($voyage, 'Jakarta'), 'id')));
        }
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567'], 'Jakarta',
            ['AYPU1234567' => [$ids[0], $ids[1]]], ['AYPU1234567' => [$ids[1] => 3]]);
        $this->assertSame(1600000, $quote['total_cents']);
        $this->assertSame([1, 3], array_column($quote['lines'], 'jumlah'));
        $this->assertSame(['Lift On', 'Masa 2'], array_column(array_column($quote['lines'], 'rc'), 'sumber_tarif'));

        DB::table('pricelist_pelindos')->where('id', $ids[2])->update(['status' => 'nonaktif']);
        $this->assertNotContains($ids[2], array_column($service->activities('AS21JB26', 'Jakarta'), 'id'));
    }

    public function test_jakarta_rejects_a_selected_container_without_activities(): void
    {
        $this->expectException(ValidationException::class);
        app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567'], 'Jakarta');
    }

    public function test_stripping_non_mekanik_is_available_and_billed_from_the_active_pinang_pricelist(): void
    {
        $priceId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Stripping Non Mekanik', 'lokasi' => 'Tanjung Pinang',
            'ukuran' => '20', 'status_kontainer' => 'full', 'tarif' => 669850, 'status' => 'aktif',
        ]);
        $service = app(PelindoRcService::class);
        foreach (['AS21JP26', 'as22jp26'] as $voyage) {
            $this->manifest('AYPU9876543', '20ft', 'BARANG', voyage: $voyage);
            $this->assertContains($priceId, array_column($service->activities($voyage, 'Tanjung Pinang'), 'id'));
            $quote = $service->quote('KM ALKEN PESONA', $voyage, ['AYPU9876543'], 'Tanjung Pinang', ['AYPU9876543' => [$priceId]]);
            $this->assertSame(66985000, $quote['total_cents']);
            $this->assertSame('Stripping Non Mekanik', $quote['lines'][0]['rc']['sumber_tarif']);
        }
        DB::table('pricelist_pelindos')->where('id', $priceId)->update(['status' => 'nonaktif']);
        $this->assertNotContains($priceId, array_column($service->activities('AS21JP26', 'Tanjung Pinang'), 'id'));
    }

    public function test_stripping_mekanik_uses_the_active_master_rate_for_the_requested_container(): void
    {
        $priceId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'STRIPPING MEKANIK', 'lokasi' => 'Tanjung Pinang',
            'ukuran' => '20', 'status_kontainer' => 'full', 'tarif' => 123456, 'status' => 'aktif',
        ]);
        $this->manifest('AYPU2070844', '20ft', 'BARANG', voyage: 'AS13JP26');
        $service = app(PelindoRcService::class);
        $this->assertContains($priceId, array_column($service->activities('AS13JP26', 'Tanjung Pinang'), 'id'));
        $quote = $service->quote('KM ALKEN PESONA', 'AS13JP26', ['AYPU2070844'], 'Tanjung Pinang', ['AYPU2070844' => [$priceId]]);
        $this->assertSame(12345600, $quote['total_cents']);
        $this->assertSame('STRIPPING MEKANIK', $quote['lines'][0]['rc']['sumber_tarif']);
        $this->assertSame('AYPU2070844', $quote['lines'][0]['rc']['nomor_kontainer']);

        DB::table('pricelist_pelindos')->where('id', $priceId)->update(['status' => 'nonaktif']);
        $this->assertNotContains($priceId, array_column($service->activities('AS13JP26', 'Tanjung Pinang'), 'id'));
        $this->expectException(ValidationException::class);
        $service->quote('KM ALKEN PESONA', 'AS13JP26', ['AYPU2070844'], 'Tanjung Pinang', ['AYPU2070844' => [$priceId]]);
    }

    public function test_stripping_non_mekanik_is_hidden_and_cannot_be_billed_for_pj(): void
    {
        $priceId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Stripping Non Mekanik', 'lokasi' => 'Tanjung Pinang',
            'ukuran' => '20', 'status_kontainer' => 'full', 'tarif' => 669850, 'status' => 'aktif',
        ]);
        $service = app(PelindoRcService::class);
        foreach (['AS20PJ26', 'as21pj26', 'AS21JB26'] as $voyage) {
            $this->assertNotContains($priceId, array_column($service->activities($voyage, 'Tanjung Pinang'), 'id'));
        }
        $this->manifest('AYPU9876543', '20ft', 'BARANG', voyage: 'AS20PJ26');
        $this->expectException(ValidationException::class);
        $service->quote('KM ALKEN PESONA', 'AS20PJ26', ['AYPU9876543'], 'Tanjung Pinang', ['AYPU9876543' => [$priceId]]);
    }

    private function pinangPrices(): void
    {
        foreach ([['20', 'full', 10000], ['20', 'empty', 7500], ['40', 'full', 20000], ['40', 'empty', 15000]] as [$size, $status, $rate]) {
            DB::table('pricelist_pelindos')->insert([
                'kegiatan' => 'masa 1', 'lokasi' => 'Tanjung Pinang', 'ukuran' => $size,
                'status_kontainer' => $status, 'tarif' => $rate, 'status' => 'aktif',
            ]);
        }
    }

    public function test_masa_three_seed_is_repeatable_and_only_updates_pinang_rates(): void
    {
        $jakartaId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'masa 3', 'lokasi' => 'Jakarta', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 12345, 'status' => 'aktif',
        ]);
        $pinangId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => ' Masa 3 ', 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20ft',
            'status_kontainer' => 'full', 'tarif' => 10000, 'status' => 'nonaktif',
        ]);
        $this->artisan('pelindo:seed-masa-3')->assertSuccessful();
        $this->artisan('pelindo:seed-masa-3')->assertSuccessful();
        $prices = DB::table('pricelist_pelindos')->where('lokasi', 'Tanjung Pinang')->get();
        $this->assertCount(4, $prices);
        $this->assertSame([$pinangId], $prices->where('ukuran', '20')->where('status_kontainer', 'full')->pluck('id')->all());
        foreach ($prices as $price) {
            $this->assertEquals(20000, $price->tarif);
            $this->assertSame('aktif', $price->status);
        }
        $this->assertEquals(12345, DB::table('pricelist_pelindos')->where('id', $jakartaId)->value('tarif'));
    }

    public function test_pinang_masa_three_bills_days_for_both_voyage_directions_sizes_and_statuses(): void
    {
        $this->artisan('pelindo:seed-masa-3')->assertSuccessful();
        $service = app(PelindoRcService::class);
        foreach (['AS21JP26', 'AS20PJ26'] as $voyage) {
            foreach (['20', '40'] as $size) {
                $this->manifest('AYPU9876543', $size.'ft', 'BARANG', voyage: $voyage);
                $prices = collect($service->activities($voyage, 'Tanjung Pinang'))->where('ukuran', $size);
                $this->assertCount(2, $prices);
                foreach ($prices as $price) {
                    $quote = $service->quote('KM ALKEN PESONA', $voyage, ['AYPU9876543'], 'Tanjung Pinang',
                        ['AYPU9876543' => [$price['id']]], ['AYPU9876543' => [$price['id'] => 3]]);
                    $this->assertSame(6000000, $quote['total_cents']);
                    $this->assertSame(3, $quote['lines'][0]['jumlah']);
                    $this->assertSame(3, $quote['lines'][0]['rc']['hari']);
                    $this->assertSame('60000.00', $quote['lines'][0]['biaya']);
                    foreach ([0, -1, 1.5, 'abc', 4294967296] as $invalidDays) {
                        try {
                            $service->quote('KM ALKEN PESONA', $voyage, ['AYPU9876543'], 'Tanjung Pinang',
                                ['AYPU9876543' => [$price['id']]], ['AYPU9876543' => [$price['id'] => $invalidDays]]);
                            $this->fail('Invalid masa 3 days must be rejected.');
                        } catch (ValidationException $e) {
                            $this->assertArrayHasKey('rc', $e->errors());
                        }
                    }
                }
                DB::table('manifests')->where('nomor_kontainer', 'AYPU9876543')->delete();
            }
        }
    }

    public function test_jp_pinang_bills_only_selected_activities_and_rejects_wrong_size(): void
    {
        $this->manifest('AYPU9876543', '40ft', 'EMPTY', voyage: 'AS21JP26');
        $ids = [];
        foreach (['Haulage' => 60000, 'Lift Off' => 190000, 'Lolo Depo' => 95000, 'Masa 1' => 15000, 'Masa 2' => 30000, 'Pas Pelabuhan' => 20000, 'Stuffing Mekanik' => 671290] as $activity => $rate) {
            $ids[] = DB::table('pricelist_pelindos')->insertGetId([
                'kegiatan' => $activity, 'lokasi' => 'Tanjung Pinang', 'ukuran' => '40',
                'status_kontainer' => 'empty', 'tarif' => $rate, 'status' => 'aktif',
            ]);
        }
        DB::table('pricelist_pelindos')->where('id', $ids[2])->update(['status_kontainer' => 'full']);
        $service = app(PelindoRcService::class);
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JP26', ['AYPU9876543'], 'Tanjung Pinang', ['AYPU9876543' => [$ids[0], $ids[2]]]);
        $this->assertSame(15500000, $quote['total_cents']);
        $this->assertSame(['Haulage', 'Lolo Depo'], array_column(array_column($quote['lines'], 'rc'), 'sumber_tarif'));
        $this->assertSame(['empty', 'full'], array_column($quote['lines'], 'status_kontainer'));
        $this->assertCount(7, $service->activities('AS21JP26', 'Tanjung Pinang'));
        $this->assertContains('Stuffing Mekanik', array_column($service->activities('AS21JP26', 'Tanjung Pinang'), 'kegiatan'));
        $stuffingQuote = $service->quote('KM ALKEN PESONA', 'AS21JP26', ['AYPU9876543'], 'Tanjung Pinang', ['AYPU9876543' => [$ids[0], $ids[6]]]);
        $this->assertSame(73129000, $stuffingQuote['total_cents']);
        $this->assertSame('Stuffing Mekanik', $stuffingQuote['lines'][1]['rc']['sumber_tarif']);
        $daysQuote = $service->quote('KM ALKEN PESONA', 'AS21JP26', ['AYPU9876543'], 'Tanjung Pinang',
            ['AYPU9876543' => [$ids[3], $ids[4]]], ['AYPU9876543' => [$ids[4] => 3]]);
        $this->assertSame(10500000, $daysQuote['total_cents']);
        $this->assertSame(3, $daysQuote['lines'][1]['jumlah']);
        $this->assertSame(3, $daysQuote['lines'][1]['rc']['hari']);
        $this->assertSame('90000.00', $daysQuote['lines'][1]['biaya']);
        foreach ([0, -1, 1.5, 'abc'] as $invalidDays) {
            try {
                $service->quote('KM ALKEN PESONA', 'AS21JP26', ['AYPU9876543'], 'Tanjung Pinang',
                    ['AYPU9876543' => [$ids[4]]], ['AYPU9876543' => [$ids[4] => $invalidDays]]);
                $this->fail('Invalid masa 2 days must be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('rc', $e->errors());
            }
        }
        $this->expectException(ValidationException::class);
        $service->quote('KM ALKEN PESONA', 'AS21JP26', ['AYPU9876543'], 'Tanjung Pinang', ['AYPU9876543' => [1]]);
    }

    public function test_pj_voyage_from_screenshot_uses_activity_prices(): void
    {
        $this->manifest('AYPU0247706', '20ft', 'EMPTY', voyage: 'AS20PJ26');
        $id = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Stuffing Mekanik', 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 100000, 'status' => 'aktif',
        ]);
        $service = app(PelindoRcService::class);
        $this->assertTrue($service->usesActivities('AS20PJ26', 'Tanjung Pinang'));
        $this->assertTrue($service->usesActivities('AS20PJ26', 'Jakarta'));
        $this->assertSame('Stuffing Mekanik', $service->activities('AS20PJ26', 'Tanjung Pinang')[0]['kegiatan']);
        $quote = $service->quote('KM ALKEN PESONA', 'AS20PJ26', ['AYPU0247706'], 'Tanjung Pinang', ['AYPU0247706' => [$id]]);
        $this->assertSame(10000000, $quote['total_cents']);
    }

    public function test_pj_pinang_excludes_masa_two_and_rejects_billing_it(): void
    {
        $this->manifest('AYPU0247706', '20ft', 'EMPTY', voyage: 'AS20PJ26');
        $id = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => ' Masa 2 ', 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20',
            'status_kontainer' => 'empty', 'tarif' => 30000, 'status' => 'aktif',
        ]);
        $service = app(PelindoRcService::class);
        $this->assertSame([], $service->activities('AS20PJ26', 'Tanjung Pinang'));
        $this->assertSame([], $service->activities('as20pj26', 'Tanjung Pinang'));
        $this->assertSame([$id], array_column($service->activities('AS21JP26', 'Tanjung Pinang'), 'id'));

        $this->expectException(ValidationException::class);
        $service->quote('KM ALKEN PESONA', 'AS20PJ26', ['AYPU0247706'], 'Tanjung Pinang', [
            'AYPU0247706' => [$id],
        ]);
    }

    public function test_pinang_rc_uses_masa_one_once_per_container_by_size_and_status(): void
    {
        $this->pinangPrices();
        $service = app(PelindoRcService::class);
        $this->assertSame(['10000.00', '7500.00', '20000.00', '15000.00'],
            array_column($service->containers('KM ALKEN PESONA', 'AS21JB26', 'Tanjung Pinang'), 'tarif'));
        $quote = $service->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567', 'AYPU3456789'], 'Tanjung Pinang');
        $this->assertSame(3000000, $quote['total_cents']);
        $this->assertSame('masa 1', $quote['lines'][0]['rc']['sumber_tarif']);
        $this->assertSame('Tanjung Pinang', $quote['lines'][0]['lokasi']);
        $this->assertSame([1, 1], array_column($quote['lines'], 'jumlah'));
    }

    public function test_pinang_missing_price_does_not_fall_back_to_jakarta(): void
    {
        $this->expectException(ValidationException::class);
        app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567'], 'Tanjung Pinang');
    }

    public function test_candidates_are_unique_and_match_the_selected_ship_and_voyage(): void
    {
        $this->manifest('AYPU1234567');
        $this->manifest('CARGO');
        $this->manifest('AYPU5678901', ship: 'KM OTHER');
        $this->manifest('AYPU6789012', voyage: 'OTHER');
        $candidates = app(PelindoRcService::class)->containers('KM ALKEN PESONA', 'AS21JB26');
        $this->assertCount(4, $candidates);
        $this->assertSame(['7650.00', '3850.00', '15250.00', '7650.00'], array_column($candidates, 'tarif'));
    }

    public function test_charges_masa_1b_once_per_selected_container_only(): void
    {
        $quote = app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567', 'AYPU3456789'], 'Jakarta', ['AYPU1234567' => [1], 'AYPU3456789' => [3]]);
        $this->assertSame(2290000, $quote['total_cents']);
        $this->assertCount(2, $quote['lines']);
        $this->assertSame([1, 1], array_column($quote['lines'], 'jumlah'));
        $this->assertSame('RC', $quote['lines'][0]['jenis_tagihan']);
        $this->assertSame('masa 1b', $quote['lines'][0]['rc']['sumber_tarif']);
        $this->assertSame('AYPU3456789', $quote['lines'][1]['rc']['nomor_kontainer']);
    }

    public function test_duplicate_selection_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567', 'AYPU1234567']);
    }

    public function test_container_from_another_voyage_is_rejected(): void
    {
        $this->manifest('AYPU5678901', voyage: 'OTHER');
        $this->expectException(ValidationException::class);
        app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU5678901']);
    }

    public function test_missing_tariff_is_marked_unavailable_and_cannot_be_billed(): void
    {
        DB::table('pricelist_pelindos')->where('ukuran', '20')->delete();
        $service = app(PelindoRcService::class);
        $this->assertNotNull($service->containers('KM ALKEN PESONA', 'AS21JB26')[0]['error']);
        $this->expectException(ValidationException::class);
        $service->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567']);
    }

    public function test_conflicting_manifest_status_is_not_silently_billed(): void
    {
        $this->manifest('AYPU1234567', name: 'EMPTY');
        $this->expectException(ValidationException::class);
        app(PelindoRcService::class)->quote('KM ALKEN PESONA', 'AS21JB26', ['AYPU1234567']);
    }

    public function test_controller_accepts_rc_without_an_ordinary_bill(): void
    {
        $sections = [[
            'kapal' => 'KM ALKEN PESONA', 'voyage' => 'AS21JB26', 'rc' => ['AYPU1234567'],
            'rc_kegiatan' => ['AYPU1234567' => [1]],
            'tagihans' => [['jenis_tagihan' => null, 'lokasi' => 'Jakarta', 'barangs' => [['barang' => null, 'jumlah' => null]]]],
        ]];
        $request = Request::create('/', 'POST', ['pelindo_sections' => $sections]);
        [$calculated, $details] = app(\App\Http\Controllers\BiayaKapalController::class)->preparePelindoSections(
            $request, ['jenis_biaya' => 'pelindo', 'pelindo_sections' => $sections], true
        );
        $this->assertCount(1, $details);
        $this->assertSame('RC', $details[0]['jenis_tagihan']);
        $this->assertGreaterThan(0, (float) $calculated['nominal']);
        $this->assertSame('0.00', $calculated['pelindo_biaya_kebersihan']);
        $this->assertSame('17650.00', $calculated['nominal']);

        // Duplicate cleaning tariffs must not block or add fees to an RC-only invoice.
        foreach ([525, 1000] as $tarif) {
            DB::table('pricelist_pelindos')->insert(['kegiatan' => 'Kebersihan', 'lokasi' => 'Jakarta', 'tarif' => $tarif, 'status' => 'aktif']);
            [$withTariff] = app(\App\Http\Controllers\BiayaKapalController::class)->preparePelindoSections(
                $request, ['jenis_biaya' => 'pelindo', 'pelindo_sections' => $sections], true
            );
            $this->assertSame('0.00', $withTariff['pelindo_biaya_kebersihan']);
            $this->assertSame($calculated['nominal'], $withTariff['nominal']);
        }

        // A partially filled ordinary bill must still be completed, even with RC.
        $sections[0]['tagihans'][0]['jenis_tagihan'] = 'Dermaga';
        $request->merge(['pelindo_sections' => $sections]);
        try {
            app(\App\Http\Controllers\BiayaKapalController::class)->preparePelindoSections(
                $request, ['jenis_biaya' => 'pelindo', 'pelindo_sections' => $sections], true
            );
            $this->fail('An incomplete ordinary bill must fail validation.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pelindo_sections.0.tagihans.0.barangs.0.barang', $e->errors());
        }
    }

    public function test_controller_recalculates_rc_and_persists_container_and_price_snapshots(): void
    {
        Schema::create('klasifikasi_biayas', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
            $table->string('nama');
        });
        Schema::create('biaya_kapal_pelindos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('biaya_kapal_id');
            $table->string('nama_kapal');
            $table->string('no_voyage');
            $table->string('jenis_tagihan');
            $table->string('lokasi');
            $table->string('status_kontainer');
            $table->string('ukuran')->nullable();
            $table->decimal('jumlah', 15, 3);
            $table->decimal('biaya', 15, 2);
            $table->timestamps();
        });
        $migration = require database_path('migrations/2026_11_30_170000_add_rc_to_biaya_kapal_pelindos_table.php');
        $migration->up();
        DB::table('klasifikasi_biayas')->insert(['kode' => 'PEL', 'nama' => 'Tagihan Pelindo']);
        $dermaga = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Dermaga', 'lokasi' => 'Jakarta', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 70000, 'status' => 'aktif',
        ]);
        DB::table('pricelist_pelindos')->insert(['kegiatan' => 'Kebersihan', 'lokasi' => 'Jakarta', 'tarif' => 525, 'status' => 'aktif']);
        $sections = [[
            'kapal' => 'KM ALKEN PESONA', 'voyage' => 'AS21JB26', 'rc' => ['AYPU1234567', 'AYPU3456789'],
            'rc_kegiatan' => ['AYPU1234567' => [1], 'AYPU3456789' => [3]],
            'tagihans' => [['jenis_tagihan' => 'Dermaga', 'lokasi' => 'Jakarta', 'barangs' => [['barang' => $dermaga, 'jumlah' => 1]]]],
        ]];
        $request = Request::create('/', 'POST', ['pelindo_sections' => $sections, 'nominal' => 1, 'rc_total' => 1]);
        $method = new \ReflectionMethod(\App\Http\Controllers\BiayaKapalController::class, 'preparePelindoSections');
        [$validated, $details] = $method->invoke(app(\App\Http\Controllers\BiayaKapalController::class), $request, ['jenis_biaya' => 'PEL', 'pelindo_sections' => $sections]);
        $this->assertSame('103425.00', $validated['nominal']);
        foreach ($details as $detail) {
            \App\Models\BiayaKapalPelindo::create(['biaya_kapal_id' => 1] + $detail);
        }
        $stored = \App\Models\BiayaKapalPelindo::where('jenis_tagihan', 'RC')->get();
        $this->assertCount(2, $stored);
        $this->assertSame('AYPU1234567', $stored[0]->rc['nomor_kontainer']);
        $this->assertSame('masa 1b', $stored[1]->rc['sumber_tarif']);
        $migration->down();
        $this->assertFalse(Schema::hasColumn('biaya_kapal_pelindos', 'rc'));
    }
    public function test_controller_persists_pinang_rc_prices_and_location(): void
    {
        $this->pinangPrices();
        Schema::create('klasifikasi_biayas', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
            $table->string('nama');
        });
        Schema::create('biaya_kapal_pelindos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('biaya_kapal_id');
            $table->string('nama_kapal');
            $table->string('no_voyage');
            $table->string('jenis_tagihan');
            $table->string('lokasi');
            $table->string('status_kontainer');
            $table->string('ukuran')->nullable();
            $table->decimal('jumlah', 15, 3);
            $table->decimal('biaya', 15, 2);
            $table->timestamps();
        });
        $migration = require database_path('migrations/2026_11_30_170000_add_rc_to_biaya_kapal_pelindos_table.php');
        $migration->up();
        DB::table('klasifikasi_biayas')->insert(['kode' => 'PEL', 'nama' => 'Tagihan Pelindo']);
        $dermaga = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Dermaga', 'lokasi' => 'Tanjung Pinang', 'ukuran' => '20',
            'status_kontainer' => 'full', 'tarif' => 70000, 'status' => 'aktif',
        ]);
        DB::table('pricelist_pelindos')->insert(['kegiatan' => 'Kebersihan', 'lokasi' => 'Tanjung Pinang', 'tarif' => 525, 'status' => 'aktif']);
        $sections = [[
            'kapal' => 'KM ALKEN PESONA', 'voyage' => 'AS21JB26', 'rc' => ['AYPU1234567', 'AYPU3456789'],
            'rc_kegiatan' => ['AYPU1234567' => [1], 'AYPU3456789' => [3]],
            'tagihans' => [['jenis_tagihan' => 'Dermaga', 'lokasi' => 'Tanjung Pinang', 'barangs' => [['barang' => $dermaga, 'jumlah' => 1]]]],
        ]];
        $request = Request::create('/', 'POST', ['pelindo_sections' => $sections, 'nominal' => 1, 'rc_total' => 1]);
        $method = new \ReflectionMethod(\App\Http\Controllers\BiayaKapalController::class, 'preparePelindoSections');
        [$validated, $details] = $method->invoke(app(\App\Http\Controllers\BiayaKapalController::class), $request, ['jenis_biaya' => 'PEL', 'pelindo_sections' => $sections]);
        $this->assertSame('110525.00', $validated['nominal']);
        foreach ($details as $detail) {
            \App\Models\BiayaKapalPelindo::create(['biaya_kapal_id' => 1] + $detail);
        }
        $stored = \App\Models\BiayaKapalPelindo::where('jenis_tagihan', 'RC')->get();
        $this->assertCount(2, $stored);
        $this->assertSame('AYPU1234567', $stored[0]->rc['nomor_kontainer']);
        $this->assertSame('masa 1', $stored[1]->rc['sumber_tarif']);
        $migration->down();
        $this->assertFalse(Schema::hasColumn('biaya_kapal_pelindos', 'rc'));
    }
}
