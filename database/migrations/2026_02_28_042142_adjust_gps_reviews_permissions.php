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

        // 1. Eliminar Permisos Crud Estándar Anteriores (Vista, Crear, Editar, Eliminar)
        $oldSlugs = [
            'gps_reviews.view', 
            'gps_reviews.create', 
            'gps_reviews.edit', 
            'gps_reviews.delete'
        ];
        Permission::whereIn('slug', $oldSlugs)->delete();

        // 2. Crear los Nuevos 3 Permisos Específicos Operativos
        $customPermissions = [
            ['slug' => 'gps_reviews.review', 'name' => 'Revisar', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.register_manual', 'name' => 'Registrar manual', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.view_guide', 'name' => 'Visualizar guía', 'module' => 'Equipos GPS > Revisiones'],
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

        // 1. Eliminar los Específicos
        $newSlugs = [
            'gps_reviews.review', 
            'gps_reviews.register_manual', 
            'gps_reviews.view_guide'
        ];
        Permission::whereIn('slug', $newSlugs)->delete();

        // 2. Restaurar Crud Estándar
        $oldPermissions = [
            ['slug' => 'gps_reviews.view', 'name' => 'Ver Revisiones GPS', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.create', 'name' => 'Crear Revisión', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.edit', 'name' => 'Editar Revisión', 'module' => 'Equipos GPS > Revisiones'],
            ['slug' => 'gps_reviews.delete', 'name' => 'Eliminar Revisión', 'module' => 'Equipos GPS > Revisiones'],
        ];

        $restoredIds = [];
        foreach ($oldPermissions as $data) {
            $p = Permission::firstOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'module' => $data['module'],
                ]
            );
            $restoredIds[] = $p->id;
        }

        $admin = Role::where('name', 'Admin')->first();
        if ($admin) {
            $admin->permissions()->syncWithoutDetaching($restoredIds);
        }
    }
};
