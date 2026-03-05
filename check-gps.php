<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$devices = \App\Models\GpsDevice::whereNotNull('warehouse_id')
    ->where('status', 'like', '%pending%')
    ->take(5)
    ->get(['id', 'imei', 'box_code', 'warehouse_id', 'status']);

foreach ($devices as $d) {
    echo "ID: {$d->id} | IMEI: {$d->imei} | Box: {$d->box_code} | WH: {$d->warehouse_id} | Status: {$d->status}\n";
}
