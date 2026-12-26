<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\SellerOrderController;
use App\Http\Controllers\Api\V1\SellerProductController;
use App\Http\Controllers\Api\V1\SellerStoreController;
use App\Http\Controllers\Api\V1\StoreController;
use App\Http\Middleware\EnsureUserRole;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Routes (/api/v1) — MILIK STEVEN WIJAYA (feat/backend-core-api)
|--------------------------------------------------------------------------
| 25 Endpoint PanganLestari + Health Check
*/

RateLimiter::for('api-register', function (Request $request) {
    return Limit::perMinute(5)->by($request->ip());
});

RateLimiter::for('api-login', function (Request $request) {
    return Limit::perMinute(10)->by($request->ip() . '|' . (string) $request->input('phone', ''));
});

RateLimiter::for('api-seller-verify', function (Request $request) {
    return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
});

Route::prefix('v1')
    ->middleware([ForceJsonResponse::class])
    ->group(function () {
        Route::get('/health', function () {
            return response()->json([
                'status' => 'success',
                'message' => 'PanganLestari API v1 ready.',
                'data' => [
                    'timezone' => config('app.timezone'),
                    'locale' => config('app.locale'),
                ],
            ]);
        });

        // Auth Publik (#1-#2)
        Route::post('/auth/register', [AuthController::class, 'register'])
            ->middleware('throttle:api-register');
        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:api-login');

        // Katalog & Ulasan Publik (#6-#8, #17)
        Route::get('/categories', [ProductController::class, 'categories']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{id}', [ProductController::class, 'show'])->whereNumber('id');
        Route::get('/stores/{id}/ratings', [StoreController::class, 'ratings'])->whereNumber('id');

        Route::middleware('auth:sanctum')->group(function () {
            // Auth Terautentikasi (#3-#5)
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);

            // Pembeli (#11-#16, #18)
            Route::middleware(EnsureUserRole::class . ':buyer')->group(function () {
                Route::post('/orders', [OrderController::class, 'store']);
                Route::get('/orders', [OrderController::class, 'index']);
                Route::get('/orders/{id}', [OrderController::class, 'show'])->whereNumber('id');
                Route::patch('/orders/{id}/extend', [OrderController::class, 'extend'])->whereNumber('id');
                Route::patch('/orders/{id}/cancel', [OrderController::class, 'cancel'])->whereNumber('id');
                Route::post('/orders/{id}/rating', [OrderController::class, 'rate'])->whereNumber('id');
                Route::post('/orders/{id}/report', [OrderController::class, 'report'])->whereNumber('id');
            });

            // Penjual (#9-#10, #19-#25)
            Route::prefix('seller')
                ->middleware(EnsureUserRole::class . ':seller')
                ->group(function () {
                    Route::post('/products', [SellerProductController::class, 'store']);
                    Route::patch('/products/{id}', [SellerProductController::class, 'update'])->whereNumber('id');
                    Route::delete('/products/{id}', [SellerProductController::class, 'destroy'])->whereNumber('id');

                    Route::get('/orders', [SellerOrderController::class, 'index']);
                    Route::middleware('throttle:api-seller-verify')->group(function () {
                        Route::get('/orders/check/{order_code}', [SellerOrderController::class, 'check']);
                        Route::patch('/orders/{order_code}/verify', [SellerOrderController::class, 'verify']);
                    });

                    Route::get('/dashboard', [SellerStoreController::class, 'dashboard']);
                    Route::patch('/store', [SellerStoreController::class, 'update']);
                    Route::patch('/store/status', [SellerStoreController::class, 'updateStatus']);
                });
        });
    });
