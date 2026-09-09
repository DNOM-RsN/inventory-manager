<?php

use App\Models\Task;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$task = Task::with('items.itemable')->find(1);
foreach ($task->items as $item) {
    if (class_basename($item->itemable_type) === 'Accessory') {
        echo 'Itemable class: '.get_class($item->itemable)."\n";
        echo 'Data: '.json_encode($item->itemable->toArray(), JSON_PRETTY_PRINT)."\n";
        echo 'Unique Code directly: '.($item->itemable->unique_code ?? 'NULL')."\n";
    }
}
