<?php

use App\Http\Controllers\Web\AdminReportWebController;
use App\Http\Controllers\Web\SellerWebController;
use App\Http\Controllers\Web\StoreReviewWebController;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Seller, Public Reviews & Admin Routes — MILIK JONATHAN (feat/fe-seller-admin)
|--------------------------------------------------------------------------
| Terhubung penuh ke Web Controller backend Steven dengan EnsureUserRole.
*/

// Ulasan Lapak Publik (dapat diakses tamu, pembeli, penjual, maupun admin)
Route::get('/toko/{store}/ulasan', [StoreReviewWebController::class, 'ratings'])
    ->name('stores.ratings');
Route::get('/lapak/{store}/ulasan', [StoreReviewWebController::class, 'ratings'])
    ->name('stores.ratings.lapak');

// Area Mitra Penjual (Auth + Role Seller)
Route::middleware(['auth', EnsureUserRole::class . ':seller'])->group(function () {
    // 1. Dasbor Lapak Penjual (juga mendukung ?tab=riwayat)
    Route::get('/lapak', [SellerWebController::class, 'dashboard'])->name('seller.dashboard');

    // 2. CRUD Stok Bahan Baku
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

    // 3. Verifikasi Pengambilan (PL-XXXX)
    Route::get('/lapak/verifikasi', [SellerWebController::class, 'verify'])->name('seller.verify');
    Route::patch('/lapak/verifikasi/{order_code}', [SellerWebController::class, 'confirmVerify'])
        ->name('seller.verify.confirm');

    // 4. Riwayat Penjualan Penjual
    Route::get('/lapak/riwayat', [SellerWebController::class, 'history'])->name('seller.orders.history');

    // 5. Akun, Profil & Toggle Status Buka/Tutup Lapak
    Route::get('/lapak/akun', [SellerWebController::class, 'account'])->name('seller.account');
    Route::patch('/lapak/profil', [SellerWebController::class, 'updateProfile'])->name('seller.profile.update');
    Route::patch('/lapak/status', [SellerWebController::class, 'updateStatus'])->name('seller.status.update');
});

// Panel Moderasi Laporan Admin (Web-Only — Auth + Role Admin)
Route::middleware(['auth', EnsureUserRole::class . ':admin'])->group(function () {
    Route::get('/admin/reports', [AdminReportWebController::class, 'index'])->name('admin.reports');
    Route::patch('/admin/reports/{id}', [AdminReportWebController::class, 'update'])
        ->whereNumber('id')
        ->name('admin.reports.update');
});
