<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RenameManifestBlVoyageTest extends TestCase
{
    public function test_preview_apply_and_repeat_only_change_the_requested_voyage(): void
    {
        foreach (['manifests', 'bls'] as $table) {
            Schema::create($table, function (Blueprint $table) {
                $table->id();
                $table->string('no_voyage');
                $table->timestamps();
            });

            DB::table($table)->insert([
                ['no_voyage' => 'SA22JB26'],
                ['no_voyage' => 'SA01JB27'],
                ['no_voyage' => 'OTHER'],
            ]);
        }

        $this->artisan('voyage:rename-manifest-bl')->assertSuccessful();

        foreach (['manifests', 'bls'] as $table) {
            $this->assertDatabaseHas($table, ['id' => 1, 'no_voyage' => 'SA22JB26']);
        }

        $this->artisan('voyage:rename-manifest-bl', ['--apply' => true])->assertSuccessful();
        $this->artisan('voyage:rename-manifest-bl', ['--apply' => true])->assertSuccessful();

        foreach (['manifests', 'bls'] as $table) {
            $this->assertDatabaseHas($table, ['id' => 1, 'no_voyage' => 'SA01JB27']);
            $this->assertDatabaseHas($table, ['id' => 2, 'no_voyage' => 'SA01JB27']);
            $this->assertDatabaseHas($table, ['id' => 3, 'no_voyage' => 'OTHER']);
            $this->assertDatabaseCount($table, 3);
        }
    }
}
