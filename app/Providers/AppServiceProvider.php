<?php

namespace App\Providers;

use App\Models\StoreSetting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::useTailwind();

        View::composer('admin.*', function (\Illuminate\View\View $view): void {
            $view->with('adminText', static fn ($value) => is_scalar($value) ? (string) $value : '');
        });
        View::composer('storefront', function (\Illuminate\View\View $view): void {
            if (! array_key_exists('store', $view->getData())) {
                $view->with('store', StoreSetting::find(1));
            }
        });

        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('admin-upload', fn (Request $request) => Limit::perMinute(20)->by($request->user()->getAuthIdentifier()));
    }
}
