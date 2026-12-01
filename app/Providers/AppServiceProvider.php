<?php

namespace App\Providers;

use App\Services\FieldEncryptionService;
use App\Services\SecurityLogger;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FieldEncryptionService::class);
        $this->app->singleton(SecurityLogger::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
