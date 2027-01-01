<?php

use App\Http\Controllers\Web\AuthWebController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthWebController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthWebController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('login.submit');
    Route::get('/daftar', [AuthWebController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthWebController::class, 'register'])
        ->middleware('throttle:api-register')
        ->name('register.submit');
    Route::get('/daftar/lapak', [AuthWebController::class, 'showRegisterSeller'])->name('register.seller');
    Route::post('/daftar/lapak', [AuthWebController::class, 'registerSeller'])
        ->middleware('throttle:api-register')
        ->name('register.seller.submit');
});

Route::post('/keluar', [AuthWebController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
