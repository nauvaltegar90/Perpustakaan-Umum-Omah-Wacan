<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
 * Pengelompokan dari terbuka ke paling terbatas (Modul Bagian 11.6).
 * Kelompok 3-5 baru diisi penuh di Tahap 3-4; kerangkanya disiapkan
 * di sini agar middleware-nya sudah benar sejak awal.
 */

// 1. Publik
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

// (GET /books, /books/{book}, /categories, /library-info — Tahap 3)

// 2. Login (semua yang sudah masuk)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me/password', [AuthController::class, 'changePassword']);

    // (GET /loans/{loan}, PUT /loans/{loan}/cancel — Tahap 4)

    // 3. Anggota
    Route::middleware(['role:member', 'member.active'])->group(function () {
        Route::put('/me/profile', [AuthController::class, 'updateProfile']);

        // (POST /loans, GET /my/loans, /my/quota, /my/fines — Tahap 4)
    });

    // 4. Staf (petugas dan admin)
    Route::middleware('role:admin,librarian')->group(function () {
        // (dashboard, buku, anggota, peminjaman, denda — Tahap 3-4)
    });

    // 5. Admin
    Route::middleware('role:admin')->group(function () {
        // (hapus buku, kategori, settings, librarians, koreksi kondisi — Tahap 3-4)
    });
});
