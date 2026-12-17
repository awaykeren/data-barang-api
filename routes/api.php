<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\KategoriController;
use App\Http\Controllers\Api\TransaksiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Semua route di file ini otomatis diberi prefix "/api".
*/

// Route publik
Route::post('/auth/login', [AuthController::class, 'login']);

// Refresh sengaja di luar middleware auth:api, karena token yang dikirim
// biasanya SUDAH kedaluwarsa. Token lama masih bisa ditukar dengan token baru
// selama belum lewat JWT_REFRESH_TTL (bawaan 2 minggu).
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

// Route yang membutuhkan token JWT (header: Authorization: Bearer <token>)
Route::middleware('auth:api')->group(function () {

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Ringkasan untuk halaman dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Semua pengguna yang login (admin dan staf) boleh melihat data
    // GET /api/barang, GET /api/barang/{barang}
    Route::apiResource('barang', BarangController::class)->only(['index', 'show']);
    // GET /api/kategori, GET /api/kategori/{kategori}
    Route::apiResource('kategori', KategoriController::class)->only(['index', 'show']);

    // Riwayat dan pencatatan barang masuk/keluar (admin dan staf)
    // GET /api/transaksi, POST /api/transaksi
    Route::apiResource('transaksi', TransaksiController::class)->only(['index', 'store']);

    // Hanya admin yang boleh menambah, mengubah, dan menghapus
    Route::middleware('role:admin')->group(function () {
        // POST /api/barang, PUT/DELETE /api/barang/{barang}
        Route::apiResource('barang', BarangController::class)->only(['store', 'update', 'destroy']);
        // POST /api/kategori, PUT/DELETE /api/kategori/{kategori}
        Route::apiResource('kategori', KategoriController::class)->only(['store', 'update', 'destroy']);
    });
});
