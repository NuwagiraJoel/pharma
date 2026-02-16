<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Ecommerce\Http\Controllers\Storefront\CheckoutController;
use App\Modules\Ecommerce\Http\Controllers\Api\ProductApiController;
use App\Modules\Ecommerce\Http\Controllers\Api\CartApiController;
use App\Modules\Ecommerce\Http\Controllers\Api\OrderApiController;
use App\Modules\Ecommerce\Http\Controllers\Api\CouponApiController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Session\Middleware\StartSession;

// Public API Routes for Storefront
Route::middleware(['api'])
    ->prefix('api/ecommerce')
    ->name('api.ecommerce.')
    ->group(function () {
        
        // Products API
        Route::get('/products', [ProductApiController::class, 'index'])
            ->name('products.index');
        
        Route::get('/products/{product}', [ProductApiController::class, 'show'])
            ->name('products.show');
        
        Route::get('/categories', [ProductApiController::class, 'categories'])
            ->name('categories.index');
        
        Route::get('/stock/{product}', [ProductApiController::class, 'checkStock'])
            ->name('stock.check');

        // Cart API (Session-based)
        Route::prefix('cart')
            ->name('cart.')
            ->middleware([AddQueuedCookiesToResponse::class, StartSession::class])
            ->group(function () {
                Route::get('/', [CartApiController::class, 'index'])
                    ->name('index');
                
                Route::post('add', [CartApiController::class, 'add'])
                    ->name('add');
                
                Route::put('update', [CartApiController::class, 'update'])
                    ->name('update');
                
                Route::delete('remove/{item}', [CartApiController::class, 'remove'])
                    ->name('remove');
                
                Route::post('clear', [CartApiController::class, 'clear'])
                    ->name('clear');
            });

        // Coupon API
        Route::post('/coupons/validate', [CouponApiController::class, 'validate'])
            ->name('coupons.validate');

        // Banner API
        Route::post('/banners/{banner}/click', [\App\Modules\Ecommerce\Http\Controllers\Api\BannerApiController::class, 'trackClick'])
            ->name('banners.click');

        // Order API
        Route::middleware(['web', 'auth'])
            ->prefix('orders')
            ->name('orders.')
            ->group(function () {
                Route::get('/', [OrderApiController::class, 'index'])
                    ->name('index');
                
                Route::get('{order}', [OrderApiController::class, 'show'])
                    ->name('show');
            });
    });
