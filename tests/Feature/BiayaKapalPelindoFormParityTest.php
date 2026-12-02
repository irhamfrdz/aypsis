<?php

namespace Tests\Feature;

use App\Http\Controllers\BiayaKapalController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BiayaKapalPelindoFormParityTest extends TestCase
{
    public function test_create_and_edit_share_pelindo_calculation_and_ship_matching(): void
    {
        Schema::create('klasifikasi_biayas', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
            $table->string('nama');
        });
        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('no_voyage');
        });
        Schema::create('pricelist_pelindos', function (Blueprint $table) {
            $table->id();
            $table->string('kegiatan');
            $table->string('lokasi');
            $table->string('status_kontainer')->nullable();
            $table->string('ukuran')->nullable();
            $table->decimal('tarif', 15, 2);
            $table->string('status');
        });

        DB::table('klasifikasi_biayas')->insert(['kode' => 'KB-PEL', 'nama' => 'Tagihan Pelindo']);
        DB::table('manifests')->insert(['nama_kapal' => 'KM. ALKEN PRINCESS', 'no_voyage' => 'AP16JB26']);
        $barangId = DB::table('pricelist_pelindos')->insertGetId([
            'kegiatan' => 'Bongkar', 'lokasi' => 'Batam', 'status_kontainer' => 'cargo',
            'tarif' => 2000, 'status' => 'aktif',
        ]);
        DB::table('pricelist_pelindos')->insert([
            'kegiatan' => 'Kebersihan', 'lokasi' => 'Batam', 'tarif' => 500, 'status' => 'aktif',
        ]);

        $sections = [[
            'kapal' => 'KM ALKEN PRINCESS', 'voyage' => 'AP16JB26',
            'tagihans' => [[
                'jenis_tagihan' => 'Bongkar', 'lokasi' => 'Batam',
                'barangs' => [['barang' => $barangId, 'jumlah' => 2]],
            ]],
        ]];
        $request = Request::create('/', 'POST', ['pelindo_sections' => $sections]);
        $method = new \ReflectionMethod(BiayaKapalController::class, 'preparePelindoSections');
        [$validated, $details, $isPelindo] = $method->invoke(app(BiayaKapalController::class), $request, [
            'jenis_biaya' => 'KB-PEL', 'pelindo_sections' => $sections, 'pelindo_adjustment' => -100,
        ]);

        $this->assertTrue($isPelindo);
        $this->assertSame('14400.00', $validated['nominal']);
        $this->assertSame(['KM ALKEN PRINCESS'], $validated['nama_kapal']);
        $this->assertSame('KM ALKEN PRINCESS', $details[0]['nama_kapal']);
        $this->assertSame('AP16JB26', $details[0]['no_voyage']);
        $this->assertCount(1, $details);

        foreach ([false, true] as $ppnActive) {
            $request->merge(['pelindo_ppn_active' => $ppnActive]);
            [$result] = $method->invoke(app(BiayaKapalController::class), $request, [
                'jenis_biaya' => 'KB-PEL', 'pelindo_sections' => $sections,
                'pelindo_biaya_admin_nota' => 20000, 'pelindo_adjustment' => -100,
            ]);
            $this->assertSame(20000, $result['pelindo_biaya_admin_nota']);
            $this->assertSame($ppnActive ? '2695.00' : '0.00', $result['ppn']);
            $this->assertSame($ppnActive ? '27095.00' : '24400.00', $result['nominal']);
            $this->assertArrayNotHasKey('pelindo_ppn_active', $result);
        }

        [$result] = $method->invoke(app(BiayaKapalController::class), $request, [
            'jenis_biaya' => 'KB-PEL', 'pelindo_sections' => $sections,
            'pelindo_biaya_admin_nota' => 0,
        ]);
        $this->assertSame(0, $result['pelindo_biaya_admin_nota']);
        $this->assertSame('4995.00', $result['nominal']);

        DB::table('pricelist_pelindos')->update(['lokasi' => 'Jakarta']);
        DB::table('manifests')->insert(['nama_kapal' => 'KM. ALKEN PRINCESS', 'no_voyage' => 'AP17JB26']);
        $sections[0]['tagihans'][0]['lokasi'] = 'Jakarta';
        $sections[0]['rc'] = ['AYPU1234567'];
        $sections[1] = $sections[0];
        $sections[1]['voyage'] = 'AP17JB26';
        $request->merge(['pelindo_sections' => $sections]);
        foreach ([[500000000, 0], [500000001, 20000]] as [$rcCents, $expectedMaterai]) {
            $this->mock(\App\Services\PelindoRcService::class, function ($mock) use ($rcCents) {
                $mock->shouldReceive('quote')->times(4)->andReturn(['total_cents' => $rcCents, 'lines' => []]);
            });
            foreach ([false, true] as $ppnActive) {
                $request->merge(['pelindo_ppn_active' => $ppnActive]);
                [$result] = $method->invoke(app(BiayaKapalController::class), $request, [
                    'jenis_biaya' => 'KB-PEL', 'pelindo_sections' => $sections,
                    'pelindo_biaya_admin_nota' => 0,
                ]);
                $this->assertSame($expectedMaterai, $result['pelindo_biaya_materai']);
                $subtotalCents = 850000 + $rcCents * 2;
                $ppnCents = $ppnActive ? intdiv($subtotalCents * 11 + 50, 100) : 0;
                $this->assertEquals(($subtotalCents + $ppnCents) / 100 + $expectedMaterai, (float) $result['nominal']);
            }
        }

    }
}
