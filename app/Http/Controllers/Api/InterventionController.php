<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Intervention;
use Illuminate\Http\Request;

class InterventionController extends Controller
{
    public function index(Request $request)
    {
        $query = Intervention::with([
            'student.course.department',
            'loggedBy'
        ]);

        // Only authorized roles can view interventions
        if (!auth()->user()->hasAnyRole(['admin', 'principal', 'career_officer', 'hod', 'counsellor', 'dean'])) {
            return $this->errorResponse('Unauthorized to view interventions', [], 403);
        }

        // RBAC filtering
        if (auth()->user()->hasRole('hod')) {
            $query->whereHas('student.course.department', function ($q) {
                $q->where('hod_id', auth()->user()->id);
            });
        } elseif (auth()->user()->hasRole('counsellor')) {
            // For counselors, they can see interventions they are assigned to or that they logged
            $query->where(function($q) {
                $q->where('logged_by_staff_id', auth()->user()->staff->id ?? 0)
                  ->orWhere('created_by', auth()->user()->id);
            });
        }

        // Default: show pending/ongoing interventions
        if (!$request->has('status')) {
            $query->whereIn('status', ['Pending', 'Ongoing']);
        } else {
            $query->where('status', $request->status);
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        $interventions = $query->latest()->paginate($request->get('per_page', 15));

        return $this->successResponse($interventions, 'Interventions retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Intervention::class);
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'type' => 'required|string|max:100',
            'action_notes' => 'required|string',
            'logged_by_staff_id' => 'nullable|exists:staff,id',
            'status' => 'required|in:Pending,Ongoing,Resolved,Closed',
        ]);

        $validated['created_by'] = auth()->id();
        if (!isset($validated['logged_by_staff_id']) || !$validated['logged_by_staff_id']) {
            $validated['logged_by_staff_id'] = auth()->user()->staff->id ?? null;
        }

        $intervention = Intervention::create($validated);
        $intervention->load('student.course.department', 'loggedBy');

        return $this->successResponse($intervention, 'Intervention created successfully', 201);
    }

    public function show(Intervention $intervention)
    {
        $this->authorize('view', $intervention);

        $intervention->load('student.course.department', 'loggedBy');

        return $this->successResponse($intervention, 'Intervention retrieved successfully');
    }

    public function update(Request $request, Intervention $intervention)
    {
        $this->authorize('update', $intervention);
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'type' => 'sometimes|string|max:100',
            'action_notes' => 'sometimes|string',
            'status' => 'sometimes|in:Pending,Ongoing,Resolved,Closed',
            'logged_by_staff_id' => 'nullable|exists:staff,id',
        ]);

        $validated['updated_by'] = auth()->id();
        $intervention->update($validated);
        $intervention->load('student.course.department', 'loggedBy');

        return $this->successResponse($intervention, 'Intervention updated successfully');
    }

    public function destroy(Intervention $intervention)
    {
        $this->authorize('delete', $intervention);
        $this->authorizeRoles(['admin', 'principal']);

        $intervention->delete();

        return $this->successResponse(null, 'Intervention deleted successfully', 204);
    }
}
