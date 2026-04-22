<?php

namespace App\Http\Controllers\GerenteGeneral;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SucursalController extends Controller
{
    public function index(): JsonResponse
    {
        $sucursales = Sucursal::all();
        return response()->json($sucursales);
    }

    public function show(int $id): JsonResponse
    {
        $sucursal = Sucursal::with('matriz', 'sucursales', 'users')->findOrFail($id);
        return response()->json($sucursal);
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $data = $request->validate([
                'nombre'    => 'required|string|max:100',
                'parent_id' => 'nullable|exists:sucursales,id',
                'direccion' => 'nullable|string|max:255',
                'telefono'  => 'nullable|string|max:20',
                'estatus'   => 'nullable|in:activa,inactiva',
            ]);

            if (empty($data['parent_id'])) {
                $existeMatriz = Sucursal::where('es_matriz', true)->exists();
                if ($existeMatriz) {
                    return response()->json([
                        'message' => 'Ya existe una sucursal matriz.',
                    ], 422);
                }
                $data['es_matriz'] = true;
            }

            $sucursal = Sucursal::create($data);
            return response()->json($sucursal, 201);

        } catch (\Throwable $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ], 500);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $sucursal = Sucursal::findOrFail($id);

        $data = $request->validate([
            'nombre'    => 'sometimes|string|max:100',
            'parent_id' => 'nullable|exists:sucursales,id',
            'direccion' => 'nullable|string|max:255',
            'telefono'  => 'nullable|string|max:20',
            'estatus'   => 'nullable|in:activa,inactiva',
        ]);

        $sucursal->update($data);
        return response()->json($sucursal);
    }

    public function destroy(int $id): JsonResponse
    {
        $sucursal = Sucursal::findOrFail($id);

        if ($sucursal->es_matriz) {
            return response()->json([
                'message' => 'No se puede eliminar la sucursal matriz.',
            ], 422);
        }

        if ($sucursal->distribuidoras()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una sucursal con distribuidoras activas.',
            ], 422);
        }

        $sucursal->delete();
        return response()->json(['message' => 'Sucursal eliminada correctamente.']);
    }
}