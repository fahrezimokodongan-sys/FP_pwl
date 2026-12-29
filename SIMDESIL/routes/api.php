<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

use App\Http\Controllers\SurveiController;

Route::get('/survei', [SurveiController::class, 'index']);
Route::post('/survei', [SurveiController::class, 'store']);