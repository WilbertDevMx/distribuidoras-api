<?php

namespace App\Services;

use App\Models\Familiar;
use App\Models\User;

class ValidacionFamiliarService
{
    // Verifica si dos usuarios son familiares
    public function sonFamiliares(int $userId1, int $userId2): bool
    {
        return Familiar::where(function ($q) use ($userId1, $userId2) {
            $q->where('user_id', $userId1)
              ->where('familiar_user_id', $userId2);
        })->orWhere(function ($q) use ($userId1, $userId2) {
            $q->where('user_id', $userId2)
              ->where('familiar_user_id', $userId1);
        })->exists();
    }

    // Verifica si un CURP ya existe en el sistema como usuario o distribuidora
    public function curpExiste(string $curp): bool
    {
        return User::where('curp', $curp)->exists();
    }

    // Verifica si hay familiares en la misma sucursal
    public function tieneFamiliarEnSucursal(int $userId, int $sucursalId): bool
    {
        // Obtener todos los familiares del usuario
        $familiaresIds = Familiar::where('user_id', $userId)
            ->pluck('familiar_user_id')
            ->merge(
                Familiar::where('familiar_user_id', $userId)
                    ->pluck('user_id')
            );

        return User::whereIn('id', $familiaresIds)
            ->where('sucursal_id', $sucursalId)
            ->exists();
    }

    // Registrar relación familiar bidireccional
    public function registrarFamiliar(int $userId, int $familiarId, string $parentesco): void
    {
        Familiar::firstOrCreate([
            'user_id'           => $userId,
            'familiar_user_id'  => $familiarId,
        ], [
            'parentesco' => $parentesco,
        ]);
    }
}