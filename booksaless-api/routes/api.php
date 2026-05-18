<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\BookController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\AdminController;

// ─── PUBLIC ROUTES ───
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::apiResource('books',   BookController::class)->only(['index', 'show']);
Route::apiResource('authors', AuthorController::class)->only(['index', 'show']);
Route::apiResource('genres',  GenreController::class)->only(['index', 'show']);

// Contact: siapa saja bisa kirim pesan (tidak perlu login)
Route::post('/contacts', [ContactController::class, 'store']);

// ─── PROTECTED ROUTES (Login wajib) ───
Route::middleware('auth:api')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // User buat order & lihat pesanan miliknya
    Route::post('/orders',     [OrderController::class, 'store']);
    Route::get('/my-orders',   [OrderController::class, 'myOrders']);
    Route::get('/orders/{id}', [OrderController::class, 'show']);

    Route::apiResource('transactions', TransactionController::class)
         ->only(['store', 'update', 'show']);

    // ─── ADMIN ONLY ───
    // ✅ FIX: Semua route admin digabung di satu grup 'role:admin'
    // Sebelumnya route /admin/contacts ada di grup middleware 'admin' (tidak terdaftar)
    // yang menyebabkan 500 Internal Server Error.
    // Sekarang dipindahkan ke grup 'role:admin' yang sudah benar terdaftar di Kernel.
    Route::middleware('role:admin')->group(function () {

        // Statistik & Dashboard
        Route::get('/admin/stats', [AdminController::class, 'dashboardStats']);

        // List semua user
        Route::get('/admin/users', [AdminController::class, 'users']);

        // (middleware role:admin yang benar)
        Route::get('/admin/contacts',                    [ContactController::class, 'index']);
        Route::patch('/admin/contacts/{id}/status',      [ContactController::class, 'updateStatus']);
        Route::delete('/admin/contacts/{id}',            [ContactController::class, 'destroy']);

        // Kelola Author, Genre, Book
        Route::apiResource('authors', AuthorController::class)->except(['index', 'show']);
        Route::apiResource('genres',  GenreController::class)->except(['index', 'show']);
        Route::apiResource('books',   BookController::class)->only(['store', 'update', 'destroy']);

        // Kelola semua order & update status
        Route::get('/orders',               [OrderController::class, 'index']);
        Route::patch('/orders/{id}/status', [OrderController::class, 'updateStatus']);

        Route::apiResource('transactions', TransactionController::class)
             ->only(['index', 'destroy']);
    });
});

// ─── UTILITY ───
Route::get('/cek-db', function () {
    return response()->json([
        'database' => DB::connection()->getDatabaseName(),
        'port'     => $_SERVER['SERVER_PORT'] ?? 'unknown'
    ]);
});
