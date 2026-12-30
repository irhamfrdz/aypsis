<?php

namespace Tests\Feature;

use App\Http\Controllers\PembayaranPranotaObAntarGudangController;
use App\Models\CoaTransaction;
use App\Models\PembayaranPranotaObAntarGudang;
use App\Models\PranotaObPalkaPipa;
use App\Models\User;
use App\Services\CoaTransactionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PembayaranPranotaObPalkaPipaTest extends TestCase
{
    private array $journal = [];

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username');
        });
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('nama_akun');
            $table->string('nomor_akun');
            $table->string('kode_nomor');
            $table->string('tipe_akun');
        });
        Schema::create('pranota_ob_antar_gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pranota');
            $table->date('tanggal_pranota');
            $table->string('status_pembayaran');
            $table->decimal('grand_total', 15, 2);
            $table->timestamps();
        });
        Schema::create('pranota_ob_antar_gudang_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_ob_antar_gudang_id');
        });
        Schema::create('ob_palka_pipas', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
        });
        (require database_path('migrations/2026_12_30_160000_create_pranota_ob_palka_pipas_table.php'))->up();
        (require database_path('migrations/2026_06_17_134000_create_pembayaran_pranota_ob_antar_gudangs_table.php'))->up();
        (require database_path('migrations/2026_11_02_000002_create_pembayaran_pranota_ob_antar_gudang_akun_items_table.php'))->up();
        (require database_path('migrations/2026_12_30_170000_add_palka_pipa_source_to_ob_antar_gudang_payments.php'))->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Penguji', 'username' => 'penguji']);
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nama_akun' => 'Biaya OB', 'nomor_akun' => '500', 'kode_nomor' => '500', 'tipe_akun' => 'Biaya'],
            ['id' => 2, 'nama_akun' => 'Bank', 'nomor_akun' => '100', 'kode_nomor' => '100', 'tipe_akun' => 'Kas/Bank'],
        ]);
        DB::table('pranota_ob_antar_gudangs')->insert(['id' => 1, 'nomor_pranota' => 'AG-001', 'tanggal_pranota' => '2026-12-30', 'grand_total' => 100000, 'status_pembayaran' => 'Belum Lunas']);
        DB::table('pranota_ob_antar_gudang_items')->insert(['pranota_ob_antar_gudang_id' => 1]);
        PranotaObPalkaPipa::create(['nomor_pranota' => 'POPP-202612-000001', 'tanggal' => '2026-12-30', 'total' => '40000.50', 'status' => 'belum_dibayar']);
        DB::table('ob_palka_pipas')->insert(['pranota_ob_palka_pipa_id' => 1]);
        $user = new User;
        $user->forceFill(['id' => 1, 'name' => 'Penguji', 'username' => 'penguji']);
        $this->actingAs($user);
        $service = $this->mock(CoaTransactionService::class);
        $service->shouldReceive('recordTransaction')->byDefault()->andReturnUsing(function ($nama, $debit, $kredit, $tanggal, $referensi, $jenis, $keterangan, $coaId) {
            $this->journal[] = compact('debit', 'kredit', 'referensi', 'keterangan', 'coaId');

            return new CoaTransaction;
        });
        $service->shouldReceive('deleteTransactionByReference')->byDefault()->andReturn(true);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'nomor_pembayaran' => 'PY-TEST-001', 'debit_kredit' => 'credit', 'akun_bank_id' => 2,
            'tanggal_kas' => '2026-12-30', 'pranota_palka_pipa_ids' => [1],
            'akun_items' => [['akun_coa_id' => 1, 'nominal' => '40000.50', 'memo' => 'Biaya Palka/Pipa']],
        ], $overrides);
    }

    public function test_palka_pipa_payment_marks_only_its_own_source_paid_and_creates_balanced_journal(): void
    {
        $controller = app(PembayaranPranotaObAntarGudangController::class);
        $this->assertCount(1, $controller->create()->getData()['pranotaPalkaPipaList']);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $payment = PembayaranPranotaObAntarGudang::sole();
        $this->assertSame([], $payment->pranota_ob_antar_gudang_ids);
        $this->assertSame([1], $payment->pranota_ob_palka_pipa_ids);
        $this->assertSame('40000.50', $payment->total_pembayaran);
        $this->assertSame('sudah_dibayar', PranotaObPalkaPipa::sole()->status);
        $this->assertSame('Belum Lunas', DB::table('pranota_ob_antar_gudangs')->value('status_pembayaran'));
        $this->assertCount(0, $controller->create()->getData()['pranotaPalkaPipaList']);
        $this->assertEquals(40000.50, array_sum(array_column($this->journal, 'debit')));
        $this->assertEquals(40000.50, array_sum(array_column($this->journal, 'kredit')));
        $response = $controller->store(Request::create('/', 'POST', $this->payload(['nomor_pembayaran' => 'PY-DUPLICATE'])));
        $this->assertNotEmpty($response->getSession()->get('error'));
        $this->assertSame(1, PembayaranPranotaObAntarGudang::count());
        $controller->destroy($payment->id);
        $this->assertSame('belum_dibayar', PranotaObPalkaPipa::sole()->status);
        $this->assertSame(0, PembayaranPranotaObAntarGudang::count());
    }

    public function test_mixed_sources_with_identical_ids_remain_distinct_and_render_in_detail_and_print(): void
    {
        $controller = app(PembayaranPranotaObAntarGudangController::class);
        $payload = $this->payload(['pranota_ids' => [1], 'akun_items' => [['akun_coa_id' => 1, 'nominal' => '140000.50', 'memo' => 'Gabungan']]]);
        $controller->store(Request::create('/', 'POST', $payload));
        $payment = PembayaranPranotaObAntarGudang::sole();
        $this->assertSame('140000.50', $payment->total_pembayaran);
        $this->assertCount(2, $payment->pranota_pembayarans);
        $this->assertSame(['antar_gudang', 'palka_pipa'], $payment->pranota_pembayarans->pluck('sumber')->all());
        $this->assertSame('Lunas', DB::table('pranota_ob_antar_gudangs')->value('status_pembayaran'));
        foreach (['show', 'print'] as $viewName) {
            $view = $controller->$viewName($payment->id);
            $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/pembayaran-pranota-ob-antar-gudang/'.$viewName.'.blade.php')));
            $html = \Illuminate\Support\Facades\Blade::render($source."\n@yield('content')", [...$view->getData(), 'errors' => new \Illuminate\Support\ViewErrorBag]);
            $this->assertStringContainsString('AG-001', $html);
            $this->assertStringContainsString('POPP-202612-000001', $html);
            $this->assertStringContainsString('OB Palka/Pipa', $html);
        }
        $controller->updateTanggalPranota(Request::create('/', 'PATCH', ['tanggal_pranota' => '2026-12-29', 'sumber_pranota' => 'palka_pipa']), $payment->id, 1);
        $this->assertSame('2026-12-29', PranotaObPalkaPipa::sole()->tanggal->format('Y-m-d'));
        $this->assertSame('2026-12-30', DB::table('pranota_ob_antar_gudangs')->value('tanggal_pranota'));
        $controller->update(Request::create('/', 'PUT', $payload), $payment->id);
        $this->assertSame([1], $payment->fresh()->pranota_ob_palka_pipa_ids);
        $controller->destroy($payment->id);
        $this->assertSame('Belum Lunas', DB::table('pranota_ob_antar_gudangs')->value('status_pembayaran'));
        $this->assertSame('belum_dibayar', PranotaObPalkaPipa::sole()->status);
    }

    public function test_validation_rejects_missing_or_duplicate_sources_and_bad_account_totals(): void
    {
        $controller = app(PembayaranPranotaObAntarGudangController::class);
        foreach ([['pranota_palka_pipa_ids' => null], ['pranota_palka_pipa_ids' => [1, 1]], ['pranota_palka_pipa_ids' => [9999]]] as $invalid) {
            try {
                $controller->store(Request::create('/', 'POST', $this->payload($invalid)));
                $this->fail('Invalid source selection must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $response = $controller->store(Request::create('/', 'POST', $this->payload(['akun_items' => [['akun_coa_id' => 1, 'nominal' => 1]]])));
        $this->assertNotEmpty($response->getSession()->get('error'));
        $this->assertSame('belum_dibayar', PranotaObPalkaPipa::sole()->status);
        $this->assertSame(0, PembayaranPranotaObAntarGudang::count());
    }

    public function test_journal_failure_rolls_back_payment_and_pranota_status(): void
    {
        $this->app->make(CoaTransactionService::class)->shouldReceive('recordTransaction')->once()->andReturn(null);
        app(PembayaranPranotaObAntarGudangController::class)->store(Request::create('/', 'POST', $this->payload()));
        $this->assertSame('belum_dibayar', PranotaObPalkaPipa::sole()->status);
        $this->assertSame(0, PembayaranPranotaObAntarGudang::count());
        $this->assertSame(0, DB::table('pembayaran_pranota_ob_antar_gudang_akun_items')->count());
    }

    public function test_create_form_renders_separate_checkboxes_for_both_sources(): void
    {
        request()->merge(['palka_pipa_id' => 1]);
        $view = app(PembayaranPranotaObAntarGudangController::class)->create();
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/pembayaran-pranota-ob-antar-gudang/create.blade.php')));
        $html = \Illuminate\Support\Facades\Blade::render($source."\n@yield('content')", [...$view->getData(), 'errors' => new \Illuminate\Support\ViewErrorBag]);
        $this->assertStringContainsString('name="pranota_ids[]"', $html);
        $this->assertStringContainsString('name="pranota_palka_pipa_ids[]"', $html);
        $this->assertStringContainsString('POPP-202612-000001', $html);
        $this->assertStringContainsString('AG-001', $html);
        $this->assertStringContainsString('40000.50', $html);
        $this->assertMatchesRegularExpression('/name="pranota_palka_pipa_ids\[\]"[^>]+checked/s', $html);
    }

    public function test_failed_journal_deletion_keeps_payment_and_paid_status(): void
    {
        $controller = app(PembayaranPranotaObAntarGudangController::class);
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $this->app->make(CoaTransactionService::class)->shouldReceive('deleteTransactionByReference')->once()->andReturn(false);
        $response = $controller->destroy(PembayaranPranotaObAntarGudang::sole()->id);
        $this->assertNotEmpty($response->getSession()->get('error'));
        $this->assertSame(1, PembayaranPranotaObAntarGudang::count());
        $this->assertSame('sudah_dibayar', PranotaObPalkaPipa::sole()->status);
    }
}
