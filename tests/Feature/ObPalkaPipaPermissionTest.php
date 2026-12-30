<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ObPalkaPipaPermissionTest extends TestCase
{
    public function test_matrix_permissions_can_be_assigned_loaded_and_revoked(): void
    {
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
        (require database_path('migrations/2026_12_30_120100_add_ob_palka_pipa_permissions.php'))->up();
        $controller = new UserController;
        $actions = ['view' => '1', 'create' => 1, 'update' => true, 'delete' => '1', 'approve' => 1];
        $ids = $controller->testConvertMatrixPermissionsToIds(['ob-palka-pipa' => $actions]);
        $this->assertCount(4, $ids);
        $user = new User;
        $user->forceFill(['id' => 123, 'username' => 'ob_permissions_test']);
        $this->actingAs($user);
        (new AppServiceProvider($this->app))->boot();
        $this->assertTrue(Gate::denies('ob-palka-pipa-view'));
        $user->permissions()->sync($ids);
        $names = $user->permissions()->pluck('name')->all();
        $matrix = $controller->testConvertPermissionsToMatrix($names);
        foreach (['view', 'create', 'update', 'delete'] as $action) {
            $this->assertTrue($matrix['ob-palka-pipa'][$action]);
            $this->assertTrue(Gate::allows('ob-palka-pipa-'.$action));
        }
        $onlyView = $controller->testConvertMatrixPermissionsToIds(['ob-palka-pipa' => ['view' => 1, 'create' => 0, 'update' => false, 'delete' => '0']]);
        $user->permissions()->sync($onlyView);
        $this->assertTrue(Gate::allows('ob-palka-pipa-view'));
        $this->assertTrue(Gate::denies('ob-palka-pipa-create'));
        $this->assertTrue(Gate::denies('ob-palka-pipa-update'));
        $this->assertTrue(Gate::denies('ob-palka-pipa-delete'));
        $user->permissions()->sync($controller->testConvertMatrixPermissionsToIds(['ob-palka-pipa' => []]));
        $this->assertSame(0, DB::table('user_permissions')->count());
        $this->assertTrue(Gate::denies('ob-palka-pipa-view'));
    }

    public function test_checkbox_row_shows_saved_permissions_and_preserves_unchecked_old_input(): void
    {
        request()->setLaravelSession(session()->driver());
        $matrix = ['ob-palka-pipa' => ['view' => true, 'create' => true, 'update' => true, 'delete' => true]];
        $html = view('master-user._ob-palka-pipa-permissions', ['userMatrixPermissions' => $matrix])->render();
        $this->assertStringContainsString('OB Palka/Pipa', $html);
        $this->assertStringContainsString('data-parent="aktivitas"', $html);
        $this->assertSame(4, substr_count($html, 'checked'));
        session()->flashInput(['permissions' => ['ob-palka-pipa' => ['view' => '1']]]);
        $html = view('master-user._ob-palka-pipa-permissions', ['userMatrixPermissions' => $matrix])->render();
        $this->assertSame(1, substr_count($html, 'checked'));
        foreach (['view', 'create', 'update', 'delete'] as $action) {
            $this->assertStringContainsString('name="permissions[ob-palka-pipa]['.$action.']"', $html);
        }
    }
}
