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
use Illuminate\Support\Facades\Route;

$idPattern = '[1-9][0-9]{0,17}';

Route::prefix('v1')
    ->middleware([ForceJsonResponse::class])
    ->group(function () use ($idPattern) {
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

        Route::post('/auth/register', [AuthController::class, 'register'])
            ->middleware('throttle:api-register');
        Route::post('/auth/login', [AuthController::class, 'login'])
            ->middleware('throttle:api-login');

        Route::get('/categories', [ProductController::class, 'categories']);
        Route::get('/products', [ProductController::class, 'index']);
        Route::get('/products/{id}', [ProductController::class, 'show'])->where('id', $idPattern);
        Route::get('/stores/{id}/ratings', [StoreController::class, 'ratings'])->where('id', $idPattern);

        Route::middleware('auth:sanctum')->group(function () use ($idPattern) {
            Route::post('/auth/logout', [AuthController::class, 'logout']);
            Route::get('/auth/me', [AuthController::class, 'me']);
            Route::patch('/auth/profile', [AuthController::class, 'updateProfile']);

            Route::middleware(EnsureUserRole::class . ':buyer')->group(function () use ($idPattern) {
                Route::post('/orders', [OrderController::class, 'store']);
                Route::get('/orders', [OrderController::class, 'index']);
                Route::get('/orders/{id}', [OrderController::class, 'show'])->where('id', $idPattern);
                Route::patch('/orders/{id}/extend', [OrderController::class, 'extend'])->where('id', $idPattern);
                Route::patch('/orders/{id}/cancel', [OrderController::class, 'cancel'])->where('id', $idPattern);
                Route::post('/orders/{id}/rating', [OrderController::class, 'rate'])->where('id', $idPattern);
                Route::post('/orders/{id}/report', [OrderController::class, 'report'])->where('id', $idPattern);
            });

            Route::prefix('seller')
                ->middleware(EnsureUserRole::class . ':seller')
                ->group(function () use ($idPattern) {
                    Route::post('/products', [SellerProductController::class, 'store']);
                    Route::patch('/products/{id}', [SellerProductController::class, 'update'])->where('id', $idPattern);
                    Route::delete('/products/{id}', [SellerProductController::class, 'destroy'])->where('id', $idPattern);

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
