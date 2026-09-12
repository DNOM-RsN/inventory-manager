<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Models\Permission;
use App\Models\Role;
use App\Services\RolePermissionCacheService;
use Illuminate\Contracts\Console\Kernel;

$roles = ['Admin', 'Administrador', 'Supervisor', 'Monitoreo'];

$perms = [
    'installation_documents.view' => 'Ver Actas de Instalación',
    'installation_documents.authorize' => 'Autorizar/Rechazar Actas',
];

foreach ($perms as $slug => $name) {
    // We update or create using the slug
    $perm = Permission::updateOrCreate(
        ['slug' => $slug],
        ['name' => $name, 'module' => 'installations']
    );

    foreach ($roles as $rName) {
        $role = Role::where('name', $rName)->first();
        if ($role) {
            $role->permissions()->syncWithoutDetaching([$perm->id]);
            echo "Permission $slug synced to $rName\n";
        }
    }
}

// Rebuild the custom permission cache
RolePermissionCacheService::rebuildAll();

echo "Done.\n";
