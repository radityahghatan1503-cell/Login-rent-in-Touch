<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
<<<<<<< refs/remotes/origin/part-2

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
=======
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Controllers\Api\MobilController;
use App\Http\Controllers\Api\AuthController;   // BARU

// Register API (BARU)
Route::post('/register', [AuthController::class, 'register'])
    ->middleware('throttle:6,1');

// Login API
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1');

// API yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Logout API (BARU)
    Route::post('/logout', [AuthController::class, 'logout']);

    // API mobil milik mitra
    Route::middleware('role:mitra')->group(function () {
         Route::apiResource('mobil', MobilController::class);

    });

});
>>>>>>> local
