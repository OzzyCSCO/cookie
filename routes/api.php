<?php

use App\Http\Controllers\TrackingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('track')->middleware('tracking.api_key')->group(function () {
    Route::post('/identify', [TrackingController::class, 'identify']);
    Route::post('/form', [TrackingController::class, 'form']);
    Route::get('/visitor', [TrackingController::class, 'visitor']);
});
