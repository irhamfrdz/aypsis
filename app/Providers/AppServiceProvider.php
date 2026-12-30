<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\Kontainer;
use App\Models\Permission;
use App\Models\StockKontainer;
use App\Models\UangJalan;
use App\Models\User;
use App\Observers\AssetObserver;
use App\Observers\KontainerObserver;
use App\Observers\StockKontainerObserver;
use App\Observers\UangJalanObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set default pagination view to use Tailwind CSS
        Paginator::defaultView('pagination::tailwind');
        Paginator::defaultSimpleView('pagination::simple-tailwind');

        // Register observers
        Asset::observe(AssetObserver::class);
        Kontainer::observe(KontainerObserver::class);
        StockKontainer::observe(StockKontainerObserver::class);
        UangJalan::observe(UangJalanObserver::class);

        // Grant all abilities to the built-in super administrators.
        Gate::before(function (User $user, string $ability) {
            if ($user->isSuperAdmin()) {
                return true;
            }
        });

        // Gunakan try-catch atau cek Schema untuk menghindari error saat migrasi awal
        try {
            if (Schema::hasTable('permissions')) {
                // Ambil semua izin dari database
                $permissions = Permission::all();
                foreach ($permissions as $permission) {
                    // Definisikan Gate secara dinamis
                    Gate::define($permission->name, function (User $user) use ($permission) {
                        if ($user->permissions()->where('name', $permission->name)->exists()) {
                            return true;
                        }

                        // Interoperabilitas antara pranota-lolo-batam dan tagihan-lolo-batam
                        if (str_starts_with($permission->name, 'pranota-lolo-batam-')) {
                            $alt = str_replace('pranota-lolo-batam-', 'tagihan-lolo-batam-', $permission->name);

                            return $user->permissions()->where('name', $alt)->exists();
                        }
                        if (str_starts_with($permission->name, 'tagihan-lolo-batam-')) {
                            $alt = str_replace('tagihan-lolo-batam-', 'pranota-lolo-batam-', $permission->name);

                            return $user->permissions()->where('name', $alt)->exists();
                        }

                        return false;
                    });
                }
            }
        } catch (\Exception $e) {
            // Laporkan error jika perlu, atau abaikan agar tidak mengganggu proses instalasi
        }

        Gate::define('rekap-premi-abk-edit-detail', fn (User $user) => $user->canAny([
            'rekap-premi-abk-create', 'rekap-premi-abk-update',
        ]));
    }
}
