<?php

namespace App\Http\Controllers\GerenteGeneral;

use App\Http\Controllers\Controller;
use App\Models\Corte;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CorteController extends Controller
{
    public function index(): JsonResponse
{
    $cortes = Corte::with('configuradoPor')
        ->orderByDesc('created_at')
        ->get()
        ->map(fn($c) => [
            'id'                   => $c->id,
            'dia_1'                => $c->dia_1,
            'dia_2'                => $c->dia_2,
            'fecha_vigencia_desde' => $c->fecha_vigencia_desde,
            'activo'               => $c->activo,
            'configurado_por_id'   => $c->configurado_por,
            'configurado_por'      => $c->configuradoPor?->name,
            'created_at'           => $c->created_at,
        ]);

    return response()->json($cortes);
}

    public function show(int $id): JsonResponse
    {
        $corte = Corte::with('configuradoPor')->findOrFail($id);
        return response()->json($corte);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'dia_1'               => 'required|integer|min:1|max:28',
            'dia_2'               => 'required|integer|min:1|max:28',
            'fecha_vigencia_desde'=> 'required|date|after:today',
        ]);

        // Desactivar corte anterior
        Corte::where('activo', true)->update(['activo' => false]);

        $data['activo']          = true;
        $data['configurado_por'] = auth()->id();

        $corte = Corte::create($data);

        return response()->json($corte, 201);
    }

    public function corteActivo(): JsonResponse
    {
        $corte = Corte::where('activo', true)->latest()->first();

        if (!$corte) {
            return response()->json(['message' => 'No hay corte activo.'], 404);
        }

        return response()->json($corte);
    }
}