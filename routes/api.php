<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;


use App\Http\Controllers\MeterReadingController;

use App\Http\Controllers\HouseController;

Route::get('/houses', [HouseController::class, 'index']);


Route::post('/meter-readings', [MeterReadingController::class, 'store']);
Route::get('/sync-readings', [MeterReadingController::class, 'getReadingsJson']);
Route::get('/update-readings', [MeterReadingController::class, 'call_reading_api']);
Route::get('/update-readings-ss', [MeterReadingController::class, 'update_reading_to_sql_server']);
Route::get('/get-readings', [MeterReadingController::class, 'get_readings']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::post('/login', [AuthController::class, 'login']);