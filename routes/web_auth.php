<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth Routes — MILIK STEVE ALBERTO (feat/fe-buyer-auth)
|--------------------------------------------------------------------------
| Ganti stub di bawah dengan view Blade asli saat slicing (Hari 2)
| lalu hubungkan ke Controller backend Steven saat integrasi (Hari 5).
*/

Route::get('/masuk', fn () => response('Stub: /masuk (Auth Login — Steve)'))->name('login');
Route::get('/daftar', fn () => response('Stub: /daftar (Register Step 1 — Steve)'))->name('register');
Route::get('/daftar/lapak', fn () => response('Stub: /daftar/lapak (Register Seller Step 2 — Steve)'))->name('register.seller');
