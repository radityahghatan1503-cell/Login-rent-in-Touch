<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Http\Controllers\Api\KategoriController;

// Login API
Route::post('/login', function (Request $request) {

    $request->validate([
        'email' => 'required|email',
        'password' => 'required|string'
    ]);

    $user = User::where('email', $request->email)
        ->where('is_active', true)
        ->first();

    if (!$user || !Hash::check(
        $request->password, $user->password
    )) {
        return response()->json([
            'message' => 'Email atau password salah'
        ], 401);
    }

    abort_unless(
        $user->hasRole('mitra') && $user->id_tenant,
        403
    );

    return response()->json([
        'message' => 'Login berhasil',
        'token' => $user->createToken(
            'postman'
        )->plainTextToken
    ]);

})->middleware('throttle:6,1');


// API yang membutuhkan autentikasi
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::middleware('role:mitra')->group(function () {

        Route::apiResource(
            'kategori',
            KategoriController::class
        );

    });

});