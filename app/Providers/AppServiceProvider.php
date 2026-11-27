<?php

namespace App\Providers;

use App\Models\Admin\Inventaris\Aset;
use App\Models\Admin\Master\DataBarang;
use App\Models\Admin\Master\Gedung;
use App\Models\Admin\Master\Kategori;
use App\Models\Admin\Master\Ruangan;
use App\Policies\Admin\Inventaris\AsetPolicy;
use App\Policies\Admin\Master\DataBarangPolicy;
use App\Policies\Admin\Master\GedungPolicy;
use App\Policies\Admin\Master\KategoriPolicy;
use App\Policies\Admin\Master\RuanganPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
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
        Model::preventLazyLoading(! app()->isProduction());
        Paginator::defaultView('vendor.pagination.sarpras');

        Gate::policy(Gedung::class, GedungPolicy::class);
        Gate::policy(Ruangan::class, RuanganPolicy::class);
        Gate::policy(Kategori::class, KategoriPolicy::class);
        Gate::policy(DataBarang::class, DataBarangPolicy::class);
        Gate::policy(Aset::class, AsetPolicy::class);
    }
}
