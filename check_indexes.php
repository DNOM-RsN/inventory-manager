<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Print indexes for gps_devices
echo "--- GPS DEVICES INDEXES ---\n";
foreach (\Illuminate\Support\Facades\Schema::getIndexes('gps_devices') as $index) {
    echo $index['name'] . ' : ' . implode(', ', $index['columns']) . "\n";
}

echo "\n--- SIM CARDS INDEXES ---\n";
foreach (\Illuminate\Support\Facades\Schema::getIndexes('sim_cards') as $index) {
    echo $index['name'] . ' : ' . implode(', ', $index['columns']) . "\n";
}
