<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseUnit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CourseUnitController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', CourseUnit::class);

        $query = CourseUnit::with('course.department');

        // RBAC filtering
        if (Auth::user()->hasRole('hod')) {
            $query->whereHas('course.department', function ($q) {
                $q->where('hod_id', Auth::user()->id);
            });
        } elseif (Auth::user()->hasRole('teacher')) {
            $query->whereHas('course.department', function ($q) {
                $q->where('id', Auth::user()->staff->department_id);
            });
        }

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $units = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($units, 'Course units retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', CourseUnit::class);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'name' => 'required|string|max:255',
        ]);

        $validated['created_by'] = Auth::id();

        $unit = CourseUnit::create($validated);
        $unit->load('course.department');

        return $this->successResponse($unit, 'Course unit created successfully', 201);
    }

    public function show(CourseUnit $course_unit)
    {
        $this->authorize('view', $course_unit);

        $course_unit->load('course.department');

        return $this->successResponse($course_unit, 'Course unit retrieved successfully');
    }

    public function update(Request $request, CourseUnit $course_unit)
    {
        $this->authorize('update', $course_unit);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'course_id' => 'sometimes|exists:courses,id',
            'name' => 'sometimes|string|max:255',
        ]);

        $validated['updated_by'] = Auth::id();
        $course_unit->update($validated);
        $course_unit->load('course.department');

        return $this->successResponse($course_unit, 'Course unit updated successfully');
    }

    public function destroy(CourseUnit $course_unit)
    {
        $this->authorize('delete', $course_unit);
        $this->authorizeRoles(['admin', 'principal']);

        $course_unit->delete();

        return $this->successResponse(null, 'Course unit deleted successfully', 204);
    }
}
