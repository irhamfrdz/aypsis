<?php

namespace Tests\Feature;

use App\Http\Controllers\ReportAssetKapalController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportAssetKapalTest extends TestCase
{
    public function test_report_filters_each_source_by_its_date_and_ship_or_voyage(): void
    {
        foreach (['assets', 'stock_amprahan_usages', 'stock_bans', 'pembayaran_aktivitas_lains'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->unsignedBigInteger('kapal_id')->nullable();
                $table->string('nomor_voyage')->nullable();
                $table->softDeletes();
                if ($name === 'assets') {
                    $table->string('lokasi');
                    $table->date('tanggal_perolehan')->nullable();
                    $table->date('tanggal_tanda_terima')->nullable();
                    $table->timestamps();
                } elseif ($name === 'stock_amprahan_usages') {
                    $table->unsignedBigInteger('stock_amprahan_id')->nullable();
                    $table->unsignedBigInteger('penerima_id')->nullable();
                    $table->date('tanggal_pengambilan');
                } elseif ($name === 'stock_bans') {
                    $table->unsignedBigInteger('nama_stock_ban_id')->nullable();
                    $table->date('tanggal_kirim');
                } else {
                    $table->date('tanggal');
                }
            });
        }
        Schema::create('master_kapals', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kapal');
            $table->string('pelayaran');
            $table->softDeletes();
        });
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->softDeletes();
        });
        DB::table('karyawans')->insert(['id' => 1, 'nama_lengkap' => 'Penerima Amprahan Test']);
        Schema::create('sertifikat_kapals', function (Blueprint $table) {
            $table->id(); $table->string('nama_sertifikat'); $table->softDeletes();
        });
        Schema::create('master_dokumen_kapal_alexindos', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('kapal_id');
            $table->unsignedBigInteger('sertifikat_kapal_id')->nullable();
            $table->string('nomor_dokumen')->nullable(); $table->date('tanggal_terbit')->nullable();
            $table->date('tanggal_berakhir')->nullable(); $table->text('keterangan')->nullable(); $table->timestamps();
        });
        DB::table('sertifikat_kapals')->insert(['id' => 1, 'nama_sertifikat' => 'Sertifikat Test']);
        foreach ([[1, '2026-12-01', '2026-11-01'], [1, null, '2026-12-31'],
            [1, '2026-11-30', '2026-12-15'], [2, '2026-12-15', '2026-12-15'],
            [1, '2027-01-01', '2026-12-01']] as [$ship, $issued, $created]) {
            DB::table('master_dokumen_kapal_alexindos')->insert([
                'kapal_id' => $ship, 'sertifikat_kapal_id' => 1, 'tanggal_terbit' => $issued, 'created_at' => $created,
            ]);
        }
        DB::table('master_kapals')->insert([
            ['id' => 1, 'nama_kapal' => 'KM TEST', 'pelayaran' => 'PT. ALEXINDO YAKIN PRIMA'],
            ['id' => 2, 'nama_kapal' => 'KM OTHER', 'pelayaran' => 'PERUSAHAAN LAIN'],
            ['id' => 3, 'nama_kapal' => 'KM SECOND', 'pelayaran' => 'pt alexindo yakinprima'],
        ]);
        foreach (['bls' => 'no_voyage', 'pergerakan_kapal' => 'voyage'] as $table => $column) {
            Schema::create($table, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
                $table->string('nama_kapal');
            });
            DB::table($table)->insert([$column => 'TESTPJ26', 'nama_kapal' => 'KM. TEST']);
            DB::table($table)->insert([$column => 'OTHERPJ26', 'nama_kapal' => 'KM OTHER']);
        }
        $dates = ['assets' => 'tanggal_perolehan', 'stock_amprahan_usages' => 'tanggal_pengambilan',
            'stock_bans' => 'tanggal_kirim', 'pembayaran_aktivitas_lains' => 'tanggal'];
        foreach ($dates as $table => $date) {
            foreach (['2026-12-01', '2026-12-31', '2026-11-30', '2027-01-01'] as $day) {
                $row = [$date => $day, 'kapal_id' => 1, 'nomor_voyage' => 'TESTPJ26'];
                if ($table === 'assets') $row['lokasi'] = 'Di kapal';
                DB::table($table)->insert($row);
            }
            $row = [$date => '2026-12-15'];
            if ($table === 'assets') $row['lokasi'] = 'Jakarta';
            DB::table($table)->insert($row);
        }
        foreach ($dates as $table => $date) {
            $row = [$date => '2026-12-10', 'kapal_id' => 2, 'nomor_voyage' => 'OTHERPJ26'];
            if ($table === 'assets') $row['lokasi'] = 'Di kapal';
            DB::table($table)->insert($row);
        }
        DB::table('bls')->insert(['no_voyage' => 'AMBIGUOUS', 'nama_kapal' => 'KM TEST']);
        DB::table('pergerakan_kapal')->insert(['voyage' => 'AMBIGUOUS', 'nama_kapal' => 'KM OTHER']);
        DB::table('pembayaran_aktivitas_lains')->insert(['tanggal' => '2026-12-10', 'nomor_voyage' => 'AMBIGUOUS']);
        DB::table('stock_amprahan_usages')->where('id', 1)->update(['penerima_id' => 1]);
        $request = Request::create('/', 'GET', ['tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31']);
        $data = app(ReportAssetKapalController::class)->view($request)->getData();
        $this->assertSame([3, 1], $data['shipSections']->pluck('kapal.id')->all());
        $section = $data['shipSections']->firstWhere('kapal.id', 1);
        foreach (['assets', 'amprahans', 'bans', 'pembayarans'] as $key) {
            $this->assertCount(2, $section[$key]);
            $this->assertSame([1, 2], $section[$key]->pluck('id')->all());
        }
        $this->assertSame([3, 1, 2, 5], $section['documents']->pluck('id')->all());
        $this->assertStringContainsString('Sertifikat Test', view('report.asset-kapal._documents', ['documents' => $section['documents']])->render());
        $empty = $data['shipSections']->firstWhere('kapal.id', 3);
        $this->assertTrue($empty['assets']->isEmpty());
        $this->assertTrue($empty['pembayarans']->isEmpty());
        $html = view('report.asset-kapal._items', $section)->render();
        $this->assertStringContainsString('Penerima Amprahan Test', $html);
        $this->assertStringNotContainsString('OTHERPJ26', $html);
        $this->assertStringNotContainsString('AMBIGUOUS', $html);
        $this->assertSame(1, substr_count($html, '<table '));
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $this->assertSame(8, $xpath->query('//tbody/tr')->length);
        $this->assertSame(10, $xpath->query('//thead/tr/th')->length);
        $this->assertSame(0, $xpath->query('//th[normalize-space(.)="Sumber" or normalize-space(.)="Voyage"]')->length);
        $section['amprahans'][0]->setRelation('stockAmprahan', new \App\Models\StockAmprahan([
            'nama_barang' => 'Pompa', 'harga_satuan' => 125000,
        ]));
        $section['amprahans'][0]->jumlah = 2.5;
        $section['bans'][0]->harga_beli = 450000;
        $pricedHtml = view('report.asset-kapal._items', $section)->render();
        $this->assertStringContainsString('312.500', $pricedHtml);
        $this->assertStringContainsString('450.000', $pricedHtml);
        DB::table('assets')->insert([
            ['kapal_id' => 1, 'lokasi' => 'Di kapal', 'tanggal_perolehan' => null,
                'tanggal_tanda_terima' => '2026-12-12', 'created_at' => '2026-11-01 10:00:00'],
            ['kapal_id' => 1, 'lokasi' => 'Di kapal', 'tanggal_perolehan' => null,
                'tanggal_tanda_terima' => null, 'created_at' => '2026-12-31 23:59:59'],
            ['kapal_id' => 1, 'lokasi' => 'Di kapal', 'tanggal_perolehan' => '2026-11-20',
                'tanggal_tanda_terima' => '2026-12-12', 'created_at' => '2026-12-15 10:00:00'],
            ['kapal_id' => 1, 'lokasi' => 'Di kapal', 'tanggal_perolehan' => null,
                'tanggal_tanda_terima' => '2026-11-20', 'created_at' => '2026-12-15 10:00:00'],
        ]);
        $updated = app(ReportAssetKapalController::class)->view($request)->getData()['shipSections']->firstWhere('kapal.id', 1);
        $this->assertCount(4, $updated['assets']);
        $this->assertSame(['2026-12-01', '2026-12-12', '2026-12-31', '2026-12-31'],
            $updated['assets']->map(fn ($asset) => $asset->tanggal_report->format('Y-m-d'))->all());
        $fallbackHtml = view('report.asset-kapal._items', $updated)->render();
        $this->assertStringContainsString('12/12/2026', $fallbackHtml);
        $emptyHtml = view('report.asset-kapal._items', $empty)->render();
        $this->assertSame(1, substr_count($emptyHtml, 'Tidak ada data pada rentang tanggal ini.'));
    }
}
