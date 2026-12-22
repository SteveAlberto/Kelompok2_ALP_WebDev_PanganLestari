<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Seller, Public Reviews & Admin Routes — MILIK JONATHAN (feat/fe-seller-admin)
|--------------------------------------------------------------------------
| Gunakan dummy array lokal sebelum backend Steven merge ke develop.
| Hapus dummy & arahkan ke Controller Steven saat integrasi (Hari 5).
*/

Route::get('/lapak', fn () => response('Stub: /lapak (Dasbor Penjual — Jonathan)'))->name('seller.dashboard');
Route::get('/admin/reports', fn () => response('Stub: /admin/reports (Moderasi Laporan Admin — Jonathan)'))->name('admin.reports');
