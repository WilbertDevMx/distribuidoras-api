<?php

namespace App\Http\Controllers\GerenteSucursal;

use App\Http\Controllers\Controller;
use App\Models\Distribuidora;
use App\Models\Presolicitud;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class DistribuidoraController extends Controller
{
    public function index(Request $request): JsonResponse
{
    $distribuidoras = Distribuidora::with('user', 'sucursal', 'coordinador')
        ->when($request->estatus, fn($q) => $q->where('estatus', $request->estatus))
        ->orderByDesc('created_at')
        ->get()
        ->map(fn($d) => [
            'id'                => $d->id,
            'user_id'           => $d->user_id,
            'sucursal_id'       => $d->sucursal_id,
            'coordinador_id'    => $d->coordinador_id,
            'categoria'         => $d->categoria,
            'limite_credito'    => $d->limite_credito,
            'credito_disponible'=> $d->credito_disponible,
            'saldo_pendiente'   => $d->creditos()
                                    ->where('estatus', 'activo')
                                    ->sum('saldo_pendiente'),
            'puntos_acumulados' => $d->puntos_acumulados,
            'estatus'           => $d->estatus,
            'referencia_pago'   => $d->referencia_pago,
            'tiene_tolerancia'  => $d->tiene_tolerancia,
            'user'              => $d->user ? [
                'id'      => $d->user->id,
                'name'    => $d->user->name,
                'email'   => $d->user->email,
                'telefono'=> $d->user->telefono,
            ] : null,
            'sucursal'          => $d->sucursal ? [
                'id'     => $d->sucursal->id,
                'nombre' => $d->sucursal->nombre,
            ] : null,
            'coordinador'       => $d->coordinador ? [
                'id'   => $d->coordinador->id,
                'name' => $d->coordinador->name,
            ] : null,
        ]);

    return response()->json($distribuidoras);
}

    public function aprobar(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        if (!in_array($presolicitud->estatus, ['verificada'])) {
            return response()->json([
                'message' => 'Solo se pueden aprobar presolicitudes verificadas.',
            ], 422);
        }

        $data = $request->validate([
            'categoria'       => 'required|in:cobre,plata,oro',
            'limite_credito'  => 'required|numeric|min:1',
            'coordinador_id'  => 'required|exists:users,id',
            'password'        => ['required', 'string', 'min:10'],
        ]);

        $datosPersonales = $presolicitud->datos_personales;

        // Crear el usuario
        $user = User::create([
            'sucursal_id' => $presolicitud->sucursal_id,
            'name'        => $datosPersonales['nombre'] . ' ' .
                             $datosPersonales['apellido_paterno'] . ' ' .
                             $datosPersonales['apellido_materno'],
            'email'       => $datosPersonales['email'] ?? strtolower(
                                 $datosPersonales['curp']
                             ) . '@distribuidora.test',
            'password'    => Hash::make($data['password']),
            'telefono'    => $datosPersonales['telefono'] ?? null,
            'curp'        => $datosPersonales['curp'],
        ]);

        $user->assignRole('distribuidora');

        // Crear la distribuidora
        $distribuidora = Distribuidora::create([
            'user_id'          => $user->id,
            'sucursal_id'      => $presolicitud->sucursal_id,
            'coordinador_id'   => $data['coordinador_id'],
            'presolicitud_id'  => $presolicitud->id,
            'categoria'        => $data['categoria'],
            'limite_credito'   => $data['limite_credito'],
            'credito_disponible'=> $data['limite_credito'],
            'referencia_pago'  => strtoupper(uniqid('REF-')),
        ]);

        // Actualizar estatus de la presolicitud
        $presolicitud->update(['estatus' => 'aprobada']);

        return response()->json(
            $distribuidora->load('user', 'sucursal', 'coordinador'),
            201
        );
    }

    public function rechazar(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        $data = $request->validate([
            'comentarios' => 'required|string',
        ]);

        $presolicitud->update([
            'estatus'     => 'rechazada',
            'comentarios' => $data['comentarios'],
        ]);

        return response()->json(['message' => 'Presolicitud rechazada.']);
    }

    public function categoria(Request $request, int $id): JsonResponse
    {
        $distribuidora = Distribuidora::findOrFail($id);

        $data = $request->validate([
            'categoria' => 'required|in:cobre,plata,oro',
        ]);

        $distribuidora->update($data);

        return response()->json($distribuidora);
    }

    public function credito(Request $request, int $id): JsonResponse
    {
        $distribuidora = Distribuidora::findOrFail($id);

        $data = $request->validate([
            'limite_credito'  => 'required|numeric|min:0',
            'tiene_tolerancia'=> 'nullable|boolean',
        ]);

        $diferencia = $data['limite_credito'] - $distribuidora->limite_credito;
        $distribuidora->update([
            'limite_credito'    => $data['limite_credito'],
            'credito_disponible'=> $distribuidora->credito_disponible + $diferencia,
            'tiene_tolerancia'  => $data['tiene_tolerancia'] ?? $distribuidora->tiene_tolerancia,
        ]);

        return response()->json($distribuidora);
    }
    public function baja(Request $request, int $id): JsonResponse
    {
        $distribuidora = Distribuidora::findOrFail($id);

        $data = $request->validate([
            'motivo' => 'required|string',
        ]);

        $distribuidora->update([
            'estatus' => 'baja',
        ]);

        return response()->json(['message' => 'Distribuidora dada de baja correctamente.']);
    }

    public function reasignarCoordinador(Request $request): JsonResponse
    {
        $data = $request->validate([
            'coordinador_origen_id'  => 'required|exists:users,id',
            'coordinador_destino_id' => 'required|exists:users,id|different:coordinador_origen_id',
        ]);

        $cantidad = Distribuidora::where('coordinador_id', $data['coordinador_origen_id'])
            ->update(['coordinador_id' => $data['coordinador_destino_id']]);

        return response()->json([
            'message'   => "Se reasignaron {$cantidad} distribuidoras correctamente.",
            'cantidad'  => $cantidad,
        ]);
    }
}