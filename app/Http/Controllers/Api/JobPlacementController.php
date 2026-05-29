<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JobPlacement;
use App\Models\Student;
use Illuminate\Http\Request;

class JobPlacementController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', JobPlacement::class);

        $query = JobPlacement::with('student.course.department');

        // Only career officers and above
        if (!auth()->user()->hasAnyRole(['admin', 'principal', 'career_officer'])) {
            return $this->errorResponse('Unauthorized to view job placements', [], 403);
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->has('placement_type')) {
            $query->where('placement_type', $request->placement_type);
        }
        if ($request->has('from_date')) {
            $query->whereDate('start_date', '>=', $request->from_date);
        }

        $placements = $query->latest()->paginate($request->get('per_page', 15));

        // Calculate statistics
        $totalGraduated = Student::where('status', 'Graduated')->count();
        $totalPlacements = JobPlacement::count();
        $selfEmployed = JobPlacement::where('placement_type', 'Self-Employed')->count();
        $avgSalary = JobPlacement::whereNotNull('salary')->avg('salary');

        return $this->successResponse([
            'placements' => $placements,
            'stats' => [
                'employment_rate' => $totalGraduated > 0 ? round(($totalPlacements / $totalGraduated) * 100, 1) : 0,
                'self_employed_percentage' => $totalPlacements > 0 ? round(($selfEmployed / $totalPlacements) * 100, 1) : 0,
                'average_salary' => $avgSalary ? round($avgSalary, 2) : 0,
                'total_placements' => $totalPlacements,
                'total_graduated' => $totalGraduated,
            ]
        ], 'Job placements retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', JobPlacement::class);
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'employer_name' => 'required|string|max:255',
            'position_role' => 'required|string|max:255',
            'start_date' => 'required|date',
            'salary' => 'required|numeric|min:0',
            'placement_type' => 'required|in:Permanent,Contract,Temporary,Self-Employed',
        ]);

        $validated['created_by'] = auth()->id();

        $placement = JobPlacement::create($validated);
        $placement->load('student.course.department');

        return $this->successResponse($placement, 'Job placement recorded successfully', 201);
    }

    public function show(JobPlacement $jobPlacement)
    {
        $this->authorize('view', $jobPlacement);

        $jobPlacement->load('student.course.department');

        return $this->successResponse($jobPlacement, 'Job placement retrieved successfully');
    }

    public function update(Request $request, JobPlacement $jobPlacement)
    {
        $this->authorize('update', $jobPlacement);
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'employer_name' => 'sometimes|string|max:255',
            'position_role' => 'sometimes|string|max:255',
            'start_date' => 'sometimes|date',
            'salary' => 'sometimes|numeric|min:0',
            'placement_type' => 'sometimes|in:Permanent,Contract,Temporary,Self-Employed',
        ]);

        $validated['updated_by'] = auth()->id();
        $jobPlacement->update($validated);
        $jobPlacement->load('student.course.department');

        return $this->successResponse($jobPlacement, 'Job placement updated successfully');
    }

    public function destroy(JobPlacement $jobPlacement)
    {
        $this->authorize('delete', $jobPlacement);
        $this->authorizeRoles(['admin', 'principal']);

        $jobPlacement->delete();

        return $this->successResponse(null, 'Job placement deleted successfully', 204);
    }
}
