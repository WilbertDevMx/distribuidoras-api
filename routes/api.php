<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\GerenteGeneral\SucursalController;
use App\Http\Controllers\GerenteGeneral\PersonalController;
use App\Http\Controllers\GerenteGeneral\ProductoController;
use App\Http\Controllers\GerenteGeneral\CorteController;
use App\Http\Controllers\GerenteSucursal\DistribuidoraController;
use App\Http\Controllers\Coordinador\PresolicitudController;
use App\Http\Controllers\Verificador\VerificacionController;
use App\Http\Controllers\Distribuidora\ClienteFinalController;

Route::post('/login', [AuthController::class, 'login']);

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
            Route::apiResource('productos', ProductoController::class);
            Route::apiResource('cortes', CorteController::class)->except(['update', 'destroy']);
            Route::get('cortes-activo', [CorteController::class, 'corteActivo']);
        });

    // Gerente sucursal
    Route::middleware('role:gerente_sucursal|administrador|gerente_general')
        ->prefix('gerente-sucursal')
        ->group(function () {
            Route::get('distribuidoras', [DistribuidoraController::class, 'index']);
            Route::patch('presolicitudes/{id}/aprobar', [DistribuidoraController::class, 'aprobar']);
            Route::patch('presolicitudes/{id}/rechazar', [DistribuidoraController::class, 'rechazar']);
            Route::patch('distribuidoras/{id}/categoria', [DistribuidoraController::class, 'categoria']);
            Route::patch('distribuidoras/{id}/credito', [DistribuidoraController::class, 'credito']);
        });

    // Coordinador
    Route::middleware('role:coordinador|administrador|gerente_general|gerente_sucursal')
        ->prefix('coordinador')
        ->group(function () {
            Route::apiResource('presolicitudes', PresolicitudController::class)
                ->except(['destroy']);
        });

    // Verificador
    Route::middleware('role:verificador|administrador')
        ->prefix('verificador')
        ->group(function () {
            Route::get('presolicitudes', [VerificacionController::class, 'index']);
            Route::patch('presolicitudes/{id}/verificar', [VerificacionController::class, 'verificar']);
        });
    // Distribuidora
    Route::middleware('role:distribuidora|administrador')
        ->prefix('distribuidora')
        ->group(function () {
            Route::apiResource('clientes', ClienteFinalController::class)
                ->except(['destroy']);
            Route::patch('clientes/{id}/defuncion', [ClienteFinalController::class, 'registrarDefuncion']);
        });

});