<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function publicIndex(Request $request)
    {
        $query = Course::select(['id', 'name', 'department_id']);

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->has('search')) {
            $query->where('name', 'LIKE', "%{$request->search}%");
        }

        $courses = $query->orderBy('name')->get();

        return $this->successResponse($courses, 'Public courses retrieved successfully');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Course::class);

        $query = Course::with(['department'])
            ->withCount(['students', 'units']);

        // RBAC filtering
        if (auth()->user()->hasRole('hod')) {
            $query->whereHas('department', function ($q) {
                $q->where('hod_id', auth()->user()->id);
            });
        } elseif (auth()->user()->hasRole('teacher')) {
            $query->whereHas('department', function ($q) {
                $q->where('id', auth()->user()->staff->department_id);
            });
        }

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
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
        $this->authorize('create', Course::class);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
            'duration' => 'required|integer|min:1|max:10',
            'certification_type' => 'required|string|max:100',
        ]);

        $validated['created_by'] = auth()->id();

        $course = Course::create($validated);
        $course->load('department');

        return $this->successResponse($course, 'Course created successfully', 201);
    }

    public function show(Course $course)
    {
        $this->authorize('view', $course);

        $course->load([
            'department',
            'units',
            'students' => fn($q) => $q->limit(10)
        ])->append('students_count', 'units_count');

        return $this->successResponse($course, 'Course retrieved successfully');
    }

    public function update(Request $request, Course $course)
    {
        $this->authorize('update', $course);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'sometimes|exists:departments,id',
            'name' => 'sometimes|string|max:255',
            'duration' => 'sometimes|integer|min:1|max:10',
            'certification_type' => 'sometimes|string|max:100',
        ]);

        $validated['updated_by'] = auth()->id();
        $course->update($validated);
        $course->load('department');

        return $this->successResponse($course, 'Course updated successfully');
    }

    public function destroy(Course $course)
    {
        $this->authorize('delete', $course);
        $this->authorizeRoles(['admin', 'principal']);

        $course->delete();

        return $this->successResponse(null, 'Course deleted successfully', 204);
    }
}
