<?php

namespace App\Services;

use Illuminate\Http\Request;

class SitePublication
{
    public static function indexingEnabled(): bool
    {
        return app()->isProduction() && config('site.indexable') && config('site.business_verified');
    }

    public static function showStoreDetails(): bool
    {
        return ! app()->isProduction() || config('site.business_verified');
    }

    public static function isFilteredCatalogue(Request $request): bool
    {
        return $request->routeIs('catalogue', 'categories.show')
            && ($request->filled('q') || $request->filled('min') || $request->filled('max') || $request->filled('sort'));
    }

    public static function url(string $route, array $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').route($route, $parameters, absolute: false);
    }
}
