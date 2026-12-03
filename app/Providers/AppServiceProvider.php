<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::useTailwind();

        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('admin-upload', fn (Request $request) => Limit::perMinute(20)->by($request->user()->getAuthIdentifier()));
    }
}
