<?php

namespace App\Jobs;

use App\Models\Corte;
use App\Models\Credito;
use App\Models\Distribuidora;
use App\Models\Pago;
use App\Models\Relacion;
use App\Services\CalculoFinancieroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcesarCorte implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private ?int $corteId = null
    ) {}

    public function handle(CalculoFinancieroService $calculoService): void
    {
        $corte = $this->corteId
            ? Corte::findOrFail($this->corteId)
            : Corte::where('activo', true)->latest()->first();

        if (!$corte) {
            Log::warning('ProcesarCorte: No hay corte activo.');
            return;
        }

        Log::info("ProcesarCorte: Procesando corte #{$corte->id}");

        // Obtener todas las distribuidoras activas y morosas
        $distribuidoras = Distribuidora::whereIn('estatus', ['activa', 'morosa'])->get();

        foreach ($distribuidoras as $distribuidora) {
            $this->procesarDistribuidora($distribuidora, $corte, $calculoService);
        }

        Log::info("ProcesarCorte: Corte #{$corte->id} procesado. {$distribuidoras->count()} distribuidoras.");
    }

    private function procesarDistribuidora(
        Distribuidora $distribuidora,
        Corte $corte,
        CalculoFinancieroService $calculoService
    ): void {
        // Evitar duplicados
        $relacionExiste = Relacion::where('distribuidora_id', $distribuidora->id)
            ->where('corte_id', $corte->id)
            ->exists();

        if ($relacionExiste) return;

        // Calcular total a pagar (suma de pagos quincenales de créditos activos)
        $creditosActivos = Credito::where('distribuidora_id', $distribuidora->id)
            ->where('estatus', 'activo')
            ->get();

        if ($creditosActivos->isEmpty()) return;

        $totalAPagar = $creditosActivos->sum('pago_quincenal');
        $saldoAnterior = 0;

        // Verificar si hubo penalización en el corte anterior
        $relacionAnterior = Relacion::where('distribuidora_id', $distribuidora->id)
            ->whereIn('estatus', ['pendiente', 'parcial', 'morosa'])
            ->latest()
            ->first();

        $penalizacion = 0;

        if ($relacionAnterior) {
            // Aplicar penalización por no pago
            $penalizacion  = $calculoService->penalizacionNoPago();
            $saldoAnterior = $relacionAnterior->total_a_pagar - $this->totalPagadoEnRelacion($relacionAnterior->id);

            // Marcar como morosa si no pagó
            if ($saldoAnterior > 0 && !$distribuidora->tiene_tolerancia) {
                $distribuidora->update(['estatus' => 'morosa']);

                // Sumar penalización al saldo de créditos
                foreach ($creditosActivos as $credito) {
                    $credito->increment('saldo_pendiente', $penalizacion / $creditosActivos->count());
                }
            }
        }

        // Calcular fecha límite de pago (5 días después del corte)
        $fechaCorte        = now()->day($corte->dia_1)->startOfDay();
        $fechaLimite       = $fechaCorte->copy()->addDays(5);
        $fechaAnticipado   = $fechaCorte->copy()->subDays(3);

        // Calcular puntos del corte
        $totalProductos    = $creditosActivos->sum('monto_prestamo');
        $pagoFueAnticipado = $this->verificarPagoAnticipado($distribuidora->id, $fechaAnticipado);
        $pagoFueTardio     = $relacionAnterior && $saldoAnterior > 0;

        $puntosGenerados   = $calculoService->calcularPuntos($totalProductos, $pagoFueTardio);
        $puntosPenalizados = $pagoFueTardio ? (int) floor($puntosGenerados * 0.20) : 0;
        $puntosNetos       = $puntosGenerados - $puntosPenalizados;

        // Crear la relación
        Relacion::create([
            'distribuidora_id'     => $distribuidora->id,
            'corte_id'             => $corte->id,
            'saldo_anterior'       => $saldoAnterior,
            'total_a_pagar'        => $totalAPagar + $penalizacion + $saldoAnterior,
            'penalizacion'         => $penalizacion,
            'puntos_generados'     => $puntosNetos,
            'puntos_penalizados'   => $puntosPenalizados,
            'fecha_limite_pago'    => $fechaLimite,
            'fecha_pago_anticipado'=> $fechaAnticipado,
            'estatus'              => 'pendiente',
        ]);

        // Acumular puntos en la distribuidora
        if ($puntosNetos > 0) {
            $distribuidora->increment('puntos_acumulados', $puntosNetos);
        }
    }

    private function totalPagadoEnRelacion(int $relacionId): float
    {
        return Pago::where('relacion_id', $relacionId)
            ->where('estatus', 'aplicado')
            ->sum('monto');
    }

    private function verificarPagoAnticipado(int $distribuidoraId, $fechaAnticipado): bool
    {
        return Pago::where('distribuidora_id', $distribuidoraId)
            ->where('tipo', 'anticipado')
            ->where('fecha_pago', '<=', $fechaAnticipado)
            ->exists();
    }
}