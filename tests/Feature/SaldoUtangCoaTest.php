<?php

namespace Tests\Feature;

use App\Http\Controllers\SaldoUtangSupirController;
use App\Models\RiwayatUtangKaryawan;
use App\Models\SaldoUtangKaryawan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaldoUtangCoaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->string('nama_panggilan')->nullable();
            $table->string('nik')->nullable();
            $table->string('nama_bank')->nullable();
            $table->string('akun_bank')->nullable();
            $table->softDeletes();
        });
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_akun');
            $table->string('nama_akun');
            $table->string('tipe_akun');
            $table->decimal('saldo', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('coa_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coa_id');
            $table->date('tanggal_transaksi');
            $table->string('nomor_referensi');
            $table->string('nomor_accurate')->nullable();
            $table->unsignedBigInteger('akun_coa_id')->nullable();
            $table->text('memo')->nullable();
            $table->string('jenis_transaksi');
            $table->text('keterangan')->nullable();
            foreach (['debit', 'kredit', 'saldo'] as $column) {
                $table->decimal($column, 15, 2)->default(0);
            }
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'auditable_id'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['user_name', 'auditable_type', 'action', 'module', 'description', 'old_values', 'new_values', 'ip_address', 'user_agent', 'url'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        (require database_path('migrations/2026_06_27_090052_create_saldo_utang_supirs_tables.php'))->up();
        Schema::rename('saldo_utang_supirs', 'saldo_utang_karyawans');
        Schema::rename('riwayat_utang_supirs', 'riwayat_utang_karyawans');
        (require database_path('migrations/2026_11_14_100000_add_coa_details_to_riwayat_utang_karyawans.php'))->up();
        (require database_path('migrations/2026_11_16_120000_add_employee_bank_to_riwayat_utang_karyawans.php'))->up();
        (require database_path('migrations/2026_12_10_000004_add_nomor_accurate_to_riwayat_utang_karyawans.php'))->up();
        DB::table('karyawans')->insert(['id' => 1, 'nama_lengkap' => 'Karyawan Uji', 'nik' => '001', 'nama_bank' => 'Bank Master', 'akun_bank' => '00012345']);
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nomor_akun' => '1102.017', 'nama_akun' => 'Bank Uji', 'tipe_akun' => 'Kas/Bank'],
            ['id' => 2, 'nomor_akun' => '1101', 'nama_akun' => 'Piutang Karyawan', 'tipe_akun' => 'Aset'],
            ['id' => 3, 'nomor_akun' => '1102', 'nama_akun' => 'Piutang Lain', 'tipe_akun' => 'Aset'],
        ]);
    }

    private function payload(): array
    {
        return ['karyawan_id' => 1, 'tanggal' => '2026-11-14', 'tipe' => 'penambahan',
            'nominal' => 999, 'referensi' => 'Kasbon', 'nomor_accurate' => 'ACC-UTG-001', 'bank_coa_id' => 1,
            'nama_bank_karyawan' => 'BCA Karyawan', 'no_rekening_karyawan' => '0012345678',
            'rincian_coa' => [2 => ['coa_id' => 2, 'nominal' => 100000.25, 'memo' => 'Memo pertama'], 5 => ['coa_id' => 3, 'nominal' => 49999.75, 'memo' => 'Memo kedua']]];
    }

    public function test_multiple_accounts_and_memos_are_saved_with_the_balance_and_shown_in_history(): void
    {
        $controller = new SaldoUtangSupirController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $this->assertFalse(session()->has('error'), (string) session('error'));
        $entry = RiwayatUtangKaryawan::firstOrFail();
        $this->assertSame('ACC-UTG-001', $entry->nomor_accurate);
        $this->assertEquals(1, $entry->bank_coa_id);
        $this->assertSame('BCA Karyawan', $entry->nama_bank_karyawan);
        $this->assertSame('0012345678', $entry->no_rekening_karyawan);
        $this->assertSame('Bank Uji', $entry->bankCoa->nama_akun);
        $this->assertSame(['Memo pertama', 'Memo kedua'], array_column($entry->rincian_coa, 'memo'));
        $this->assertSame([2, 3], array_column($entry->rincian_coa, 'coa_id'));
        $this->assertSame([100000.25, 49999.75], array_column($entry->rincian_coa, 'nominal'));
        $this->assertSame('150000.00', $entry->nominal);
        $this->assertEquals(150000, SaldoUtangKaryawan::firstOrFail()->saldo);
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/saldo-utang-karyawan/show.blade.php')));
        $html = Blade::render($source."\n@yield('content')", $controller->show(1)->getData());
        foreach (['ACC-UTG-001', 'Bank Uji', 'Piutang Karyawan', 'Memo pertama', 'Memo kedua', 'BCA Karyawan', '0012345678'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $payload = $this->payload();
        $payload['tipe'] = 'pengurangan';
        unset($payload['nominal']);
        $payload['rincian_coa'][2]['nominal'] = 20000.25;
        $payload['rincian_coa'][5]['nominal'] = 29999.75;
        $controller->store(Request::create('/', 'POST', $payload));
        $this->assertEquals(100000, SaldoUtangKaryawan::firstOrFail()->saldo);
    }

    public function test_invalid_bank_or_account_and_missing_rows_do_not_change_balance(): void
    {
        foreach ([['nama_bank_karyawan' => null], ['no_rekening_karyawan' => null], ['bank_coa_id' => 2], ['rincian_coa' => []], ['rincian_coa' => [['coa_id' => 999, 'nominal' => 1]]], ['rincian_coa' => [['coa_id' => 2, 'nominal' => 1, 'memo' => str_repeat('x', 1001)]]],
            ['rincian_coa' => [['coa_id' => 2]]], ['rincian_coa' => [['coa_id' => 2, 'nominal' => 0]]],
            ['rincian_coa' => [['coa_id' => 2, 'nominal' => -1]]], ['rincian_coa' => [['coa_id' => 2, 'nominal' => '1.234']]],
            ['rincian_coa' => [['coa_id' => 2, 'nominal' => 9999999999999], ['coa_id' => 3, 'nominal' => 2]]]] as $invalid) {
            try {
                (new SaldoUtangSupirController)->store(Request::create('/', 'POST', array_replace($this->payload(), $invalid)));
                $this->fail('Invalid account data must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, SaldoUtangKaryawan::count());
        $this->assertSame(0, RiwayatUtangKaryawan::count());
    }

    public function test_print_pranota_contains_saved_transaction_and_coa_details(): void
    {
        $controller = new SaldoUtangSupirController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $entry = RiwayatUtangKaryawan::firstOrFail();
        $html = $controller->print(\App\Models\Karyawan::findOrFail(1), $entry->id)->render();
        foreach (['ACC-UTG-001', 'Pranota Utang Karyawan', 'Karyawan Uji', 'Bank Uji', 'Piutang Karyawan', 'Memo pertama',
            '150.000,00', 'BCA Karyawan', '0012345678', 'size: A4 portrait', 'window.print()'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Saldo Utang Saat Ini', $html);
        // The print route must not permit printing another employee's transaction under this employee.
        $entry->update(['karyawan_id' => 2]);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $controller->print(\App\Models\Karyawan::findOrFail(1), $entry->id);
    }

    public function test_create_form_lists_bank_accounts_and_renders_dynamic_coa_rows(): void
    {
        $data = (new SaldoUtangSupirController)->create()->getData();
        $data['errors'] = new \Illuminate\Support\ViewErrorBag;
        $this->assertSame([1], $data['bankAccounts']->pluck('id')->values()->all());
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/saldo-utang-karyawan/create.blade.php')));
        $html = Blade::render($source."\n@yield('content')", $data);
        foreach (['name="nomor_accurate"', 'bank_coa_id', 'rincian_coa[0][coa_id]', 'rincian_coa[0][nominal]', 'rincian_coa[0][memo]', 'Grand Total (Rupiah)', 'coa-row-template', 'Tambah Akun', 'Piutang Karyawan'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString('data-nama-bank="Bank Master"', $html);
        $this->assertStringContainsString('data-no-rekening="00012345"', $html);
    }

    public function test_accurate_number_is_required_before_balance_changes(): void
    {
        foreach ([null, '', '   ', str_repeat('x', 256)] as $value) {
            $data = $this->payload();
            $data['nomor_accurate'] = $value;
            try {
                (new SaldoUtangSupirController)->store(Request::create('/', 'POST', $data));
                $this->fail('Nomor Accurate kosong/tidak valid harus ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('nomor_accurate', $e->errors());
            }
        }
        $this->assertDatabaseCount('saldo_utang_karyawans', 0);
        $this->assertDatabaseCount('riwayat_utang_karyawans', 0);
    }

    public function test_index_search_finds_employee_by_transaction_accurate_number(): void
    {
        $controller = new SaldoUtangSupirController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $data = $controller->index(Request::create('/', 'GET', ['search' => 'ACC-UTG-001']))->getData();
        $this->assertSame(1, $data['karyawans']->total());
        $this->assertSame(1, $data['karyawans']->first()->id);
        $data = $controller->index(Request::create('/', 'GET', ['search' => 'NONEXISTENT']))->getData();
        $this->assertSame(0, $data['karyawans']->total());
    }

    public function test_bank_journal_and_kas_batam_report_follow_debt_direction(): void
    {
        Schema::create('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->unsignedBigInteger('akun_bank_id')->nullable();
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('pph_nominal', 15, 2)->default(0);
            $table->softDeletes();
        });
        $controller = new SaldoUtangSupirController;
        foreach (['penambahan', 'pengurangan'] as $type) {
            $data = $this->payload();
            $data['tipe'] = $type;
            $controller->store(Request::create('/', 'POST', $data));
            $this->assertFalse(session()->has('error'), (string) session('error'));
            $entry = RiwayatUtangKaryawan::latest('id')->firstOrFail();
            $ref = 'UTG-'.str_pad((string) $entry->id, 6, '0', STR_PAD_LEFT);
            $this->assertDatabaseHas('coa_transactions', [
                'coa_id' => 1, 'nomor_referensi' => $ref, 'nomor_accurate' => 'ACC-UTG-001',
                'debit' => $type === 'pengurangan' ? 150000 : 0,
                'kredit' => $type === 'penambahan' ? 150000 : 0,
            ]);
            $journals = DB::table('coa_transactions')->where('nomor_referensi', $ref)->get();
            $this->assertCount(3, $journals);
            $this->assertEquals($journals->sum('debit'), $journals->sum('kredit'));
        }
        $this->assertEquals(0, \App\Models\Coa::find(1)->saldo);
        $report = app(\App\Http\Controllers\Report\KasBatamController::class)->view(Request::create('/kas-batam/view'))->getData();
        $this->assertCount(2, $report['transactions']);
        $this->assertSame(['Piutang Karyawan', 'Piutang Lain'], array_column($report['transactions']->first()->rincian_akun_pembayaran, 'nama_akun'));
        $this->assertSame('Memo pertama', $report['transactions']->first()->rincian_akun_pembayaran[0]['memo']);
    }

    public function test_bank_cannot_be_its_own_counter_account(): void
    {
        $data = $this->payload();
        $data['rincian_coa'] = [['coa_id' => 1, 'nominal' => 100]];
        $this->expectException(ValidationException::class);
        (new SaldoUtangSupirController)->store(Request::create('/', 'POST', $data));
    }

    public function test_journal_uses_selected_bank_instead_of_default_kas_batam(): void
    {
        DB::table('akun_coa')->insert(['id' => 4, 'nomor_akun' => '1102.018', 'nama_akun' => 'Bank Lain', 'tipe_akun' => 'Kas/Bank']);
        $data = $this->payload();
        $data['bank_coa_id'] = 4;
        (new SaldoUtangSupirController)->store(Request::create('/', 'POST', $data));
        $this->assertFalse(session()->has('error'), (string) session('error'));
        $this->assertDatabaseHas('coa_transactions', ['coa_id' => 4, 'debit' => 0, 'kredit' => 150000]);
        $this->assertSame(0, DB::table('coa_transactions')->where('coa_id', 1)->count());
        $this->assertEquals(-150000, \App\Models\Coa::find(4)->saldo);
        $this->assertEquals(0, \App\Models\Coa::find(1)->saldo);
    }

    public function test_failed_journal_rolls_back_employee_and_bank_balances(): void
    {
        $journal = \Mockery::mock(\App\Services\CoaTransactionService::class)->makePartial();
        $journal->shouldReceive('recordTransaction')->once()->passthru();
        $journal->shouldReceive('recordTransaction')->once()->andReturnNull();
        $this->app->instance(\App\Services\CoaTransactionService::class, $journal);
        (new SaldoUtangSupirController)->store(Request::create('/', 'POST', $this->payload()));
        $this->assertTrue(session()->has('error'));
        $this->assertDatabaseCount('riwayat_utang_karyawans', 0);
        $this->assertDatabaseCount('saldo_utang_karyawans', 0);
        $this->assertDatabaseCount('coa_transactions', 0);
        $this->assertEquals(0, \App\Models\Coa::find(1)->saldo);
    }

    public function test_edit_replaces_journals_and_updates_debt_direction_and_selected_bank(): void
    {
        $controller = new SaldoUtangSupirController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $entry = RiwayatUtangKaryawan::firstOrFail();
        $employee = \App\Models\Karyawan::findOrFail(1);
        $edit = $controller->editTransaction($employee, $entry->id)->getData();
        $edit['errors'] = new \Illuminate\Support\ViewErrorBag;
        $source = str_replace("@extends('layouts.app')", '', file_get_contents(resource_path('views/saldo-utang-karyawan/create.blade.php')));
        $html = Blade::render($source."\n@yield('content')", $edit);
        foreach (['Simpan Perubahan', 'ACC-UTG-001', 'Memo pertama', 'BCA Karyawan', '0012345678', 'value="PUT"'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $unrelated = app(\App\Services\CoaTransactionService::class)->recordTransaction('Bank Uji', 777, 0, '2026-11-14', 'UTG-000001', 'Other Journal', 'Unrelated', 1);
        DB::table('akun_coa')->insert(['id' => 4, 'nomor_akun' => '1102.018', 'nama_akun' => 'Bank Baru', 'tipe_akun' => 'Kas/Bank']);
        $data = $this->payload();
        $data['tipe'] = 'pengurangan';
        $data['bank_coa_id'] = 4;
        $data['nomor_accurate'] = 'ACC-EDIT';
        $data['rincian_coa'] = [['coa_id' => 3, 'nominal' => 50000, 'memo' => 'Edited memo']];
        for ($run = 0; $run < 2; $run++) {
            $controller->updateTransaction(Request::create('/', 'PUT', $data), $employee, $entry->id);
            $this->assertFalse(session()->has('error'), (string) session('error'));
            $this->assertDatabaseCount('riwayat_utang_karyawans', 1);
            $this->assertDatabaseCount('coa_transactions', 3);
            $this->assertDatabaseHas('coa_transactions', ['id' => $unrelated->id, 'jenis_transaksi' => 'Other Journal']);
            $this->assertSame('ACC-EDIT', $entry->fresh()->nomor_accurate);
            $this->assertEquals(-50000, SaldoUtangKaryawan::firstOrFail()->saldo);
            $this->assertEquals(777, \App\Models\Coa::find(1)->saldo);
            $this->assertEquals(50000, \App\Models\Coa::find(4)->saldo);
            $this->assertEquals(0, \App\Models\Coa::find(2)->saldo);
            $this->assertEquals(-50000, \App\Models\Coa::find(3)->saldo);
        }
    }

    public function test_failed_edit_restores_old_history_balances_and_journals(): void
    {
        $controller = new SaldoUtangSupirController;
        $controller->store(Request::create('/', 'POST', $this->payload()));
        $entry = RiwayatUtangKaryawan::firstOrFail();
        $originalIds = DB::table('coa_transactions')->orderBy('id')->pluck('id')->all();
        $journal = \Mockery::mock(\App\Services\CoaTransactionService::class);
        $journal->shouldReceive('recordTransaction')->once()->andReturnNull();
        $this->app->instance(\App\Services\CoaTransactionService::class, $journal);
        $data = $this->payload();
        $data['rincian_coa'] = [['coa_id' => 2, 'nominal' => 100]];
        $controller->updateTransaction(Request::create('/', 'PUT', $data), \App\Models\Karyawan::findOrFail(1), $entry->id);
        $this->assertTrue(session()->has('error'));
        $this->assertSame($originalIds, DB::table('coa_transactions')->orderBy('id')->pluck('id')->all());
        $this->assertSame('150000.00', $entry->fresh()->nominal);
        $this->assertEquals(150000, SaldoUtangKaryawan::firstOrFail()->saldo);
        $this->assertEquals(-150000, \App\Models\Coa::find(1)->saldo);
    }

    public function test_legacy_transaction_without_journals_can_be_corrected(): void
    {
        $entry = RiwayatUtangKaryawan::create(['karyawan_id' => 1, 'tanggal' => '2026-11-14', 'tipe' => 'penambahan', 'nominal' => 3000000, 'referensi' => 'Pinjaman Lama']);
        SaldoUtangKaryawan::create(['karyawan_id' => 1, 'saldo' => 3000000]);
        (new SaldoUtangSupirController)->updateTransaction(Request::create('/', 'PUT', $this->payload()), \App\Models\Karyawan::findOrFail(1), $entry->id);
        $this->assertFalse(session()->has('error'), (string) session('error'));
        $this->assertEquals(150000, SaldoUtangKaryawan::firstOrFail()->saldo);
        $this->assertEquals(-150000, \App\Models\Coa::find(1)->saldo);
        $this->assertDatabaseCount('coa_transactions', 3);
    }

    public function test_edit_is_scoped_to_employee_and_routes_require_transaction_permission(): void
    {
        foreach (['edit', 'update'] as $action) {
            $route = app('router')->getRoutes()->getByName('saldo-utang-karyawan.transaksi.'.$action);
            $this->assertContains('can:saldo-utang-karyawan-create', $route->gatherMiddleware());
        }
        (new SaldoUtangSupirController)->store(Request::create('/', 'POST', $this->payload()));
        $entry = RiwayatUtangKaryawan::firstOrFail();
        $entry->update(['karyawan_id' => 2]);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new SaldoUtangSupirController)->editTransaction(\App\Models\Karyawan::findOrFail(1), $entry->id);
    }
}
