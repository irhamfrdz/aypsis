<?php

namespace Tests\Feature;

use App\Http\Controllers\MasterKartuBensinBatamController;
use App\Http\Controllers\BiayaBensinController;
use App\Models\BiayaBensin;
use App\Models\MasterKartuBensinBatam;
use App\Services\BiayaBensinCardService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BiayaBensinCardAdjustmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');

        Schema::create('master_kartu_bensin_batams', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kartu')->unique();
            $table->string('nama_kartu');
            $table->string('provider');
            $table->string('status');
            $table->decimal('saldo', 15, 2);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        Schema::create('master_kartu_bensin_batam_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('master_kartu_bensin_batam_id');
            $table->string('nomor_transaksi')->nullable();
            $table->dateTime('tanggal');
            $table->string('tipe');
            $table->decimal('nominal', 15, 2);
            $table->decimal('saldo_sebelum', 15, 2);
            $table->decimal('saldo_sesudah', 15, 2);
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->string('action');
            $table->unsignedBigInteger('user_id')->nullable();
            foreach (['user_name', 'module', 'description', 'old_values', 'ip_address', 'user_agent', 'url'] as $column) {
                $table->text($column)->nullable();
            }
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        // nomor_transaksi is deliberately absent: it is an accessor on BiayaBensin.
        Schema::create('biaya_bensin', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kartu')->nullable();
        });
    }

    public function test_history_delete_removes_linked_expense_and_rebases_balance_once(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => 'LINKED']);
        $card = $this->card('LINKED', 60000);
        $history = $this->history($card, 'BBS-000014', 'berkurang', 30000, 100000, 70000);
        $later = $this->history($card, 'BBS-000015', 'berkurang', 10000, 70000, 60000);

        MasterKartuBensinBatam::withoutEvents(fn () =>
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $history->id)
        );
        $this->assertDatabaseMissing('biaya_bensin', ['id' => 14]);
        $this->assertDatabaseMissing('master_kartu_bensin_batam_histories', ['id' => $history->id]);
        $this->assertSame('90000.00', $card->fresh()->saldo);
        $this->assertSame('100000.00', $later->fresh()->saldo_sebelum);
        $this->assertSame('90000.00', $later->fresh()->saldo_sesudah);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => BiayaBensin::class, 'auditable_id' => 14, 'action' => 'deleted']);
    }

    public function test_history_delete_rolls_back_when_balance_is_inconsistent(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => 'BROKEN']);
        $card = $this->card('BROKEN', 60000);
        $history = $this->history($card, 'BBS-000014', 'berkurang', 30000, 100000, 70000);
        try {
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $history->id);
            $this->fail('An inconsistent card balance must prevent deletion.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('tidak cocok', $e->getMessage());
        }
        $this->assertDatabaseHas('biaya_bensin', ['id' => 14]);
        $this->assertDatabaseHas('master_kartu_bensin_batam_histories', ['id' => $history->id]);
        $this->assertSame('60000.00', $card->fresh()->saldo);
    }

    public function test_expense_page_uses_the_same_deletion_and_restores_card_balance(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => 'DIRECT']);
        $card = $this->card('DIRECT', 70000);
        $this->history($card, 'BBS-000014', 'berkurang', 30000, 100000, 70000);
        $response = MasterKartuBensinBatam::withoutEvents(fn () =>
            (new BiayaBensinController)->destroy(\Illuminate\Http\Request::create('/biaya-bensin/14', 'DELETE'), '14')
        );
        $this->assertSame(route('biaya-bensin.index'), $response->getTargetUrl());
        $this->assertDatabaseMissing('biaya_bensin', ['id' => 14]);
        $this->assertSame(0, $card->histories()->count());
        $this->assertSame('100000.00', $card->fresh()->saldo);
    }

    public function test_history_deletion_uses_actual_card_when_saved_expense_card_differs(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => '20000063108']);
        $savedCard = $this->card('20000063108', 1000000);
        $actualCard = $this->card('20000095491', 300000);
        $history = $this->history($actualCard, 'BBS-000014', 'berkurang', 200000, 0, -200000);
        $later = $this->history($actualCard, null, 'bertambah', 500000, -200000, 300000);

        MasterKartuBensinBatam::withoutEvents(fn () =>
            (new MasterKartuBensinBatamController)->destroyHistory($actualCard->id, $history->id)
        );
        $this->assertDatabaseMissing('biaya_bensin', ['id' => 14]);
        $this->assertDatabaseMissing('master_kartu_bensin_batam_histories', ['id' => $history->id]);
        $this->assertSame('500000.00', $actualCard->fresh()->saldo);
        $this->assertSame('0.00', $later->fresh()->saldo_sebelum);
        $this->assertSame('500000.00', $later->fresh()->saldo_sesudah);
        $this->assertSame('1000000.00', $savedCard->fresh()->saldo);
    }

    public function test_deletion_removes_all_usage_and_reversals_after_a_card_change(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => 'NEW']);
        $old = $this->card('OLD', 500000);
        $current = $this->card('NEW', 240000);
        $history = $this->history($old, 'BBS-000014', 'berkurang', 200000, 500000, 300000);
        $this->history($old, 'BBS-000014', 'bertambah', 200000, 300000, 500000);
        $this->history($current, 'BBS-000014', 'berkurang', 250000, 500000, 250000);
        $unrelated = $this->history($current, 'BBS-000015', 'berkurang', 10000, 250000, 240000);

        MasterKartuBensinBatam::withoutEvents(fn () =>
            (new MasterKartuBensinBatamController)->destroyHistory($old->id, $history->id)
        );
        $this->assertDatabaseMissing('biaya_bensin', ['id' => 14]);
        $this->assertDatabaseMissing('master_kartu_bensin_batam_histories', ['nomor_transaksi' => 'BBS-000014']);
        $this->assertSame('500000.00', $old->fresh()->saldo);
        $this->assertSame('490000.00', $current->fresh()->saldo);
        $this->assertSame('500000.00', $unrelated->fresh()->saldo_sebelum);
    }

    public function test_error_on_second_card_rolls_back_deletion_on_first_card(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 14, 'nomor_kartu' => 'NEW']);
        $old = $this->card('OLD', 300000);
        $current = $this->card('NEW', 100000);
        $history = $this->history($old, 'BBS-000014', 'berkurang', 200000, 500000, 300000);
        $this->history($current, 'BBS-000014', 'berkurang', 250000, 500000, 250000);
        try {
            MasterKartuBensinBatam::withoutEvents(fn () =>
                (new MasterKartuBensinBatamController)->destroyHistory($old->id, $history->id)
            );
            $this->fail('Inconsistent balance on the second card must roll back the entire deletion.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('tidak cocok', $e->getMessage());
        }
        $this->assertDatabaseHas('biaya_bensin', ['id' => 14]);
        $this->assertSame(2, DB::table('master_kartu_bensin_batam_histories')->count());
        $this->assertSame('300000.00', $old->fresh()->saldo);
        $this->assertSame('100000.00', $current->fresh()->saldo);
    }

    public function test_orphaned_bbs_history_can_be_deleted_and_later_balances_are_rebased(): void
    {
        DB::table('biaya_bensin')->insert(['id' => 15]);
        $card = $this->card('ORPHAN', 60000);
        $history = $this->history($card, 'BBS-000014', 'berkurang', 30000, 100000, 70000);
        $later = $this->history($card, 'BBS-000015', 'berkurang', 10000, 70000, 60000);

        $response = MasterKartuBensinBatam::withoutEvents(fn () =>
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $history->id)
        );
        $this->assertSame(route('master-kartu-bensin-batam.history', $card->id), $response->getTargetUrl());
        $this->assertDatabaseMissing('master_kartu_bensin_batam_histories', ['id' => $history->id]);
        $this->assertSame('90000.00', $card->fresh()->saldo);
        $this->assertSame('100000.00', $later->fresh()->saldo_sebelum);
        $this->assertSame('90000.00', $later->fresh()->saldo_sesudah);
        $this->assertDatabaseHas('biaya_bensin', ['id' => 15]);
    }

    public function test_topup_deletion_recalculates_backdated_transactions_without_negative_balances(): void
    {
        $card = $this->card('BACKDATED', 150000);
        $topup = $this->history($card, null, 'bertambah', 100000, 0, 100000);
        $usage = $this->history($card, 'BBS-000999', 'berkurang', 50000, 100000, 50000);
        $backdated = $this->history($card, null, 'bertambah', 100000, 50000, 150000);
        $topup->update(['tanggal' => '2026-11-05']);
        $usage->update(['tanggal' => '2026-11-07']);
        $backdated->update(['tanggal' => '2026-11-01']);

        MasterKartuBensinBatam::withoutEvents(fn () =>
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $topup->id)
        );
        $this->assertDatabaseMissing('master_kartu_bensin_batam_histories', ['id' => $topup->id]);
        $this->assertSame('50000.00', $card->fresh()->saldo);
        $this->assertSame('0.00', $backdated->fresh()->saldo_sebelum);
        $this->assertSame('100000.00', $backdated->fresh()->saldo_sesudah);
        $this->assertSame('100000.00', $usage->fresh()->saldo_sebelum);
        $this->assertSame('50000.00', $usage->fresh()->saldo_sesudah);
    }

    public function test_topup_deletion_is_rejected_if_any_intermediate_balance_would_be_negative(): void
    {
        $card = $this->card('CORRECTION', 150000);
        $topup = $this->history($card, null, 'bertambah', 100000, 0, 100000);
        $usage = $this->history($card, 'BBS-000999', 'berkurang', 50000, 100000, 50000);
        $later = $this->history($card, null, 'bertambah', 100000, 50000, 150000);
        try {
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $topup->id);
            $this->fail('No negative historical balance may be saved.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('50.000,00', $e->errors()['history'][0]);
        }
        $this->assertSame(3, $card->histories()->count());
        $this->assertSame('150000.00', $card->fresh()->saldo);
        $this->assertSame('100000.00', $usage->fresh()->saldo_sebelum);
        $this->assertSame('50000.00', $later->fresh()->saldo_sebelum);
    }

    public function test_topup_deletion_still_rejects_a_negative_current_balance_without_changing_history(): void
    {
        $card = $this->card('INSUFFICIENT', 40000);
        $topup = $this->history($card, null, 'bertambah', 100000, 0, 100000);
        $usage = $this->history($card, 'BBS-000999', 'berkurang', 60000, 100000, 40000);
        try {
            (new MasterKartuBensinBatamController)->destroyHistory($card->id, $topup->id);
            $this->fail('Deleting a topup must not make the current card balance negative.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('history', $e->errors());
        }
        $this->assertSame(2, $card->histories()->count());
        $this->assertSame('40000.00', $card->fresh()->saldo);
        $this->assertSame('100000.00', $usage->fresh()->saldo_sebelum);
        $this->assertSame('40000.00', $usage->fresh()->saldo_sesudah);
    }

    public function test_legacy_fuel_usage_without_a_number_remains_protected(): void
    {
        $card = $this->card('LEGACY', 70000);
        $history = $this->history($card, null, 'berkurang', 30000, 100000, 70000);
        $this->expectException(ValidationException::class);
        (new MasterKartuBensinBatamController)->destroyHistory($card->id, $history->id);
    }

    private function card(string $number, int $balance): MasterKartuBensinBatam
    {
        return MasterKartuBensinBatam::withoutEvents(fn () => MasterKartuBensinBatam::create([
            'nomor_kartu' => $number,
            'nama_kartu' => $number,
            'provider' => 'Test',
            'status' => 'aktif',
            'saldo' => $balance,
        ]));
    }

    private function expense(): BiayaBensin
    {
        $expense = new BiayaBensin;
        $expense->id = 168;

        return $expense;
    }

    public function test_removing_card_deletes_its_history_and_rebases_later_balances(): void
    {
        $card = $this->card('20000063107', 55000);
        $this->history($card, 'BBS-000168', 'berkurang', 30000, 100000, 70000);
        $this->history($card, 'BBS-000169', 'berkurang', 10000, 70000, 60000);
        $this->history($card, 'BBS-000168', 'berkurang', 5000, 60000, 55000);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->removeUsage($this->expense(), $card->nomor_kartu)
        ));

        $this->assertSame('90000.00', $card->fresh()->saldo);
        $history = $card->histories()->sole();
        $this->assertSame('BBS-000169', $history->nomor_transaksi);
        $this->assertSame('100000.00', $history->saldo_sebelum);
        $this->assertSame('90000.00', $history->saldo_sesudah);
    }

    public function test_changing_card_moves_debit_to_new_card(): void
    {
        $oldCard = $this->card('OLD', 50000);
        $newCard = $this->card('NEW', 100000);
        $this->history($oldCard, 'BBS-000168', 'berkurang', 50000, 100000, 50000);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(function () {
            $service = app(BiayaBensinCardService::class);
            $service->removeUsage($this->expense(), 'OLD');
            $service->adjust($this->expense(), null, 0, 'NEW', 50000, 'Pengisian bensin setelah perubahan kartu BBS-000168');
        }));

        $this->assertSame('100000.00', $oldCard->fresh()->saldo);
        $this->assertSame('50000.00', $newCard->fresh()->saldo);
        $this->assertSame(0, $oldCard->histories()->count());
        $this->assertSame('berkurang', $newCard->histories()->sole()->tipe);
    }

    public function test_removing_legacy_card_usage_matches_created_audit(): void
    {
        $card = $this->card('OLD', 70000);
        $history = $this->history($card, null, 'berkurang', 30000, 100000, 70000);
        DB::table('master_kartu_bensin_batam_histories')->where('id', $history->id)->update([
            'created_at' => '2026-09-18 09:26:04', 'created_by' => 17,
        ]);
        DB::table('audit_logs')->insert([
            'auditable_type' => BiayaBensin::class,
            'auditable_id' => 168,
            'action' => 'created',
            'new_values' => json_encode(['nomor_kartu' => 'OLD', 'biaya' => 30000, 'created_by' => 17]),
            'created_at' => '2026-09-18 09:26:04',
        ]);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->removeUsage($this->expense(), 'OLD')
        ));

        $this->assertSame(0, $card->histories()->count());
        $this->assertSame('100000.00', $card->fresh()->saldo);
    }

    public function test_removing_old_card_deletes_original_charge_and_its_reversal(): void
    {
        $card = $this->card('OLD', 0);
        $this->history($card, 'BBS-000168', 'berkurang', 204000, 0, -204000);
        $this->history($card, 'BBS-000168', 'bertambah', 204000, -204000, 0);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->removeUsage($this->expense(), 'OLD')
        ));

        $this->assertSame(0, $card->histories()->count());
        $this->assertSame('0.00', $card->fresh()->saldo);
    }

    public function test_removing_old_card_also_clears_unnumbered_original_with_numbered_reversal(): void
    {
        $card = $this->card('OLD', 0);
        $original = $this->history($card, null, 'berkurang', 204000, 0, -204000);
        DB::table('master_kartu_bensin_batam_histories')->where('id', $original->id)->update([
            'created_at' => '2026-10-20 10:37:54', 'created_by' => 17,
        ]);
        $this->history($card, 'BBS-000168', 'bertambah', 204000, -204000, 0);
        DB::table('audit_logs')->insert([
            'auditable_type' => BiayaBensin::class, 'auditable_id' => 168,
            'action' => 'created',
            'new_values' => json_encode(['nomor_kartu' => 'OLD', 'biaya' => 204000, 'created_by' => 17]),
            'created_at' => '2026-10-20 10:37:54',
        ]);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->removeUsage($this->expense(), 'OLD')
        ));

        $this->assertSame(0, $card->histories()->count());
        $this->assertSame('0.00', $card->fresh()->saldo);
    }

    private function history(
        MasterKartuBensinBatam $card,
        ?string $number,
        string $type,
        int $amount,
        int $before,
        int $after
    ) {
        return $card->histories()->create([
            'nomor_transaksi' => $number,
            'tanggal' => now(),
            'tipe' => $type,
            'nominal' => $amount,
            'saldo_sebelum' => $before,
            'saldo_sesudah' => $after,
            'keterangan' => 'Pengisian bensin Kendaraan TEST',
        ]);
    }

    public function test_changing_amount_on_same_card_records_only_difference(): void
    {
        $card = $this->card('SAME', 100000);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->adjust($this->expense(), 'SAME', 30000, 'SAME', 20000, 'Koreksi biaya bensin BBS-000168')
        ));

        $this->assertSame('110000.00', $card->fresh()->saldo);
        $this->assertSame('10000.00', $card->histories()->sole()->nominal);
    }

    public function test_unavailable_new_card_rolls_back_old_card_credit(): void
    {
        $oldCard = $this->card('OLD', 50000);

        try {
            MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
                app(BiayaBensinCardService::class)->adjust($this->expense(), 'OLD', 50000, 'MISSING', 50000, 'Koreksi biaya bensin BBS-000168')
            ));
            $this->fail('Expected a validation error for the missing card.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_kartu', $e->errors());
        }

        $this->assertSame('50000.00', $oldCard->fresh()->saldo);
        $this->assertSame(0, $oldCard->histories()->count());
    }

    public function test_unchanged_card_and_amount_do_not_add_history(): void
    {
        $card = $this->card('SAME', 50000);

        MasterKartuBensinBatam::withoutEvents(fn () => DB::transaction(fn () =>
            app(BiayaBensinCardService::class)->adjust($this->expense(), 'SAME', 30000, 'SAME', 30000, 'Koreksi biaya bensin BBS-000168')
        ));

        $this->assertSame('50000.00', $card->fresh()->saldo);
        $this->assertSame(0, $card->histories()->count());
    }
}
