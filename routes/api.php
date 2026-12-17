<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\KategoriController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Semua route di file ini otomatis diberi prefix "/api".
*/

// Route publik
Route::post('/auth/login', [AuthController::class, 'login']);

// Route yang membutuhkan token JWT (header: Authorization: Bearer <token>)
Route::middleware('auth:api')->group(function () {

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    // GET/POST /api/barang, GET/PUT/DELETE /api/barang/{barang}
    Route::apiResource('barang', BarangController::class);

    // GET/POST /api/kategori, GET/PUT/DELETE /api/kategori/{kategori}
    Route::apiResource('kategori', KategoriController::class);
});
