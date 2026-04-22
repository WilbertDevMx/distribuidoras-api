<?php

namespace App\Services;

use App\Models\Producto;

class CalculoFinancieroService
{
    public function calcularCredito(Producto $producto, string $categoria): array
    {
        $ganancia = match($categoria) {
            'cobre' => 0.03,
            'plata' => 0.06,
            'oro'   => 0.10,
        };

        $comision      = $producto->monto_prestamo * ($producto->comision_porcentaje / 100);
        $interes_total = $producto->monto_prestamo
                         * ($producto->interes_quincenal / 100)
                         * $producto->quincenas_plazo;
        $total          = $producto->monto_prestamo + $comision + $producto->seguro + $interes_total;
        $pago_quincenal = $total / $producto->quincenas_plazo;

        return [
            'monto_prestamo'  => round($producto->monto_prestamo, 2),
            'comision'        => round($comision, 2),
            'seguro'          => round($producto->seguro, 2),
            'interes_total'   => round($interes_total, 2),
            'total'           => round($total, 2),
            'pago_quincenal'  => round($pago_quincenal, 2),
            'ganancia_dist'   => round($total * $ganancia, 2),
        ];
    }

    public function calcularPuntos(float $totalProductos, bool $pagoTardio): int
    {
        $base = (int) floor($totalProductos / 1200) * 3;

        if ($pagoTardio) {
            $base = (int) floor($base * 0.80); // -20%
        }

        return $base;
    }

    public function valorPuntos(int $puntos, float $valorPorPunto = 2.00): float
    {
        return round($puntos * $valorPorPunto, 2);
    }

    public function penalizacionNoPago(): float
    {
        return 300.00;
    }

    public function calcularLiquidacionAnticipada(float $saldoPendiente, float $interesPendiente): float
    {
        // Al liquidar anticipado se ahorra el % de interés pendiente
        return round($saldoPendiente - $interesPendiente, 2);
    }
}