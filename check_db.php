<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
echo 'Students: ' . \App\Models\Student::count() . PHP_EOL;
echo 'Departments: ' . \App\Models\Department::count() . PHP_EOL;
echo 'Users: ' . \App\Models\User::count() . PHP_EOL;
