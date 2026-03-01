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
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');

        // 1. Mover permisos huérfanos pre-existentes al nuevo bloque Programación
        DB::table('permissions')
            ->whereIn('slug', ['inventory.gps.override_link', 'inventory.gps.view_others_history'])
            ->update(['module' => 'Equipos GPS > Programación']);

        // 2. Crear los nuevos modulos requeridos
        $customPermissions = [
            // Programación
            ['slug' => 'gps_programming.view', 'name' => 'Ver Programación GPS', 'module' => 'Equipos GPS > Programación'],
            ['slug' => 'gps_programming.create', 'name' => 'Programar GPS', 'module' => 'Equipos GPS > Programación'],
            ['slug' => 'gps_programming.edit', 'name' => 'Editar Programación', 'module' => 'Equipos GPS > Programación'],
            ['slug' => 'gps_programming.delete', 'name' => 'Eliminar Programación', 'module' => 'Equipos GPS > Programación'],
            
            // Revisiones
            ['slug' => 'gps_reviews.view', 'name' => 'Ver Revisiones GPS', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.create', 'name' => 'Crear Revisión', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.edit', 'name' => 'Editar Revisión', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.delete', 'name' => 'Eliminar Revisión', 'module' => 'Equipos GPS > Revisiones'],

            // Logística - Existencias
            ['slug' => 'inventory_stock.view', 'name' => 'Ver Existencias (Stock)', 'module' => 'Logística > Existencias'],
            ['slug' => 'inventory_stock.create', 'name' => 'Crear Existencias', 'module' => 'Logística > Existencias'],
            ['slug' => 'inventory_stock.edit', 'name' => 'Editar Existencias', 'module' => 'Logística > Existencias'],
            ['slug' => 'inventory_stock.delete', 'name' => 'Eliminar Existencias', 'module' => 'Logística > Existencias'],

            // Logística - Ubicaciones (Puntos de Distribución)
            ['slug' => 'distribution_points.view', 'name' => 'Ver Ubicaciones (Puntos)', 'module' => 'Logística > Ubicaciones'],
            ['slug' => 'distribution_points.create', 'name' => 'Crear Ubicación', 'module' => 'Logística > Ubicaciones'],
            ['slug' => 'distribution_points.edit', 'name' => 'Editar Ubicación', 'module' => 'Logística > Ubicaciones'],
            ['slug' => 'distribution_points.delete', 'name' => 'Eliminar Ubicación', 'module' => 'Logística > Ubicaciones'],
        ];

        $newPermissionsIds = [];

        foreach ($customPermissions as $data) {
            $p = Permission::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'module' => $data['module'],
                ]
            );
            $newPermissionsIds[] = $p->id;
        }

        // 3. Asignar los nuevos permisos al Admin por defecto
        $admin = Role::where('name', 'Admin')->first();
        if ($admin) {
            $admin->permissions()->syncWithoutDetaching($newPermissionsIds);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');

        // Retornar los permisos re-vinculados a la normalidad
        DB::table('permissions')
            ->whereIn('slug', ['inventory.gps.override_link', 'inventory.gps.view_others_history'])
            ->update(['module' => 'Logística > Inventario']);

        // Eliminar los permisos creados
        $slugsToDelete = [
            'gps_programming.view', 'gps_programming.create', 'gps_programming.edit', 'gps_programming.delete',
            'gps_reviews.view', 'gps_reviews.create', 'gps_reviews.edit', 'gps_reviews.delete',
            'inventory_stock.view', 'inventory_stock.create', 'inventory_stock.edit', 'inventory_stock.delete',
            'distribution_points.view', 'distribution_points.create', 'distribution_points.edit', 'distribution_points.delete',
        ];

        Permission::whereIn('slug', $slugsToDelete)->delete();
    }
};
