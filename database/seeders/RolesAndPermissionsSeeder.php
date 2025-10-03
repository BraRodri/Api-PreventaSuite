<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permisos = array(
            'Ver Roles y Permisos',
            'Crear Roles',
            'Editar Roles',
            'Eliminar Roles',

            'Ver Usuarios',
            'Crear Usuarios',
            'Editar Usuarios',
            'Eliminar Usuarios',

            'Ver Clientes',
            'Crear Clientes',
            'Editar Clientes',
            'Eliminar Clientes',

            'Ver Servicios',
            'Crear Servicios',
            'Editar Servicios',
            'Eliminar Servicios',
        );

        foreach ($permisos as $key => $value) {
            Permission::create([ 'name' => $value ]);
        }

        //ROLES
        $role_administrador = Role::create(['name' => 'ADMINISTRADOR']);

        $permisos = Permission::all();
        if(count($permisos) > 0){
            foreach ($permisos as $key => $value) {
                $role_administrador->givePermissionTo($value->name);
            }
        }
    }
}
