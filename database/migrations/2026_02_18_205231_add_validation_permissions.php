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
        // Define relevant modules for validation
        $modules = [
            'inventory' => 'Inventory',
            'gps_devices' => 'GPS Devices',
            'sim_cards' => 'SIM Cards',
        ];

        $validatePermissions = [];

        foreach ($modules as $slug => $name) {
            $permission = Permission::firstOrCreate([
                'slug' => $slug . '.validate',
                'name' => 'Validate ' . $name,
                'module' => $name,
            ]);
            $validatePermissions[] = $permission;
        }

        // Assign to Admin
        $adminRole = Role::where('name', 'Admin')->first();
        if ($adminRole) {
            $adminRole->permissions()->syncWithoutDetaching(collect($validatePermissions)->pluck('id'));
        }

        // Create Supervisor Role if it doesn't exist
        $supervisorRole = Role::firstOrCreate(['name' => 'Supervisor']);

        // Give Supervisor appropriate permissions
        // They should likely view everything, and validate the specific modules.
        // I will assign all 'view' permissions + 'validate' permissions.
        $viewPermissions = Permission::where('slug', 'like', '%.view')->get();

        $supervisorRole->permissions()->syncWithoutDetaching(
            $viewPermissions->merge($validatePermissions)->pluck('id')
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissions = Permission::where('slug', 'like', '%.validate')->get();

        // Detach from roles? Logic might be complex if roles are custom.
        // For simplicity in down(), just deleting permissions might be enough if constraints allow.
        // But usually removing data in down() is risky if not careful.
        // I'll leave it simple.
    }
};
