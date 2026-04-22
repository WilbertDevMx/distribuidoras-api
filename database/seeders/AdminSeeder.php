<?php

namespace Database\Seeders;

use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Crear la sucursal matriz primero
        $matriz = Sucursal::create([
            'nombre'    => 'Matriz',
            'es_matriz' => true,
            'estatus'   => 'activa',
        ]);

        // Crear el administrador
        $admin = User::create([
            'sucursal_id' => $matriz->id,
            'name'        => 'Administrador',
            'email'       => 'admin@distribuidoras.com',
            'password'    => Hash::make('password'),
        ]);

        $admin->assignRole('administrador');
    }
}