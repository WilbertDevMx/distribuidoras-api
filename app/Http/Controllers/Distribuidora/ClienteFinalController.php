<?php

namespace App\Http\Controllers\Distribuidora;

use App\Http\Controllers\Controller;
use App\Models\ClienteFinal;
use App\Models\Distribuidora;
use App\Models\User;
use App\Services\ValidacionFamiliarService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ClienteFinalController extends Controller
{
    public function __construct(
        private ValidacionFamiliarService $familiarService
    ) {}

    public function index(): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $clientes = ClienteFinal::where('distribuidora_id', $distribuidora->id)
            ->orderBy('nombre')
            ->get();

        return response()->json($clientes);
    }

    public function store(Request $request): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();

        if (!$distribuidora) {
            return response()->json(['message' => 'No tienes una distribuidora asignada.'], 403);
        }

        $data = $request->validate([
            'nombre'          => 'required|string|max:150',
            'curp'            => 'nullable|string|max:18|unique:clientes_finales,curp',
            'domicilio'       => 'nullable|string',
            'banco'           => 'nullable|string',
            'cuenta_bancaria' => 'nullable|string',
            'clabe'           => 'nullable|string|size:18',
        ]);

        // Validar que el cliente no sea familiar de la distribuidora
        if (!empty($data['curp'])) {
            $userConCurp = User::where('curp', $data['curp'])->first();
            if ($userConCurp) {
                // Verificar si es familiar de la distribuidora
                if ($this->familiarService->sonFamiliares(
                    auth()->id(),
                    $userConCurp->id
                )) {
                    return response()->json([
                        'message' => 'El cliente no puede ser familiar de la distribuidora.',
                    ], 422);
                }
            }
        }

        // Verificar que el cliente no tenga ya una deuda activa con esta distribuidora
        $clienteExistente = ClienteFinal::where('distribuidora_id', $distribuidora->id)
            ->where('curp', $data['curp'] ?? null)
            ->first();

        if ($clienteExistente) {
            return response()->json([
                'message' => 'Este cliente ya está registrado con tu distribuidora.',
            ], 422);
        }

        $data['distribuidora_id'] = $distribuidora->id;

        $cliente = ClienteFinal::create($data);

        return response()->json($cliente, 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();
        $cliente       = ClienteFinal::where('distribuidora_id', $distribuidora->id)
                            ->findOrFail($id);

        $data = $request->validate([
            'nombre'          => 'sometimes|string|max:150',
            'domicilio'       => 'nullable|string',
            'banco'           => 'nullable|string',
            'cuenta_bancaria' => 'nullable|string',
            'clabe'           => 'nullable|string|size:18',
        ]);

        $cliente->update($data);

        return response()->json($cliente);
    }

    public function registrarDefuncion(Request $request, int $id): JsonResponse
    {
        $distribuidora = $this->distribuidoraActual();
        $cliente       = ClienteFinal::where('distribuidora_id', $distribuidora->id)
                            ->findOrFail($id);

        $data = $request->validate([
            'fecha_defuncion' => 'required|date',
            'acta_defuncion'  => 'required|string',
        ]);

        $cliente->update([
            'estatus'         => 'fallecido',
            'fecha_defuncion' => $data['fecha_defuncion'],
            'acta_defuncion'  => $data['acta_defuncion'],
        ]);

        return response()->json($cliente);
    }

    private function distribuidoraActual(): ?Distribuidora
    {
        return Distribuidora::where('user_id', auth()->id())->first();
    }
}