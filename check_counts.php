<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

use App\Models\User;
use App\Models\Student;
use Illuminate\Support\Facades\Auth;

$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = User::where('email', 'admin@mago.com')->first();
Auth::login($user);

echo "Logged in as: " . Auth::user()->email . PHP_EOL;
echo "Roles: " . implode(', ', Auth::user()->getRoleNames()->toArray()) . PHP_EOL;

$students = Student::with(['course.department'])->get();
echo "Total Students (Direct): " . $students->count() . PHP_EOL;

// Simulate index method logic
$query = Student::with(['course.department']);
if (!Auth::user()->hasAnyRole(['admin', 'dean'])) {
    if (Auth::user()->hasRole('hod')) {
        $query->whereHas('course.department', function ($q) {
            $q->where('hod_id', Auth::user()->id);
        });
    }
}
echo "Total Students (Filtered): " . $query->count() . PHP_EOL;
