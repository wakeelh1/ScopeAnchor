<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Client portal pages: 30 requests per minute for each IP address.
        RateLimiter::for('client-portal', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
