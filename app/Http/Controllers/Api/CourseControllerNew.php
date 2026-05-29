<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        $query = Course::with(['department', 'units', 'students']);

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->has('certification_type')) {
            $query->where('certification_type', $request->certification_type);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $courses = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($courses, 'Courses retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
            'duration' => 'required|string|max:50',
            'certification_type' => 'required|in:NITA,KNEC',
        ]);

        $validated['created_by'] = auth()->id();
        $course = Course::create($validated);

        return $this->successResponse($course, 'Course created successfully', 201);
    }

    public function show(Course $course)
    {
        $course->load(['department', 'units', 'students']);

        return $this->successResponse($course, 'Course retrieved successfully');
    }

    public function update(Request $request, Course $course)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'sometimes|exists:departments,id',
            'name' => 'sometimes|string|max:255',
            'duration' => 'sometimes|string|max:50',
            'certification_type' => 'sometimes|in:NITA,KNEC',
        ]);

        $validated['updated_by'] = auth()->id();
        $course->update($validated);

        return $this->successResponse($course, 'Course updated successfully');
    }

    public function destroy(Course $course)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $course->delete();

        return $this->successResponse(null, 'Course deleted successfully', 204);
    }
}
