<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$request = \Illuminate\Http\Request::create('/api/students', 'GET');
$response = $app->handle($request);

echo "Status: " . $response->getStatusCode() . PHP_EOL;
echo "Content: " . substr($response->getContent(), 0, 500) . "..." . PHP_EOL;
