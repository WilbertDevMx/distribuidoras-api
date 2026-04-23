<?php

namespace App\Http\Controllers\Cajera;

use App\Http\Controllers\Controller;
use App\Models\Reclamo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReclamoGerenteController extends Controller
{
    public function index(): JsonResponse
    {
        $reclamos = Reclamo::with('distribuidora.user', 'pago', 'resueltoPor')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($reclamos);
    }

    public function activarCajera(int $id): JsonResponse
    {
        $reclamo = Reclamo::findOrFail($id);
        $reclamo->update([
            'estatus'      => 'en_revision',
            'activo_cajera'=> true,
        ]);
        return response()->json(['message' => 'Cajera notificada para corregir el pago.']);
    }

    public function resolver(Request $request, int $id): JsonResponse
    {
        $reclamo = Reclamo::findOrFail($id);

        $data = $request->validate([
            'estatus'    => 'required|in:resuelto,rechazado',
            'resolucion' => 'required|string',
        ]);

        $reclamo->update([
            'estatus'       => $data['estatus'],
            'resolucion'    => $data['resolucion'],
            'resuelto_por'  => auth()->id(),
            'activo_cajera' => false,
        ]);

        if ($data['estatus'] === 'resuelto') {
            $reclamo->pago->update(['estatus' => 'aplicado']);
        }

        return response()->json($reclamo->load('distribuidora.user', 'pago', 'resueltoPor'));
    }
}