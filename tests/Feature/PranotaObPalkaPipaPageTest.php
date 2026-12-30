<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaObPalkaPipaController;
use App\Models\PranotaObPalkaPipa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PranotaObPalkaPipaPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('ob_palka_pipas', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis');
            $table->string('no_kartu_ob');
            $table->string('nama_supir');
            $table->unsignedBigInteger('supir_id')->nullable();
            $table->string('nomor_polisi');
            $table->string('asal');
            $table->string('tujuan');
            $table->decimal('jumlah', 12, 2);
            $table->decimal('tarif', 15, 2);
            $table->decimal('total', 15, 2);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_12_30_160000_create_pranota_ob_palka_pipas_table.php'))->up();
        Schema::create('pembayaran_pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pembayaran');
            $table->json('pranota_ob_palka_pipa_ids')->nullable();
            $table->date('tanggal_kas');
            $table->string('status');
        });
        foreach ([1, 2, 3] as $id) {
            $pranota = PranotaObPalkaPipa::create([
                'nomor_pranota' => 'POPP-TEST-'.$id, 'tanggal' => $id === 3 ? '2026-11-01' : '2026-12-30',
                'status' => $id === 2 ? 'sudah_dibayar' : 'belum_dibayar', 'total' => $id * 20000,
            ]);
            DB::table('ob_palka_pipas')->insert([
                'pranota_ob_palka_pipa_id' => $pranota->id, 'tanggal' => '2026-12-30', 'jenis' => 'palka',
                'no_kartu_ob' => 'KARTU-'.$id, 'supir_id' => $id, 'nama_supir' => 'Supir '.$id, 'nomor_polisi' => 'B 1234 AB',
                'asal' => 'KM Uji', 'tujuan' => 'Gudang', 'jumlah' => $id, 'tarif' => 20000, 'total' => $id * 20000,
            ]);
        }
    }

    public function test_list_filters_search_related_transactions_and_keep_pagination_filters(): void
    {
        $controller = new PranotaObPalkaPipaController;
        $all = $controller->index(Request::create('/', 'GET'))->getData();
        $this->assertSame(3, $all['pranotas']->total());
        $this->assertEquals(120000, $all['total']);
        $filtered = $controller->index(Request::create('/', 'GET', [
            'status' => 'belum_dibayar', 'tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-31',
            'search' => 'KARTU-1', 'per_page' => 10,
        ]))->getData();
        $this->assertSame(1, $filtered['pranotas']->total());
        $this->assertEquals(20000, $filtered['total']);
        $this->assertSame(1, $filtered['pranotas']->first()->transactions_count);
        $this->assertSame(10, $filtered['pranotas']->perPage());
        parse_str(parse_url($filtered['pranotas']->url(2), PHP_URL_QUERY), $query);
        $this->assertSame('belum_dibayar', $query['status']);
        $this->assertSame('KARTU-1', $query['search']);
        $paid = $controller->index(Request::create('/', 'GET', ['status' => 'sudah_dibayar', 'search' => 'POPP-TEST-2']))->getData();
        $this->assertSame(1, $paid['pranotas']->total());
        $this->assertEquals(40000, $paid['total']);
    }

    public function test_detail_shows_only_linked_transactions_and_matching_payments(): void
    {
        DB::table('pembayaran_pranota_ob_antar_gudangs')->insert([
            ['nomor_pembayaran' => 'NUMERIC-ID', 'pranota_ob_palka_pipa_ids' => '[1]', 'tanggal_kas' => '2026-12-30', 'status' => 'approved'],
            ['nomor_pembayaran' => 'STRING-ID', 'pranota_ob_palka_pipa_ids' => '["1"]', 'tanggal_kas' => '2026-12-30', 'status' => 'approved'],
            ['nomor_pembayaran' => 'OTHER', 'pranota_ob_palka_pipa_ids' => '[2]', 'tanggal_kas' => '2026-12-30', 'status' => 'approved'],
        ]);
        $data = (new PranotaObPalkaPipaController)->show(PranotaObPalkaPipa::findOrFail(1))->getData();
        $this->assertCount(1, $data['pranota']->transactions);
        $this->assertSame('KARTU-1', $data['pranota']->transactions->first()->no_kartu_ob);
        $this->assertEqualsCanonicalizing(['NUMERIC-ID', 'STRING-ID'], $data['payments']->pluck('nomor_pembayaran')->all());
    }

    public function test_pages_render_statuses_details_and_payment_link(): void
    {
        $user = new User;
        $user->forceFill(['id' => 123, 'username' => 'pranota_page_test']);
        $this->actingAs($user);
        Gate::define('pembayaran-pranota-ob-antar-gudang-create', fn () => true);
        $controller = new PranotaObPalkaPipaController;
        foreach (['index' => $controller->index(Request::create('/', 'GET')), 'show' => $controller->show(PranotaObPalkaPipa::findOrFail(1))] as $name => $view) {
            $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/pranota-ob-palka-pipa/'.$name.'.blade.php')))."\n@yield('content')";
            $html = \Illuminate\Support\Facades\Blade::render($source, [...$view->getData(), 'errors' => new \Illuminate\Support\ViewErrorBag]);
            $this->assertStringContainsString('POPP-TEST-1', $html);
            $this->assertStringContainsString('Belum Dibayar', $html);
            if ($name === 'show') {
                $this->assertStringContainsString('KARTU-1', $html);
                $this->assertStringNotContainsString('KARTU-2', $html);
                $this->assertStringContainsString('palka_pipa_id=1', $html);
            }
        }
    }

    public function test_routes_require_login_and_existing_ob_view_permission(): void
    {
        $this->get(route('ob-palka-pipa.pranota.index'))->assertRedirect(route('login'));
        $this->withoutMiddleware([
            \App\Http\Middleware\EnsureKaryawanPresent::class,
            \App\Http\Middleware\EnsureUserApproved::class,
            \App\Http\Middleware\EnsureCrewChecklistComplete::class,
        ]);
        $user = new User;
        $user->forceFill(['id' => 123, 'username' => 'pranota_denied_test']);
        $this->actingAs($user);
        Gate::define('ob-palka-pipa-view', fn () => false);
        $this->getJson(route('ob-palka-pipa.pranota.index'))->assertForbidden();
        $this->getJson(route('ob-palka-pipa.pranota.show', 1))->assertForbidden();
        $this->getJson(route('ob-palka-pipa.pranota.print', 1))->assertForbidden();
    }

    public function test_print_sums_rit_and_money_per_driver_without_merging_different_driver_ids(): void
    {
        $base = [
            'pranota_ob_palka_pipa_id' => 1, 'tanggal' => '2026-12-30', 'jenis' => 'pipa',
            'no_kartu_ob' => 'EXTRA', 'nomor_polisi' => 'B 1234 AB', 'asal' => 'KM Uji', 'tujuan' => 'Gudang', 'tarif' => 10000,
        ];
        foreach ([
            ['supir_id' => 1, 'nama_supir' => 'Supir 1', 'jumlah' => '2.50', 'total' => '25000.25'],
            ['supir_id' => 2, 'nama_supir' => 'Supir 1', 'jumlah' => '2.00', 'total' => '40000.00'],
            ['supir_id' => null, 'nama_supir' => 'Supir Legacy', 'jumlah' => '1.25', 'total' => '10000.50'],
            ['supir_id' => null, 'nama_supir' => 'SUPIR LEGACY', 'jumlah' => '0.75', 'total' => '5000.25'],
        ] as $row) {
            DB::table('ob_palka_pipas')->insert([...$base, ...$row]);
        }
        $controller = new PranotaObPalkaPipaController;
        $pranota = PranotaObPalkaPipa::findOrFail(1);
        $view = $controller->print($pranota);
        $data = $view->getData();
        $this->assertCount(3, $data['driverSummaries']);
        $this->assertSame('7.50', $data['totalRit']);
        $this->assertSame('100001.00', $data['totalUang']);
        $this->assertEqualsCanonicalizing(['3.50', '2.00', '2.00'], $data['driverSummaries']->pluck('rit')->all());
        $this->assertEqualsCanonicalizing(['45000.25', '40000.00', '15000.75'], $data['driverSummaries']->pluck('total')->all());
        $this->assertSame($data['totalRit'], $controller->show($pranota)->getData()['totalRit']);
        $html = $view->render();
        $this->assertStringContainsString('PERMOHONAN TRANSFER', $html);
        $this->assertStringContainsString('POPP-TEST-1', $html);
        $this->assertStringContainsString('100.001,00', $html);
        $this->assertStringContainsString('7,50', $html);
        $this->assertStringNotContainsString('Supir 3', $html);
        $this->assertStringContainsString('Diperiksa Oleh', $html);
    }
}
