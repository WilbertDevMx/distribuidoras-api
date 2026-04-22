<?php

namespace App\Http\Controllers\GerenteGeneral;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProductoController extends Controller
{
    public function index(): JsonResponse
    {
        $productos = Producto::with('creadoPor')
            ->orderByDesc('created_at')
            ->get();

        return response()->json($productos);
    }

    public function show(int $id): JsonResponse
    {
        $producto = Producto::with('creadoPor')->findOrFail($id);
        return response()->json($producto);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre'              => 'required|string|max:100',
            'descripcion'         => 'nullable|string',
            'monto_prestamo'      => 'required|numeric|min:1',
            'comision_porcentaje' => 'required|numeric|min:0|max:100',
            'seguro'              => 'required|numeric|min:0',
            'interes_quincenal'   => 'required|numeric|min:0|max:100',
            'quincenas_plazo'     => 'required|integer|min:1',
            'estatus'             => 'nullable|in:activo,inactivo',
        ]);

        $data['creado_por'] = auth()->id();

        $producto = Producto::create($data);

        return response()->json($producto, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $producto = Producto::findOrFail($id);

        $data = $request->validate([
            'nombre'              => 'sometimes|string|max:100',
            'descripcion'         => 'nullable|string',
            'monto_prestamo'      => 'sometimes|numeric|min:1',
            'comision_porcentaje' => 'sometimes|numeric|min:0|max:100',
            'seguro'              => 'sometimes|numeric|min:0',
            'interes_quincenal'   => 'sometimes|numeric|min:0|max:100',
            'quincenas_plazo'     => 'sometimes|integer|min:1',
            'estatus'             => 'nullable|in:activo,inactivo',
        ]);

        $producto->update($data);

        return response()->json($producto);
    }

    public function destroy(int $id): JsonResponse
    {
        $producto = Producto::findOrFail($id);

        if ($producto->creditos()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un producto con créditos activos.',
            ], 422);
        }

        $producto->delete();

        return response()->json(['message' => 'Producto eliminado correctamente.']);
    }
}