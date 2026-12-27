<?php

use App\Http\Controllers\Web\BuyerOrderWebController;
use App\Http\Controllers\Web\CatalogWebController;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

Route::get('/katalog', [CatalogWebController::class, 'index'])->name('catalog.index');
Route::get('/bahan/{id}', [CatalogWebController::class, 'show'])->whereNumber('id')->name('products.show');

Route::middleware(['auth', EnsureUserRole::class . ':buyer'])->group(function () {
    Route::get('/pesanan', [BuyerOrderWebController::class, 'index'])->name('orders.index');
    Route::post('/pesanan', [BuyerOrderWebController::class, 'store'])->name('orders.store');
    Route::patch('/pesanan/{id}/extend', [BuyerOrderWebController::class, 'extend'])->whereNumber('id')->name('orders.extend');
    Route::patch('/pesanan/{id}/cancel', [BuyerOrderWebController::class, 'cancel'])->whereNumber('id')->name('orders.cancel');
    Route::post('/pesanan/{id}/rating', [BuyerOrderWebController::class, 'rate'])->whereNumber('id')->name('orders.rating');
    Route::post('/pesanan/{id}/report', [BuyerOrderWebController::class, 'report'])->whereNumber('id')->name('orders.report');
    Route::get('/akun', [BuyerOrderWebController::class, 'account'])->name('account.index');
    Route::patch('/akun/profil', [BuyerOrderWebController::class, 'updateAccount'])->name('account.update');
});
