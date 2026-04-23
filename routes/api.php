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
use App\Http\Controllers\Distribuidora\PreValeController;
use App\Http\Controllers\Cajera\ValeController;
use App\Http\Controllers\Cajera\PagoController;
use App\Http\Controllers\Cajera\ConciliacionController;
use App\Http\Controllers\Distribuidora\ReclamoController;
use App\Http\Controllers\Cajera\ReclamoGerenteController;

// Públicas
Route::post('/login', [AuthController::class, 'login']);
Route::get('/ping', fn() => response()->json(['ok' => true]));

Route::middleware('auth:sanctum')->group(function () {

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/ping-auth', fn() => response()->json(['user_id' => auth()->id()]));

    // ─── Gerente general / Administrador ───────────────────────────────────
    Route::middleware('role:gerente_general|administrador')
        ->prefix('gerente-general')
        ->group(function () {
            Route::apiResource('sucursales', SucursalController::class);
            Route::apiResource('personal', PersonalController::class);
            Route::apiResource('productos', ProductoController::class);
            Route::apiResource('cortes', CorteController::class)->except(['update', 'destroy']);
            Route::get('cortes-activo', [CorteController::class, 'corteActivo']);

            // Reportes globales
            Route::get('reportes/distribuidoras-morosas', function () {
                return response()->json(
                    \App\Models\Distribuidora::with('user', 'sucursal')
                        ->where('estatus', 'morosa')
                        ->get()
                        ->map(fn($d) => [
                            'id'              => $d->id,
                            'nombre'          => $d->user?->name,
                            'sucursal'        => $d->sucursal?->nombre,
                            'saldo_pendiente' => \App\Models\Credito::where('distribuidora_id', $d->id)
                                ->where('estatus', 'activo')->sum('saldo_pendiente'),
                            'puntos'          => $d->puntos_acumulados,
                        ])
                );
            });
            Route::get('reportes/presolicitudes', function () {
                return response()->json([
                    'pendientes'  => \App\Models\Presolicitud::where('estatus', 'pendiente')->count(),
                    'verificadas' => \App\Models\Presolicitud::where('estatus', 'verificada')->count(),
                    'aprobadas'   => \App\Models\Presolicitud::where('estatus', 'aprobada')->count(),
                    'rechazadas'  => \App\Models\Presolicitud::where('estatus', 'rechazada')->count(),
                ]);
            });
        });

    // ─── Gerente sucursal ──────────────────────────────────────────────────
    Route::middleware('role:gerente_sucursal|administrador|gerente_general')
        ->prefix('gerente-sucursal')
        ->group(function () {

            // Presolicitudes
            Route::patch('presolicitudes/{id}/aprobar', [DistribuidoraController::class, 'aprobar']);
            Route::patch('presolicitudes/{id}/rechazar', [DistribuidoraController::class, 'rechazar']);

            // Distribuidoras
            Route::get('distribuidoras', [DistribuidoraController::class, 'index']);
            Route::patch('distribuidoras/{id}/categoria', [DistribuidoraController::class, 'categoria']);
            Route::patch('distribuidoras/{id}/credito', [DistribuidoraController::class, 'credito']);
            Route::patch('distribuidoras/{id}/baja', [DistribuidoraController::class, 'baja']);
            Route::patch('distribuidoras/{id}/asignar-coordinador', function (\Illuminate\Http\Request $request, int $id) {
                $data = $request->validate(['coordinador_id' => 'required|exists:users,id']);
                \App\Models\Distribuidora::findOrFail($id)->update(['coordinador_id' => $data['coordinador_id']]);
                return response()->json(['message' => 'Coordinador asignado correctamente.']);
            });
            Route::post('distribuidoras/reasignar-coordinador', [DistribuidoraController::class, 'reasignarCoordinador']);
            Route::get('distribuidoras/{id}/creditos', function (int $id) {
                return response()->json(
                    \App\Models\Credito::with('clienteFinal', 'producto')
                        ->where('distribuidora_id', $id)
                        ->orderByDesc('created_at')
                        ->get()
                        ->map(fn($c) => [
                            'id'                => $c->id,
                            'referencia'        => $c->referencia,
                            'cliente'           => $c->clienteFinal?->nombre,
                            'producto'          => $c->producto?->nombre,
                            'monto_prestamo'    => $c->monto_prestamo,
                            'total'             => $c->total,
                            'saldo_pendiente'   => $c->saldo_pendiente,
                            'pago_quincenal'    => $c->pago_quincenal,
                            'quincenas_pagadas' => $c->quincenas_pagadas,
                            'quincenas_totales' => $c->quincenas_totales,
                            'estatus'           => $c->estatus,
                            'created_at'        => $c->created_at,
                            'pagos'             => $c->pagos()->with('cajera')->get()->map(fn($p) => [
                                'id'         => $p->id,
                                'monto'      => $p->monto,
                                'referencia' => $p->referencia,
                                'fecha_pago' => $p->fecha_pago,
                                'tipo'       => $p->tipo,
                                'estatus'    => $p->estatus,
                                'cajera'     => $p->cajera?->name,
                            ]),
                        ])
                );
            });

            // Coordinadores de la sucursal
            Route::get('coordinadores', function () {
                $sucursal = auth()->user()->sucursal;
                return response()->json(
                    \App\Models\User::role('coordinador')
                        ->where('sucursal_id', $sucursal->id)
                        ->get()
                        ->map(fn($u) => ['id' => $u->id, 'name' => $u->name])
                );
            });

            // Relaciones del corte
            Route::get('relaciones', function () {
                return response()->json(
                    \App\Models\Relacion::with('distribuidora.user', 'corte')
                        ->orderByDesc('created_at')
                        ->get()
                        ->map(fn($r) => [
                            'id'                    => $r->id,
                            'distribuidora'         => $r->distribuidora?->user?->name,
                            'corte'                 => "Día {$r->corte?->dia_1} / {$r->corte?->dia_2}",
                            'saldo_anterior'        => $r->saldo_anterior,
                            'total_a_pagar'         => $r->total_a_pagar,
                            'penalizacion'          => $r->penalizacion,
                            'puntos_generados'      => $r->puntos_generados,
                            'puntos_penalizados'    => $r->puntos_penalizados,
                            'fecha_limite_pago'     => $r->fecha_limite_pago,
                            'fecha_pago_anticipado' => $r->fecha_pago_anticipado,
                            'estatus'               => $r->estatus,
                            'created_at'            => $r->created_at,
                        ])
                );
            });

            // Pagos pendientes de autorización
            Route::get('pagos-pendientes', function () {
                return response()->json(
                    \App\Models\Pago::with('distribuidora.user', 'cajera', 'credito.producto')
                        ->where('requiere_autorizacion', true)
                        ->where('estatus', 'pendiente')
                        ->orderByDesc('created_at')
                        ->get()
                );
            });
            Route::patch('pagos/{id}/autorizar', function (int $id) {
                $pago          = \App\Models\Pago::findOrFail($id);
                $distribuidora = $pago->distribuidora;

                $pago->update([
                    'estatus'        => 'aplicado',
                    'autorizado_por' => auth()->id(),
                ]);

                if ($pago->credito_id) {
                    $credito = \App\Models\Credito::find($pago->credito_id);
                    if ($credito && $credito->estatus === 'activo') {
                        $nuevoSaldo = $credito->saldo_pendiente - $pago->monto;
                        if ($nuevoSaldo <= 0) {
                            $credito->update([
                                'saldo_pendiente'   => 0,
                                'estatus'           => 'liquidado',
                                'quincenas_pagadas' => $credito->quincenas_totales,
                            ]);
                            $distribuidora->increment('credito_disponible', $credito->monto_prestamo);
                        } else {
                            $quincenas = (int) floor($pago->monto / $credito->pago_quincenal);
                            $credito->update([
                                'saldo_pendiente'   => $nuevoSaldo,
                                'quincenas_pagadas' => $credito->quincenas_pagadas + $quincenas,
                            ]);
                        }
                    }
                }
                return response()->json(['message' => 'Pago autorizado correctamente.']);
            });
            Route::patch('pagos/{id}/rechazar-autorizacion', function (int $id) {
                $pago = \App\Models\Pago::findOrFail($id);
                $pago->update(['estatus' => 'rechazado', 'autorizado_por' => auth()->id()]);
                return response()->json(['message' => 'Pago rechazado.']);
            });

            // Reclamos
            Route::get('reclamos', [ReclamoGerenteController::class, 'index']);
            Route::patch('reclamos/{id}/resolver', [ReclamoGerenteController::class, 'resolver']);
            Route::patch('reclamos/{id}/activar-cajera', [ReclamoGerenteController::class, 'activarCajera']);

            // Reportes por sucursal
            Route::get('reportes/distribuidoras-morosas', function () {
                $sucursal = auth()->user()->sucursal;
                return response()->json(
                    \App\Models\Distribuidora::with('user')
                        ->where('sucursal_id', $sucursal->id)
                        ->where('estatus', 'morosa')
                        ->get()
                        ->map(fn($d) => [
                            'id'              => $d->id,
                            'nombre'          => $d->user?->name,
                            'saldo_pendiente' => \App\Models\Credito::where('distribuidora_id', $d->id)
                                ->where('estatus', 'activo')->sum('saldo_pendiente'),
                            'puntos'          => $d->puntos_acumulados,
                        ])
                );
            });
            Route::get('reportes/presolicitudes', function () {
                $sucursal = auth()->user()->sucursal;
                return response()->json([
                    'pendientes'  => \App\Models\Presolicitud::where('sucursal_id', $sucursal->id)->where('estatus', 'pendiente')->count(),
                    'verificadas' => \App\Models\Presolicitud::where('sucursal_id', $sucursal->id)->where('estatus', 'verificada')->count(),
                    'aprobadas'   => \App\Models\Presolicitud::where('sucursal_id', $sucursal->id)->where('estatus', 'aprobada')->count(),
                    'rechazadas'  => \App\Models\Presolicitud::where('sucursal_id', $sucursal->id)->where('estatus', 'rechazada')->count(),
                ]);
            });
        });

    // ─── Coordinador ──────────────────────────────────────────────────────
    Route::middleware('role:coordinador|administrador|gerente_general|gerente_sucursal')
        ->prefix('coordinador')
        ->group(function () {
            Route::apiResource('presolicitudes', PresolicitudController::class)->except(['destroy']);

            // Ver clientes de distribuidora fallecida/accidentada para cobro
            Route::get('distribuidoras/{id}/clientes-cobro', function (int $id) {
                $distribuidora = \App\Models\Distribuidora::with('user')->findOrFail($id);
                $clientes      = \App\Models\ClienteFinal::with('creditos')
                    ->where('distribuidora_id', $id)
                    ->where('estatus', 'activo')
                    ->get()
                    ->map(fn($c) => [
                        'id'              => $c->id,
                        'nombre'          => $c->nombre,
                        'domicilio'       => $c->domicilio,
                        'telefono'        => null,
                        'saldo_pendiente' => \App\Models\Credito::where('cliente_final_id', $c->id)
                            ->where('estatus', 'activo')->sum('saldo_pendiente'),
                        'creditos'        => $c->creditos()->where('estatus', 'activo')->get(),
                    ]);

                return response()->json([
                    'distribuidora' => $distribuidora->user?->name,
                    'clientes'      => $clientes,
                ]);
            });

            // Editar información de distribuidora (sin cambiar estatus ni eliminar)
            Route::patch('distribuidoras/{id}', function (\Illuminate\Http\Request $request, int $id) {
                $distribuidora = \App\Models\Distribuidora::findOrFail($id);

                $data = $request->validate([
                    'banco'          => 'nullable|string',
                    'cuenta_bancaria'=> 'nullable|string',
                    'clabe'          => 'nullable|string|size:18',
                ]);

                // El coordinador solo puede editar datos bancarios
                $distribuidora->update($data);

                // También puede editar datos del usuario
                if ($request->has('telefono') || $request->has('curp')) {
                    $distribuidora->user->update(
                        $request->only(['telefono', 'curp'])
                    );
                }

                return response()->json(['message' => 'Distribuidora actualizada correctamente.']);
            });
        });

    // ─── Verificador ──────────────────────────────────────────────────────
    Route::middleware('role:verificador|administrador')
        ->prefix('verificador')
        ->group(function () {
           Route::get('presolicitudes', [VerificacionController::class, 'index']);
            Route::get('presolicitudes/{id}', [VerificacionController::class, 'show']);
            Route::patch('presolicitudes/{id}/verificar', [VerificacionController::class, 'verificar']);
            Route::post('presolicitudes/{id}/evidencias', [VerificacionController::class, 'subirEvidencia']);
            Route::delete('evidencias/{id}', [VerificacionController::class, 'eliminarEvidencia']);
        });

    // ─── Distribuidora ────────────────────────────────────────────────────
    Route::middleware('role:distribuidora|administrador')
        ->prefix('distribuidora')
        ->group(function () {
            Route::apiResource('clientes', ClienteFinalController::class)->except(['destroy']);
            Route::patch('clientes/{id}/defuncion', [ClienteFinalController::class, 'registrarDefuncion']);
            Route::get('pre-vales', [PreValeController::class, 'index']);
            Route::post('pre-vales', [PreValeController::class, 'store']);
            Route::patch('pre-vales/{id}/cancelar', [PreValeController::class, 'cancelar']);
            Route::get('productos', [ProductoController::class, 'index']);
            Route::get('reclamos', [ReclamoController::class, 'index']);
            Route::post('reclamos', [ReclamoController::class, 'store']);
            Route::get('mis-pagos', function () {
                $distribuidora = \App\Models\Distribuidora::where('user_id', auth()->id())->first();
                if (!$distribuidora) return response()->json([]);
                return response()->json(
                    \App\Models\Pago::where('distribuidora_id', $distribuidora->id)
                        ->where('estatus', '!=', 'en_reclamo')
                        ->orderByDesc('fecha_pago')
                        ->get()
                );
            });
            Route::get('mis-relaciones', function () {
                $distribuidora = \App\Models\Distribuidora::where('user_id', auth()->id())->first();
            if (!$distribuidora) return response()->json([]);

            return response()->json(
                \App\Models\Relacion::with('corte')
                    ->where('distribuidora_id', $distribuidora->id)
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn($r) => [
                        'id'                    => $r->id,
                        'corte'                 => $r->corte,
                        'saldo_anterior'        => $r->saldo_anterior,
                        'total_a_pagar'         => $r->total_a_pagar,
                        'total_pagado'          => \App\Models\Pago::where('relacion_id', $r->id)
                                                    ->where('estatus', 'aplicado')
                                                    ->sum('monto'),
                        'pendiente'             => $r->total_a_pagar - \App\Models\Pago::where('relacion_id', $r->id)
                                                    ->where('estatus', 'aplicado')
                                                    ->sum('monto'),
                        'penalizacion'          => $r->penalizacion,
                        'puntos_generados'      => $r->puntos_generados,
                        'puntos_penalizados'    => $r->puntos_penalizados,
                        'fecha_limite_pago'     => $r->fecha_limite_pago,
                        'fecha_pago_anticipado' => $r->fecha_pago_anticipado,
                        'estatus'               => $r->estatus,
                        'created_at'            => $r->created_at,
                    ])
                );
            });
            Route::get('puntos', function () {
                $distribuidora = \App\Models\Distribuidora::where('user_id', auth()->id())->first();
                if (!$distribuidora) return response()->json(['puntos' => 0, 'valor' => 0]);
                return response()->json([
                    'puntos'            => $distribuidora->puntos_acumulados,
                    'valor_por_punto'   => 2,
                    'valor_total'       => $distribuidora->puntos_acumulados * 2,
                ]);
            });
        });

    // ─── Cajera ───────────────────────────────────────────────────────────
    Route::middleware('role:cajera|administrador')
        ->prefix('cajera')
        ->group(function () {
            Route::get('vales', [ValeController::class, 'index']);
            Route::patch('vales/{id}/ferear', [ValeController::class, 'ferear']);
            Route::get('pagos', [PagoController::class, 'index']);
            Route::post('pagos', [PagoController::class, 'store']);
            Route::get('conciliaciones', [ConciliacionController::class, 'index']);
            Route::post('conciliaciones', [ConciliacionController::class, 'store']);
            Route::post('conciliaciones/manual', [ConciliacionController::class, 'manual']);
            Route::get('distribuidoras', [DistribuidoraController::class, 'index']);
            Route::get('distribuidoras/{id}/creditos', function (int $id) {
                return response()->json(
                    \App\Models\Credito::with('clienteFinal', 'producto')
                        ->where('distribuidora_id', $id)
                        ->where('estatus', 'activo')
                        ->get()
                        ->map(fn($c) => [
                            'id'                => $c->id,
                            'referencia'        => $c->referencia,
                            'cliente'           => $c->clienteFinal?->nombre,
                            'producto'          => $c->producto?->nombre,
                            'saldo_pendiente'   => $c->saldo_pendiente,
                            'pago_quincenal'    => $c->pago_quincenal,
                            'quincenas_pagadas' => $c->quincenas_pagadas,
                            'quincenas_totales' => $c->quincenas_totales,
                        ])
                );
            });
            Route::get('reclamos', [ReclamoGerenteController::class, 'index']);
            Route::patch('reclamos/{id}/resolver', [ReclamoGerenteController::class, 'resolver']);
        });
});