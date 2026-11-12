<?php

use App\Models\Permission;
use App\Models\Role;
use App\Services\RolePermissionCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permission = Permission::firstOrCreate(
            ['slug' => 'sales.void'],
            [
                'name' => 'Anular Ventas',
                'module' => 'sales',
            ]
        );

        // Asignar al rol Admin
        $adminRoles = Role::where('name', 'Admin')->orWhere('name', 'like', '%dmin%')->get();
        foreach ($adminRoles as $role) {
            if (! $role->permissions()->where('permissions.id', $permission->id)->exists()) {
                $role->permissions()->attach($permission->id);
            }
        }

        // Asignar al rol Supervisor también para gestión operativa
        $supervisorRole = Role::where('name', 'Supervisor')->first();
        if ($supervisorRole && ! $supervisorRole->permissions()->where('permissions.id', $permission->id)->exists()) {
            $supervisorRole->permissions()->attach($permission->id);
        }

        // Reconstruir caché de permisos
        Cache::forget('all_permission_slugs');
        RolePermissionCacheService::rebuildAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permission = Permission::where('slug', 'sales.void')->first();
        if ($permission) {
            DB::table('permission_role')->where('permission_id', $permission->id)->delete();
            $permission->delete();
        }

        Cache::forget('all_permission_slugs');
        RolePermissionCacheService::rebuildAll();
    }
};
