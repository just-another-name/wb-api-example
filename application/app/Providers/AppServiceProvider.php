<?php

namespace App\Providers;

use App\Services\RemoteWbApiClient;
use App\Services\RemoteWbSyncService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(RemoteWbApiClient::class, function () {
            return RemoteWbApiClient::fromConfig();
        });

        $this->app->singleton(RemoteWbSyncService::class, function ($app) {
            return new RemoteWbSyncService($app->make(RemoteWbApiClient::class));
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        $perMinute = (int) config('services.wb_remote.rate_limit_per_minute', 50);

        RateLimiter::for('wb-remote-api', function () use ($perMinute) {
            return Limit::perMinute($perMinute);
        });
    }
}
