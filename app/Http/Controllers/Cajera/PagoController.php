<?php

namespace App\Http\Controllers\Cajera;

use App\Http\Controllers\Controller;
use App\Models\Distribuidora;
use App\Models\Pago;
use App\Models\Relacion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PagoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $pagos = Pago::with('distribuidora.user', 'relacion', 'cajera')
            ->when($request->distribuidora_id, fn($q) =>
                $q->where('distribuidora_id', $request->distribuidora_id)
            )
            ->orderByDesc('fecha_pago')
            ->get();

        return response()->json($pagos);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'distribuidora_id' => 'required|exists:distribuidoras,id',
            'credito_id'       => 'required|exists:creditos,id',
            'relacion_id'      => 'nullable|exists:relaciones,id',
            'monto'            => 'required|numeric|min:1',
            'referencia'       => 'nullable|string',
            'fecha_pago'       => 'required|date',
            'tipo'             => 'required|in:quincenal,anticipado,liquidacion,manual',
        ]);

        $distribuidora = Distribuidora::findOrFail($data['distribuidora_id']);
        $credito       = \App\Models\Credito::where('id', $data['credito_id'])
                            ->where('distribuidora_id', $distribuidora->id)
                            ->where('estatus', 'activo')
                            ->firstOrFail();

        if ($data['monto'] > $credito->saldo_pendiente) {
            return response()->json([
                'message' => "El monto no puede ser mayor al saldo pendiente (\${$credito->saldo_pendiente}).",
            ], 422);
        }

        $data['cajera_id']             = auth()->id();
        $data['requiere_autorizacion'] = $data['tipo'] === 'manual';
        $data['estatus']               = $data['tipo'] === 'manual' ? 'pendiente' : 'aplicado';

        if (empty($data['relacion_id'])) {
            $relacionActiva = \App\Models\Relacion::where('distribuidora_id', $distribuidora->id)
                ->whereIn('estatus', ['pendiente', 'parcial'])
                ->latest()
                ->first();

        if ($relacionActiva) {
            $data['relacion_id'] = $relacionActiva->id;
        }
    }
        $pago = Pago::create($data);

        // Los pagos manuales esperan autorización del gerente — no se aplican aún
        if (!$pago->requiere_autorizacion) {
            $this->aplicarPagoACredito($pago, $credito, $distribuidora);

        // Actualizar estatus de la relación
        if ($pago->relacion_id) {
            $relacion    = \App\Models\Relacion::findOrFail($pago->relacion_id);
            $totalPagado = Pago::where('relacion_id', $relacion->id)
                ->where('estatus', 'aplicado')
                ->sum('monto');

            if ($totalPagado >= $relacion->total_a_pagar) {
                $relacion->update(['estatus' => 'pagada']);
            } else {
                $relacion->update(['estatus' => 'parcial']);
            }
        }
    }

        return response()->json(
            $pago->load('distribuidora.user', 'cajera'),
            201
        );
    }

    private function aplicarPagoACredito(Pago $pago, \App\Models\Credito $credito, Distribuidora $distribuidora): void
    {
        $nuevoSaldo       = $credito->saldo_pendiente - $pago->monto;
        $quincenasPagadas = (int) floor($pago->monto / $credito->pago_quincenal);

        if ($nuevoSaldo <= 0) {
            $credito->update([
                'saldo_pendiente'      => 0,
                'estatus'              => 'liquidado',
                'quincenas_pagadas'    => $credito->quincenas_totales,
                'liquidado_anticipado' => in_array($pago->tipo, ['liquidacion', 'anticipado']),
            ]);
            $distribuidora->increment('credito_disponible', $credito->monto_prestamo);
        } else {
            $credito->update([
                'saldo_pendiente'   => $nuevoSaldo,
                'quincenas_pagadas' => $credito->quincenas_pagadas + $quincenasPagadas,
            ]);
        }
    }
}