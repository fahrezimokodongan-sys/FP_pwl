<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

// Autentikasi
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth.simdesil');

// Semua user yang sudah login
Route::middleware('auth.simdesil')->group(function () {
    Route::get('/', [WebController::class, 'dashboard']);
    Route::get('/survei/{id}', [WebController::class, 'show'])->whereNumber('id');

    Route::get('/profil', [ProfileController::class, 'edit']);
    Route::post('/profil', [ProfileController::class, 'update']);
    Route::post('/profil/password', [ProfileController::class, 'updatePassword']);
    Route::delete('/profil/avatar', [ProfileController::class, 'deleteAvatar']);
    Route::get('/avatar/{id}', [ProfileController::class, 'serveAvatar'])->whereNumber('id');
});

// Khusus Surveyor (input & revisi survei yang ditolak)
Route::middleware('auth.simdesil:surveyor')->group(function () {
    Route::get('/survei', [WebController::class, 'create']);
    Route::post('/survei', [WebController::class, 'store']);
    Route::get('/survei/{id}/edit', [WebController::class, 'edit'])->whereNumber('id');
    Route::put('/survei/{id}', [WebController::class, 'update'])->whereNumber('id');
});

// Khusus Verifikator (antrean & keputusan verifikasi)
Route::middleware('auth.simdesil:verifikator')->group(function () {
    Route::get('/verifikasi', [WebController::class, 'dashboard']);
    Route::post('/verifikasi/{id}', [WebController::class, 'verifikasi'])->whereNumber('id');
});
