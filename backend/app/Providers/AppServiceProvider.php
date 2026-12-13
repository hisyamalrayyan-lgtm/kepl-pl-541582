<?php

namespace App\Providers;

use App\Services\ProdukMetricsRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ProdukMetricsRegistry::class, function (): ProdukMetricsRegistry {
            return new ProdukMetricsRegistry();
        });
    }

    public function boot(): void
    {
        //
    }
}
