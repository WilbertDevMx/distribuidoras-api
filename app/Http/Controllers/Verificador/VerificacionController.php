<?php

namespace App\Http\Controllers\Verificador;

use App\Http\Controllers\Controller;
use App\Models\Presolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VerificacionController extends Controller
{
    public function index(): JsonResponse
    {
        // El verificador solo ve las presolicitudes asignadas o pendientes
        $presolicitudes = Presolicitud::with('coordinador', 'sucursal')
            ->whereIn('estatus', ['pendiente', 'asignada'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json($presolicitudes);
    }

    public function verificar(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        $data = $request->validate([
            'estatus'      => 'required|in:verificada,rechazada',
            'comentarios'  => 'nullable|string',
        ]);

        $presolicitud->update([
            'estatus'       => $data['estatus'],
            'verificador_id'=> auth()->id(),
            'comentarios'   => $data['comentarios'] ?? null,
        ]);

        // Notificar al coordinador (se implementará con notificaciones)

        return response()->json($presolicitud->load('coordinador', 'verificador', 'sucursal'));
    }
}