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
            'users' => 'Users',
            'materials' => 'Materials',
            'sim_cards' => 'SIM Cards',
            'gps_devices' => 'GPS Devices',
            'tickets' => 'Tickets',
            'inventory' => 'Inventory',
            'roles' => 'Roles',
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        $allPermissions = [];

        foreach ($modules as $slug => $name) {
            foreach ($actions as $action) {
                $permissionName = $slug . '.' . $action;
                // Use firstOrCreate to prevent duplicates
                $permission = Permission::firstOrCreate(
                    ['slug' => $permissionName],
                    [
                        'name' => ucfirst($action) . ' ' . $name,
                        'module' => $name,
                    ]
                );
                $allPermissions[] = $permission;
            }
        }

        // Create Roles (use firstOrCreate)
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $supervisorRole = Role::firstOrCreate(['name' => 'Supervisor']);
        $employeeRole = Role::firstOrCreate(['name' => 'Employee']);

        // Assign all permissions to Admin
        // syncWithoutDetaching avoids SQL errors if already attached
        $adminRole->permissions()->syncWithoutDetaching(collect($allPermissions)->pluck('id'));

        // Create specific validation permissions
        $validationModules = ['inventory' => 'Inventory', 'gps_devices' => 'GPS Devices', 'sim_cards' => 'SIM Cards'];
        foreach ($validationModules as $slug => $name) {
            $permission = Permission::firstOrCreate(
                ['slug' => $slug . '.validate'],
                [
                    'name' => 'Validate ' . $name,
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
    }
}
