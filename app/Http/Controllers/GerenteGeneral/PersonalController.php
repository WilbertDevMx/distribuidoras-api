<?php

namespace App\Http\Controllers\GerenteGeneral;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class PersonalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::with('sucursal', 'roles')
            ->when($request->sucursal_id, fn($q) =>
                $q->where('sucursal_id', $request->sucursal_id)
            )
            ->when($request->rol, fn($q) =>
                $q->role($request->rol)
            )
            ->orderBy('name')
            ->get()
            ->map(fn($u) => $this->userResource($u));

        return response()->json($users);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::with('sucursal', 'roles')->findOrFail($id);
        return response()->json($this->userResource($user));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sucursal_id' => 'required|exists:sucursales,id',
            'name'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email',
            'password'    => ['required', 'string', 'min:10', 'regex:/[A-Z]/', 'regex:/[a-z]/', 'regex:/[0-9]/', 'regex:/[!@#$%^&*(),.?":{}|<>]/'],
            'telefono'    => 'nullable|string|max:20',
            'curp'        => 'nullable|string|max:18|unique:users,curp',
            'rol'         => 'required|in:gerente_general,gerente_sucursal,coordinador,verificador,cajera',
        ]);

        $user = User::create([
            'sucursal_id' => $data['sucursal_id'],
            'name'        => $data['name'],
            'email'       => $data['email'],
            'password'    => Hash::make($data['password']),
            'telefono'    => $data['telefono'] ?? null,
            'curp'        => $data['curp'] ?? null,
        ]);

        $user->assignRole($data['rol']);

        return response()->json($this->userResource($user->load('sucursal', 'roles')), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'sucursal_id' => 'sometimes|exists:sucursales,id',
            'name'        => 'sometimes|string|max:100',
            'email'       => 'sometimes|email|unique:users,email,' . $id,
            'password'    => 'nullable|string|min:10',
            'telefono'    => 'nullable|string|max:20',
            'curp'        => 'nullable|string|max:18|unique:users,curp,' . $id,
            'rol'         => 'sometimes|in:gerente_general,gerente_sucursal,coordinador,verificador,cajera',
        ]);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $rol = $data['rol'] ?? null;
        unset($data['rol']);

        $user->update($data);

        if ($rol) {
            $user->syncRoles([$rol]);
        }

        return response()->json($this->userResource($user->load('sucursal', 'roles')));
    }

    public function destroy(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->hasRole('administrador')) {
            return response()->json([
                'message' => 'No se puede eliminar al administrador.',
            ], 422);
        }

        $user->delete();
        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }

    private function validarFamiliarMismaSucursal(Request $request): void
    {
        // Se implementará con ValidacionFamiliarService en el módulo de presolicitudes
    }

    private function userResource(User $user): array
    {
        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'telefono'   => $user->telefono,
            'curp'       => $user->curp,
            'sucursal_id'=> $user->sucursal_id,
            'roles'      => $user->getRoleNames(),
            'sucursal'   => $user->sucursal ? [
                'id'     => $user->sucursal->id,
                'nombre' => $user->sucursal->nombre,
            ] : null,
            'created_at' => $user->created_at,
        ];
    }
}