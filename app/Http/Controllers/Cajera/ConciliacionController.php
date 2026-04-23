<?php

namespace App\Http\Controllers\Cajera;

use App\Http\Controllers\Controller;
use App\Models\Conciliacion;
use App\Models\ConciliacionDetalle;
use App\Models\Pago;
use App\Services\ConciliacionBancariaService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ConciliacionController extends Controller
{
    public function index(): JsonResponse
{
    $conciliaciones = Conciliacion::with('cajera')
        ->orderByDesc('created_at')
        ->get()
        ->map(fn($c) => [
            'id'              => $c->id,
            'fecha_proceso'   => $c->fecha_proceso,
            'total_registros' => $c->total_registros,
            'correctos'       => $c->correctos,
            'faltantes'       => $c->faltantes,
            'diferencias'     => $c->diferencias,
            'cajera'          => $c->cajera ? ['name' => $c->cajera->name] : null,
            'created_at'      => $c->created_at,
        ]);

    return response()->json($conciliaciones);
}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'archivo_banco' => 'required|file|mimes:xlsx,xls,csv',
            'fecha_proceso' => 'required|date',
        ]);

        $archivo = $request->file('archivo_banco');
        $ruta    = $archivo->store('conciliaciones', 'local');

        // Procesar el archivo Excel
        $registrosBanco = $this->procesarExcel($archivo->getPathname());

        $conciliacion = Conciliacion::create([
            'cajera_id'       => auth()->id(),
            'archivo_banco'   => $ruta,
            'fecha_proceso'   => $request->fecha_proceso,
            'total_registros' => count($registrosBanco),
        ]);

        $correctos   = 0;
        $faltantes   = 0;
        $diferencias = 0;

        foreach ($registrosBanco as $registro) {
            $pago = Pago::where('referencia', $registro['referencia'])
                ->whereDate('fecha_pago', $registro['fecha'])
                ->first();

            if (!$pago) {
                $resultado = 'faltante';
                $faltantes++;
            } elseif (abs($pago->monto - $registro['monto']) > 0.01) {
                $resultado = 'diferencia';
                $diferencias++;
            } else {
                $resultado = 'correcto';
                $correctos++;
            }

            ConciliacionDetalle::create([
                'conciliacion_id' => $conciliacion->id,
                'pago_id'         => $pago?->id,
                'referencia_banco'=> $registro['referencia'],
                'monto_banco'     => $registro['monto'],
                'monto_sistema'   => $pago?->monto,
                'fecha_banco'     => $registro['fecha'],
                'resultado'       => $resultado,
            ]);
        }

        $conciliacion->update([
            'correctos'   => $correctos,
            'faltantes'   => $faltantes,
            'diferencias' => $diferencias,
        ]);

        return response()->json($conciliacion->load('detalles'), 201);
    }

    public function manual(Request $request): JsonResponse
    {
        $data = $request->validate([
            'distribuidora_id' => 'required|exists:distribuidoras,id',
            'monto'            => 'required|numeric|min:1',
            'referencia'       => 'required|string',
            'fecha_pago'       => 'required|date',
        ]);

        $pago = Pago::create([
            'distribuidora_id' => $data['distribuidora_id'],
            'cajera_id'        => auth()->id(),
            'monto'            => $data['monto'],
            'referencia'       => $data['referencia'],
            'fecha_pago'       => $data['fecha_pago'],
            'tipo'             => 'manual',
            'estatus'          => 'aplicado',
        ]);

        return response()->json($pago, 201);
    }

    private function procesarExcel(string $ruta): array
    {
        // Usar maatwebsite/excel para leer el archivo
        $registros = [];

        try {
            $data = \Maatwebsite\Excel\Facades\Excel::toArray([], $ruta);

            if (empty($data) || empty($data[0])) {
                return [];
            }

            $filas = $data[0];
            // Saltar la primera fila (encabezados)
            array_shift($filas);

            foreach ($filas as $fila) {
                if (empty($fila[0])) continue;

                $registros[] = [
                    'referencia' => $fila[0] ?? '',
                    'monto'      => (float) ($fila[1] ?? 0),
                    'fecha'      => $fila[2] ?? now()->toDateString(),
                ];
            }
        } catch (\Exception $e) {
            // Si falla la lectura retornar vacío
        }

        return $registros;
    }
}