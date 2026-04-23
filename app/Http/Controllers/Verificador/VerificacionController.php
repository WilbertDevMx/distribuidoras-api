<?php

namespace App\Http\Controllers\Verificador;

use App\Http\Controllers\Controller;
use App\Models\Evidencia;
use App\Models\Presolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class VerificacionController extends Controller
{
    public function index(): JsonResponse
    {
        $presolicitudes = Presolicitud::with('coordinador', 'sucursal', 'evidencias')
            ->whereIn('estatus', ['pendiente', 'asignada'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json($presolicitudes);
    }

    public function show(int $id): JsonResponse
    {
        $presolicitud = Presolicitud::with('coordinador', 'sucursal', 'evidencias.subidoPor')
            ->findOrFail($id);

        return response()->json($presolicitud);
    }

    public function verificar(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        $data = $request->validate([
            'estatus'     => 'required|in:verificada,rechazada',
            'comentarios' => 'nullable|string',
        ]);

        $presolicitud->update([
            'estatus'        => $data['estatus'],
            'verificador_id' => auth()->id(),
            'comentarios'    => $data['comentarios'] ?? null,
        ]);

        return response()->json($presolicitud->load('coordinador', 'verificador', 'sucursal'));
    }

    public function subirEvidencia(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        $request->validate([
            'archivo' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            'tipo'    => 'required|in:ine,comprobante_domicilio,buro_credito,vehiculo,foto_domicilio,otro',
        ]);

        $archivo = $request->file('archivo');
        $ruta    = $archivo->store('evidencias', 'public');

        $evidencia = Evidencia::create([
            'evidenciable_type' => Presolicitud::class,
            'evidenciable_id'   => $presolicitud->id,
            'ruta'              => $ruta,
            'nombre_original'   => $archivo->getClientOriginalName(),
            'tipo'              => $request->tipo,
            'subido_por'        => auth()->id(),
        ]);

        return response()->json($evidencia, 201);
    }

    public function eliminarEvidencia(int $id): JsonResponse
    {
        $evidencia = Evidencia::findOrFail($id);
        \Storage::disk('public')->delete($evidencia->ruta);
        $evidencia->delete();

        return response()->json(['message' => 'Evidencia eliminada.']);
    }
}