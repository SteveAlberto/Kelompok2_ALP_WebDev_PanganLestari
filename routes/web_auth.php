<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/*
|--------------------------------------------------------------------------
| Auth Routes — MILIK STEVE ALBERTO (feat/fe-buyer-auth)
|--------------------------------------------------------------------------
| Stub validasi lokal agar seluruh alur Masuk & Daftar bisa diuji mandiri.
| TODO(Hari 5): sambung ke AuthWebController milik Steven saat integrasi.
*/

$makassarDistricts = [
    'Biringkanaya',
    'Bontoala',
    'Kepulauan Sangkarrang',
    'Makassar',
    'Mamajang',
    'Manggala',
    'Mariso',
    'Panakkukang',
    'Rappocini',
    'Tallo',
    'Tamalanrea',
    'Tamalate',
    'Ujung Pandang',
    'Ujung Tanah',
    'Wajo',
];

Route::get('/masuk', fn () => view('auth.login'))->name('login');

Route::post('/masuk', function (Request $request) {
    // TODO(Hari 5): sambung ke AuthWebController@login
    $request->validate([
        'phone' => ['required', 'string', 'min:9', 'max:20'],
        'password' => ['required', 'string', 'min:8'],
    ]);

    return redirect()
        ->route('catalog.index')
        ->with('success', 'Berhasil masuk (mode stub FE).');
})->name('login.submit');

Route::get('/daftar', fn () => view('auth.register'))->name('register');

Route::post('/daftar', function (Request $request) {
    // TODO(Hari 5): sambung ke AuthWebController@register
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'phone' => ['required', 'string', 'min:9', 'max:20'],
        'password' => ['required', 'string', 'min:8'],
        'role' => ['required', Rule::in(['buyer', 'seller'])],
    ]);

    if ($validated['role'] === 'seller') {
        $request->session()->put('register_step1', $validated);

        return redirect()->route('register.seller');
    }

    return redirect()
        ->route('catalog.index')
        ->with('success', 'Akun pembeli berhasil dibuat (mode stub FE).');
})->name('register.submit');

Route::get('/daftar/lapak', fn () => view('auth.register-seller', [
    'districts' => $makassarDistricts,
]))->name('register.seller');

Route::post('/daftar/lapak', function (Request $request) use ($makassarDistricts) {
    // TODO(Hari 5): sambung ke AuthWebController@registerSeller
    $request->validate([
        'store_name' => ['required', 'string', 'max:120'],
        'district' => ['required', Rule::in($makassarDistricts)],
        'address' => ['required', 'string', 'max:255'],
        'pickup_hours' => ['required', 'string', 'max:40'],
        'maps_url' => ['nullable', 'url', 'max:500'],
    ]);

    $request->session()->forget('register_step1');

    return redirect()
        ->route('seller.dashboard')
        ->with('success', 'Profil lapak berhasil disimpan (mode stub FE).');
})->name('register.seller.submit');

Route::post('/keluar', function (Request $request) {
    // TODO(Hari 5): sambung ke AuthWebController@logout
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()
        ->route('login')
        ->with('success', 'Berhasil keluar dari akun.');
})->name('logout');
