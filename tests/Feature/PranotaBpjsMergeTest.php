<?php

namespace Tests\Feature;

use App\Http\Controllers\PranotaBpjsController;
use App\Models\PranotaBpjsHeader;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PranotaBpjsMergeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        (require database_path('migrations/2026_08_28_112737_create_pranota_bpjs_headers_table.php'))->up();
        (require database_path('migrations/2026_08_28_112738_create_pranota_bpjs_details_table.php'))->up();
        (require database_path('migrations/2026_10_30_100000_add_snapshots_to_pranota_bpjs_tables.php'))->up();
        Schema::table('pranota_bpjs_details', function (Blueprint $table) {
            $table->string('tipe_karyawan');
            $table->string('no_voucher')->nullable();
            $table->json('tunjangan_manual')->nullable();
        });
        foreach (['pembayaran_pranota_bpjs_items', 'pembayaran_pranota_bpjs_parts'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pranota_bpjs_header_id');
            });
        }
    }

    private function source(int $employee): PranotaBpjsHeader
    {
        $header = PranotaBpjsHeader::create([
            'nomor_pranota' => 'SOURCE-'.$employee, 'tanggal_pranota' => '2026-12-01',
            'periode_bulan' => 12, 'periode_tahun' => 2026, 'status' => 'draft',
            'snapshot_rumus' => [['nilai' => 4]],
        ]);
        $header->details()->create([
            'karyawan_id' => $employee, 'tipe_karyawan' => \App\Models\Karyawan::class,
            'bpjs_kesehatan' => 100.25, 'bpjs_ketenagakerjaan' => 50.10, 'total' => 150.35,
            'snapshot_bpjs' => ['karyawan' => ['nama_lengkap' => 'Lama '.$employee]],
            'tunjangan_manual' => ['ppu' => 50.10], 'no_voucher' => 'V-'.$employee,
        ]);

        return $header;
    }

    public function test_selection_includes_pranotas_beyond_first_page_and_excludes_ineligible_sources(): void
    {
        foreach (range(1, 12) as $employee) {
            $this->source($employee);
        }
        PranotaBpjsHeader::where('nomor_pranota', 'SOURCE-2')->update(['status' => 'paid']);
        foreach (['pembayaran_pranota_bpjs_items' => 3, 'pembayaran_pranota_bpjs_parts' => 4] as $table => $id) {
            DB::table($table)->insert(['pranota_bpjs_header_id' => $id]);
        }
        $empty = $this->source(13);
        $empty->details()->delete();
        $archived = $this->source(14);
        $archived->delete();
        $view = (new PranotaBpjsController)->mergeSelection();
        $this->assertSame('pranota-bpjs.merge', $view->name());
        $numbers = $view->getData()['pranotas']->pluck('nomor_pranota')->all();
        $this->assertCount(9, $numbers);
        $this->assertContains('SOURCE-1', $numbers);
        $this->assertContains('SOURCE-12', $numbers);
        foreach ([2, 3, 4, 13, 14] as $excluded) {
            $this->assertNotContains('SOURCE-'.$excluded, $numbers);
        }
    }

    private function merge(array $ids)
    {
        return (new PranotaBpjsController)->merge(Request::create('/', 'POST', ['pranota_ids' => $ids]));
    }

    public function test_merge_preserves_snapshots_and_decimals_and_archives_sources_once(): void
    {
        $a = $this->source(1);
        $b = $this->source(2);
        $this->merge([$a->id, $b->id]);
        $merged = PranotaBpjsHeader::sole();
        $this->assertSame('300.70', $merged->grand_total);
        $this->assertSame('200.50', $merged->total_bpjs_kesehatan);
        $this->assertSame('100.20', $merged->total_bpjs_ketenagakerjaan);
        $this->assertEquals(2, $merged->total_karyawan);
        $this->assertSame($a->snapshot_rumus, $merged->snapshot_rumus);
        $this->assertStringContainsString('SOURCE-2', $merged->keterangan);
        $this->assertTrue($a->fresh()->trashed());
        $this->assertTrue($b->fresh()->trashed());
        $this->assertSame($a->details()->first()->snapshot_bpjs, $merged->details()->first()->snapshot_bpjs);
        $this->assertSame('V-1', $merged->details()->first()->no_voucher);
        $this->assertEquals(['ppu' => 50.10], $merged->details()->first()->tunjangan_manual);
        try {
            $this->merge([$a->id, $b->id]);
            $this->fail('Repeated merges must fail.');
        } catch (ValidationException $exception) {
            $this->assertSame(1, PranotaBpjsHeader::count());
        }
    }

    public function test_invalid_merges_leave_all_sources_and_details_untouched(): void
    {
        $a = $this->source(1);
        $b = $this->source(2);
        foreach (['period', 'status', 'payment', 'parts', 'duplicate', 'missing', 'single', 'repeated'] as $case) {
            $b->update(['periode_bulan' => $case === 'period' ? 11 : 12, 'status' => $case === 'status' ? 'paid' : 'draft']);
            $b->details()->update(['karyawan_id' => $case === 'duplicate' ? 1 : 2]);
            DB::table('pembayaran_pranota_bpjs_items')->delete();
            DB::table('pembayaran_pranota_bpjs_parts')->delete();
            if (in_array($case, ['payment', 'parts'])) {
                DB::table($case === 'payment' ? 'pembayaran_pranota_bpjs_items' : 'pembayaran_pranota_bpjs_parts')
                    ->insert(['pranota_bpjs_header_id' => $b->id]);
            }
            $ids = match ($case) {
                'missing' => [$a->id, 999], 'single' => [$a->id],
                'repeated' => [$a->id, $a->id], default => [$a->id, $b->id],
            };
            try {
                $this->merge($ids);
                $this->fail('Invalid merge accepted: '.$case);
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
                $this->assertSame(2, PranotaBpjsHeader::count());
                $this->assertSame(2, DB::table('pranota_bpjs_details')->count());
            }
        }
    }
}
