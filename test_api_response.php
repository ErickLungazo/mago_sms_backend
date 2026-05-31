<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\StudentController;

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = User::where('email', 'admin@mago.com')->first();
Auth::login($user);

$request = Request::create('/api/students', 'GET');
$controller = new StudentController();
$response = $controller->index($request);

echo $response->getContent();
