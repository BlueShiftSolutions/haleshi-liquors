<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\ProductImageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/robots.txt', function () {
    $indexable = app()->isProduction() && config('site.indexable');

    return response("User-agent: *\nDisallow: ".($indexable ? '/admin/' : '/')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
});
Route::get('/media/{key}', [ProductImageController::class, 'show'])->whereUuid('key')->name('product-images.show');

Route::prefix('admin')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::view('/login', 'admin.login')->name('login');
        Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:admin-login')->name('admin.login.store');
    });

    Route::middleware(['auth', 'auth.session'])->name('admin.')->group(function (): void {
        Route::view('/', 'admin.home')->name('home');
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])
            ->whereNumber('product')->middleware('throttle:admin-upload')->name('product-images.store');
    });
});
