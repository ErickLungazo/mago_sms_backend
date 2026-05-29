<?php

namespace App\Http\Controllers\Api;

use App\Models\Student;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with('course', 'course.department');
        
        // Role-based filtering
        $user = auth()->user();
        if ($user->hasRole('hod')) {
            $departments = $user->staff->department_id ?? [];
            $query->whereHas('course.department', fn($q) => $q->where('id', $departments));
        }
        
        // Filters
        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('satisfaction')) {
            $query->where('satisfaction', $request->satisfaction);
        }
        if ($request->has('intake_year')) {
            $query->where('intake_year', $request->intake_year);
        }
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('id', 'like', '%' . $request->search . '%');
        }
        
        $students = $query->paginate($request->get('per_page', 15));
        
        return response()->json([
            'success' => true,
            'data' => $students,
            'message' => 'Students retrieved successfully'
        ]);
    }

    public function show($id)
    {
        $student = Student::with([
            'course',
            'course.department',
            'careerProfile',
            'satisfactionSurveys',
            'counsellingSessions',
            'interventions',
            'jobPlacements'
        ])->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $student,
            'message' => 'Student retrieved successfully'
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|string|unique:students,id',
            'name' => 'required|string|max:255',
            'national_id_or_birth_cert' => 'required|string|unique:students,national_id_or_birth_cert',
            'phone' => 'required|string|regex:/^[0-9]{10,15}$/',
            'county' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'intake_year' => 'required|integer|min:2000|max:2099',
            'course_id' => 'required|exists:courses,id',
            'special_needs_notes' => 'nullable|string|max:500',
        ]);
        
        $validated['created_by'] = auth()->id();
        $student = Student::create($validated);
        
        // Create career profile
        $student->careerProfile()->create(['created_by' => auth()->id()]);
        
        return response()->json([
            'success' => true,
            'data' => $student->load('course'),
            'message' => 'Student created successfully'
        ], 201);
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|regex:/^[0-9]{10,15}$/',
            'county' => 'sometimes|string|max:100',
            'gender' => 'sometimes|in:Male,Female,Other',
            'intake_year' => 'sometimes|integer|min:2000|max:2099',
            'course_id' => 'sometimes|exists:courses,id',
            'satisfaction' => 'sometimes|in:Happy,Neutral,Unhappy',
            'status' => 'sometimes|in:Active,Suspended,Graduated',
            'special_needs_notes' => 'nullable|string|max:500',
        ]);
        
        $validated['updated_by'] = auth()->id();
        $student->update($validated);
        
        return response()->json([
            'success' => true,
            'data' => $student->load('course'),
            'message' => 'Student updated successfully'
        ]);
    }

    public function destroy(Student $student)
    {
        $student->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Student deleted successfully'
        ]);
    }
}
