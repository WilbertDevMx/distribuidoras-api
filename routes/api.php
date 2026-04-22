<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\GerenteGeneral\SucursalController;
use App\Http\Controllers\GerenteGeneral\PersonalController;

// Públicas
Route::post('/login', [AuthController::class, 'login']);

// Protegidas
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/ping', function () {
        return response()->json(['ok' => true]);
    });

    Route::middleware('auth:sanctum')->get('/ping-auth', function () {
        return response()->json(['user_id' => auth()->id()]);
    });

    // Gerente general / administrador
    Route::middleware('role:gerente_general|administrador')
        ->prefix('gerente-general')
        ->group(function () {
            Route::apiResource('sucursales', SucursalController::class);
            Route::apiResource('personal', PersonalController::class);
        });
});