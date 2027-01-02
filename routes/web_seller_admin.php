<?php

use App\Http\Controllers\Web\AdminReportWebController;
use App\Http\Controllers\Web\SellerWebController;
use App\Http\Controllers\Web\StoreReviewWebController;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

Route::get('/toko/{store}/ulasan', [StoreReviewWebController::class, 'ratings'])
    ->whereNumber('store')
    ->name('stores.ratings');
Route::get('/lapak/{store}/ulasan', [StoreReviewWebController::class, 'ratings'])
    ->whereNumber('store')
    ->name('stores.ratings.lapak');

Route::middleware(['auth', EnsureUserRole::class . ':seller'])->group(function () {
    Route::get('/lapak', [SellerWebController::class, 'dashboard'])->name('seller.dashboard');

    Route::get('/lapak/produk/tambah', [SellerWebController::class, 'createProduct'])->name('seller.products.create');
    Route::post('/lapak/produk', [SellerWebController::class, 'storeProduct'])->name('seller.products.store');
    Route::get('/lapak/produk/{id}/edit', [SellerWebController::class, 'editProduct'])
        ->whereNumber('id')
        ->name('seller.products.edit');
    Route::patch('/lapak/produk/{id}', [SellerWebController::class, 'updateProduct'])
        ->whereNumber('id')
        ->name('seller.products.update');
    Route::delete('/lapak/produk/{id}', [SellerWebController::class, 'destroyProduct'])
        ->whereNumber('id')
        ->name('seller.products.destroy');

    Route::get('/lapak/verifikasi', [SellerWebController::class, 'verify'])
        ->middleware('throttle:api-seller-verify')
        ->name('seller.verify');
    Route::patch('/lapak/verifikasi/{order_code}', [SellerWebController::class, 'confirmVerify'])
        ->middleware('throttle:api-seller-verify')
        ->name('seller.verify.confirm');

    Route::get('/lapak/riwayat', [SellerWebController::class, 'history'])->name('seller.orders.history');

    Route::get('/lapak/akun', [SellerWebController::class, 'account'])->name('seller.account');
    Route::patch('/lapak/akun-pengguna', [SellerWebController::class, 'updateUserAccount'])->name('seller.user.update');
    Route::patch('/lapak/profil', [SellerWebController::class, 'updateProfile'])->name('seller.profile.update');
    Route::patch('/lapak/status', [SellerWebController::class, 'updateStatus'])->name('seller.status.update');
});

Route::middleware(['auth', EnsureUserRole::class . ':admin'])->group(function () {
    Route::get('/admin/reports', [AdminReportWebController::class, 'index'])->name('admin.reports');
    Route::patch('/admin/reports/{id}', [AdminReportWebController::class, 'update'])
        ->whereNumber('id')
        ->name('admin.reports.update');
    Route::patch('/admin/stores/{id}/unsuspend', [AdminReportWebController::class, 'unsuspendStore'])
        ->whereNumber('id')
        ->name('admin.stores.unsuspend');
});
