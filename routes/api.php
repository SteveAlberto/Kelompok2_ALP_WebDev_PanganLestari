<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API Routes (/api/v1) — MILIK STEVEN WIJAYA (feat/backend-core-api)
|--------------------------------------------------------------------------
| Implementasikan 25 endpoint sesuai API Specification PanganLestari (Tab 2).
*/

Route::prefix('v1')->group(function () {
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
});
