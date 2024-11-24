<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;


use App\Http\Controllers\MeterReadingController;

use App\Http\Controllers\HouseController;

Route::get('/houses', [HouseController::class, 'index']);


Route::post('/meter-readings', [MeterReadingController::class, 'store']);
Route::get('/update-readings', [MeterReadingController::class, 'call_reading_api']);
Route::get('/get-readings', [MeterReadingController::class, 'get_readings']);



/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::post('/login', [AuthController::class, 'login']);