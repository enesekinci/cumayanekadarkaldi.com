<?php

namespace App\Providers;

use App\Services\LocationService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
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
        // Cloudflare arkasında $request->ip() ortak olduğundan gerçek ziyaretçi IP'si kullanılır.
        RateLimiter::for('public-api', fn ($request) => Limit::perMinute(60)
            ->by(app(LocationService::class)->getClientIp() ?? (string) $request->ip()));
    }
}
