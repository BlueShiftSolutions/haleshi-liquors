<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProductionOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()) {
            $origin = parse_url((string) config('app.url'));
            abort_unless(
                ($origin['scheme'] ?? null) === 'https' && isset($origin['host'])
                && in_array($origin['path'] ?? '', ['', '/'], true)
                && ! isset($origin['user']) && ! isset($origin['pass'])
                && ! isset($origin['query']) && ! isset($origin['fragment']),
                503,
            );

            // The hosting panel redirects HTTP. Laravel only accepts the configured HTTPS origin.
            abort_unless(
                $request->isSecure() && $request->getHost() === strtolower($origin['host'])
                && $request->getPort() === ($origin['port'] ?? 443),
                400,
            );
        }

        return $next($request);
    }
}
