<?php

namespace App\Http\Middleware;

use App\Services\SitePublication;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $headers->set('Content-Security-Policy', "default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'".($request->routeIs('contact') ? '; frame-src https://www.google.com/maps/embed' : ''));

        if ($request->routeIs('website-reviews.index')) {
            $headers->set('Content-Security-Policy', $headers->get('Content-Security-Policy')."; img-src 'self' https://*.googleusercontent.com");
        }

        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if (! SitePublication::indexingEnabled() || $request->is('admin', 'admin/*', 'privacy')
            || SitePublication::isFilteredCatalogue($request) || $response->getStatusCode() >= 400) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->is('admin', 'admin/*')) {
            $headers->set('Cache-Control', 'no-store, private');
            if ($request->routeIs('admin.slides.index')) {
                $headers->set('Content-Security-Policy', $headers->get('Content-Security-Policy')."; img-src 'self' blob:");
            }
        }

        return $response;
    }
}
