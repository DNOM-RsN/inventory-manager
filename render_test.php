<?php

define('LARAVEL_START', microtime(true));
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make("Illuminate\Contracts\Http\Kernel")->bootstrap();
try {
    $html = view('pages.portal-tecnico.installation.create', ['clients' => [], 'technical_id' => 1, 'title' => 'test'])->render();
    preg_match("/<script>(.*?)<\/script>/s", $html, $m);
    echo substr($m[1] ?? 'NOT FOUND', 0, 1500);
} catch (Exception $e) {
    echo 'ERROR: '.$e->getMessage();
}
