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
        $admin = \App\Models\Role::where('name', 'Admin')->first();

        $modules = [
            'distributions' => 'Distribución',
            'distribution_points' => 'Ubicaciones Logísticas',
        ];

        $actions = [
            'view' => 'Ver',
            'create' => 'Crear',
            'edit' => 'Editar',
            'delete' => 'Eliminar',
            'validate' => 'Validar',
        ];

        foreach ($modules as $slug => $moduleName) {
            foreach ($actions as $actionSlug => $actionName) {
                $permissionSlug = $slug . '.' . $actionSlug;
                
                $permission = \App\Models\Permission::updateOrCreate(
                    ['slug' => $permissionSlug],
                    [
                        'name' => $actionName . ' ' . $moduleName,
                        'module' => $moduleName,
                    ]
                );

                if ($admin) {
                    $admin->permissions()->syncWithoutDetaching([$permission->id]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // We typically don't delete permissions in down() to avoid breaking history, 
        // but for a clean rollback if needed:
        $slugs = [
            'distributions.view', 'distributions.create', 'distributions.edit', 'distributions.delete', 'distributions.validate',
            'distribution_points.view', 'distribution_points.create', 'distribution_points.edit', 'distribution_points.delete', 'distribution_points.validate'
        ];
        
        \App\Models\Permission::whereIn('slug', $slugs)->delete();
    }
};
