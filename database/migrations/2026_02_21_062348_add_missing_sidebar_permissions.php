<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permissions = [
            // Sales
            ['name' => 'Ver Ventas', 'slug' => 'sales.view', 'module' => 'Ventas'],
            ['name' => 'Crear Venta', 'slug' => 'sales.create', 'module' => 'Ventas'],
            ['name' => 'Editar Venta', 'slug' => 'sales.edit', 'module' => 'Ventas'],
            ['name' => 'Eliminar Venta', 'slug' => 'sales.delete', 'module' => 'Ventas'],

            // Clients
            ['name' => 'Ver Clientes', 'slug' => 'clients.view', 'module' => 'Clientes'],
            ['name' => 'Crear Cliente', 'slug' => 'clients.create', 'module' => 'Clientes'],
            ['name' => 'Editar Cliente', 'slug' => 'clients.edit', 'module' => 'Clientes'],
            ['name' => 'Eliminar Cliente', 'slug' => 'clients.delete', 'module' => 'Clientes'],

            // Contract Types
            ['name' => 'Ver Tipos de Contrato', 'slug' => 'contract_types.view', 'module' => 'Configuración'],
            ['name' => 'Crear Tipo de Contrato', 'slug' => 'contract_types.create', 'module' => 'Configuración'],
            ['name' => 'Editar Tipo de Contrato', 'slug' => 'contract_types.edit', 'module' => 'Configuración'],
            ['name' => 'Eliminar Tipo de Contrato', 'slug' => 'contract_types.delete', 'module' => 'Configuración'],

            // Settings
            ['name' => 'Ver Configuración', 'slug' => 'settings.view', 'module' => 'Configuración'],
            ['name' => 'Editar Configuración', 'slug' => 'settings.edit', 'module' => 'Configuración'],

            // Audit
            ['name' => 'Ver Auditoría del Sistema', 'slug' => 'audit.view', 'module' => 'Auditoría'],
        ];

        foreach ($permissions as $permission) {
            \App\Models\Permission::firstOrCreate(
                ['slug' => $permission['slug']],
                [
                    'name' => $permission['name'],
                    'module' => $permission['module'],
                ]
            );
        }

        // Assign to Admin role
        $admin = \App\Models\Role::where('name', 'Admin')->first();
        if ($admin) {
            $newPermissionIds = \App\Models\Permission::whereIn('slug', array_column($permissions, 'slug'))->pluck('id');
            $admin->permissions()->syncWithoutDetaching($newPermissionIds);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $slugs = [
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.delete',
            'clients.view',
            'clients.create',
            'clients.edit',
            'clients.delete',
            'contract_types.view',
            'contract_types.create',
            'contract_types.edit',
            'contract_types.delete',
            'settings.view',
            'settings.edit',
            'audit.view'
        ];
        \App\Models\Permission::whereIn('slug', $slugs)->delete();
    }
};
