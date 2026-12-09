<?php

namespace Tests\Feature;

use App\Models\BiayaKapal;
use App\Models\Coa;
use App\Models\PembayaranPranotaBatam;
use App\Models\PranotaStock;
use App\Models\PranotaTagihanLainLainBatam;
use App\Services\CoaTransactionService;
use App\Services\PembayaranPranotaBatamService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PembayaranPranotaBatamTest extends TestCase
{
    private $dispatcher;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.foreign_key_constraints' => true]);
        DB::purge('sqlite');
        $this->dispatcher = Model::getEventDispatcher();
        Model::unsetEventDispatcher();
        foreach (['users', 'permissions', 'user_permissions'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                if ($name === 'permissions') {
                    $t->string('name')->unique();
                    $t->string('description');
                    $t->timestamps();
                }
                if ($name === 'user_permissions') {
                    $t->unsignedBigInteger('permission_id');
                }
            });
        }
        Schema::create('akun_coa', function (Blueprint $t) {
            $t->id();
            $t->string('nama_akun');
            $t->string('tipe_akun');
            $t->decimal('saldo', 15, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('coa_transactions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('coa_id');
            $t->date('tanggal_transaksi');
            $t->string('nomor_referensi');
            $t->string('jenis_transaksi');
            $t->text('keterangan')->nullable();
            foreach (['debit', 'kredit', 'saldo'] as $field) {
                $t->decimal($field, 15, 2);
            }
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('nomor_terakhir', function (Blueprint $t) {
            $t->id();
            $t->string('modul')->unique();
            $t->integer('nomor_terakhir');
            $t->string('keterangan');
            $t->timestamps();
        });
        Schema::create('biaya_kapals', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_invoice');
            $t->string('lokasi')->nullable();
            $t->date('tanggal')->nullable();
            $t->decimal('total_biaya', 15, 2);
            $t->string('status_pembayaran')->default('pending');
            $t->timestamps();
            $t->softDeletes();
        });
        (require database_path('migrations/2026_07_25_123757_create_biaya_kapal_dokumens_table.php'))->up();
        (require database_path('migrations/2026_12_09_000004_add_lokasi_to_biaya_kapal_dokumens_table.php'))->up();
        (require database_path('migrations/2026_10_06_120000_create_biaya_kapal_klaims_table.php'))->up();
        (require database_path('migrations/2026_12_09_000005_add_lokasi_to_biaya_kapal_klaims_table.php'))->up();
        Schema::create('pranota_stocks', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_pranota');
            $t->string('lokasi');
            $t->string('status')->default('approved');
            $t->json('items');
            $t->decimal('adjustment', 15, 2)->default(0);
            $t->timestamps();
        });
        Schema::create('pranota_tagihan_lain_lain_batams', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_pranota');
            $t->decimal('total_biaya', 15, 2);
            $t->timestamps();
        });
        Schema::create('stock_amprahans', fn (Blueprint $t) => $t->id());
        foreach (['pembayaran_biaya_kapals', 'pembayaran_pranota_stocks'] as $name) {
            Schema::create($name, function (Blueprint $t) {
                $t->id();
                $t->string('status_pembayaran')->default('paid');
                $t->softDeletes();
            });
        }
        Schema::create('pembayaran_biaya_kapal_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('pembayaran_biaya_kapal_id');
            $t->unsignedBigInteger('biaya_kapal_id');
        });
        Schema::create('pembayaran_pranota_stock_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('pembayaran_pranota_stock_id');
            $t->unsignedBigInteger('pranota_stock_id');
        });
        (require database_path('migrations/2026_12_08_000001_create_pembayaran_pranota_batam_tables.php'))->up();
        (require database_path('migrations/2026_12_08_000003_create_pembayaran_pranota_batam_akun_items_table.php'))->up();
        (require database_path('migrations/2026_12_08_000004_add_adjustment_to_pembayaran_pranota_batams.php'))->up();
        (require database_path('migrations/2026_09_08_132522_create_pranota_biaya_bensins_table.php'))->up();
        (require database_path('migrations/2026_12_09_000002_add_bensin_source_to_pembayaran_pranota_batam_items.php'))->up();
        Schema::create('master_kartu_bensin_batams', function (Blueprint $t) {
            $t->id();
            $t->string('nomor_kartu');
            $t->string('nama_kartu');
            $t->decimal('saldo', 15, 2)->default(0);
            $t->timestamps();
        });
        (require database_path('migrations/2026_06_15_130000_create_master_kartu_bensin_batam_histories_table.php'))->up();
        (require database_path('migrations/2026_11_14_090000_add_pranota_to_master_kartu_bensin_batam_histories.php'))->up();
        (require database_path('migrations/2026_12_09_000003_add_topup_source_to_pembayaran_pranota_batam_items.php'))->up();
        Coa::create(['nama_akun' => 'Kas Batam', 'tipe_akun' => 'Kas', 'saldo' => 10000]);
        Coa::create(['nama_akun' => 'Hutang Batam', 'tipe_akun' => 'Hutang', 'saldo' => 0]);
        BiayaKapal::create(['nomor_invoice' => 'BK-1', 'lokasi' => 'batam', 'total_biaya' => 100.25, 'status_pembayaran' => 'pending']);
        PranotaTagihanLainLainBatam::create(['nomor_pranota' => 'PT-1', 'total_biaya' => 200]);
        PranotaStock::create(['nomor_pranota' => 'PS-1', 'lokasi' => 'Batam', 'status' => 'approved', 'items' => [['harga' => 50, 'jumlah' => 2, 'adjustment' => 1.25]], 'adjustment' => -1]);
    }

    protected function tearDown(): void
    {
        Model::setEventDispatcher($this->dispatcher);
        parent::tearDown();
    }

    private function data(): array
    {
        return ['tanggal_pembayaran' => '2026-12-08', 'bank_coa_id' => 1,
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 400.50, 'keterangan' => 'Pembayaran tagihan Batam']],
            'biaya_kapal_ids' => [1], 'tagihan_ids' => [1], 'stock_ids' => [1], 'total_pembayaran' => 400.50, 'total_dokumen' => 400.50];
    }

    public function test_combined_payment_updates_sources_and_balanced_journal(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $payment = $service->pay($this->data());
        $this->assertSame('400.50', $payment->total_pembayaran);
        $this->assertCount(3, $payment->items);
        $this->assertSame('paid', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('paid', PranotaStock::find(1)->status);
        $this->assertSame('9599.50', Coa::find(1)->saldo);
        $this->assertEquals(400.50, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(400.50, DB::table('coa_transactions')->sum('kredit'));
        foreach (array_keys($service::SOURCES) as $type) {
            $this->assertSame(0, $service->query($type)->count());
        }
    }

    public function test_edit_replaces_documents_accounts_and_journal_without_changing_identity(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $payment = $service->pay($this->data());
        Model::setEventDispatcher(new \Illuminate\Events\Dispatcher);
        foreach ([BiayaKapal::class, PranotaStock::class, PranotaTagihanLainLainBatam::class] as $model) {
            $model::updating(fn ($source) => $source->assertNotPaidByBatam());
        }
        $bank = Coa::create(['nama_akun' => 'Bank Baru', 'tipe_akun' => 'Bank', 'saldo' => 5000]);
        $data = array_replace($this->data(), [
            'biaya_kapal_ids' => [], 'stock_ids' => [], 'total_dokumen' => 200,
            'bank_coa_id' => $bank->id, 'total_pembayaran' => 210,
            'tanggal_pembayaran' => '2026-12-09', 'nomor_accurate' => 'ACC-EDIT', 'keterangan' => 'Revisi',
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 210, 'keterangan' => 'Memo baru']],
        ]);
        $updated = $service->pay($data, $payment);
        $this->assertSame($payment->id, $updated->id);
        $this->assertSame($payment->nomor_pembayaran, $updated->nomor_pembayaran);
        $this->assertSame(1, PembayaranPranotaBatam::count());
        $this->assertCount(1, $updated->items);
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('approved', PranotaStock::find(1)->status);
        $this->assertSame('10000.00', Coa::find(1)->saldo);
        $this->assertSame('4790.00', $bank->fresh()->saldo);
        $this->assertSame('210.00', Coa::find(2)->saldo);
        $this->assertSame('10.00', $updated->penyesuaian);
        $this->assertSame('ACC-EDIT', $updated->nomor_accurate);
        $this->assertSame('2026-12-09', $updated->tanggal_pembayaran->format('Y-m-d'));
        $this->assertSame('Memo baru', $updated->akunItems->first()->keterangan);
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertEquals(210, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(210, DB::table('coa_transactions')->sum('kredit'));
        $service->pay($data, $updated);
        $this->assertSame('4790.00', $bank->fresh()->saldo);
        $this->assertSame(2, DB::table('coa_transactions')->count());
    }

    public function test_failed_edit_restores_original_payment_statuses_and_journal(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $payment = $service->pay($this->data());
        try {
            $service->pay(array_replace($this->data(), ['total_dokumen' => 1]), $payment);
            $this->fail('Invalid edit should be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total_dokumen', $e->errors());
        }
        $this->assertCount(3, $payment->fresh()->items);
        $this->assertSame('paid', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('paid', PranotaStock::find(1)->status);
        $this->assertSame('9599.50', Coa::find(1)->saldo);
        $this->assertSame(2, DB::table('coa_transactions')->count());
    }

    public function test_payment_without_pranota_posts_accounts_and_can_be_edited(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $data = array_replace($this->data(), [
            'biaya_kapal_ids' => [], 'stock_ids' => [], 'tagihan_ids' => [],
            'total_dokumen' => 0, 'total_pembayaran' => 30000,
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 30000, 'keterangan' => 'Biaya admin']],
        ]);
        $payment = $service->pay($data);
        $this->assertCount(0, $payment->items);
        $this->assertSame('0.00', $payment->total_dokumen);
        $this->assertSame('30000.00', $payment->total_pembayaran);
        $this->assertSame('-20000.00', Coa::find(1)->saldo);
        $this->assertEquals(30000, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(30000, DB::table('coa_transactions')->sum('kredit'));
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('approved', PranotaStock::find(1)->status);
        $payment = $service->pay($this->data(), $payment);
        $this->assertCount(3, $payment->items);
        $payment = $service->pay($data, $payment);
        $this->assertCount(0, $payment->items);
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('approved', PranotaStock::find(1)->status);
        $this->assertSame('-20000.00', Coa::find(1)->saldo);
        $this->assertSame(2, DB::table('coa_transactions')->count());
    }

    public function test_bensin_pranota_can_be_paid_and_removed_during_edit(): void
    {
        $pranota = \App\Models\PranotaBiayaBensin::create([
            'nomor_pranota' => 'PBB-TEST', 'tanggal_pranota' => '2026-12-09',
            'total_biaya' => 150, 'status' => 'submitted',
        ]);
        $service = app(PembayaranPranotaBatamService::class);
        $data = array_replace($this->data(), [
            'bensin_ids' => [$pranota->id], 'total_dokumen' => 550.50, 'total_pembayaran' => 550.50,
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 550.50]],
        ]);
        $payment = $service->pay($data);
        $this->assertCount(4, $payment->items);
        $this->assertSame('paid', $pranota->fresh()->status);
        $this->assertSame('submitted', $payment->items->where('jenis', 'bensin')->first()->status_sebelumnya);
        $this->assertSame(0, $service->query('bensin')->count());
        $payment = $service->pay($data, $payment);
        $this->assertSame('paid', $pranota->fresh()->status);
        $this->assertEquals(550.50, DB::table('coa_transactions')->sum('debit'));
        $payment = $service->pay($this->data(), $payment);
        $this->assertSame('submitted', $pranota->fresh()->status);
        $this->assertSame(1, $service->query('bensin')->count());
        $this->assertCount(3, $payment->items);
    }

    public function test_paid_cancelled_and_deleted_bensin_are_not_payable(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        foreach (['draft', 'submitted', 'approved', 'paid', 'cancelled'] as $status) {
            \App\Models\PranotaBiayaBensin::create([
                'nomor_pranota' => 'PBB-'.$status, 'tanggal_pranota' => '2026-12-09',
                'total_biaya' => 150, 'status' => $status,
            ]);
        }
        $this->assertEqualsCanonicalizing(['draft', 'submitted', 'approved'], $service->query('bensin')->pluck('status')->all());
        $pranota = \App\Models\PranotaBiayaBensin::where('status', 'draft')->first();
        $pranota->delete();
        $this->assertSame(2, $service->query('bensin')->count());
        $paid = \App\Models\PranotaBiayaBensin::where('status', 'paid')->first();
        try {
            $service->pay(array_replace($this->data(), ['bensin_ids' => [$paid->id]]));
            $this->fail('Paid fuel pranota should be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bensin_ids', $e->errors());
        }
        $this->assertSame(0, PembayaranPranotaBatam::count());
    }

    public function test_bensin_payment_cannot_be_paid_twice_and_failed_edit_restores_status(): void
    {
        $pranota = \App\Models\PranotaBiayaBensin::create([
            'nomor_pranota' => 'PBB-TEST', 'tanggal_pranota' => '2026-12-09',
            'total_biaya' => 150, 'status' => 'draft',
        ]);
        $service = app(PembayaranPranotaBatamService::class);
        $data = array_replace($this->data(), [
            'bensin_ids' => [$pranota->id], 'biaya_kapal_ids' => [], 'tagihan_ids' => [], 'stock_ids' => [],
            'total_dokumen' => 150, 'total_pembayaran' => 150,
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 150]],
        ]);
        $payment = $service->pay($data);
        foreach ([null, $payment] as $edit) {
            try {
                $service->pay(array_replace($data, ['total_dokumen' => 1]), $edit);
                $this->fail('Invalid payment should fail.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame('paid', $pranota->fresh()->status);
        $this->assertCount(1, $payment->fresh()->items);
        $this->assertSame('9850.00', Coa::find(1)->saldo);
        $this->expectException(ValidationException::class);
        $pranota->assertNotPaidByBatam();
    }

    public function test_topup_pranota_payment_includes_admin_and_preserves_card_balance(): void
    {
        $card = \App\Models\MasterKartuBensinBatam::create(['nomor_kartu' => 'CARD-1', 'nama_kartu' => 'Kartu Batam', 'saldo' => 1000]);
        $topup = $card->histories()->create([
            'nomor_pranota' => 'PR-KBB-TEST', 'tanggal' => '2026-12-09', 'tipe' => 'bertambah',
            'nominal' => 1000, 'biaya_admin' => 25, 'saldo_sebelum' => 0, 'saldo_sesudah' => 1000,
        ]);
        $service = app(PembayaranPranotaBatamService::class);
        $data = array_replace($this->data(), [
            'biaya_kapal_ids' => [], 'tagihan_ids' => [], 'stock_ids' => [],
            'topup_bensin_ids' => [$topup->id], 'total_dokumen' => 1025, 'total_pembayaran' => 1025,
            'akun_items' => [['akun_coa_id' => 2, 'nominal' => 1025]],
        ]);
        $this->assertSame([$topup->id], $service->query('topup_bensin')->pluck('id')->all());
        $payment = $service->pay($data);
        $this->assertSame('1025.00', $payment->total_dokumen);
        $this->assertSame($topup->id, $payment->items->first()->topup_kartu_bensin_id);
        $this->assertSame('PR-KBB-TEST', $payment->items->first()->nomor_pranota);
        $this->assertSame('1000.00', $card->fresh()->saldo);
        $this->assertSame(1, $card->histories()->count());
        $this->assertSame(0, $service->query('topup_bensin')->count());
        $this->assertEquals(1025, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(1025, DB::table('coa_transactions')->sum('kredit'));
        try {
            $service->pay($data);
            $this->fail('Duplicate top up payment should fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('topup_bensin_ids', $e->errors());
        }
        try {
            $topup->assertNotPaidByBatam();
            $this->fail('Paid top up should be protected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('pembayaran', $e->errors());
        }
        $payment = $service->pay($data, $payment);
        $this->assertSame('8975.00', Coa::find(1)->saldo);
        $payment = $service->pay($this->data(), $payment);
        $this->assertSame(1, $service->query('topup_bensin')->count());
        $topup->assertNotPaidByBatam();
        $this->assertSame('1000.00', $card->fresh()->saldo);
    }

    public function test_topup_without_pranota_and_card_spending_are_not_payable(): void
    {
        $card = \App\Models\MasterKartuBensinBatam::create(['nomor_kartu' => 'CARD-1', 'nama_kartu' => 'Kartu Batam', 'saldo' => 1000]);
        foreach ([['bertambah', null], ['bertambah', ''], ['berkurang', 'PR-KBB-INVALID']] as [$type, $number]) {
            $card->histories()->create([
                'nomor_pranota' => $number, 'tanggal' => '2026-12-09', 'tipe' => $type,
                'nominal' => 1000, 'biaya_admin' => 25, 'saldo_sebelum' => 0, 'saldo_sesudah' => 1000,
            ]);
        }
        $this->assertSame(0, app(PembayaranPranotaBatamService::class)->query('topup_bensin')->count());
    }

    public function test_legacy_invoice_without_location_can_be_paid_and_cannot_be_paid_twice(): void
    {
        foreach ([null, '', '   '] as $location) {
            $invoice = BiayaKapal::create(['nomor_invoice' => 'LEGACY-'.BiayaKapal::count(), 'lokasi' => $location, 'total_biaya' => 50]);
            $service = app(PembayaranPranotaBatamService::class);
            $this->assertTrue($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
            $data = array_replace($this->data(), [
                'biaya_kapal_ids' => [$invoice->id], 'tagihan_ids' => [], 'stock_ids' => [],
                'total_dokumen' => 50, 'total_pembayaran' => 50,
                'akun_items' => [['akun_coa_id' => 2, 'nominal' => 50]],
            ]);
            $payment = $service->pay($data);
            $this->assertSame('paid', $invoice->fresh()->status_pembayaran);
            $this->assertCount(1, $payment->items);
            $this->assertFalse($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
        }
    }

    public function test_document_locations_are_respected_for_whole_invoice_payments(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $legacy = BiayaKapal::create(['nomor_invoice' => 'DOC-OLD', 'lokasi' => null, 'total_biaya' => 50]);
        \App\Models\BiayaKapalDokumen::create(['biaya_kapal_id' => $legacy->id, 'lokasi' => null]);
        $this->assertTrue($service->query('biaya_kapal')->whereKey($legacy->id)->exists());
        $batam = BiayaKapal::create(['nomor_invoice' => 'DOC-BATAM', 'lokasi' => 'jakarta', 'total_biaya' => 50]);
        \App\Models\BiayaKapalDokumen::create(['biaya_kapal_id' => $batam->id, 'lokasi' => 'batam']);
        $this->assertTrue($service->query('biaya_kapal')->whereKey($batam->id)->exists());
        \App\Models\BiayaKapalDokumen::create(['biaya_kapal_id' => $batam->id, 'lokasi' => 'jakarta']);
        $this->assertFalse($service->query('biaya_kapal')->whereKey($batam->id)->exists());
        \App\Models\BiayaKapalDokumen::where('biaya_kapal_id', $legacy->id)->update(['lokasi' => 'jakarta']);
        $this->assertFalse($service->query('biaya_kapal')->whereKey($legacy->id)->exists());
    }

    public function test_claim_payment_uses_detail_location_instead_of_parent_default(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        foreach ([null, 'batam'] as $location) {
            $invoice = BiayaKapal::create(['nomor_invoice' => 'KLAIM-'.BiayaKapal::count(), 'lokasi' => 'jakarta', 'total_biaya' => 61500]);
            \App\Models\BiayaKapalKlaim::create(['biaya_kapal_id' => $invoice->id, 'lokasi' => $location, 'total_biaya' => 61500]);
            $this->assertTrue($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
            $data = array_replace($this->data(), [
                'biaya_kapal_ids' => [$invoice->id], 'tagihan_ids' => [], 'stock_ids' => [],
                'total_dokumen' => 61500, 'total_pembayaran' => 61500,
                'akun_items' => [['akun_coa_id' => 2, 'nominal' => 61500]],
            ]);
            $payment = $service->pay($data);
            $this->assertSame('paid', $invoice->fresh()->status_pembayaran);
            $this->assertCount(1, $payment->items);
            $this->assertFalse($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
        }
        $invoice = BiayaKapal::create(['nomor_invoice' => 'KLAIM-JKT', 'lokasi' => 'batam', 'total_biaya' => 50]);
        \App\Models\BiayaKapalKlaim::create(['biaya_kapal_id' => $invoice->id, 'lokasi' => 'jakarta']);
        $this->assertFalse($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
        \App\Models\BiayaKapalKlaim::create(['biaya_kapal_id' => $invoice->id, 'lokasi' => 'batam']);
        $this->assertFalse($service->query('biaya_kapal')->whereKey($invoice->id)->exists());
    }

    public function test_duplicate_payment_is_rejected(): void
    {
        $service = app(PembayaranPranotaBatamService::class);
        $service->pay($this->data());
        $this->expectException(ValidationException::class);
        $service->pay($this->data());
    }

    public function test_user_permission_matrix_can_load_save_and_remove_batam_permissions(): void
    {
        $controller = app(\App\Http\Controllers\UserController::class);
        (require database_path('migrations/2026_12_09_000001_add_pembayaran_pranota_batam_edit_permission.php'))->up();
        $names = ['pembayaran-pranota-batam-view', 'pembayaran-pranota-batam-create', 'pembayaran-pranota-batam-edit'];
        $matrix = $controller->testConvertPermissionsToMatrix($names);
        $this->assertSame(['view' => true, 'create' => true, 'update' => true], $matrix['pembayaran-pranota-batam']);

        $ids = $controller->testConvertMatrixPermissionsToIds($matrix);
        $this->assertEqualsCanonicalizing($names, DB::table('permissions')->whereIn('id', $ids)->pluck('name')->all());

        $editIds = $controller->testConvertMatrixPermissionsToIds(['pembayaran-pranota-batam' => ['update' => '1']]);
        $this->assertSame(['pembayaran-pranota-batam-edit'], DB::table('permissions')->whereIn('id', $editIds)->pluck('name')->all());

        $ids = $controller->testConvertMatrixPermissionsToIds(['pembayaran-pranota-batam' => ['view' => '1', 'create' => false]]);
        $this->assertSame(['pembayaran-pranota-batam-view'], DB::table('permissions')->whereIn('id', $ids)->pluck('name')->all());
        $this->assertSame([], $controller->testConvertMatrixPermissionsToIds(['pembayaran-pranota-batam' => ['view' => false, 'create' => false, 'update' => false]]));
    }

    public function test_changed_total_rolls_back_everything(): void
    {
        try {
            app(PembayaranPranotaBatamService::class)->pay(array_replace($this->data(), ['total_dokumen' => 1]));
            $this->fail('Expected rejection');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('total_dokumen', $e->errors());
        }
        $this->assertSame(0, PembayaranPranotaBatam::count());
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('10000.00', Coa::find(1)->saldo);
    }

    public function test_jakarta_and_unapproved_stock_are_excluded(): void
    {
        BiayaKapal::find(1)->update(['lokasi' => 'jakarta']);
        PranotaStock::find(1)->update(['status' => 'draft']);
        $service = app(PembayaranPranotaBatamService::class);
        $this->assertSame(0, $service->query('biaya_kapal')->count());
        $this->assertSame(0, $service->query('stock')->count());
        $this->expectException(ValidationException::class);
        $service->pay($this->data());
    }

    public function test_existing_ship_payment_is_excluded(): void
    {
        DB::table('pembayaran_biaya_kapals')->insert(['id' => 1, 'status_pembayaran' => 'paid']);
        DB::table('pembayaran_biaya_kapal_items')->insert(['biaya_kapal_id' => 1, 'pembayaran_biaya_kapal_id' => 1]);
        $this->assertSame(0, app(PembayaranPranotaBatamService::class)->query('biaya_kapal')->count());
    }

    public function test_journal_failure_rolls_back_payment_and_statuses(): void
    {
        $this->mock(CoaTransactionService::class)->shouldReceive('recordTransaction')->once()->andReturn(null);
        try {
            app(PembayaranPranotaBatamService::class)->pay($this->data());
            $this->fail('Expected journal failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Jurnal pembayaran gagal disimpan.', $e->getMessage());
        }
        $this->assertSame(0, PembayaranPranotaBatam::count());
        $this->assertSame(0, DB::table('pembayaran_pranota_batam_items')->count());
        $this->assertSame(0, DB::table('pembayaran_pranota_batam_akun_items')->count());
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
        $this->assertSame('approved', PranotaStock::find(1)->status);
    }

    public function test_paid_source_cannot_be_deleted_due_to_foreign_key(): void
    {
        app(PembayaranPranotaBatamService::class)->pay($this->data());
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('pranota_tagihan_lain_lain_batams')->where('id', 1)->delete();
    }

    public function test_multiple_accounts_store_separate_amounts_memos_and_balanced_journals(): void
    {
        Coa::create(['nama_akun' => 'Biaya Kapal Batam', 'tipe_akun' => 'Biaya', 'saldo' => 0]);
        $data = $this->data();
        $data['akun_items'] = [
            ['akun_coa_id' => 2, 'nominal' => 250.10, 'keterangan' => 'Tagihan vendor'],
            ['akun_coa_id' => 3, 'nominal' => 150.40, 'keterangan' => 'Biaya operasional kapal'],
        ];
        $payment = app(PembayaranPranotaBatamService::class)->pay($data);
        $this->assertCount(2, $payment->akunItems);
        $this->assertSame(['250.10', '150.40'], $payment->akunItems->pluck('nominal')->all());
        $this->assertSame(['Tagihan vendor', 'Biaya operasional kapal'], $payment->akunItems->pluck('keterangan')->all());
        $this->assertSame('250.10', Coa::find(2)->saldo);
        $this->assertSame('150.40', Coa::find(3)->saldo);
        $this->assertSame('9599.50', Coa::find(1)->saldo);
        $this->assertSame(3, DB::table('coa_transactions')->count());
        $this->assertStringContainsString('Tagihan vendor', DB::table('coa_transactions')->where('coa_id', 2)->value('keterangan'));
        $this->assertStringContainsString('Biaya operasional kapal', DB::table('coa_transactions')->where('coa_id', 3)->value('keterangan'));
        $this->assertEquals(DB::table('coa_transactions')->sum('debit'), DB::table('coa_transactions')->sum('kredit'));
    }

    public function test_invalid_account_allocations_are_rejected_without_writes(): void
    {
        foreach ([
            [],
            [['akun_coa_id' => 2, 'nominal' => 400.49]],
            [['akun_coa_id' => 1, 'nominal' => 400.50]],
            [['akun_coa_id' => 999, 'nominal' => 400.50]],
            [['akun_coa_id' => 2, 'nominal' => 0]],
            [['akun_coa_id' => 2, 'nominal' => '-0.00']],
            [['akun_coa_id' => 2, 'nominal' => -1]],
            [['akun_coa_id' => 2, 'nominal' => '400.501']],
            [['akun_coa_id' => 2, 'nominal' => 400.50, 'keterangan' => str_repeat('x', 256)]],
        ] as $rows) {
            try {
                app(PembayaranPranotaBatamService::class)->pay(array_replace($this->data(), ['akun_items' => $rows]));
                $this->fail('Expected invalid account allocation to be rejected.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame(0, PembayaranPranotaBatam::count());
        $this->assertSame(0, DB::table('coa_transactions')->count());
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
    }

    public function test_same_account_can_have_separate_memos_without_losing_balance(): void
    {
        $data = $this->data();
        $data['akun_items'] = [
            ['akun_coa_id' => 2, 'nominal' => 100.25, 'keterangan' => 'Kapal'],
            ['akun_coa_id' => 2, 'nominal' => 300.25, 'keterangan' => 'Stock dan tagihan'],
        ];
        $payment = app(PembayaranPranotaBatamService::class)->pay($data);
        $this->assertCount(2, $payment->akunItems);
        $this->assertSame('400.50', Coa::find(2)->saldo);
        $this->assertSame(2, DB::table('coa_transactions')->where('coa_id', 2)->count());
    }

    public function test_later_account_journal_failure_rolls_back_all_entries_and_balances(): void
    {
        Coa::create(['nama_akun' => 'Biaya Kapal Batam', 'tipe_akun' => 'Biaya', 'saldo' => 0]);
        $data = $this->data();
        $data['akun_items'] = [['akun_coa_id' => 2, 'nominal' => 200], ['akun_coa_id' => 3, 'nominal' => 200.50]];
        $this->partialMock(CoaTransactionService::class)->shouldReceive('recordTransaction')
            ->withArgs(fn (...$args) => $args[7] === 3)->once()->andReturn(null);
        try {
            app(PembayaranPranotaBatamService::class)->pay($data);
            $this->fail('Expected journal failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Jurnal pembayaran gagal disimpan.', $e->getMessage());
        }
        $this->assertSame(0, DB::table('coa_transactions')->count());
        $this->assertSame(0, PembayaranPranotaBatam::count());
        $this->assertSame(0, DB::table('pembayaran_pranota_batam_akun_items')->count());
        $this->assertSame('10000.00', Coa::find(1)->saldo);
        $this->assertSame('0.00', Coa::find(2)->saldo);
        $this->assertSame('pending', BiayaKapal::find(1)->status_pembayaran);
    }

    public function test_migration_backfills_existing_payment_without_changing_journals(): void
    {
        $payment = app(PembayaranPranotaBatamService::class)->pay($this->data());
        $migration = require database_path('migrations/2026_12_08_000003_create_pembayaran_pranota_batam_akun_items_table.php');
        $migration->down();
        $migration->up();
        $this->assertCount(1, $payment->fresh()->akunItems);
        $this->assertSame('400.50', $payment->fresh()->akunItems->first()->nominal);
        $this->assertSame(2, $payment->fresh()->akunItems->first()->akun_coa_id);
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertSame('9599.50', Coa::find(1)->saldo);
    }

    public function test_admin_fee_is_added_to_bank_payment_and_separate_account_journal(): void
    {
        BiayaKapal::find(1)->update(['total_biaya' => 19110000]);
        Coa::create(['nama_akun' => 'Biaya Admin Bank', 'tipe_akun' => 'Biaya', 'saldo' => 0]);
        $data = $this->data();
        $data['tagihan_ids'] = [];
        $data['stock_ids'] = [];
        $data['total_dokumen'] = 19110000;
        $data['total_pembayaran'] = 19112500;
        $data['akun_items'] = [
            ['akun_coa_id' => 2, 'nominal' => 19110000, 'keterangan' => 'Pembayaran kapal'],
            ['akun_coa_id' => 3, 'nominal' => 2500, 'keterangan' => 'Biaya admin transfer'],
        ];
        $payment = app(PembayaranPranotaBatamService::class)->pay($data);
        $this->assertSame('19110000.00', $payment->total_dokumen);
        $this->assertSame('2500.00', $payment->penyesuaian);
        $this->assertSame('19112500.00', $payment->total_pembayaran);
        $this->assertEquals(19110000, $payment->items->sum('subtotal'));
        $this->assertEquals(19112500, DB::table('coa_transactions')->sum('kredit'));
        $this->assertEquals(19112500, DB::table('coa_transactions')->sum('debit'));
        $this->assertSame('2500.00', Coa::find(3)->saldo);
    }

    public function test_negative_adjustment_is_saved_and_journal_matches_actual_payment(): void
    {
        $data = $this->data();
        $data['total_pembayaran'] = 400;
        $data['akun_items'][0]['nominal'] = 400;
        $payment = app(PembayaranPranotaBatamService::class)->pay($data);
        $this->assertSame('-0.50', $payment->penyesuaian);
        $this->assertSame('400.00', $payment->total_pembayaran);
        $this->assertSame('400.50', $payment->total_dokumen);
        $this->assertEquals(400, DB::table('coa_transactions')->sum('kredit'));
    }

    public function test_negative_tax_account_posts_credit_and_reduces_bank_payment(): void
    {
        BiayaKapal::find(1)->update(['total_biaya' => 19110000]);
        Coa::create(['nama_akun' => 'Biaya Admin Bank', 'tipe_akun' => 'Biaya', 'saldo' => 0]);
        Coa::create(['nama_akun' => 'Utang pajak PPh 23', 'tipe_akun' => 'Hutang', 'saldo' => 0]);
        $data = $this->data();
        $data['tagihan_ids'] = [];
        $data['stock_ids'] = [];
        $data['total_dokumen'] = 19110000;
        $data['total_pembayaran'] = 19112500;
        $data['akun_items'] = [
            ['akun_coa_id' => 2, 'nominal' => 19500000, 'keterangan' => 'Biaya kapal bruto'],
            ['akun_coa_id' => 3, 'nominal' => 2500, 'keterangan' => 'Admin transfer'],
            ['akun_coa_id' => 4, 'nominal' => -390000, 'keterangan' => 'Potong pajak PPh 23'],
        ];
        $payment = app(PembayaranPranotaBatamService::class)->pay($data);
        $this->assertSame('-390000.00', $payment->akunItems->last()->nominal);
        $this->assertSame('19112500.00', $payment->total_pembayaran);
        $this->assertSame('2500.00', $payment->penyesuaian);
        $this->assertEquals(19112500, DB::table('coa_transactions')->where('coa_id', 1)->value('kredit'));
        $this->assertEquals(390000, DB::table('coa_transactions')->where('coa_id', 4)->value('kredit'));
        $this->assertEquals(0, DB::table('coa_transactions')->where('coa_id', 4)->value('debit'));
        $this->assertSame('-390000.00', Coa::find(4)->saldo);
        $this->assertEquals(19502500, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(19502500, DB::table('coa_transactions')->sum('kredit'));
        $this->assertSame(0, DB::table('coa_transactions')->where('debit', '<', 0)->orWhere('kredit', '<', 0)->count());
    }

    public function test_nonpositive_net_payment_is_rejected(): void
    {
        $data = $this->data();
        $data['akun_items'] = [['akun_coa_id' => 2, 'nominal' => 100], ['akun_coa_id' => 2, 'nominal' => -100]];
        $data['total_pembayaran'] = 0;
        $this->expectException(ValidationException::class);
        app(PembayaranPranotaBatamService::class)->pay($data);
    }

    public function test_stale_document_total_is_rejected_even_if_accounts_match_payment(): void
    {
        BiayaKapal::find(1)->update(['total_biaya' => 150.25]);
        $this->expectException(ValidationException::class);
        app(PembayaranPranotaBatamService::class)->pay($this->data());
    }

    public function test_adjustment_is_computed_on_server_instead_of_trusting_request(): void
    {
        $payment = app(PembayaranPranotaBatamService::class)->pay(array_replace($this->data(), ['penyesuaian' => 2500]));
        $this->assertSame('0.00', $payment->penyesuaian);
    }

    public function test_adjustment_migration_preserves_old_payment_totals(): void
    {
        $payment = app(PembayaranPranotaBatamService::class)->pay($this->data());
        $migration = require database_path('migrations/2026_12_08_000004_add_adjustment_to_pembayaran_pranota_batams.php');
        $migration->down();
        $migration->up();
        $this->assertSame('400.50', $payment->fresh()->total_dokumen);
        $this->assertSame('0.00', $payment->fresh()->penyesuaian);
        $this->assertSame('400.50', $payment->fresh()->total_pembayaran);
        $this->assertSame(2, DB::table('coa_transactions')->count());
    }

    public function test_paid_source_cannot_be_changed_through_eloquent(): void
    {
        app(PembayaranPranotaBatamService::class)->pay($this->data());
        // Register only the payment guard in an isolated dispatcher, without audit observers.
        Model::setEventDispatcher(new \Illuminate\Events\Dispatcher);
        $boot = new \ReflectionMethod(BiayaKapal::class, 'bootProtectsBatamPaymentSource');
        $boot->setAccessible(true);
        $boot->invoke(null);
        $this->expectException(ValidationException::class);
        BiayaKapal::find(1)->update(['total_biaya' => 999]);
    }
}
