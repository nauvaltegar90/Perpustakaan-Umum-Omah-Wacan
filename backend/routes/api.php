<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\LibrarianController;
use App\Http\Controllers\Api\LibraryInfoController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

/*
 * Pengelompokan dari terbuka ke paling terbatas (Modul Bagian 11.6).
 * Endpoint peminjaman, denda, dan dashboard ditambahkan di Tahap 4.
 */

// 1. Publik
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/library-info', [LibraryInfoController::class, 'show']);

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
        Route::get('/settings', [SettingController::class, 'show']);

        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{book}', [BookController::class, 'update']);

        Route::get('/members', [MemberController::class, 'index']);
        Route::post('/members', [MemberController::class, 'store']);
        Route::get('/members/{member}', [MemberController::class, 'show']);
        Route::put('/members/{member}', [MemberController::class, 'update']);
        Route::put('/members/{member}/password', [MemberController::class, 'resetPassword']);
        Route::put('/members/{member}/deactivate', [MemberController::class, 'deactivate']);
        Route::put('/members/{member}/activate', [MemberController::class, 'activate']);
        Route::delete('/members/{member}', [MemberController::class, 'destroy']);

        // (dashboard, peminjaman, denda — Tahap 4)
    });

    // 5. Admin
    Route::middleware('role:admin')->group(function () {
        Route::delete('/books/{book}', [BookController::class, 'destroy']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::put('/settings', [SettingController::class, 'update']);

        Route::get('/librarians', [LibrarianController::class, 'index']);
        Route::post('/librarians', [LibrarianController::class, 'store']);
        Route::put('/librarians/{librarian}', [LibrarianController::class, 'update']);
        Route::delete('/librarians/{librarian}', [LibrarianController::class, 'destroy']);

        // (koreksi kondisi buku — Tahap 4)
    });
});
