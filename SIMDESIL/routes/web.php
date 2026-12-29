<?php
use App\Http\Controllers\WebController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebController::class, 'dashboard']);
Route::get('/verifikasi', [WebController::class, 'dashboard']);
Route::get('/survei', [WebController::class, 'create']);
Route::post('/survei', [WebController::class, 'store']);
Route::post('/verifikasi/{id}', [WebController::class, 'verifikasi']);