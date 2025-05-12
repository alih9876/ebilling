<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;


use App\Http\Controllers\MeterReadingController;

use App\Http\Controllers\HouseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MeterAnalysisController;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::get('/houses', [HouseController::class, 'index']);


Route::post('/meter-readings', [MeterReadingController::class, 'store']);
Route::get('/sync-readings', [MeterReadingController::class, 'getReadingsJson']);
Route::get('/update-readings', [MeterReadingController::class, 'call_reading_api']);
Route::get('/update-readings-ss', [MeterReadingController::class, 'update_reading_to_sql_server']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/dashboard-filter', [DashboardController::class, 'filter']);
    Route::get('/logs', [DashboardController::class, 'getLogs']);
    Route::delete('/logs/delete/{id}', [DashboardController::class, 'deleteLogs']);

    Route::get('/get-readings', [MeterReadingController::class, 'get_readings']);
    Route::get('/get-readings-app', [MeterReadingController::class, 'get_readings_app']);
    Route::get('/getGasReadings', [MeterReadingController::class, 'getGasReadings']);
    Route::get('/getElectricityReadings', [MeterReadingController::class, 'getElectricityReadings']);
    Route::delete('/delete-reading/{id}', [MeterReadingController::class, 'delete_reading']);

    Route::post('/analyze-meter', [MeterAnalysisController::class, 'uploadImage']);
    Route::post('/process-readings', [MeterAnalysisController::class, 'processPendingMeterReadings']);

});

