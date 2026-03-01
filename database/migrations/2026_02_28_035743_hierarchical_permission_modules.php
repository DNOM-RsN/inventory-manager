<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Models\Permission;
use App\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Transformar los Módulos Existentes a un Formato Jerárquico 'Categoría > Submódulo'
        $moduleMappings = [
            // GPS Devices
            'Dispositivos GPS' => 'Equipos GPS > Dispositivos',
            // SIM Cards
            'SIM Cards' => 'Comunicaciones > SIMs',
            // Inventory
            'Inventario' => 'Logística > Inventario',
            'Distribución' => 'Logística > Distribuciones',
            // Administration
            'Usuarios' => 'Configuración > Usuarios',
            'Roles' => 'Configuración > Seguridad',
            'Configuración' => 'Configuración > Ajustes',
            'Auditoría' => 'Configuración > Auditoría',
            // Commercial
            'Ventas' => 'Comercial > Ventas',
            'Clientes' => 'Comercial > Clientes',
            // Catalog
            'Materiales' => 'Catálogo > Materiales',
            'Tickets' => 'Soporte > Tickets',
        ];

        foreach ($moduleMappings as $oldName => $newName) {
            DB::table('permissions')
                ->where('module', $oldName)
                ->update(['module' => $newName]);
        }

        // 2. Crear permisos huérfanos nuevos para los "Lotes"
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');

        $newModules = [
            'gps_batches' => 'Equipos GPS > Lotes',
            'sim_batches' => 'Comunicaciones > Lotes',
            'material_batches' => 'Catálogo > Lotes',
        ];

        $actions = [
            'view' => 'Ver', 
            'create' => 'Crear', 
            'edit' => 'Editar', 
            'delete' => 'Eliminar'
        ];

        $newPermissions = [];

        foreach ($newModules as $slug => $moduleName) {
            foreach ($actions as $actionSlug => $actionName) {
                $permissionSlug = $slug . '.' . $actionSlug;
                $p = Permission::firstOrCreate(
                    ['slug' => $permissionSlug],
                    [
                        'name' => $actionName . ' Lotes',
                        'module' => $moduleName,
                    ]
                );
                $newPermissions[] = $p->id;
            }
        }

        // 3. Asignar los nuevos permisos de lotes al Admin for default
        $admin = Role::where('name', 'Admin')->first();
        if ($admin) {
            $admin->permissions()->syncWithoutDetaching($newPermissions);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');
        
        // Reverse Lotes (Delete them)
        $slugsToDelete = [];
        $modules = ['gps_batches', 'sim_batches', 'material_batches'];
        $actions = ['view', 'create', 'edit', 'delete'];
        
        foreach ($modules as $slug) {
            foreach ($actions as $a) {
                $slugsToDelete[] = $slug . '.' . $a;
            }
        }
        Permission::whereIn('slug', $slugsToDelete)->delete();

        // Reverse Category Hierarchy mappings
        $moduleMappings = [
            'Dispositivos GPS' => 'Equipos GPS > Dispositivos',
            'SIM Cards' => 'Comunicaciones > SIMs',
            'Inventario' => 'Logística > Inventario',
            'Distribución' => 'Logística > Distribuciones',
            'Usuarios' => 'Configuración > Usuarios',
            'Roles' => 'Configuración > Seguridad',
            'Configuración' => 'Configuración > Ajustes',
            'Auditoría' => 'Configuración > Auditoría',
            'Ventas' => 'Comercial > Ventas',
            'Clientes' => 'Comercial > Clientes',
            'Materiales' => 'Catálogo > Materiales',
            'Tickets' => 'Soporte > Tickets',
        ];

        foreach ($moduleMappings as $oldName => $newName) {
            DB::table('permissions')
                ->where('module', $newName)
                ->update(['module' => $oldName]);
        }
    }
};
