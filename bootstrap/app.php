<?php

use App\Http\Middleware\ProductionOrigin;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append([SecurityHeaders::class, ProductionOrigin::class]);
        $middleware->trimStrings(except: ['variants.*.price_npr', 'confirmation_name']);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $failure): ?bool {
            if (! app()->isProduction()) {
                return null;
            }

            Log::error('Application error', ['type' => $failure::class, 'code' => (int) $failure->getCode()]);

            return false;
        });
    })
    ->create();
