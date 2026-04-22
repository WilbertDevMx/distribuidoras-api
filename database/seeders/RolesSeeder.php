<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'administrador',
            'gerente_general',
            'gerente_sucursal',
            'coordinador',
            'verificador',
            'cajera',
            'distribuidora',
        ];

        foreach ($roles as $rol) {
            Role::firstOrCreate(['name' => $rol, 'guard_name' => 'web']);
        }

        $permisos = [
            'usuarios.ver', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar',
            'sucursales.ver', 'sucursales.crear', 'sucursales.editar', 'sucursales.eliminar',
            'productos.ver', 'productos.crear', 'productos.editar', 'productos.eliminar',
            'distribuidoras.ver', 'distribuidoras.aprobar', 'distribuidoras.editar',
            'distribuidoras.baja', 'distribuidoras.categoria', 'distribuidoras.credito',
            'presolicitudes.ver', 'presolicitudes.crear', 'presolicitudes.verificar',
            'presolicitudes.aprobar',
            'vales.ver', 'vales.ferear',
            'prevales.ver', 'prevales.crear', 'prevales.cancelar',
            'pagos.ver', 'pagos.registrar',
            'conciliacion.ver', 'conciliacion.subir', 'conciliacion.manual',
            'reclamos.ver', 'reclamos.crear', 'reclamos.resolver',
            'cortes.ver', 'cortes.configurar',
            'reportes.global', 'reportes.sucursal',
            'puntos.ver', 'puntos.configurar',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        Role::findByName('administrador', 'web')
            ->syncPermissions(Permission::all());

        Role::findByName('gerente_general', 'web')->syncPermissions([
            'usuarios.ver','usuarios.crear','usuarios.editar','usuarios.eliminar',
            'sucursales.ver','sucursales.crear','sucursales.editar','sucursales.eliminar',
            'productos.ver','productos.crear','productos.editar','productos.eliminar',
            'distribuidoras.ver','distribuidoras.aprobar','distribuidoras.baja',
            'distribuidoras.categoria','distribuidoras.credito',
            'cortes.ver','cortes.configurar',
            'reportes.global',
            'puntos.ver','puntos.configurar',
            'presolicitudes.ver','presolicitudes.aprobar',
        ]);

        Role::findByName('gerente_sucursal', 'web')->syncPermissions([
            'distribuidoras.ver','distribuidoras.aprobar','distribuidoras.editar',
            'distribuidoras.baja','distribuidoras.categoria','distribuidoras.credito',
            'presolicitudes.ver','presolicitudes.aprobar',
            'reportes.sucursal',
            'reclamos.ver','reclamos.resolver',
            'puntos.ver',
        ]);

        Role::findByName('coordinador', 'web')->syncPermissions([
            'presolicitudes.ver','presolicitudes.crear',
            'distribuidoras.ver',
            'reclamos.ver',
            'reportes.sucursal',
        ]);

        Role::findByName('verificador', 'web')->syncPermissions([
            'presolicitudes.ver','presolicitudes.verificar',
        ]);

        Role::findByName('cajera', 'web')->syncPermissions([
            'vales.ver','vales.ferear',
            'pagos.ver','pagos.registrar',
            'conciliacion.ver','conciliacion.subir','conciliacion.manual',
            'reclamos.ver',
        ]);

        Role::findByName('distribuidora', 'web')->syncPermissions([
            'prevales.ver','prevales.crear','prevales.cancelar',
            'reclamos.ver','reclamos.crear',
            'puntos.ver',
        ]);
    }
}