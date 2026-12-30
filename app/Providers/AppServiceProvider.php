<?php

namespace App\Providers;

use App\Services\CampusDirectory\CampusDirectoryManager;
use App\Services\CampusDirectory\CampusDirectoryProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(CampusDirectoryProvider::class, function ($app): CampusDirectoryProvider {
            return $app->make(CampusDirectoryManager::class)->resolve();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
