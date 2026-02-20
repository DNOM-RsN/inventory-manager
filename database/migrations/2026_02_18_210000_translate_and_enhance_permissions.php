<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add 'distributions' to validation modules
        // 2. Translate permission names to Spanish

        $modules = [
            'users' => 'Usuarios',
            'materials' => 'Materiales',
            'sim_cards' => 'SIM Cards',
            'gps_devices' => 'Dispositivos GPS',
            'tickets' => 'Tickets',
            'inventory' => 'Inventario',
            'roles' => 'Roles',
            // New modules or existing ones needing explicit separation if not covered
        ];

        $actions = [
            'view' => 'Ver',
            'create' => 'Crear',
            'edit' => 'Editar',
            'delete' => 'Eliminar',
            'validate' => 'Validar'
        ];

        // Update existing base permissions
        foreach ($modules as $slug => $spanishName) {
            foreach (['view', 'create', 'edit', 'delete'] as $action) {
                $permissionSlug = $slug . '.' . $action;
                $spanishAction = $actions[$action];

                Permission::where('slug', $permissionSlug)->update([
                    'name' => $spanishAction . ' ' . $spanishName,
                    'module' => $spanishName // Update grouping name too
                ]);
            }
        }

        // Add Distribution module explicitly if not covered by 'Inventory' general group
        // Assuming 'distributions' logic falls under 'Inventory' in some contexts but needs specific permission?
        // Let's check if 'distributions' permissions exist.
        // If not, create them.

        $distActions = ['view', 'create', 'edit', 'delete', 'validate'];
        foreach ($distActions as $action) {
            Permission::firstOrCreate(
                ['slug' => 'distributions.' . $action],
                [
                    'name' => $actions[$action] . ' Distribución',
                    'module' => 'Distribución'
                ]
            );
        }

        // Translate and ensure 'validate' permissions for other modules
        $validationModules = [
            'inventory' => 'Inventario',
            'gps_devices' => 'Dispositivos GPS',
            'sim_cards' => 'SIM Cards',
        ];

        foreach ($validationModules as $slug => $spanishName) {
            Permission::updateOrCreate(
                ['slug' => $slug . '.validate'],
                [
                    'name' => 'Validar ' . $spanishName,
                    'module' => $spanishName
                ]
            );
        }

        // Assign new permissions to Admin and Supervisor
        $adminRole = Role::where('name', 'Admin')->first();
        $supervisorRole = Role::where('name', 'Supervisor')->first();

        // Get all distribution permissions + validation permissions
        $distPermissions = Permission::where('module', 'Distribución')->get();

        if ($adminRole) {
            $adminRole->permissions()->syncWithoutDetaching($distPermissions->pluck('id'));
        }

        if ($supervisorRole) {
            // Supervisor gets View + Validate for distribution
            $supervisorPermissions = $distPermissions->filter(function ($perm) {
                return str_contains($perm->slug, '.view') || str_contains($perm->slug, '.validate');
            });
            $supervisorRole->permissions()->syncWithoutDetaching($supervisorPermissions->pluck('id'));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No strict reverse needed as this is data correction/addition
    }
};
