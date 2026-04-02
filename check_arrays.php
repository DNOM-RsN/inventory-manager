<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$msgs = \App\Models\TicketMessage::whereNotNull('attachment_paths')->get();
foreach ($msgs as $m) {
    if (! $m->attachment_paths) {
        continue;
    }
    foreach ($m->attachment_paths as $i => $path) {
        echo "Path $i type: ".gettype($path)."\n";
        if (is_array($path)) {
            print_r($path);
        } else {
            echo "$path\n";
        }
    }
}
