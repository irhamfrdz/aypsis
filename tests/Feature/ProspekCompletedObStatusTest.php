<?php

namespace Tests\Feature;

use App\Models\Prospek;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProspekCompletedObStatusTest extends TestCase
{
    public function test_cancelled_ob_and_historical_container_manifests_do_not_mark_prospek_loaded(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('prospek', function (Blueprint $t) {
            $t->id();
            $t->string('status');
            $t->string('nomor_kontainer');
            $t->timestamps();
        });
        foreach (['naik_kapal', 'bls', 'manifests'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('prospek_id');
                $t->string('nomor_kontainer');
                $t->boolean('sudah_ob')->default(false);
            });
        }
        foreach ([1 => 'aktif', 2 => 'aktif', 3 => 'aktif', 4 => 'batal'] as $id => $status) {
            DB::table('prospek')->insert(['id' => $id, 'status' => $status, 'nomor_kontainer' => 'AYPU3147051']);
        }
        DB::table('naik_kapal')->insert([
            ['prospek_id' => 1, 'nomor_kontainer' => 'AYPU3147051', 'sudah_ob' => false],
            ['prospek_id' => 2, 'nomor_kontainer' => 'AYPU3147051', 'sudah_ob' => true],
            ['prospek_id' => 4, 'nomor_kontainer' => 'AYPU3147051', 'sudah_ob' => true],
        ]);
        DB::table('bls')->insert([
            ['prospek_id' => 1, 'nomor_kontainer' => 'AYPU3147051', 'sudah_ob' => false],
            ['prospek_id' => 3, 'nomor_kontainer' => 'AYPU3147051', 'sudah_ob' => true],
        ]);
        DB::table('manifests')->insert(['prospek_id' => 1, 'nomor_kontainer' => 'AYPU3147051']);
        Prospek::where('status', Prospek::STATUS_AKTIF)->withCompletedOb()->update(['status' => Prospek::STATUS_SUDAH_MUAT]);
        $this->assertSame('aktif', DB::table('prospek')->where('id', 1)->value('status'));
        $this->assertSame('sudah_muat', DB::table('prospek')->where('id', 2)->value('status'));
        $this->assertSame('sudah_muat', DB::table('prospek')->where('id', 3)->value('status'));
        $this->assertSame('batal', DB::table('prospek')->where('id', 4)->value('status'));
        // Cancel the completed OB and revisit the page: it must stay active.
        DB::table('naik_kapal')->where('prospek_id', 2)->update(['sudah_ob' => false]);
        DB::table('prospek')->where('id', 2)->update(['status' => 'aktif']);
        Prospek::where('status', Prospek::STATUS_AKTIF)->withCompletedOb()->update(['status' => Prospek::STATUS_SUDAH_MUAT]);
        $this->assertSame('aktif', DB::table('prospek')->where('id', 2)->value('status'));
    }
}
