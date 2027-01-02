<?php

use App\Http\Controllers\Web\BuyerOrderWebController;
use App\Http\Controllers\Web\CatalogWebController;
use App\Http\Middleware\EnsureUserRole;
use Illuminate\Support\Facades\Route;

$idPattern = '[1-9][0-9]{0,17}';

Route::get('/katalog', [CatalogWebController::class, 'index'])->name('catalog.index');
Route::get('/bahan/{id}', [CatalogWebController::class, 'show'])->where('id', $idPattern)->name('products.show');

Route::middleware(['auth', EnsureUserRole::class . ':buyer'])->group(function () use ($idPattern) {
    Route::get('/pesanan', [BuyerOrderWebController::class, 'index'])->name('orders.index');
    Route::post('/pesanan', [BuyerOrderWebController::class, 'store'])->name('orders.store');
    Route::patch('/pesanan/{id}/extend', [BuyerOrderWebController::class, 'extend'])->where('id', $idPattern)->name('orders.extend');
    Route::patch('/pesanan/{id}/cancel', [BuyerOrderWebController::class, 'cancel'])->where('id', $idPattern)->name('orders.cancel');
    Route::post('/pesanan/{id}/rating', [BuyerOrderWebController::class, 'rate'])->where('id', $idPattern)->name('orders.rating');
    Route::post('/pesanan/{id}/report', [BuyerOrderWebController::class, 'report'])->where('id', $idPattern)->name('orders.report');
    Route::get('/akun', [BuyerOrderWebController::class, 'account'])->name('account.index');
    Route::patch('/akun/profil', [BuyerOrderWebController::class, 'updateAccount'])->name('account.update');
});
