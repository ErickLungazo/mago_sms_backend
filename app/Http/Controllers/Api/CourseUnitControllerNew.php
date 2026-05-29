<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourseUnit;
use Illuminate\Http\Request;

class CourseUnitController extends Controller
{
    public function index(Request $request)
    {
        $query = CourseUnit::with('course');

        if ($request->has('course_id')) {
            $query->where('course_id', $request->course_id);
        }

        $units = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($units, 'Course units retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'name' => 'required|string|max:255',
        ]);

        $validated['created_by'] = auth()->id();
        $unit = CourseUnit::create($validated);

        return $this->successResponse($unit, 'Course unit created successfully', 201);
    }

    public function show(CourseUnit $unit)
    {
        $unit->load('course');

        return $this->successResponse($unit, 'Course unit retrieved successfully');
    }

    public function update(Request $request, CourseUnit $unit)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
        ]);

        $validated['updated_by'] = auth()->id();
        $unit->update($validated);

        return $this->successResponse($unit, 'Course unit updated successfully');
    }

    public function destroy(CourseUnit $unit)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $unit->delete();

        return $this->successResponse(null, 'Course unit deleted successfully', 204);
    }
}
