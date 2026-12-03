<?php

use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/catalogue', [StorefrontController::class, 'catalogue'])->name('catalogue');
Route::get('/catalogue/{slug}', [StorefrontController::class, 'product'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('products.show');
Route::get('/about', [StorefrontController::class, 'information'])->defaults('page', 'about')->name('about');
Route::get('/contact', [StorefrontController::class, 'information'])->defaults('page', 'contact')->name('contact');
Route::view('/privacy', 'privacy')->name('privacy');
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
