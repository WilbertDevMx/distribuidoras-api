<?php

namespace App\Http\Controllers\Distribuidora;

use App\Http\Controllers\Controller;
use App\Models\Distribuidora;
use App\Models\Reclamo;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ReclamoController extends Controller
{
    public function index(): JsonResponse
    {
        $distribuidora = Distribuidora::where('user_id', auth()->id())->first();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $reclamos = Reclamo::with('pago', 'resueltoPor')
            ->where('distribuidora_id', $distribuidora->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($reclamos);
    }

    public function store(Request $request): JsonResponse
    {
        $distribuidora = Distribuidora::where('user_id', auth()->id())->first();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $data = $request->validate([
            'pago_id'     => 'required|exists:pagos,id',
            'descripcion' => 'required|string',
            'comprobante' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $ruta = $request->file('comprobante')->store('reclamos', 'public');

        $reclamo = Reclamo::create([
            'distribuidora_id' => $distribuidora->id,
            'pago_id'          => $data['pago_id'],
            'descripcion'      => $data['descripcion'],
            'comprobante'      => $ruta,
            'estatus'          => 'abierto',
        ]);

        // Marcar el pago como en reclamo
        $reclamo->pago->update(['estatus' => 'en_reclamo']);

        return response()->json($reclamo->load('pago'), 201);
    }
}