<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Intervention;
use Illuminate\Http\Request;

class InterventionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod', 'counsellor']);

        $query = Intervention::with(['student', 'loggedBy']);

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $interventions = $query->orderBy('created_at', 'desc')
                             ->paginate($request->get('per_page', 15));

        return $this->successResponse($interventions, 'Interventions retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'type' => 'required|in:One-on-one counselling,Course transfer request,Referral to HOD,Peer mentorship,Financial support review',
            'action_notes' => 'required|string|max:1000',
            'logged_by_staff_id' => 'nullable|exists:staff,id',
            'status' => 'sometimes|in:Pending,In Progress,Resolved',
        ]);

        $validated['created_by'] = auth()->id();
        if (!$validated['logged_by_staff_id']) {
            $validated['logged_by_staff_id'] = auth()->user()->staff->id ?? null;
        }

        $intervention = Intervention::create($validated);

        return $this->successResponse($intervention->load(['student', 'loggedBy']), 'Intervention created successfully', 201);
    }

    public function show(Intervention $intervention)
    {
        $intervention->load(['student', 'loggedBy']);

        return $this->successResponse($intervention, 'Intervention retrieved successfully');
    }

    public function update(Request $request, Intervention $intervention)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'action_notes' => 'sometimes|string|max:1000',
            'status' => 'sometimes|in:Pending,In Progress,Resolved',
        ]);

        $validated['updated_by'] = auth()->id();
        $intervention->update($validated);

        return $this->successResponse($intervention, 'Intervention updated successfully');
    }

    public function destroy(Intervention $intervention)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $intervention->delete();

        return $this->successResponse(null, 'Intervention deleted successfully', 204);
    }
}
