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
        $tables = [
            'manifests' => 'no_voyage',
            'bls' => 'no_voyage',
            'naik_kapal' => 'no_voyage',
            'pergerakan_kapal' => 'voyage',
        ];

        foreach ($tables as $table => $column) {
            Schema::create($table, function (Blueprint $table) use ($column) {
                $table->id();
                $table->string($column);
                $table->timestamps();
            });

            DB::table($table)->insert([
                [$column => 'SA22JB26'],
                [$column => 'SA01JB27'],
                [$column => 'OTHER'],
            ]);
        }

        $this->artisan('voyage:rename-manifest-bl')->assertSuccessful();

        foreach ($tables as $table => $column) {
            $this->assertDatabaseHas($table, ['id' => 1, $column => 'SA22JB26']);
        }

        $this->artisan('voyage:rename-manifest-bl', ['--apply' => true])->assertSuccessful();
        $this->artisan('voyage:rename-manifest-bl', ['--apply' => true])->assertSuccessful();

        foreach ($tables as $table => $column) {
            $this->assertDatabaseHas($table, ['id' => 1, $column => 'SA01JB27']);
            $this->assertDatabaseHas($table, ['id' => 2, $column => 'SA01JB27']);
            $this->assertDatabaseHas($table, ['id' => 3, $column => 'OTHER']);
            $this->assertDatabaseCount($table, 3);
        }
    }
}
