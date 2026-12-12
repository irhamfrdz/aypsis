<?php

namespace Tests\Feature;

use App\Http\Controllers\ApprovalTandaTerimaPelabuhanController;
use App\Models\TandaTerima;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApprovalTandaTerimaPelabuhanTest extends TestCase
{
    private $dispatcher;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->dispatcher = Model::getEventDispatcher();
        Model::unsetEventDispatcher();

        Schema::create('surat_jalans', function (Blueprint $table) {
            $table->id();
            $table->string('supir')->nullable();
            $table->date('tanggal_checkpoint')->nullable();
            $table->string('tipe_kontainer')->nullable();
            $table->boolean('lembur')->nullable();
            $table->boolean('nginap')->nullable();
            $table->boolean('tidak_lembur_nginap')->nullable();
            $table->timestamps();
        });
        Schema::create('gudangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_gudang');
            $table->string('status');
        });
        foreach (['kontainers', 'stock_kontainers'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('nomor_seri_gabungan');
                $table->string('tipe_kontainer')->nullable();
                $table->string('status')->nullable();
                $table->unsignedBigInteger('gudangs_id')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('history_kontainers', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kontainer');
            $table->string('tipe_kontainer')->nullable();
            $table->string('jenis_kegiatan');
            $table->date('tanggal_kegiatan');
            $table->unsignedBigInteger('asal_gudang_id')->nullable();
            $table->unsignedBigInteger('gudang_id');
            $table->string('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('tanda_terimas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('surat_jalan_id')->nullable();
            $table->string('no_surat_jalan');
            $table->date('tanggal')->nullable();
            $table->date('tanggal_checkpoint_supir')->nullable();
            $table->date('tanggal_gudang_tujuan')->nullable();
            $table->string('no_kontainer')->nullable();
            $table->boolean('lembur')->nullable();
            $table->boolean('nginap')->nullable();
            $table->boolean('tidak_lembur_nginap')->nullable();
            $table->string('supir_pengganti')->nullable();
            $table->string('supir')->nullable();
            $table->string('no_dn')->nullable();
            $table->json('nama_barang')->nullable();
            $table->json('dimensi_details')->nullable();
            $table->json('dimensi_items')->nullable();
            $table->unsignedInteger('jumlah')->nullable();
            $table->string('satuan')->nullable();
            $table->decimal('panjang', 12, 3)->nullable();
            $table->decimal('lebar', 12, 3)->nullable();
            $table->decimal('tinggi', 12, 3)->nullable();
            $table->string('ukuran')->nullable();
            $table->decimal('meter_kubik', 12, 3)->nullable();
            $table->decimal('tonase', 12, 3)->nullable();
            $table->string('approval_pelabuhan_status')->default('pending');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Model::setEventDispatcher($this->dispatcher);
        parent::tearDown();
    }

    public function test_approval_list_only_offers_allowed_active_warehouses_and_defaults_to_cy_sunkel(): void
    {
        foreach ([['CY SUNKEL', 'aktif'], ['SS JKT', 'aktif'], ['GUDANG CUSTOMER JKT', 'aktif'], ['SS JKT', 'nonaktif']] as [$name, $status]) {
            DB::table('gudangs')->insert(['nama_gudang' => $name, 'status' => $status]);
        }
        $view = (new ApprovalTandaTerimaPelabuhanController)->index(Request::create('/approval-tanda-terima-pelabuhan'));
        $data = $view->getData();

        $this->assertSame(['CY SUNKEL', 'SS JKT'], $data['gudangs']->pluck('nama_gudang')->all());
        $this->assertSame($data['gudangs']->first()->id, $data['defaultGudangTujuanId']);
    }

    public function test_approval_rejects_an_active_warehouse_outside_the_allowed_choices(): void
    {
        $gudangId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'GUDANG CUSTOMER JKT', 'status' => 'aktif']);
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'SJ-DISALLOWED']);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', [
            'tanggal' => '2026-11-30', 'tanggal_checkpoint_supir' => '2026-11-30',
            'tidak_lembur_nginap' => '1', 'gudang_id' => $gudangId,
        ]);
        try {
            (new ApprovalTandaTerimaPelabuhanController)->approve($request, TandaTerima::findOrFail($id));
            $this->fail('Warehouse outside the approval choices must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gudang_id', $e->errors());
            $this->assertSame('pending', TandaTerima::findOrFail($id)->approval_pelabuhan_status);
            $this->assertDatabaseCount('history_kontainers', 0);
        }
    }

    public function test_approval_requires_both_dates_and_updates_surat_jalan_checkpoint(): void
    {
        $gudangId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'CY SUNKEL', 'status' => 'aktif']);
        $suratJalanId = DB::table('surat_jalans')->insertGetId(['supir' => 'Andi']);
        $id = DB::table('tanda_terimas')->insertGetId([
            'surat_jalan_id' => $suratJalanId,
            'no_surat_jalan' => 'SJ-001',
            'supir' => 'Andi',
        ]);
        $tandaTerima = TandaTerima::findOrFail($id);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', [
            'tanggal' => '2026-10-26',
            'tanggal_checkpoint_supir' => '2026-10-25',
            'supir_pengganti' => 'Budi',
            'no_dn' => 'DN-2026-001',
            'lembur' => '1',
            'nginap' => '1',
            'gudang_id' => $gudangId,
        ]);
        $request->setUserResolver(fn () => (object) ['id' => 7]);

        (new ApprovalTandaTerimaPelabuhanController)->approve($request, $tandaTerima);

        $saved = $tandaTerima->fresh();
        $this->assertSame('2026-10-26', $saved->tanggal->format('Y-m-d'));
        $this->assertSame('2026-10-25', $saved->tanggal_checkpoint_supir->format('Y-m-d'));
        $this->assertSame('Budi', $saved->supir_pengganti);
        $this->assertSame('Budi', $saved->supir);
        $this->assertSame('DN-2026-001', $saved->no_dn);
        $this->assertTrue($saved->lembur);
        $this->assertTrue($saved->nginap);
        $this->assertFalse($saved->tidak_lembur_nginap);
        $this->assertSame('approved', $saved->approval_pelabuhan_status);
        $this->assertSame(7, (int) $saved->updated_by);
        $this->assertDatabaseHas('surat_jalans', [
            'id' => $suratJalanId,
            'tanggal_checkpoint' => '2026-10-25',
            'supir' => 'Budi',
            'lembur' => 1,
            'nginap' => 1,
            'tidak_lembur_nginap' => 0,
        ]);
    }

    public function test_blank_replacement_keeps_existing_drivers(): void
    {
        $suratJalanId = DB::table('surat_jalans')->insertGetId(['supir' => 'Andi', 'tipe_kontainer' => 'cargo']);
        $id = DB::table('tanda_terimas')->insertGetId([
            'surat_jalan_id' => $suratJalanId, 'no_surat_jalan' => 'SJ-SUPIR', 'supir' => 'Andi',
        ]);
        $request = Request::create('/', 'PATCH', [
            'tanggal' => '2026-10-26', 'tanggal_checkpoint_supir' => '2026-10-25',
            'supir_pengganti' => '   ', 'tidak_lembur_nginap' => '1',
        ]);
        $request->setUserResolver(fn () => (object) ['id' => 7]);

        (new ApprovalTandaTerimaPelabuhanController)->approve($request, TandaTerima::findOrFail($id));

        $this->assertSame('Andi', TandaTerima::findOrFail($id)->supir);
        $this->assertDatabaseHas('surat_jalans', ['id' => $suratJalanId, 'supir' => 'Andi']);
    }

    public function test_approval_rejects_missing_dates(): void
    {
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'SJ-002']);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', ['tanggal' => '2026-10-26']);

        $this->expectException(ValidationException::class);
        (new ApprovalTandaTerimaPelabuhanController)->approve($request, TandaTerima::findOrFail($id));
    }

    public function test_approval_updates_all_dimension_fields_and_calculates_volume(): void
    {
        $gudangId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'CY SUNKEL', 'status' => 'aktif']);
        $id = DB::table('tanda_terimas')->insertGetId([
            'no_surat_jalan' => 'SJ-BARANG',
            'dimensi_details' => json_encode([['nama_barang' => 'Barang lama', 'jumlah' => 3]]),
            'dimensi_items' => json_encode([['nama_barang' => 'Barang lama', 'jumlah' => 3]]),
            'nama_barang' => json_encode(['Barang lama']),
        ]);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', [
            'tanggal' => '2026-10-26',
            'tanggal_checkpoint_supir' => '2026-10-25',
            'tidak_lembur_nginap' => '1',
            'gudang_id' => $gudangId,
            'dimensi' => [
                ['nama_barang' => 'Barang baru', 'jumlah' => '3', 'satuan' => 'Box', 'panjang' => '2', 'lebar' => '3', 'tinggi' => '4', 'meter_kubik' => '1', 'tonase' => '6.5'],
                ['nama_barang' => 'Barang tambahan', 'jumlah' => '2', 'satuan' => 'Pcs', 'ukuran' => '40x40', 'tonase' => '1.25'],
            ],
        ]);
        $request->setUserResolver(fn () => (object) ['id' => 7]);

        (new ApprovalTandaTerimaPelabuhanController)->approve($request, TandaTerima::findOrFail($id));

        $saved = TandaTerima::findOrFail($id);
        $this->assertSame(['Barang baru', 'Barang tambahan'], $saved->nama_barang);
        $this->assertSame('Barang baru', $saved->dimensi_details[0]['nama_barang']);
        $this->assertSame(3, $saved->dimensi_details[0]['jumlah']);
        $this->assertSame('Box', $saved->dimensi_details[0]['satuan']);
        $this->assertSame(72, $saved->dimensi_details[0]['meter_kubik']);
        $this->assertSame(6.5, $saved->dimensi_details[0]['tonase']);
        $this->assertSame('Barang tambahan', $saved->dimensi_details[1]['nama_barang']);
        $this->assertSame('40x40', $saved->dimensi_details[1]['ukuran']);
        $this->assertSame('Barang baru', $saved->dimensi_items[0]['nama_barang']);
        $this->assertSame(3, $saved->dimensi_items[0]['jumlah']);
        $this->assertSame('72.000', $saved->meter_kubik);
    }

    public function test_approval_requires_a_lembur_or_nginap_choice(): void
    {
        $gudangId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'CY SUNKEL', 'status' => 'aktif']);
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'SJ-004']);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', [
            'tanggal' => '2026-10-26',
            'tanggal_checkpoint_supir' => '2026-10-25',
            'gudang_id' => $gudangId,
        ]);

        $this->expectException(ValidationException::class);
        (new ApprovalTandaTerimaPelabuhanController)->approve($request, TandaTerima::findOrFail($id));
    }

    public function test_gudang_tujuan_updates_container_and_does_not_repeat_history(): void
    {
        $asalId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'Gudang A', 'status' => 'aktif']);
        $tujuanId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'SS JKT', 'status' => 'aktif']);
        DB::table('kontainers')->insert(['nomor_seri_gabungan' => 'ABCD1234567', 'status' => 'active', 'gudangs_id' => $asalId]);
        DB::table('stock_kontainers')->insert(['nomor_seri_gabungan' => 'ABCD1234567', 'status' => 'inactive', 'gudangs_id' => $asalId]);
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'SJ-003', 'no_kontainer' => 'ABCD1234567']);
        $request = Request::create('/approval-tanda-terima-pelabuhan/'.$id, 'PATCH', [
            'tanggal' => '2026-10-26',
            'tanggal_checkpoint_supir' => '2026-10-25',
            'tidak_lembur_nginap' => '1',
            'gudang_id' => $tujuanId,
        ]);
        $request->setUserResolver(fn () => (object) ['id' => 7]);

        $controller = new ApprovalTandaTerimaPelabuhanController;
        $controller->approve($request, TandaTerima::findOrFail($id));
        $controller->approve($request, TandaTerima::findOrFail($id));

        $this->assertDatabaseHas('kontainers', ['nomor_seri_gabungan' => 'ABCD1234567', 'gudangs_id' => $tujuanId]);
        $this->assertDatabaseHas('stock_kontainers', ['nomor_seri_gabungan' => 'ABCD1234567', 'gudangs_id' => $tujuanId]);
        $this->assertDatabaseHas('history_kontainers', ['nomor_kontainer' => 'ABCD1234567', 'asal_gudang_id' => $asalId, 'gudang_id' => $tujuanId]);
        $this->assertSame(1, DB::table('history_kontainers')->count());
    }

    public function test_pending_list_only_contains_receipts_waiting_for_port_approval(): void
    {
        DB::table('tanda_terimas')->insert([
            ['no_surat_jalan' => 'SJ-PENDING', 'approval_pelabuhan_status' => 'pending'],
            ['no_surat_jalan' => 'SJ-APPROVED', 'approval_pelabuhan_status' => 'approved'],
        ]);

        $view = (new ApprovalTandaTerimaPelabuhanController)->index(Request::create('/approval-tanda-terima-pelabuhan', 'GET'));

        $this->assertSame(['SJ-PENDING'], $view->getData()['tandaTerimas']->pluck('no_surat_jalan')->all());

        $approvedView = (new ApprovalTandaTerimaPelabuhanController)->index(
            Request::create('/approval-tanda-terima-pelabuhan?status=approved', 'GET')
        );

        $this->assertSame(['SJ-APPROVED'], $approvedView->getData()['tandaTerimas']->pluck('no_surat_jalan')->all());
    }

    public function test_same_warehouse_still_records_receipt_and_reapproval_updates_one_history(): void
    {
        $warehouseId = DB::table('gudangs')->insertGetId(['nama_gudang' => 'CY SUNKEL', 'status' => 'aktif']);
        DB::table('kontainers')->insert(['nomor_seri_gabungan' => 'PONU0942390', 'gudangs_id' => $warehouseId, 'status' => 'active']);
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'JB10036953', 'no_kontainer' => 'PONU0942390', 'tanggal_gudang_tujuan' => '2026-12-07']);
        $controller = new ApprovalTandaTerimaPelabuhanController;
        foreach (['2026-12-08', '2026-12-08', '2026-12-09'] as $date) {
            $request = Request::create('/', 'PATCH', ['tanggal' => $date, 'tanggal_checkpoint_supir' => $date, 'tidak_lembur_nginap' => 1, 'gudang_id' => $warehouseId]);
            $request->setUserResolver(fn () => (object) ['id' => 7]);
            $controller->approve($request, TandaTerima::findOrFail($id));
            $this->assertDatabaseCount('history_kontainers', 1);
            $this->assertDatabaseHas('history_kontainers', ['nomor_kontainer' => 'PONU0942390', 'gudang_id' => $warehouseId]);
            $this->assertSame($date, \App\Models\HistoryKontainer::firstOrFail()->tanggal_kegiatan->toDateString());
        }
        $list = $controller->index(Request::create('/', 'GET', ['status' => 'approved']))->getData();
        $this->assertSame($warehouseId, $list['tandaTerimas']->first()->approval_gudang_id);
    }

    public function test_backdated_approval_does_not_overwrite_a_later_location_and_edit_resynchronizes_both_masters(): void
    {
        $sunkel = DB::table('gudangs')->insertGetId(['nama_gudang' => 'CY SUNKEL', 'status' => 'aktif']);
        $later = DB::table('gudangs')->insertGetId(['nama_gudang' => 'Gudang Bayangan', 'status' => 'aktif']);
        foreach (['kontainers', 'stock_kontainers'] as $table) {
            DB::table($table)->insert(['nomor_seri_gabungan' => 'PONU0942390', 'gudangs_id' => $later, 'status' => 'active']);
        }
        DB::table('history_kontainers')->insert(['nomor_kontainer' => 'PONU0942390', 'jenis_kegiatan' => 'Masuk', 'tanggal_kegiatan' => '2026-12-10', 'gudang_id' => $later]);
        $id = DB::table('tanda_terimas')->insertGetId(['no_surat_jalan' => 'JB10036953', 'no_kontainer' => 'PONU0942390']);
        $service = app(\App\Services\ApprovalPelabuhanHistoryService::class);
        $service->sync(TandaTerima::findOrFail($id), $sunkel, '2026-12-08', 7);
        foreach (['kontainers', 'stock_kontainers'] as $table) {
            $this->assertDatabaseHas($table, ['nomor_seri_gabungan' => 'PONU0942390', 'gudangs_id' => $later]);
        }
        $service->sync(TandaTerima::findOrFail($id), $sunkel, '2026-12-11', 7);
        foreach (['kontainers', 'stock_kontainers'] as $table) {
            $this->assertDatabaseHas($table, ['nomor_seri_gabungan' => 'PONU0942390', 'gudangs_id' => $sunkel]);
        }
        $this->assertDatabaseCount('history_kontainers', 2);
        $service->sync(TandaTerima::findOrFail($id), $sunkel, '2026-12-08', 7);
        foreach (['kontainers', 'stock_kontainers'] as $table) {
            $this->assertDatabaseHas($table, ['nomor_seri_gabungan' => 'PONU0942390', 'gudangs_id' => $later]);
        }
    }

    public function test_existing_receipts_with_both_dates_are_marked_approved(): void
    {
        DB::table('tanda_terimas')->insert([
            ['no_surat_jalan' => 'SJ-COMPLETE', 'tanggal' => '2026-10-25', 'tanggal_checkpoint_supir' => '2026-10-24'],
            ['no_surat_jalan' => 'SJ-NO-CHECKPOINT', 'tanggal' => '2026-10-25', 'tanggal_checkpoint_supir' => null],
            ['no_surat_jalan' => 'SJ-NO-RECEIPT-DATE', 'tanggal' => null, 'tanggal_checkpoint_supir' => '2026-10-24'],
        ]);

        $migration = require database_path('migrations/2026_10_26_000003_backfill_approval_pelabuhan_status.php');
        $migration->up();

        $this->assertDatabaseHas('tanda_terimas', ['no_surat_jalan' => 'SJ-COMPLETE', 'approval_pelabuhan_status' => 'approved']);
        $this->assertDatabaseHas('tanda_terimas', ['no_surat_jalan' => 'SJ-NO-CHECKPOINT', 'approval_pelabuhan_status' => 'pending']);
        $this->assertDatabaseHas('tanda_terimas', ['no_surat_jalan' => 'SJ-NO-RECEIPT-DATE', 'approval_pelabuhan_status' => 'pending']);
    }

    public function test_existing_receipts_with_checkpoint_are_approved_even_without_receipt_date(): void
    {
        DB::table('tanda_terimas')->insert([
            ['no_surat_jalan' => 'SJ-CHECKPOINT-ONLY', 'tanggal' => null, 'tanggal_checkpoint_supir' => '2026-10-25'],
            ['no_surat_jalan' => 'SJ-WITHOUT-CHECKPOINT', 'tanggal' => '2026-10-25', 'tanggal_checkpoint_supir' => null],
        ]);

        $migration = require database_path('migrations/2026_10_27_101000_approve_existing_tanda_terimas_with_checkpoint.php');
        $migration->up();

        $this->assertDatabaseHas('tanda_terimas', ['no_surat_jalan' => 'SJ-CHECKPOINT-ONLY', 'approval_pelabuhan_status' => 'approved']);
        $this->assertDatabaseHas('tanda_terimas', ['no_surat_jalan' => 'SJ-WITHOUT-CHECKPOINT', 'approval_pelabuhan_status' => 'pending']);
    }
}
