<?php

namespace App\Http\Controllers\Coordinador;

use App\Http\Controllers\Controller;
use App\Models\Presolicitud;
use App\Models\User;
use App\Services\ValidacionFamiliarService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PresolicitudController extends Controller
{
    public function __construct(
        private ValidacionFamiliarService $familiarService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $presolicitudes = Presolicitud::with('coordinador', 'verificador', 'sucursal')
            ->when($request->estatus, fn($q) => $q->where('estatus', $request->estatus))
            ->when($request->sucursal_id, fn($q) => $q->where('sucursal_id', $request->sucursal_id))
            ->orderByDesc('created_at')
            ->get();

        return response()->json($presolicitudes);
    }

    public function show(int $id): JsonResponse
    {
        $presolicitud = Presolicitud::with('coordinador', 'verificador', 'sucursal')
            ->findOrFail($id);

        return response()->json($presolicitud);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sucursal_id'                        => 'required|exists:sucursales,id',
            'datos_personales'                   => 'required|array',
            'datos_personales.nombre'            => 'required|string',
            'datos_personales.apellido_paterno'  => 'required|string',
            'datos_personales.apellido_materno'  => 'required|string',
            'datos_personales.fecha_nacimiento'  => 'required|date',
            'datos_personales.curp'              => 'required|string|max:18',
            'datos_personales.telefono'          => 'required|string',
            'datos_familiares'                   => 'nullable|array',
            'domicilio'                          => 'required|array',
            'domicilio.calle'                    => 'required|string',
            'domicilio.colonia'                  => 'required|string',
            'domicilio.municipio'                => 'required|string',
            'domicilio.estado'                   => 'required|string',
            'domicilio.codigo_postal'            => 'required|string',
            'datos_laborales'                    => 'nullable|array',
            'lat'                                => 'nullable|numeric',
            'lng'                                => 'nullable|numeric',
        ]);

        // Validar que el CURP no exista ya en el sistema
        $curp = $data['datos_personales']['curp'];
        if ($this->familiarService->curpExiste($curp)) {
            return response()->json([
                'message' => 'Ya existe un usuario registrado con este CURP.',
            ], 422);
        }

        // Verificar que no sea familiar de una distribuidora existente
        // (se valida más adelante cuando se aprueba)

        $data['coordinador_id'] = auth()->id();
        $data['estatus']        = 'pendiente';

        $presolicitud = Presolicitud::create($data);

        return response()->json(
            $presolicitud->load('coordinador', 'sucursal'),
            201
        );
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $presolicitud = Presolicitud::findOrFail($id);

        // Solo el coordinador puede editar — no puede cambiar estatus ni eliminar
        $data = $request->validate([
            'datos_personales' => 'sometimes|array',
            'datos_familiares' => 'nullable|array',
            'domicilio'        => 'sometimes|array',
            'datos_laborales'  => 'nullable|array',
            'lat'              => 'nullable|numeric',
            'lng'              => 'nullable|numeric',
        ]);

        $presolicitud->update($data);

        return response()->json($presolicitud->load('coordinador', 'verificador', 'sucursal'));
    }
}