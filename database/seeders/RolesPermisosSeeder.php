<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermisosSeeder extends Seeder
{
    /**
     * Crea (sin duplicar) los permisos del catálogo y el rol Administrador.
     * Se puede ejecutar las veces que haga falta.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('permisos') as $modulo => $definicion) {
            foreach (array_keys($definicion['permisos']) as $accion) {
                Permission::findOrCreate("{$modulo}.{$accion}", 'web');
            }
        }

        Role::findOrCreate('Administrador', 'web')
            ->syncPermissions(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
