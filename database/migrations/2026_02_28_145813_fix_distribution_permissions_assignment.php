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
        // 1. Update Labels to Hierarchical Format
        Permission::where('module', 'Distribución')
            ->update(['module' => 'Logística > Distribuciones']);
        
        Permission::where('module', 'Ubicaciones Logísticas')
            ->update(['module' => 'Logística > Ubicaciones']);

        // 2. Get Roles
        $supervisor = Role::where('name', 'Supervisor')->first();
        $empleado = Role::where('name', 'Empleado')->first();

        // 3. Get Permissions
        $viewPerms = Permission::whereIn('slug', [
            'distributions.view', 
            'distribution_points.view'
        ])->pluck('id')->toArray();

        $editPerms = Permission::whereIn('slug', [
            'distributions.create',
            'distributions.edit',
            'distributions.validate',
            'distribution_points.create',
            'distribution_points.edit',
            'distribution_points.validate',
        ])->pluck('id')->toArray();

        // 4. Sync
        if ($empleado) {
            $empleado->permissions()->syncWithoutDetaching($viewPerms);
        }

        if ($supervisor) {
            $supervisor->permissions()->syncWithoutDetaching(array_merge($viewPerms, $editPerms));
        }

        // Clear cache if needed (though custom implementation)
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse labels if needed
        Permission::where('module', 'Logística > Distribuciones')
            ->update(['module' => 'Distribución']);
        
        Permission::where('module', 'Logística > Ubicaciones')
            ->update(['module' => 'Ubicaciones Logísticas']);
    }
};
