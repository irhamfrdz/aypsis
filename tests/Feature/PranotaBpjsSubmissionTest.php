<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaBpjsController;
use App\Models\PranotaBpjsHeader;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PranotaBpjsSubmissionTest extends TestCase
{
    public function test_empty_submission_cannot_create_a_pranota_or_clear_existing_details(): void
    {
        $this->createPranotaSchema();
        $header = PranotaBpjsHeader::create(['nomor_pranota' => 'EXISTING', 'status' => 'draft',
            'total_karyawan' => 1, 'grand_total' => 500, 'total_bpjs_ketenagakerjaan' => 500]);
        $header->details()->create(['karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'jht_biaya' => 500, 'total' => 500]);
        $payload = ['tanggal_pranota' => '2026-12-04', 'periode_bulan' => 12, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => '[]', 'details_json' => '[]'];
        $controller = new PranotaBpjsController;
        foreach (['store', 'update'] as $method) {
            try {
                $controller->$method(Request::create('/', 'POST', $payload), $method === 'update' ? $header : null);
                $this->fail('An empty employee payload must be rejected.');
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->assertArrayHasKey('details', $exception->errors());
            }
            $this->assertSame(1, PranotaBpjsHeader::count());
            $this->assertSame(1, $header->details()->count());
            $this->assertSame('500.00', $header->fresh()->grand_total);
        }
    }

    public function test_edit_keeps_nonzero_saved_amounts_when_master_employee_has_since_stopped(): void
    {
        $this->createPranotaSchema();
        foreach (['karyawans', 'karyawan_tidak_tetaps'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->timestamps();
                foreach (['nik', 'nama_lengkap', 'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek',
                    'dpp_jkn', 'dpp_bp_jamsostek', 'cabang_bpjs', 'tanggal_berhenti', 'tanggal_lahir',
                    'ktp', 'nik_ktp', 'no_ketenagakerjaan', 'jkn', 'cabang', 'penempatan', 'grup', 'posisi', 'group', 'pekerjaan'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->boolean('is_special_case')->default(false);
            });
        }
        DB::table('karyawans')->insert(['id' => 1, 'nama_lengkap' => 'Karyawan Uji', 'tanggal_berhenti' => '2026-12-01']);
        $detail = [
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'snapshot_karyawan' => ['unique_id' => 'Karyawan_1', 'nama_lengkap' => 'Karyawan Uji',
                'tanggal_berhenti' => null, 'is_special_case' => false],
            'bpjs_kesehatan' => 100, 'bpjs_ketenagakerjaan' => 25, 'jht_biaya' => 200,
            'ringkasan_bpjs' => ['ppu' => 0, 'bpu' => 0, 'jkn' => 100, 'kary_jht' => 0, 'kary_jkn' => 25, 'pt' => 200, 'non_kary' => 0],
        ];
        $payload = ['tanggal_pranota' => '2026-11-01', 'periode_bulan' => 11, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => '[]', 'details_json' => json_encode([$detail])];
        $controller = new PranotaBpjsController;
        $controller->store(Request::create('/', 'POST', $payload));
        $header = PranotaBpjsHeader::firstOrFail();
        $edit = $controller->edit($header)->getData();
        $employee = $edit['karyawans']->firstWhere('unique_id', 'Karyawan_1');
        $this->assertNull($employee['tanggal_berhenti']);
        $this->assertSame('325.00', $edit['pranota_bpj']->details->sole()->total);
        $detail['snapshot_karyawan'] = $employee;
        $payload['details_json'] = json_encode([$detail]);
        $controller->update(Request::create('/', 'PUT', $payload), $header);
        $this->assertFalse(session()->has('error'), (string) session('error'));
        $this->assertSame('325.00', $header->fresh()->grand_total);
        $this->assertSame('325.00', $header->details()->sole()->total);
        $this->assertSame('2026-12-01', DB::table('karyawans')->value('tanggal_berhenti'));
    }

    public function test_jkn_selection_saves_no_jamsostek_on_create_and_update(): void
    {
        $this->createPranotaSchema();
        $detail = [
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'snapshot_karyawan' => ['unique_id' => 'Karyawan_1', 'nama_lengkap' => 'JKN saja', 'jenis_pranota' => 'jkn'],
            'ringkasan_bpjs' => array_fill_keys(['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'], 0),
            'bpjs_kesehatan' => 100, 'bpjs_ketenagakerjaan' => 25,
            'jht_biaya' => 200, 'noncrew_jkm_tunjangan' => 50,
        ];
        $payload = ['tanggal_pranota' => '2026-12-01', 'periode_bulan' => 12, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => '[]', 'details_json' => json_encode([$detail])];
        $controller = new PranotaBpjsController;
        $controller->store(Request::create('/', 'POST', $payload));
        $header = PranotaBpjsHeader::firstOrFail();
        foreach (['create', 'update'] as $operation) {
            if ($operation === 'update') $controller->update(Request::create('/', 'PUT', $payload), $header);
            $this->assertFalse(session()->has('error'), (string) session('error'));
            $this->assertSame('0.00', $header->fresh()->total_bpjs_ketenagakerjaan);
            $this->assertSame('125.00', $header->fresh()->grand_total);
            $this->assertSame('jkn', $header->details()->sole()->snapshot_bpjs['karyawan']['jenis_pranota']);
        }
    }

    public function test_unpaid_pranota_can_be_deleted_but_paid_and_partial_are_preserved(): void
    {
        $this->createPranotaSchema();
        $controller = new PranotaBpjsController;
        foreach (['unpaid', 'paid', 'partial'] as $status) {
            $header = PranotaBpjsHeader::create([
                'nomor_pranota' => 'DELETE-'.$status,
                'tanggal_pranota' => '2026-12-01',
                'periode_bulan' => 12,
                'periode_tahun' => 2026,
                'status' => $status,
            ]);
            $controller->destroy($header);
            $this->assertSame($status !== 'unpaid', PranotaBpjsHeader::withTrashed()->whereKey($header->id)->exists());
        }
    }

    public function test_stopped_employees_are_saved_with_zero_amounts_on_create_and_update(): void
    {
        $this->createPranotaSchema();
        $controller = new PranotaBpjsController;
        foreach ([\App\Models\Karyawan::class, \App\Models\KaryawanTidakTetap::class] as $type) {
            $detail = [
                'karyawan_id' => 1, 'tipe_karyawan' => $type,
                'snapshot_karyawan' => ['unique_id' => class_basename($type).'_1', 'nama_lengkap' => 'Berhenti',
                    'tanggal_berhenti' => '2026-11-01', 'is_special_case' => false],
                'ringkasan_bpjs' => array_fill_keys(['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'], 500),
                'bpjs_kesehatan' => 100, 'bpjs_ketenagakerjaan' => 25,
                'jht_biaya' => 50, 'jkk_tunjangan' => 20, 'jp_hutang' => 10,
                'allowance_kary_jht' => 100, 'allowance_jkn' => 500,
            ];
            $payload = ['tanggal_pranota' => '2026-11-30', 'periode_bulan' => 11, 'periode_tahun' => 2026,
                'snapshot_rumus_json' => '[]', 'details_json' => json_encode([$detail])];
            $controller->store(Request::create('/', 'POST', $payload));
            $header = PranotaBpjsHeader::latest('id')->firstOrFail();
            foreach (['POST', 'PUT'] as $method) {
                if ($method === 'PUT') {
                    $controller->update(Request::create('/', $method, $payload), $header);
                }
                $this->assertFalse(session()->has('error'), (string) session('error'));
                $this->assertSame('0.00', $header->fresh()->grand_total);
                $this->assertEquals(1, $header->fresh()->total_karyawan);
                $saved = $header->details()->sole();
                $this->assertSame('0.00', $saved->total);
                $this->assertEquals(0, array_sum($saved->snapshot_bpjs['ringkasan']));
                $this->assertEquals(0, array_sum($saved->rincian_bpjs));
                $this->assertSame('2026-11-01', $saved->snapshot_bpjs['karyawan']['tanggal_berhenti']);
            }
        }
    }

    public function test_editing_bpjs_components_updates_saved_grand_total(): void
    {
        $this->createPranotaSchema();
        $detail = [
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'snapshot_karyawan' => ['unique_id' => 'Karyawan_1', 'nama_lengkap' => 'Uji Edit'],
            'ringkasan_bpjs' => array_fill_keys(['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'], 0),
            'bpjs_kesehatan' => 100, 'jht_biaya' => 50,
        ];
        $payload = ['tanggal_pranota' => '2026-11-14', 'periode_bulan' => 11, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => '[]', 'details_json' => json_encode([$detail])];
        $controller = new PranotaBpjsController;
        $controller->store(Request::create('/', 'POST', $payload));
        $header = PranotaBpjsHeader::firstOrFail();
        $this->assertSame('150.00', $header->grand_total);
        $detail['bpjs_kesehatan'] = 200.25;
        $detail['jht_biaya'] = 70.50;
        $payload['details_json'] = json_encode([$detail]);
        $controller->update(Request::create('/', 'PUT', $payload), $header);
        $this->assertFalse(session()->has('error'), (string) session('error'));
        $header->refresh();
        $this->assertSame('270.75', $header->grand_total);
        $this->assertSame('200.25', $header->total_bpjs_kesehatan);
        $this->assertSame('70.50', $header->total_bpjs_ketenagakerjaan);
        $this->assertSame('270.75', $header->details()->firstOrFail()->total);
        $detail['jht_hutang'] = 20.50;
        $detail['jkk_hutang'] = 10.25;
        $detail['jp_hutang'] = 4.25;
        $payload['details_json'] = json_encode([$detail]);
        $controller->update(Request::create('/', 'PUT', $payload), $header);
        $this->assertSame('305.75', $header->fresh()->grand_total);
        $detail['allowance_kary_jht'] = 0;
        $payload['details_json'] = json_encode([$detail]);
        foreach (range(1, 2) as $attempt) {
            $controller->update(Request::create('/', 'PUT', $payload), $header);
            $this->assertFalse(session()->has('error'), (string) session('error'));
            $this->assertSame('270.75', $header->fresh()->grand_total);
            $saved = $header->details()->firstOrFail();
            $this->assertSame('0.00', $saved->jht_hutang);
            $this->assertSame('0.00', $saved->jp_hutang);
            $this->assertEquals(0, $saved->rincian_bpjs['jkk_hutang']);
            $this->assertEquals(0, (new \App\Services\BpjsJournalAmounts)->forDetail($saved)[2]);
        }
    }

    public function test_partial_edit_preserves_paid_detail_and_allows_unpaid_component_changes(): void
    {
        $this->createPranotaSchema();
        Schema::create('pembayaran_pranota_bpjs_parts', function (Blueprint $table) {
            $table->id();
            $table->integer('pranota_bpjs_header_id');
            $table->integer('pranota_bpjs_detail_id');
            $table->string('komponen');
            $table->decimal('subtotal', 18, 2);
        });
        $header = PranotaBpjsHeader::create(['nomor_pranota' => 'PARTIAL', 'status' => 'partial']);
        $detail = $header->details()->create([
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'bpjs_kesehatan' => 100, 'total' => 150,
            'snapshot_bpjs' => ['karyawan' => ['tipe_jkn' => 'KANTOR', 'group_jkn' => 'JKN-KIS']],
            'rincian_bpjs' => ['jht_biaya' => 50],
        ]);
        DB::table('pembayaran_pranota_bpjs_parts')->insert(['pranota_bpjs_header_id' => $header->id,
            'pranota_bpjs_detail_id' => $detail->id, 'komponen' => 'jkn', 'subtotal' => 100]);
        $row = $detail->getAttributes();
        unset($row['id']);
        $row['rincian_bpjs'] = json_encode(['jht_biaya' => 70]);
        $row['total'] = 170;
        $service = new \App\Services\BpjsPartialPranotaEditor;
        DB::transaction(fn () => $service->save($header, [$row]));
        $this->assertEquals($detail->id, $header->details()->sole()->id);
        $this->assertEquals(170, $detail->fresh()->total);
        $this->assertSame('partial', $header->fresh()->status);
        $this->assertEquals($detail->id, DB::table('pembayaran_pranota_bpjs_parts')->value('pranota_bpjs_detail_id'));
        $row['bpjs_kesehatan'] = 120;
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        DB::transaction(fn () => $service->save($header, [$row]));
    }

    public function test_large_pranota_preserves_every_employee_and_total_on_create_and_update(): void
    {
        $this->createPranotaSchema();
        $details = [];
        foreach (range(1, 264) as $id) {
            $details[] = [
                'snapshot_karyawan' => ['id' => $id, 'unique_id' => 'Karyawan_'.$id, 'tipe_karyawan' => \App\Models\Karyawan::class,
                    'nama_lengkap' => 'Nama Saat Simpan', 'nik' => 'NIK-LAMA', 'group_jkn' => 'JKN-KIS',
                    'group_bp_jamsostek' => 'PPU', 'tipe_jkn' => 'KANTOR', 'tipe_bp_jamsostek' => 'KARYAWAN',
                    'dpp_jkn' => 5729880, 'dpp_bp_jamsostek' => 4450000.50],
                'ringkasan_bpjs' => ['ppu' => 12345.67, 'bpu' => 0, 'jkn' => 200000.50, 'kary_jht' => 41000,
                    'kary_jkn' => 0, 'pt' => 234.56, 'non_kary' => 0],
                'karyawan_id' => $id, 'tipe_karyawan' => 'App\\Models\\Karyawan',
                'bpjs_kesehatan' => 229195.20, 'bpjs_ketenagakerjaan' => 57298.80,
                'jht_biaya' => 100000.80, 'jht_hutang' => 20000,
                'jkk_tunjangan' => 1000, 'jkm_tunjangan' => 2000,
                'jkk_hutang' => 3000, 'bpu_jkk_tunjangan' => 4000, 'bpu_jkm' => 5000,
                'noncrew_jht_biaya' => 6000, 'noncrew_jht_hutang' => 7000,
                'noncrew_jkk_tunjangan' => 8000, 'noncrew_jkm_tunjangan' => 9000,
                'jp_biaya' => 10000, 'jp_hutang' => 11000,
                'no_voucher' => 'VC-001/2026', 'allowance_kary_jht' => 41000, 'allowance_kary_jkn' => 0, 'allowance_pt' => 234.56, 'allowance_non_kary' => 0,
                'allowance_ppu' => 12345.67, 'allowance_bpu' => 0, 'allowance_jkn' => 200000.50,
            ];
        }
        $data = ['tanggal_pranota' => '2026-10-28', 'periode_bulan' => 10, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => json_encode([['jenis' => 'jkn', 'group_name' => 'JKN-KIS', 'nilai' => 4]]),
            'details_json' => json_encode($details)];
        $controller = new PranotaBpjsController;
        DB::enableQueryLog();
        $controller->store(Request::create('/', 'POST', $data));
        $header = PranotaBpjsHeader::firstOrFail();
        foreach (['create', 'update'] as $action) {
            if ($action === 'update') {
                DB::flushQueryLog();
                $controller->update(Request::create('/', 'PUT', $data), $header);
                $header->refresh();
            }
            $insertCount = collect(DB::getQueryLog())->filter(fn ($entry) => preg_match('/^insert into ["`]?pranota_bpjs_details/i', $entry['query']))->count();
            $this->assertSame(7, $insertCount, '264 detail rows should use seven batch inserts on '.$action);
            $this->assertEquals(264, $header->total_karyawan);
            $this->assertSame(264, $header->details()->count());
            $this->assertSame('229195.20', $header->details()->firstOrFail()->bpjs_kesehatan);
            $this->assertSame('57298.80', $header->details()->firstOrFail()->bpjs_ketenagakerjaan);
            $this->assertSame('VC-001/2026', $header->details()->firstOrFail()->no_voucher);
            $this->assertEquals(41000, $header->details()->firstOrFail()->tunjangan_manual['kary_jht']);
            $this->assertSame(0, $header->details()->firstOrFail()->tunjangan_manual['kary_jkn']);
            $breakdown = $header->details()->firstOrFail()->rincian_bpjs;
            $this->assertSame(12345.67, $header->details()->firstOrFail()->tunjangan_manual['ppu']);
            $this->assertSame(0, $header->details()->firstOrFail()->tunjangan_manual['bpu']);
            $this->assertSame(4000.0, (float) $breakdown['bpu_jkk_tunjangan']);
            $this->assertSame(8000.0, (float) $breakdown['noncrew_jkk_tunjangan']);
            $this->assertSame(100000.8, (float) $breakdown['jht_biaya']);
            $expected = array_sum(array_diff_key(\App\Services\BpjsEmployeeDebt::apply($details[0]), array_flip(['snapshot_karyawan', 'ringkasan_bpjs', 'karyawan_id', 'tipe_karyawan', 'allowance_ppu', 'allowance_bpu', 'allowance_jkn', 'no_voucher', 'allowance_kary_jht', 'allowance_kary_jkn', 'allowance_pt', 'allowance_non_kary']))) * 264;
            $this->assertEqualsWithDelta($expected, (float) $header->grand_total, 0.01);
            $this->assertEqualsWithDelta($expected, $header->details()->sum('total'), 0.01);
            $header->load('details');
            foreach ($header->details as $savedDetail) {
                $savedDetail->setRelation('karyawan', new \App\Models\Karyawan([
                    'nama_lengkap' => 'Master Sudah Berubah', 'group_jkn' => 'JKN-KIS',
                    'group_bp_jamsostek' => 'PPU', 'tipe_jkn' => 'KANTOR',
                    'tipe_bp_jamsostek' => 'KARYAWAN', 'dpp_jkn' => 5729880, 'dpp_bp_jamsostek' => 4450000.50,
                ]));
            }
            $source = file_get_contents(resource_path('views/pranota-bpjs/show.blade.php'));
            $start = strpos($source, '        @php');
            $end = strpos($source, '        <div class="flex justify-end mt-16', $start);
            $template = substr($source, $start, $end - $start);
            $html = \Illuminate\Support\Facades\Blade::render($template, ['pranota_bpj' => $header, 'paidJournal' => null]);
            $this->assertStringContainsString('Nama Saat Simpan', $html);
            $this->assertStringNotContainsString('Master Sudah Berubah', $html);
            $this->assertEquals(4, $header->snapshot_rumus[0]['nilai']);
            foreach (['PPU JHT 3.7%', 'BPU JHT (Kary)', 'JHT 2% (Hutang)', 'PPU JP 1%', '100.000,80', '12.345,67', '200.000,50', 'Beban KARY. JKN 1%', 'Beban NON KARY. JKN &amp; BPJS', 'VC-001/2026', '123,45', 'TOTAL JKN', 'TOTAL PPU', '286.494,00', '144.000,80', 'TOTAL BPU-CREW', 'TOTAL NON BPU-CREW', '12.000,00', '30.000,00', 'DPP JKN', 'DPP BP Jamsostek', '5.729.880,00', '4.450.000,50', 'BP Jamsostek: PPU', 'KARYAWAN'] as $label) {
                $this->assertStringContainsString($label === '123,45' ? '41.000,00' : $label, $html);
            }
            $header->details->first()->rincian_bpjs = null;
            $legacyHtml = \Illuminate\Support\Facades\Blade::render($template, ['pranota_bpj' => $header, 'paidJournal' => null]);
            $this->assertStringContainsString('Jamsostek Gabungan', $legacyHtml);
            $this->assertStringContainsString('data lama tanpa rincian PPU/BPU terpisah', $legacyHtml);
        }
        DB::disableQueryLog();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        DB::table('users')->insert(['id' => 1, 'name' => 'Pembuat Pranota Uji']);
        $header->update(['created_by' => 1]);
        $historyRequest = Request::create('/pranota-bpjs/riwayat', 'GET', [
            'search' => 'Pembuat Pranota Uji', 'bulan' => 10, 'tahun' => 2026, 'status' => 'draft',
        ]);
        $route = app('router')->getRoutes()->match($historyRequest);
        $historyRequest->setRouteResolver(fn () => $route);
        $history = $controller->index($historyRequest)->getData();
        $this->assertSame('pranota-bpjs.history', $route->getName());
        $this->assertTrue($history['isHistory']);
        $this->assertSame(1, $history['pranotas']->total());
        $this->assertEqualsWithDelta((float) $header->grand_total, (float) $history['totalNominal'], 0.01);
        $this->assertSame(1, $history['draftCount']);
        $historyRequest->merge(['status' => 'approved']);
        $this->assertSame(0, $controller->index($historyRequest)->getData()['pranotas']->total());
    }

    public function test_zero_iuran_and_manual_allowances_are_saved_with_frozen_employee_and_formula(): void
    {
        $this->createPranotaSchema();
        $detail = [
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'bpjs_kesehatan' => 0, 'no_voucher' => 'ZERO-001', 'allowance_pt' => 12500.75,
            'snapshot_karyawan' => ['id' => 1, 'unique_id' => 'Karyawan_1', 'nama_lengkap' => 'Nama Lama',
                'dpp_jkn' => 5500000, 'group_jkn' => 'JKN-KIS', 'is_special_case' => true],
            'ringkasan_bpjs' => ['ppu' => 0, 'bpu' => 0, 'jkn' => 0, 'kary_jht' => 0, 'kary_jkn' => 0,
                'pt' => 12500.75, 'non_kary' => 0],
        ];
        $payload = ['tanggal_pranota' => '2026-10-30', 'periode_bulan' => 10, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => json_encode([['jenis' => 'jkn', 'nilai' => 4, 'diskon_nilai' => 25]]),
            'details_json' => json_encode([$detail])];
        $controller = new PranotaBpjsController;
        $controller->store(Request::create('/', 'POST', $payload));
        $header = PranotaBpjsHeader::firstOrFail();
        $saved = $header->details()->firstOrFail();
        $this->assertEquals(1, $header->total_karyawan);
        $this->assertSame('0.00', $saved->total);
        $this->assertSame('ZERO-001', $saved->no_voucher);
        $this->assertEquals(12500.75, $saved->summaryBurden('pt'));
        $this->assertSame('Nama Lama', $saved->karyawan_pranota->nama_lengkap);
        $this->assertEquals(5500000, $saved->karyawan_pranota->dpp_jkn);
        $this->assertEquals(25, $header->snapshot_rumus[0]['diskon_nilai']);
        $saved->setRelation('karyawan', new \App\Models\Karyawan([
            'nama_lengkap' => 'Nama Baru', 'dpp_jkn' => 999, 'is_special_case' => false,
        ]));
        $this->assertSame('Nama Lama', $saved->karyawan_pranota->nama_lengkap);
        $this->assertEquals(12500.75, $saved->summaryBurden('pt'));
        $payload['snapshot_rumus_json'] = json_encode([['nilai' => 99]]);
        $detail['allowance_pt'] = 333.25;
        $detail['ringkasan_bpjs']['pt'] = 333.25;
        $detail['tipe_jkn'] = 'manual';
        $payload['details_json'] = json_encode([$detail]);
        $controller->update(Request::create('/', 'PUT', $payload), $header);
        $header->refresh();
        $saved = $header->details()->firstOrFail();
        $this->assertEquals(4, $header->snapshot_rumus[0]['nilai']);
        $this->assertEquals(333.25, $saved->summaryBurden('pt'));
        $this->assertSame('manual', $saved->snapshot_bpjs['input']['tipe_jkn']);
        foreach (['karyawans', 'karyawan_tidak_tetaps'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                foreach (['nik', 'nama_lengkap', 'group_jkn', 'group_bp_jamsostek', 'tipe_jkn', 'tipe_bp_jamsostek',
                    'dpp_jkn', 'dpp_bp_jamsostek', 'cabang_bpjs', 'tanggal_berhenti', 'tanggal_lahir',
                    'ktp', 'nik_ktp', 'no_ketenagakerjaan', 'jkn', 'cabang', 'penempatan', 'grup', 'posisi', 'group', 'pekerjaan'] as $column) {
                    $table->string($column)->nullable();
                }
                $table->boolean('is_special_case')->default(false);
            });
        }
        DB::table('karyawans')->insert(['id' => 1, 'nama_lengkap' => 'Master Terbaru', 'dpp_jkn' => 999]);
        DB::table('karyawan_tidak_tetaps')->insert(['id' => 1, 'nama_lengkap' => 'Tidak Tetap Lain']);
        foreach (['changed', 'stopped', 'deleted'] as $state) {
            if ($state === 'stopped') {
                DB::table('karyawans')->where('id', 1)->update(['tanggal_berhenti' => '2026-12-01']);
            }
            if ($state === 'deleted') {
                DB::table('karyawans')->delete();
            }
            $edit = $controller->edit($header)->getData();
            $employee = $edit['karyawans']->firstWhere('unique_id', 'Karyawan_1');
            $this->assertSame('Nama Lama', $employee['nama_lengkap']);
            $this->assertEquals(5500000, $employee['dpp_jkn']);
            $this->assertEmpty($employee['tanggal_berhenti'] ?? null);
            $this->assertNotNull($edit['karyawans']->firstWhere('unique_id', 'KaryawanTidakTetap_1'));
            $this->assertEquals(4, $edit['rumusBpjs'][0]['nilai']);
        }

        $this->assertSame('Nama Lama', $saved->karyawan_pranota->nama_lengkap);
    }

    public function test_refresh_adds_missing_employees_once_and_preserves_paid_details(): void
    {
        $this->createPranotaSchema();
        Schema::create('pembayaran_pranota_bpjs', function (Blueprint $table) {
            $table->id();
            $table->softDeletes();
        });
        Schema::create('pembayaran_pranota_bpjs_items', function (Blueprint $table) {
            $table->unsignedBigInteger('pranota_bpjs_header_id');
            $table->unsignedBigInteger('pembayaran_pranota_bpjs_id');
            $table->decimal('subtotal', 18, 2);
        });
        $detail = [
            'karyawan_id' => 1, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'bpjs_kesehatan' => 100, 'no_voucher' => 'KEEP',
            'snapshot_karyawan' => ['unique_id' => 'Karyawan_1', 'nama_lengkap' => 'Lama'],
            'ringkasan_bpjs' => array_fill_keys(['ppu', 'bpu', 'jkn', 'kary_jht', 'kary_jkn', 'pt', 'non_kary'], 0),
        ];
        $payload = ['tanggal_pranota' => '2026-11-12', 'periode_bulan' => 11, 'periode_tahun' => 2026,
            'snapshot_rumus_json' => '[]', 'details_json' => json_encode([$detail])];
        $controller = new PranotaBpjsController;
        $controller->store(Request::create('/', 'POST', $payload));
        $header = PranotaBpjsHeader::firstOrFail();
        $saved = $header->details()->firstOrFail();
        $header->update(['status' => 'paid']);
        DB::table('pembayaran_pranota_bpjs')->insert(['id' => 1]);
        DB::table('pembayaran_pranota_bpjs_items')->insert(['pranota_bpjs_header_id' => $header->id, 'pembayaran_pranota_bpjs_id' => 1, 'subtotal' => 100]);
        $new = $detail;
        $new['tipe_karyawan'] = \App\Models\KaryawanTidakTetap::class;
        $new['bpjs_kesehatan'] = 50;
        $new['snapshot_karyawan']['unique_id'] = 'KaryawanTidakTetap_1';
        $detail['bpjs_kesehatan'] = 999;
        $payload['details_json'] = json_encode([$detail, $new, $new]);
        foreach (range(1, 2) as $attempt) {
            $response = $controller->storeRefresh(Request::create('/', 'POST', $payload), $header);
            $this->assertFalse(session()->has('error'), (string) session('error'));
            $header->refresh();
            $this->assertEquals(2, $header->total_karyawan);
            $this->assertSame(2, $header->details()->count());
            $this->assertSame('150.00', $header->grand_total);
            $this->assertSame('partial', $header->status);
            $this->assertSame('100.00', $saved->fresh()->total);
            $this->assertSame('KEEP', $saved->fresh()->no_voucher);
            $this->assertEquals(100, $header->pembayaran()->sum('pembayaran_pranota_bpjs_items.subtotal'));
        }
    }

    private function createPranotaSchema(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('pranota_bpjs_headers', function (Blueprint $table) {
            $table->id();
            foreach (['nomor_pranota', 'tanggal_pranota', 'periode_bulan', 'periode_tahun', 'keterangan', 'status', 'created_by', 'updated_by'] as $column) {
                $table->string($column)->nullable();
            }
            foreach (['total_bpjs_kesehatan', 'total_bpjs_ketenagakerjaan', 'grand_total', 'total_karyawan'] as $column) {
                $table->decimal($column, 18, 2)->default(0);
            }
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('pranota_bpjs_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pranota_bpjs_header_id');
            $table->unsignedBigInteger('karyawan_id');
            $table->string('tipe_karyawan');
            foreach (['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'jht_biaya', 'jht_hutang', 'jkk_tunjangan', 'jkm_tunjangan', 'jp_biaya', 'jp_hutang', 'total'] as $column) {
                $table->decimal($column, 18, 2)->default(0);
            }
            $table->timestamps();
        });
        (require database_path('migrations/2026_10_28_160000_add_rincian_bpjs_to_pranota_bpjs_details_table.php'))->up();
        (require database_path('migrations/2026_10_28_170000_add_tunjangan_manual_to_pranota_bpjs_details_table.php'))->up();
        (require database_path('migrations/2026_10_29_100000_add_no_voucher_to_pranota_bpjs_details_table.php'))->up();
        (require database_path('migrations/2026_10_30_100000_add_snapshots_to_pranota_bpjs_tables.php'))->up();
    }
}
