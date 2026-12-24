<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RekapPremiAbkPermissionTest extends TestCase
{
    public function test_permission_can_be_assigned_and_controls_route_access(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });
        Schema::create('user_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('permission_id');
        });

        $migration = require database_path('migrations/2026_12_24_000001_add_rekap_premi_abk_view_permission.php');
        $migration->up();
        $migration->up();
        $this->assertSame(1, DB::table('permissions')->count());
        $id = DB::table('permissions')->value('id');
        $controller = app(UserController::class);
        $this->assertEquals([$id], $controller->testConvertMatrixPermissionsToIds(['rekap-premi-abk' => ['view' => 1]]));
        $this->assertSame(['rekap-premi-abk' => ['view' => true]], $controller->testConvertPermissionsToMatrix(['rekap-premi-abk-view']));
        $this->assertSame([], $controller->testConvertMatrixPermissionsToIds(['rekap-premi-abk' => ['view' => 0]]));

        (new AppServiceProvider($this->app))->boot();
        $user = new User;
        $user->id = 123;
        $user->username = 'premi-test';
        $this->actingAs($user);
        $route = app('router')->getRoutes()->getByName('rekap-premi-abk.index');
        $this->assertContains('can:rekap-premi-abk-view', $route->gatherMiddleware());
        $this->assertTrue(Gate::denies('rekap-premi-abk-view'));
        $middleware = app(Authorize::class);
        try {
            $middleware->handle(Request::create('/rekap-premi-abk'), fn () => response('allowed'), 'rekap-premi-abk-view');
            $this->fail('Access without permission must be rejected.');
        } catch (\Illuminate\Auth\Access\AuthorizationException $exception) {
            $this->assertFalse($exception->toResponse()->allowed());
        }
        DB::table('user_permissions')->insert(['user_id' => $user->id, 'permission_id' => $id]);
        $this->assertTrue(Gate::allows('rekap-premi-abk-view'));
        $response = $middleware->handle(Request::create('/rekap-premi-abk'), fn () => response('allowed'), 'rekap-premi-abk-view');
        $this->assertSame('allowed', $response->getContent());
        $migration->down();
        $this->assertSame(0, DB::table('permissions')->count());
        $this->assertSame(0, DB::table('user_permissions')->count());
    }
}
