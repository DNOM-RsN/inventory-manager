<?php
$data = [];
$permissions = App\Models\Permission::all();
foreach ($permissions as $p) {
    if (!isset($data[$p->module])) {
        $data[$p->module] = [];
    }
    $data[$p->module][] = $p->name . ' (' . $p->slug . ')';
}
file_put_contents('modules_dump.json', json_encode($data, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo "Dumped.";
