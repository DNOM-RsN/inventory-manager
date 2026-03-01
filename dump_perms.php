<?php
$roles = \App\Models\Role::all()->map(fn($r) => ['id' => $r->id, 'name' => $r->name])->toArray();
$permissions = \App\Models\Permission::all()->map(fn($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'module' => $p->module])->toArray();
file_put_contents('permissions_modules_dump.json', json_encode(compact('roles', 'permissions'), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "Dumped.";
