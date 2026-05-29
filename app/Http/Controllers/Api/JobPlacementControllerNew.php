<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPlacement;
use Illuminate\Http\Request;

class JobPlacementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod']);

        $query = JobPlacement::with('student.course.department');

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('placement_type')) {
            $query->where('placement_type', $request->placement_type);
        }

        if ($request->has('date_from')) {
            $query->whereDate('start_date', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('start_date', '<=', $request->date_to);
        }

        $placements = $query->orderBy('start_date', 'desc')
                           ->paginate($request->get('per_page', 15));

        return $this->successResponse($placements, 'Job placements retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'employer_name' => 'required|string|max:255',
            'position_role' => 'required|string|max:255',
            'start_date' => 'required|date',
            'salary' => 'nullable|numeric|min:0',
            'placement_type' => 'required|in:Employment,Self-Employed',
        ]);

        $validated['created_by'] = auth()->id();
        $placement = JobPlacement::create($validated);

        return $this->successResponse($placement->load('student'), 'Job placement created successfully', 201);
    }

    public function show(JobPlacement $placement)
    {
        $placement->load('student.course.department');

        return $this->successResponse($placement, 'Job placement retrieved successfully');
    }

    public function update(Request $request, JobPlacement $placement)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'employer_name' => 'sometimes|string|max:255',
            'position_role' => 'sometimes|string|max:255',
            'start_date' => 'sometimes|date',
            'salary' => 'nullable|numeric|min:0',
            'placement_type' => 'sometimes|in:Employment,Self-Employed',
        ]);

        $validated['updated_by'] = auth()->id();
        $placement->update($validated);

        return $this->successResponse($placement, 'Job placement updated successfully');
    }

    public function destroy(JobPlacement $placement)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $placement->delete();

        return $this->successResponse(null, 'Job placement deleted successfully', 204);
    }
}
