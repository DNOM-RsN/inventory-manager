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
        $permission = Permission::updateOrCreate(
            ['slug' => 'distribution_points.view_materials'],
            [
                'name' => 'Ver Materiales en Ubicaciones',
                'module' => 'Logística > Ubicaciones',
            ]
        );

        $admin = Role::where('name', 'Admin')->first();
        $supervisor = Role::where('name', 'Supervisor')->first();

        if ($admin) {
            $admin->permissions()->syncWithoutDetaching([$permission->id]);
        }

        if ($supervisor) {
            $supervisor->permissions()->syncWithoutDetaching([$permission->id]);
        }

        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Permission::where('slug', 'distribution_points.view_materials')->delete();
        app()[\Illuminate\Cache\CacheManager::class]->forget('spatie.permission.cache');
    }
};
