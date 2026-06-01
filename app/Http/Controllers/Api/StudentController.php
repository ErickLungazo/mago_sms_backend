<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['course.department']);

        // RBAC filtering - Admins, Principals and Deans see everything
        if (!auth()->user()->hasAnyRole(['admin', 'principal', 'dean'])) {
            $staff = auth()->user()->staff;
            if ($staff && $staff->department_id) {
                $query->whereHas('course', function ($q) use ($staff) {
                    $q->where('department_id', $staff->department_id);
                });
            }
        }

        // Filtering
        if ($request->filled('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->filled('department_id')) {
            $query->whereHas('course', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }
        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('satisfaction')) {
            $query->where('satisfaction', $request->satisfaction);
        }
        if ($request->filled('intake_year')) {
            $query->where('intake_year', $request->intake_year);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('id', 'LIKE', "%{$search}%")
                  ->orWhere('national_id_or_birth_cert', 'LIKE', "%{$search}%");
            });
        }

        $students = $query->orderBy('name')->get();

        return $this->successResponse($students, 'Students retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Student::class);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $currentYear = date('Y');
        $minYear = $currentYear - 3;

        $validated = $request->validate([
            'id' => 'required|string|unique:students,id',
            'course_id' => 'required|exists:courses,id',
            'name' => 'required|string|max:255',
            'national_id_or_birth_cert' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'county' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'intake_year' => "required|integer|min:{$minYear}|max:2100",
            'special_needs_notes' => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();

        $student = Student::create($validated);

        return $this->successResponse($student, 'Student created successfully', 201);
    }

    public function show(Student $student)
    {
        $this->authorize('view', $student);

        $student->load([
            'course.department', 
            'careerProfile', 
            'satisfactionSurveys', 
            'counsellingSessions', 
            'interventions', 
            'jobPlacements'
        ]);

        return $this->successResponse($student, 'Student retrieved successfully');
    }

    public function update(Request $request, Student $student)
    {
        $this->authorize('update', $student);
        $this->authorizeRoles(['admin', 'principal', 'hod', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'course_id' => 'sometimes|exists:courses,id',
            'name' => 'sometimes|string|max:255',
            'national_id_or_birth_cert' => 'sometimes|nullable|string|max:50',
            'phone' => 'sometimes|string|max:20',
            'county' => 'sometimes|string|max:100',
            'gender' => 'sometimes|in:Male,Female,Other',
            'age' => 'sometimes|integer|min:10|max:100',
            'dob' => 'sometimes|nullable|date',
            'home_address' => 'sometimes|nullable|string|max:255',
            'residence' => 'sometimes|nullable|string|max:50',
            'funding' => 'sometimes|nullable|string|max:50',
            'intake_year' => 'sometimes|integer|min:2000|max:2100',
            'satisfaction' => 'sometimes|in:Happy,Neutral,Unhappy',
            'status' => 'sometimes|in:Active,Suspended,Graduated',
            'special_needs_notes' => 'nullable|string',
        ]);

        $validated['updated_by'] = auth()->id();
        $student->update($validated);

        return $this->successResponse($student, 'Student updated successfully');
    }

    public function destroy(Student $student)
    {
        $this->authorize('delete', $student);
        $this->authorizeRoles(['admin', 'principal']);

        $student->delete();

        return $this->successResponse(null, 'Student deleted successfully', 204);
    }
}
