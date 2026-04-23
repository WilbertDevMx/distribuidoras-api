<?php

namespace App\Http\Controllers\Cajera;

use App\Http\Controllers\Controller;
use App\Models\Credito;
use App\Models\PreVale;
use App\Models\Vale;
use App\Services\CalculoFinancieroService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ValeController extends Controller
{
    public function __construct(
        private CalculoFinancieroService $calculoService
    ) {}

    public function index(): JsonResponse
    {
        $preVales = PreVale::with('clienteFinal', 'producto', 'distribuidora.user')
            ->whereIn('estatus', ['pendiente', 'aprobado'])
            ->orderByDesc('created_at')
            ->get();

        return response()->json($preVales);
    }

    public function ferear(Request $request, int $id): JsonResponse
    {
        $preVale = PreVale::with('distribuidora', 'producto', 'clienteFinal')
            ->findOrFail($id);

        $data = $request->validate([
            'estatus'         => 'required|in:aprobado,rechazado',
            'motivo_rechazo'  => 'nullable|string',
        ]);

        if ($data['estatus'] === 'rechazado') {
            $preVale->update(['estatus' => 'rechazado']);

            Vale::create([
                'pre_vale_id'    => $preVale->id,
                'cajera_id'      => auth()->id(),
                'monto'          => $preVale->monto_solicitado,
                'estatus'        => 'rechazado',
                'motivo_rechazo' => $data['motivo_rechazo'] ?? null,
                'fecha_fereo'    => now(),
            ]);

            return response()->json(['message' => 'Vale rechazado.']);
        }

        // Aprobar — crear crédito
        $distribuidora = $preVale->distribuidora;
        $producto      = $preVale->producto;

        $calculo = $this->calculoService->calcularCredito(
            $producto,
            $distribuidora->categoria
        );

        $credito = Credito::create([
            'distribuidora_id'  => $distribuidora->id,
            'cliente_final_id'  => $preVale->cliente_final_id,
            'producto_id'       => $producto->id,
            'corte_id'          => \App\Models\Corte::where('activo', true)->latest()->first()->id,
            'referencia'        => strtoupper('CRED-' . uniqid()),  // ← agregar
            'monto_prestamo'    => $calculo['monto_prestamo'],
            'comision'          => $calculo['comision'],
            'seguro'            => $calculo['seguro'],
            'interes_total'     => $calculo['interes_total'],
            'total'             => $calculo['total'],
            'pago_quincenal'    => $calculo['pago_quincenal'],
            'saldo_pendiente'   => $calculo['total'],
            'quincenas_totales' => $producto->quincenas_plazo,
        ]);

        // Descontar del crédito disponible
        $distribuidora->decrement('credito_disponible', $producto->monto_prestamo);

        $preVale->update(['estatus' => 'aprobado']);

        Vale::create([
            'pre_vale_id' => $preVale->id,
            'cajera_id'   => auth()->id(),
            'credito_id'  => $credito->id,
            'monto'       => $producto->monto_prestamo,
            'estatus'     => 'aprobado',
            'fecha_fereo' => now(),
        ]);

        return response()->json([
            'message' => 'Vale aprobado y crédito creado correctamente.',
            'credito' => $credito,
        ]);
    }
}