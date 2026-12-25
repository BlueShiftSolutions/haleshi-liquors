<?php

namespace App\Providers;

use App\Models\Administrator;
use App\Models\StoreSetting;
use App\Services\SitePublication;
use App\Services\StorefrontMetadata;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (app()->isProduction()) {
            config(['app.debug' => false]);
        }

        Gate::define('access-admin', fn (Administrator $administrator) => ! app()->isProduction() || $administrator->production_provisioned);
        Paginator::useTailwind();

        View::composer('admin.*', function (\Illuminate\View\View $view): void {
            $view->with('adminText', static fn ($value) => is_scalar($value) ? (string) $value : '');
        });
        View::composer('storefront', function (\Illuminate\View\View $view): void {
            if (! array_key_exists('store', $view->getData())) {
                $view->with('store', SitePublication::showStoreDetails() ? StoreSetting::find(1) : null);
            }
            $view->with('seo', app(StorefrontMetadata::class)->make(request(), $view->getData()));
        });

        RateLimiter::for('website-reviews', fn (Request $request) => Limit::perMinute(config('website_reviews.attempts_per_minute'))->by($request->ip()));

        RateLimiter::for('google-reviews', fn (Request $request) => [
            Limit::perMinute(3)->by('minute:'.$request->ip()),
            Limit::perHour(6)->by('hour:'.$request->ip()),
        ]);

        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('admin-upload', fn (Request $request) => Limit::perMinute(20)->by($request->user()->getAuthIdentifier()));
    }
}
