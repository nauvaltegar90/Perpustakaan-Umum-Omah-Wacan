<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FineController;
use App\Http\Controllers\Api\LibrarianController;
use App\Http\Controllers\Api\LibraryInfoController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\LoanItemController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\MyController;
use App\Http\Controllers\Api\SettingController;
use Illuminate\Support\Facades\Route;

/* Pengelompokan dari terbuka ke paling terbatas (Modul Bagian 11.6). */

// 1. Publik
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show']);
Route::get('/books/{book}/cover', [BookController::class, 'cover']);
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/library-info', [LibraryInfoController::class, 'show']);

// 2. Login (semua yang sudah masuk)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/me/password', [AuthController::class, 'changePassword']);

    // Kepemilikan diperiksa LoanPolicy; non-pemilik mendapat 404.
    Route::get('/loans/{loan}', [LoanController::class, 'show']);
    Route::put('/loans/{loan}/cancel', [LoanController::class, 'cancel']);

    // 3. Anggota
    Route::middleware(['role:member', 'member.active'])->group(function () {
        Route::put('/me/profile', [AuthController::class, 'updateProfile']);

        Route::post('/loans', [LoanController::class, 'store']);
        Route::get('/my/loans', [MyController::class, 'loans']);
        Route::get('/my/quota', [MyController::class, 'quota']);
        Route::get('/my/fines', [MyController::class, 'fines']);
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
        Route::put('/members/{member}/verify-identity', [MemberController::class, 'verifyIdentity']);
        Route::delete('/members/{member}', [MemberController::class, 'destroy']);

        Route::get('/dashboard/stats', [DashboardController::class, 'stats']);
        Route::get('/loans', [LoanController::class, 'index']);
        Route::put('/loans/{loan}/handover', [LoanController::class, 'handover']);
        Route::put('/loans/{loan}/return', [LoanController::class, 'returnItems']);
        Route::put('/loans/{loan}/pay', [LoanController::class, 'pay']);
        Route::get('/fines', [FineController::class, 'index']);

        Route::put('/loan-items/{loanItem}/replace', [LoanItemController::class, 'replace']);
    });

    // 5. Admin
    Route::middleware('role:admin')->group(function () {
        Route::delete('/books/{book}', [BookController::class, 'destroy']);
        Route::post('/books/{book}/cover', [BookController::class, 'storeCover']);
        Route::delete('/books/{book}/cover', [BookController::class, 'destroyCover']);

        Route::post('/categories', [CategoryController::class, 'store']);
        Route::put('/categories/{category}', [CategoryController::class, 'update']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

        Route::put('/settings', [SettingController::class, 'update']);

        Route::get('/librarians', [LibrarianController::class, 'index']);
        Route::post('/librarians', [LibrarianController::class, 'store']);
        Route::put('/librarians/{librarian}', [LibrarianController::class, 'update']);
        Route::delete('/librarians/{librarian}', [LibrarianController::class, 'destroy']);

        Route::put('/loan-items/{loanItem}/condition', [LoanItemController::class, 'updateCondition']);
    });
});
