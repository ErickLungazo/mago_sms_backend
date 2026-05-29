<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StudentAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'admission_number' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('student_id', $request->admission_number)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'admission_number' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('student_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'student_id' => $user->student_id,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user();
        
        if (!$user->student_id) {
            return response()->json(['success' => false, 'message' => 'Not a student account'], 403);
        }

        $student = Student::with(['course.department', 'satisfactionSurveys' => function($q) {
            $q->latest();
        }])->find($user->student_id);

        return response()->json([
            'success' => true,
            'student' => $student,
            'latest_survey' => $student->satisfactionSurveys->first(),
        ]);
    }
}
