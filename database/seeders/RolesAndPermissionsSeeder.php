<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');

        $modules = [
            'users' => 'Usuarios',
            'materials' => 'Materiales',
            'sim_cards' => 'SIM Cards',
            'gps_devices' => 'Dispositivos GPS',
            'tickets' => 'Tickets',
            'inventory' => 'Inventario',
            'roles' => 'Roles',
            'docs' => 'Documentación',
        ];

        // Custom Explicit Permissions for Técnicos
        $techPermissions = [
            'tecnicos.lista' => 'Listar Técnicos',
            'tecnicos.asignar' => 'Asignar Equipos',
            'tecnicos.perfil' => 'Mi Perfil Técnico',
            'tecnicos.asignaciones' => 'Mis Asignaciones',
        ];

        $actions = [
            'view' => 'Ver',
            'create' => 'Crear',
            'edit' => 'Editar',
            'delete' => 'Eliminar'
        ];

        $allPermissions = [];

        foreach ($modules as $slug => $moduleName) {
            foreach ($actions as $actionSlug => $actionName) {
                $permissionSlug = $slug . '.' . $actionSlug;
                // Use updateOrCreate to translate existing permissions without breaking relations
                $permission = Permission::updateOrCreate(
                    ['slug' => $permissionSlug],
                    [
                        'name' => $actionName . ' ' . $moduleName,
                        'module' => $moduleName,
                    ]
                );
                $allPermissions[] = $permission;
            }
        }

        foreach ($techPermissions as $slug => $label) {
            $permission = Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => 'Técnicos ' . $label,
                    'module' => 'Técnicos',
                ]
            );
            $allPermissions[] = $permission;
        }

        // Create Roles (use firstOrCreate)
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $supervisorRole = Role::firstOrCreate(['name' => 'Supervisor']);
        $employeeRole = Role::firstOrCreate(['name' => 'Empleado']);
        $technicianRole = Role::firstOrCreate(['name' => 'Técnico']);

        // Assign all permissions to Admin
        // syncWithoutDetaching avoids SQL errors if already attached
        $adminRole->permissions()->syncWithoutDetaching(collect($allPermissions)->pluck('id'));

        // Create specific validation permissions
        $validationModules = ['inventory' => 'Inventario', 'gps_devices' => 'Dispositivos GPS', 'sim_cards' => 'SIM Cards'];
        foreach ($validationModules as $slug => $name) {
            $permission = Permission::updateOrCreate(
                ['slug' => $slug . '.validate'],
                [
                    'name' => 'Validar ' . $name,
                    'module' => $name,
                ]
            );

            // Assign to Admin and Supervisor
            $adminRole->permissions()->syncWithoutDetaching([$permission->id]);
            $supervisorRole->permissions()->syncWithoutDetaching([$permission->id]);
        }

        // Assign view permissions to Employee and Supervisor
        $viewPermissionIds = collect($allPermissions)
            ->filter(fn($p) => str_contains($p->slug, '.view'))
            ->pluck('id');

        $employeeRole->permissions()->syncWithoutDetaching($viewPermissionIds);
        $supervisorRole->permissions()->syncWithoutDetaching($viewPermissionIds);

        // Assign specific permissions to Technician
        $technicianPermissionIds = collect($allPermissions)
            ->filter(fn($p) => in_array($p->slug, [
                'tecnicos.perfil',
                'tecnicos.asignaciones',
            ]))
            ->pluck('id');
        $technicianRole->permissions()->syncWithoutDetaching($technicianPermissionIds);
    }
}
