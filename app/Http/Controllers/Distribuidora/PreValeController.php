<?php

namespace App\Http\Controllers\Distribuidora;

use App\Http\Controllers\Controller;
use App\Models\ClienteFinal;
use App\Models\Credito;
use App\Models\Distribuidora;
use App\Models\PreVale;
use App\Models\Producto;
use App\Services\CalculoFinancieroService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PreValeController extends Controller
{
    public function __construct(
        private CalculoFinancieroService $calculoService
    ) {}

    public function index(): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $preVales = PreVale::with('clienteFinal', 'producto')
            ->where('distribuidora_id', $distribuidora->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json($preVales);
    }

    public function store(Request $request): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $data = $request->validate([
            'cliente_final_id' => 'required|exists:clientes_finales,id',
            'producto_id'      => 'required|exists:productos,id',
            'fecha_expiracion' => 'nullable|date|after:today',
        ]);

        // Verificar que el cliente pertenece a esta distribuidora
        $cliente = ClienteFinal::where('id', $data['cliente_final_id'])
            ->where('distribuidora_id', $distribuidora->id)
            ->first();

        if (!$cliente) {
            return response()->json([
                'message' => 'El cliente no pertenece a tu distribuidora.',
            ], 422);
        }

        // Verificar que el cliente no tenga deuda activa
        $tieneDeuda = Credito::where('cliente_final_id', $cliente->id)
            ->where('estatus', 'activo')
            ->exists();

        if ($tieneDeuda) {
            return response()->json([
                'message' => 'El cliente tiene una deuda activa. No se puede asignar otro vale.',
            ], 422);
        }

        // Verificar crédito disponible de la distribuidora
        $producto = Producto::findOrFail($data['producto_id']);

        if (!$distribuidora->tieneCreditoDisponible($producto->monto_prestamo)) {
            return response()->json([
                'message' => 'No tienes crédito disponible suficiente para este producto.',
            ], 422);
        }

        $data['distribuidora_id']  = $distribuidora->id;
        $data['monto_solicitado']  = $producto->monto_prestamo;
        $data['estatus']           = 'pendiente';

        $preVale = PreVale::create($data);

        return response()->json(
            $preVale->load('clienteFinal', 'producto'),
            201
        );
    }

    public function cancelar(int $id): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();

        $preVale = PreVale::where('distribuidora_id', $distribuidora->id)
            ->findOrFail($id);

        if (!in_array($preVale->estatus, ['pendiente', 'aprobado'])) {
            return response()->json([
                'message' => 'Solo se pueden cancelar pre-vales pendientes o aprobados.',
            ], 422);
        }

        $preVale->update(['estatus' => 'cancelado']);

        return response()->json(['message' => 'Pre-vale cancelado correctamente.']);
    }

    private function distribuidoraActual(): ?Distribuidora
    {
        return Distribuidora::where('user_id', auth()->id())->first();
    }
}