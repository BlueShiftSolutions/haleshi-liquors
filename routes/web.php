<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Admin\AboutPageController;
use App\Http\Controllers\Admin\CategoriesController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeleteProductController;
use App\Http\Controllers\Admin\HomepageContentController;
use App\Http\Controllers\Admin\ImagesController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ProductsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SideSlidesController;
use App\Http\Controllers\AdminSessionController;
use App\Http\Controllers\IndexingController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\SideSlideMediaController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/catalogue', [StorefrontController::class, 'catalogue'])->name('catalogue');
Route::get('/catalogue/category/{slug}', [StorefrontController::class, 'category'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('categories.show');
Route::get('/catalogue/{slug}', [StorefrontController::class, 'product'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('products.show');
Route::get('/about', [AboutController::class, 'show'])->name('about');
Route::get('/about/media/{key}', [AboutController::class, 'media'])->whereUuid('key')->name('about.media');
Route::get('/contact', [StorefrontController::class, 'information'])->defaults('page', 'contact')->name('contact');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/robots.txt', [IndexingController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [IndexingController::class, 'sitemap'])->name('sitemap');
Route::get('/media/{key}', [ProductImageController::class, 'show'])->whereUuid('key')->name('product-images.show');
Route::get('/store-media/{slot}/{key}', [SettingsController::class, 'image'])
    ->whereIn('slot', ['logo', 'hero'])->whereUuid('key')->name('store-media.show');

Route::get('/side-media/{key}', SideSlideMediaController::class)->whereUuid('key')->name('side-media.show');

Route::get('/website-reviews', [\App\Http\Controllers\WebsiteReviewController::class, 'index'])->name('website-reviews.index');
Route::post('/website-reviews', [\App\Http\Controllers\WebsiteReviewController::class, 'store'])
    ->middleware('throttle:website-reviews')->name('website-reviews.store');

Route::post('/reviews', [\App\Http\Controllers\ReviewsController::class, 'show'])
    ->middleware('throttle:google-reviews')->name('reviews.show');

Route::prefix('admin')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::view('/login', 'admin.login')->name('login');
        Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:admin-login')->name('admin.login.store');
    });

    Route::middleware(['auth', 'auth.session', 'can:access-admin'])->name('admin.')->group(function (): void {
        Route::controller(\App\Http\Controllers\Admin\WebsiteReviewController::class)->prefix('website-reviews')->name('website-reviews.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/submissions', 'toggle')->name('toggle');
            Route::delete('/{review}', 'destroy')->whereNumber('review')->name('destroy');
        });
        Route::get('/reviews', [\App\Http\Controllers\ReviewsController::class, 'edit'])->name('reviews.edit');
        Route::put('/reviews', [\App\Http\Controllers\ReviewsController::class, 'update'])->name('reviews.update');
        Route::get('/', DashboardController::class)->name('home');
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('logout');
        Route::resource('products', ProductsController::class)->except(['show', 'destroy', 'store']);
        Route::post('/products', [ProductsController::class, 'store'])->middleware('throttle:admin-upload')->name('products.store');
        Route::post('/products/{product}/status', [ProductsController::class, 'status'])->name('products.status');
        Route::get('/products/{product}/images/{image}', [ImagesController::class, 'preview'])->whereNumber('image')->name('product-images.preview');
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])
            ->whereNumber('product')->middleware('throttle:admin-upload')->name('product-images.store');
        Route::put('/products/{product}/images/{image}', [ImagesController::class, 'replace'])
            ->whereNumber('image')->middleware('throttle:admin-upload')->name('product-images.replace');
        Route::post('/products/{product}/images/{image}/move', [ImagesController::class, 'move'])->whereNumber('image')->name('product-images.move');
        Route::delete('/products/{product}/images/{image}', [ImagesController::class, 'destroy'])->whereNumber('image')->name('product-images.destroy');
        Route::delete('/products/{product}', DeleteProductController::class)->name('products.destroy');
        Route::get('/side-slides', [SideSlidesController::class, 'index'])->name('slides.index');
        Route::put('/side-slides/panel/{side}', [SideSlidesController::class, 'toggle'])->whereIn('side', ['left', 'right'])->name('slides.toggle');
        Route::post('/side-slides/panel/{side}', [SideSlidesController::class, 'store'])->whereIn('side', ['left', 'right'])->middleware('throttle:admin-upload')->name('slides.store');
        Route::get('/side-slides/{slide}/photo', [SideSlidesController::class, 'preview'])->name('slides.preview');
        Route::put('/side-slides/{slide}', [SideSlidesController::class, 'update'])->middleware('throttle:admin-upload')->name('slides.update');
        Route::post('/side-slides/{slide}/move', [SideSlidesController::class, 'move'])->name('slides.move');
        Route::delete('/side-slides/{slide}', [SideSlidesController::class, 'destroy'])->name('slides.destroy');
        Route::resource('categories', CategoriesController::class)->except('show');
        Route::post('/categories/{category}/move', [CategoriesController::class, 'move'])->name('categories.move');
        Route::get('/homepage-content', [HomepageContentController::class, 'edit'])->name('homepage-content.edit');
        Route::put('/homepage-content', [HomepageContentController::class, 'update'])->name('homepage-content.update');
        Route::delete('/homepage-content', [HomepageContentController::class, 'restore'])->name('homepage-content.restore');
        Route::get('/about-page', [AboutPageController::class, 'edit'])->name('about-page.edit');
        Route::put('/about-page', [AboutPageController::class, 'save'])->middleware('throttle:admin-upload')->name('about-page.save');
        Route::get('/about-page/preview', [AboutPageController::class, 'preview'])->name('about-page.preview');
        Route::get('/about-page/media/{key}', [AboutPageController::class, 'media'])->whereUuid('key')->name('about-page.media');
        Route::post('/about-page/publish', [AboutPageController::class, 'publish'])->name('about-page.publish');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->middleware('throttle:admin-upload')->name('settings.update');
        Route::view('/password', 'admin.password')->name('password.edit');
        Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:admin-login')->name('password.update');
    });
});
