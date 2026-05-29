<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CounsellingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CounsellingSessionController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod', 'counsellor']);

        $user = Auth::user();
        $query = CounsellingSession::with(['student', 'counsellor']);

        // Whitelist counselors to see only their assigned sessions
        if ($user->hasRole('counsellor') && $user->staff) {
            $query->where('counsellor_staff_id', $user->staff->id);
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('counsellor_id')) {
            $query->where('counsellor_staff_id', $request->counsellor_id);
        }

        $sessions = $query->orderBy('session_date', 'desc')
                          ->paginate($request->get('per_page', 15));

        return $this->successResponse($sessions, 'Counselling sessions retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'session_date' => 'required|date',
            'session_type' => 'required|string|max:100',
            'confidential_notes' => 'required|string|max:2000',
            'follow_up_date' => 'nullable|date|after:session_date',
            'status' => 'sometimes|in:Pending,Open,Follow-up,Closed', // Whitelists the migration default status
            'counsellor_staff_id' => 'nullable|exists:staff,id',
        ]);

        $validated['created_by'] = Auth::id();

        // Handle fallback safely using null-safe navigation operators
        if (empty($validated['counsellor_staff_id'])) {
            $validated['counsellor_staff_id'] = Auth::user()?->staff?->id ?? null;
        }

        $counsellingSession = CounsellingSession::create($validated);

        return $this->successResponse(
            $counsellingSession->load(['student', 'counsellor']),
            'Counselling session created successfully',
            201
        );
    }

    // Fixed variable name to match structural implicit route-model bindings
    public function show(CounsellingSession $counsellingSession)
    {
        $counsellingSession->load(['student', 'counsellor']);

        return $this->successResponse($counsellingSession, 'Counselling session retrieved successfully');
    }

    public function update(Request $request, CounsellingSession $counsellingSession)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'session_type' => 'sometimes|string|max:100',
            'confidential_notes' => 'sometimes|string|max:2000',
            'follow_up_date' => 'nullable|date|after:now',
            'status' => 'sometimes|in:Pending,Open,Follow-up,Closed',
        ]);

        $validated['updated_by'] = Auth::id();
        $counsellingSession->update($validated);

        return $this->successResponse($counsellingSession->load(['student', 'counsellor']), 'Counselling session updated successfully');
    }

    public function destroy(CounsellingSession $counsellingSession)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $counsellingSession->delete();

        return $this->successResponse(null, 'Counselling session deleted successfully', 204);
    }
}
