<?php

namespace Tests\Feature;

use App\Exports\KasTruckExport;
use App\Http\Controllers\Report\KasBatamController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KasBatamReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_akun');
            $table->string('nama_akun');
            $table->decimal('saldo', 15, 2)->default(0);
            $table->timestamps();
        });
        Schema::create('coa_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('coa_id');
            $table->date('tanggal_transaksi');
            $table->string('nomor_referensi')->nullable();
            $table->string('jenis_transaksi');
            $table->text('keterangan')->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
            $table->decimal('saldo', 15, 2)->default(0);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_08_000005_add_topup_details_to_coa_transactions.php'))->up();
        (require database_path('migrations/2026_12_08_000006_add_paired_transaction_to_coa_transactions.php'))->up();
        Schema::create('pembayaran_aktivitas_lains', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->unsignedBigInteger('akun_bank_id');
            $table->decimal('pph_nominal', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->softDeletes();
        });
        Schema::create('pembayaran_aktivitas_atbs', function (Blueprint $table) {
            $table->id();
            $table->string('nomor');
            $table->string('nomor_accurate');
            $table->unsignedBigInteger('akun_coa_id');
        });
        DB::table('akun_coa')->insert([
            ['id' => 1, 'nomor_akun' => '1102.017', 'nama_akun' => 'Bank BCA Batam dengan nama berbeda'],
            ['id' => 2, 'nomor_akun' => '1102.999', 'nama_akun' => 'Bank BCA Batam - 168 0579 888'],
            ['id' => 3, 'nomor_akun' => '5101', 'nama_akun' => 'Biaya Pelindo'],
        ]);
    }

    private function transaction(int $account, string $date, ?string $reference, float $debit, float $credit, string $type = 'Pembayaran Aktivitas ATB'): int
    {
        return DB::table('coa_transactions')->insertGetId([
            'coa_id' => $account, 'tanggal_transaksi' => $date, 'nomor_referensi' => $reference,
            'jenis_transaksi' => $type, 'keterangan' => $type, 'debit' => $debit, 'kredit' => $credit,
        ]);
    }

    public function test_report_and_export_include_only_the_batam_account_across_payment_types(): void
    {
        $this->transaction(1, '2026-11-30', 'OPEN', 1000000, 0);
        $this->transaction(1, '2026-12-01', 'ATB-1', 0, 150000);
        $this->transaction(1, '2026-12-02', 'UJ-1', 0, 200000, 'Pembayaran Pranota Uang Jalan Batam');
        $this->transaction(1, '2026-12-03', null, 50000, 0, 'Debit');
        $this->transaction(1, '2027-01-01', 'FUTURE', 0, 900000);
        $otherId = $this->transaction(2, '2026-12-01', 'OTHER', 0, 999999);
        DB::table('pembayaran_aktivitas_atbs')->insert(['nomor' => 'ATB-1', 'nomor_accurate' => 'ACC-ATB', 'akun_coa_id' => 3]);
        $request = Request::create('/', 'GET', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
        $data = app(KasBatamController::class)->view($request)->getData();
        $this->assertSame(1, $data['akunCoa']->id);
        $this->assertCount(3, $data['transactions']);
        $this->assertEquals(1000000, $data['saldoAwal']);
        $this->assertEquals(50000, $data['totalDebit']);
        $this->assertEquals(350000, $data['totalKredit']);
        $this->assertEquals(700000, $data['saldoAkhir']);
        $atb = $data['transactions']->firstWhere('nomor_referensi', 'ATB-1');
        $this->assertSame('ACC-ATB', $atb->nomor_accurate);
        $this->assertSame('Biaya Pelindo', $atb->akun_pembayaran);
        $this->assertSame('report.kas-batam', $data['routePrefix']);
        $rows = (new KasTruckExport($data))->array();
        $this->assertSame(['Laporan Kas Batam'], $rows[0]);
        $this->assertEquals(700000, $rows[array_key_last($rows)][6]);

        try {
            app(KasBatamController::class)->swap($otherId);
            $this->fail('Transactions belonging to another account must not be changed.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->assertEquals(999999, DB::table('coa_transactions')->where('id', $otherId)->value('kredit'));
        }
    }

    public function test_search_and_missing_account_are_handled(): void
    {
        $this->transaction(1, '2026-12-01', 'MATCH', 0, 100);
        $this->transaction(1, '2026-12-02', 'OTHER', 0, 200);
        $controller = app(KasBatamController::class);
        $data = $controller->view(Request::create('/', 'GET', ['search' => 'MATCH']))->getData();
        $this->assertCount(1, $data['transactions']);
        DB::table('akun_coa')->where('id', 1)->delete();
        $data = $controller->view(Request::create('/'))->getData();
        $this->assertNull($data['akunCoa']);
        $this->assertCount(0, $data['transactions']);
    }

    private function topupData(): array
    {
        return [
            'tanggal' => '2026-12-08', 'nominal' => '5000000.25',
            'nomor_accurate' => 'ACC-TOPUP-01', 'no_referensi' => 'REF-BANK',
            'akun_coa_id' => 3, 'memo' => 'Mutasi dana kantor', 'keterangan' => 'Top up saldo Batam',
        ];
    }

    public function test_topup_saves_accurate_account_and_memo_and_displays_in_report_and_export(): void
    {
        \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $this->topupData())));
        $row = DB::table('coa_transactions')->first();
        $this->assertSame(1, $row->coa_id);
        $this->assertSame('ACC-TOPUP-01', $row->nomor_accurate);
        $this->assertSame(3, $row->akun_coa_id);
        $this->assertSame('Mutasi dana kantor', $row->memo);
        $this->assertEquals(5000000.25, $row->debit);
        $this->assertEquals(0, $row->kredit);
        $credit = DB::table('coa_transactions')->where('id', $row->paired_transaction_id)->first();
        $this->assertSame(3, $credit->coa_id);
        $this->assertEquals(5000000.25, $credit->kredit);
        $this->assertEquals(0, $credit->debit);
        $this->assertSame($row->id, $credit->paired_transaction_id);
        $this->assertSame('ACC-TOPUP-01', $credit->nomor_accurate);
        $this->assertSame('Mutasi dana kantor', $credit->memo);
        $this->assertEquals(5000000.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(-5000000.25, DB::table('akun_coa')->where('id', 3)->value('saldo'));
        $this->assertEquals(DB::table('coa_transactions')->sum('debit'), DB::table('coa_transactions')->sum('kredit'));
        $data = app(KasBatamController::class)->view(Request::create('/'))->getData();
        $trx = $data['transactions']->first();
        $this->assertSame('ACC-TOPUP-01', $trx->nomor_accurate);
        $this->assertSame('Biaya Pelindo', $trx->akun_pembayaran);
        $this->assertSame('Mutasi dana kantor', $trx->rincian_akun_pembayaran[0]['memo']);
        $this->assertFalse($data['topupAccounts']->contains('id', 1));
        $rows = (new KasTruckExport($data))->array();
        $this->assertSame('ACC-TOPUP-01', $rows[4][1]);
        $this->assertStringContainsString('Mutasi dana kantor', $rows[4][3]);
        $this->assertEquals(5000000.25, $data['saldoAkhir']);
    }

    public function test_topups_with_same_reference_keep_their_own_accurate_account_and_memo(): void
    {
        foreach ([['ACC-A', 2, 'Memo A'], ['ACC-B', 3, 'Memo B']] as [$accurate, $account, $memo]) {
            $payload = array_replace($this->topupData(), ['no_referensi' => 'SAME', 'nomor_accurate' => $accurate, 'akun_coa_id' => $account, 'memo' => $memo]);
            \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $payload)));
        }
        $controller = app(KasBatamController::class);
        $data = $controller->view(Request::create('/'))->getData();
        $this->assertCount(2, $data['transactions']);
        foreach (['ACC-A' => 'Memo A', 'ACC-B' => 'Memo B'] as $accurate => $memo) {
            $this->assertSame($memo, $data['transactions']->firstWhere('nomor_accurate', $accurate)->rincian_akun_pembayaran[0]['memo']);
        }
        $this->assertCount(1, $controller->view(Request::create('/', 'GET', ['search' => 'ACC-B']))->getData()['transactions']);
        $this->assertCount(1, $controller->view(Request::create('/', 'GET', ['search' => 'Memo A']))->getData()['transactions']);
    }

    public function test_topup_rejects_invalid_account_and_oversized_metadata(): void
    {
        foreach ([
            ['akun_coa_id' => 1], ['akun_coa_id' => 999], ['akun_coa_id' => null],
            ['nomor_accurate' => str_repeat('x', 256)], ['memo' => str_repeat('x', 256)],
            ['no_referensi' => str_repeat('x', 256)], ['nominal' => -1], ['nominal' => '1.001'],
        ] as $changes) {
            try {
                app(KasBatamController::class)->topup(Request::create('/', 'POST', array_replace($this->topupData(), $changes)));
                $this->fail('Expected invalid top-up payload to be rejected.');
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame(0, DB::table('coa_transactions')->count());
    }

    public function test_accurate_and_memo_are_optional_and_topup_always_uses_batam_bank(): void
    {
        $payload = array_replace($this->topupData(), ['nomor_accurate' => null, 'memo' => null, 'coa_id' => 2]);
        \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $payload)));
        $this->assertNull(DB::table('coa_transactions')->value('nomor_accurate'));
        $this->assertNull(DB::table('coa_transactions')->value('memo'));
        $this->assertSame(1, DB::table('coa_transactions')->value('coa_id'));
    }

    public function test_failed_credit_rolls_back_debit_and_both_account_balances(): void
    {
        $this->partialMock(\App\Services\CoaTransactionService::class)->shouldReceive('recordTransaction')
            ->withArgs(fn (...$args) => $args[7] === 3)->once()->andReturn(null);
        $response = \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $this->topupData())));
        $this->assertTrue($response->getSession()->has('error'));
        $this->assertSame(0, DB::table('coa_transactions')->count());
        $this->assertEquals(0, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(0, DB::table('akun_coa')->where('id', 3)->value('saldo'));
    }

    public function test_topup_swap_updates_both_journals_and_balances_without_touching_other_topups(): void
    {
        $controller = app(KasBatamController::class);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', $this->topupData())));
        $bank = DB::table('coa_transactions')->where('coa_id', 1)->first();
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', array_replace($this->topupData(), ['nominal' => 100]))));
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->swap($bank->id));
        $this->assertEquals(5000000.25, DB::table('coa_transactions')->where('id', $bank->id)->value('kredit'));
        $this->assertEquals(5000000.25, DB::table('coa_transactions')->where('id', $bank->paired_transaction_id)->value('debit'));
        $this->assertEquals(-4999900.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(4999900.25, DB::table('akun_coa')->where('id', 3)->value('saldo'));
        $this->assertEquals(DB::table('coa_transactions')->sum('debit'), DB::table('coa_transactions')->sum('kredit'));
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->swap($bank->id));
        $this->assertEquals(5000100.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(-5000100.25, DB::table('akun_coa')->where('id', 3)->value('saldo'));
    }

    public function test_reference_is_generated_when_no_bank_reference_is_entered(): void
    {
        $payload = $this->topupData();
        $payload['no_referensi'] = null;
        \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $payload)));
        $entries = DB::table('coa_transactions')->get();
        $this->assertCount(2, $entries);
        $this->assertStringStartsWith('TOPUP-BTM-', $entries[0]->nomor_referensi);
        $this->assertSame($entries[0]->nomor_referensi, $entries[1]->nomor_referensi);
    }

    public function test_swap_from_source_account_report_keeps_both_topup_entries_balanced(): void
    {
        DB::table('akun_coa')->where('id', 2)->update(['nama_akun' => 'Bank BCA Trucking  - 168 2889 955']);
        $payload = array_replace($this->topupData(), ['akun_coa_id' => 2, 'nominal' => 100]);
        \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $payload)));
        $source = DB::table('coa_transactions')->where('coa_id', 2)->first();
        \App\Models\CoaTransaction::withoutEvents(fn () => app(\App\Http\Controllers\Report\KasTruckController::class)->swap($source->id));
        $this->assertEquals(-100, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(100, DB::table('akun_coa')->where('id', 2)->value('saldo'));
        $this->assertEquals(100, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(100, DB::table('coa_transactions')->sum('kredit'));
    }

    private function deleteRequest(string $username = 'kiky'): Request
    {
        $request = Request::create('/', 'DELETE');
        $request->setUserResolver(fn () => new \App\Models\User(['username' => $username]));

        return $request;
    }

    public function test_only_kiky_can_delete_topup_even_when_other_user_is_admin(): void
    {
        \App\Models\CoaTransaction::withoutEvents(fn () => app(KasBatamController::class)->topup(Request::create('/', 'POST', $this->topupData())));
        $id = DB::table('coa_transactions')->where('coa_id', 1)->value('id');
        foreach (['admin', 'staff'] as $username) {
            try {
                app(KasBatamController::class)->destroyTopup($this->deleteRequest($username), $id);
                $this->fail('Only kiky may delete top-ups.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertEquals(5000000.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
    }

    public function test_delete_topup_removes_exact_pair_and_restores_balances_with_duplicate_references(): void
    {
        $controller = app(KasBatamController::class);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', $this->topupData())));
        $id = DB::table('coa_transactions')->where('coa_id', 1)->value('id');
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', array_replace($this->topupData(), ['nominal' => 100]))));
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->destroyTopup($this->deleteRequest(), $id));
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertNull(DB::table('coa_transactions')->where('id', $id)->first());
        $this->assertEquals(100, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(-100, DB::table('akun_coa')->where('id', 3)->value('saldo'));
        $this->assertEquals(100, DB::table('coa_transactions')->sum('debit'));
        $this->assertEquals(100, DB::table('coa_transactions')->sum('kredit'));
    }

    public function test_delete_reversed_topup_restores_both_accounts(): void
    {
        $controller = app(KasBatamController::class);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', $this->topupData())));
        $id = DB::table('coa_transactions')->where('coa_id', 1)->value('id');
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->swap($id));
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->destroyTopup($this->deleteRequest(), $id));
        $this->assertSame(0, DB::table('coa_transactions')->count());
        $this->assertEquals(0, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(0, DB::table('akun_coa')->where('id', 3)->value('saldo'));
    }

    public function test_legacy_topup_can_be_deleted_without_reversing_unapplied_master_balance(): void
    {
        $id = $this->transaction(1, '2026-12-01', 'BCB26 1200001', 50000000, 0, 'Debit');
        DB::table('coa_transactions')->where('id', $id)->update(['keterangan' => 'TERIMA TRANSFERAN TOP UP DARI EBK JAKARTA']);
        $controller = app(KasBatamController::class);
        $this->assertTrue($controller->view(Request::create('/'))->getData()['transactions']->first()->can_delete_topup);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->destroyTopup($this->deleteRequest(), $id));
        $this->assertSame(0, DB::table('coa_transactions')->count());
        $this->assertEquals(0, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(0, $controller->view(Request::create('/'))->getData()['saldoAkhir']);
    }

    public function test_delete_rejects_payments_starting_balances_and_other_bank_accounts(): void
    {
        foreach ([
            [1, 'Pembayaran Aktivitas ATB', 'Pembayaran vendor', 422],
            [1, 'Debit', 'Penyesuaian Saldo Sebelum Periode', 422],
            [1, 'Debit', 'Mutasi lain', 422],
            [2, 'Debit', 'Top up bank lain', 404],
        ] as [$account, $type, $description, $status]) {
            $id = $this->transaction($account, '2026-12-01', 'REF', 100, 0, $type);
            DB::table('coa_transactions')->where('id', $id)->update(['keterangan' => $description]);
            try {
                app(KasBatamController::class)->destroyTopup($this->deleteRequest(), $id);
                $this->fail('Expected non-top-up or other bank transaction to be rejected.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                $this->assertSame($status, $e->getStatusCode());
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                $this->assertSame(404, $status);
            }
            $this->assertNotNull(DB::table('coa_transactions')->where('id', $id)->first());
        }
    }

    public function test_unbalanced_topup_pair_cannot_be_deleted(): void
    {
        $controller = app(KasBatamController::class);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', $this->topupData())));
        $bank = DB::table('coa_transactions')->where('coa_id', 1)->first();
        DB::table('coa_transactions')->where('id', $bank->paired_transaction_id)->update(['kredit' => 1]);
        try {
            \App\Models\CoaTransaction::withoutEvents(fn () => $controller->destroyTopup($this->deleteRequest(), $bank->id));
            $this->fail('Expected corrupted journal pair to be rejected.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('topup', $e->errors());
        }
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertEquals(5000000.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
    }

    public function test_delete_button_is_rendered_only_for_kiky_on_batam_topups(): void
    {
        $template = file_get_contents(resource_path('views/report/kas-truck/index.blade.php'));
        preg_match('/@if\(\$routePrefix === \'report\.kas-batam\'[\s\S]*?@endif/', $template, $matches);
        $this->assertNotEmpty($matches);
        $viewer = null;
        \Illuminate\Support\Facades\Auth::shouldReceive('user')->andReturnUsing(function () use (&$viewer) {
            return $viewer;
        });
        foreach ([['kiky', 'report.kas-batam', true], ['admin', 'report.kas-batam', false], ['staff', 'report.kas-batam', false], ['kiky', 'report.kas-truck', false]] as [$username, $prefix, $visible]) {
            $viewer = new \App\Models\User(['username' => $username]);
            $trx = new \App\Models\CoaTransaction(['nomor_referensi' => 'TOPUP']);
            $trx->id = 1;
            $trx->can_delete_topup = true;
            $html = \Illuminate\Support\Facades\Blade::render($matches[0], ['routePrefix' => $prefix, 'trx' => $trx]);
            $this->assertSame($visible, str_contains($html, 'Hapus Top Up'), $username.' '.$prefix);
        }
        $route = app('router')->getRoutes()->getByName('report.kas-batam.topup.destroy');
        $this->assertSame(['DELETE'], $route->methods());
    }

    public function test_delete_failure_rolls_back_removed_journal_and_balance_reversal(): void
    {
        $controller = app(KasBatamController::class);
        \App\Models\CoaTransaction::withoutEvents(fn () => $controller->topup(Request::create('/', 'POST', $this->topupData())));
        $id = DB::table('coa_transactions')->where('coa_id', 1)->value('id');
        $dispatcher = \Illuminate\Database\Eloquent\Model::getEventDispatcher();
        \Illuminate\Database\Eloquent\Model::setEventDispatcher(new \Illuminate\Events\Dispatcher);
        try {
            \App\Models\CoaTransaction::deleting(function ($journal) {
                if ($journal->coa_id === 3) {
                    throw new \RuntimeException('Simulated second journal deletion failure');
                }
            });
            $response = $controller->destroyTopup($this->deleteRequest(), $id);
            $this->assertTrue($response->getSession()->has('error'));
        } finally {
            \Illuminate\Database\Eloquent\Model::setEventDispatcher($dispatcher);
        }
        $this->assertSame(2, DB::table('coa_transactions')->count());
        $this->assertEquals(5000000.25, DB::table('akun_coa')->where('id', 1)->value('saldo'));
        $this->assertEquals(-5000000.25, DB::table('akun_coa')->where('id', 3)->value('saldo'));
    }
}
