<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CounsellingSession;
use Illuminate\Http\Request;

class CounsellingController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', CounsellingSession::class);

        $query = CounsellingSession::with(['student', 'counsellor.department']);

        // RBAC filtering - Admins and Principals see everything
        $user = auth()->user();
        if (!$user) {
            return $this->errorResponse('Unauthorized', [], 401);
        }

        if (!$user->hasAnyRole(['admin', 'principal', 'dean'])) {
            if ($user->hasRole('counsellor')) {
                $staff = $user->staff;
                if ($staff) {
                    $query->where('counsellor_staff_id', $staff->id);
                }
            } elseif ($user->hasRole('teacher')) {
                return $this->errorResponse('Unauthorized to view counselling sessions', [], 403);
            }
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        if ($request->has('counsellor_staff_id')) {
            $query->where('counsellor_staff_id', $request->counsellor_staff_id);
        }
        if ($request->has('from_date')) {
            $query->whereDate('session_date', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('session_date', '<=', $request->to_date);
        }

        $sessions = $query->latest('session_date')->get();

        return $this->successResponse($sessions, 'Counselling sessions retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', CounsellingSession::class);
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'session_date' => 'required|date',
            'session_type' => 'required|string|max:100',
            'confidential_notes' => 'required|string',
            'follow_up_date' => 'nullable|date|after_or_equal:session_date',
            'status' => 'required|in:Pending,Open,Follow-up,Closed',
            'counsellor_staff_id' => 'required|exists:staff,id',
        ]);

        $validated['created_by'] = auth()->id();

        $session = CounsellingSession::create($validated);
        $session->load('student', 'counsellor');

        return $this->successResponse($session, 'Counselling session created successfully', 201);
    }

    public function publicRequest(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'admission_number' => 'required|string|max:50',
            'phone' => 'required|string|max:20',
            'department_id' => 'required|exists:departments,id',
            'reason' => 'nullable|string',
            // Additional registration fields (optional for kiosk, but helpful)
            'national_id_or_birth_cert' => 'nullable|string|max:50',
            'gender' => 'nullable|in:Male,Female,Other',
            'age' => 'nullable|integer|min:10|max:100',
            'dob' => 'nullable|date',
            'location' => 'nullable|string|max:100',
            'intake_year' => 'nullable|integer|min:2000|max:2100',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
            $student = \App\Models\Student::find($validated['admission_number']);

            if (!$student) {
                // Find a default course for this department to satisfy the foreign key
                $course = \App\Models\Course::where('department_id', $validated['department_id'])->first();
                
                $student = \App\Models\Student::create([
                    'id' => $validated['admission_number'],
                    'name' => $validated['full_name'],
                    'phone' => $validated['phone'],
                    'national_id_or_birth_cert' => $validated['national_id_or_birth_cert'] ?? null,
                    'course_id' => $course ? $course->id : null,
                    'gender' => $validated['gender'] ?? 'Other',
                    'age' => $validated['age'],
                    'dob' => $validated['dob'],
                    'county' => $validated['location'] ?? 'Unknown',
                    'intake_year' => $validated['intake_year'] ?? date('Y'),
                    'status' => 'Active',
                ]);
            }

            $session = CounsellingSession::create([
                'student_id' => $student->id,
                'session_date' => now()->toDateString(),
                'session_type' => 'Public Kiosk Request',
                'confidential_notes' => "Kiosk Referral. Name: {$validated['full_name']}. Phone: {$validated['phone']}. Reason: " . ($validated['reason'] ?? 'No reason provided'),
                'status' => 'Pending',
            ]);

            return $this->successResponse($session, 'Counselling request submitted successfully', 201);
        });
    }

    public function show(CounsellingSession $counselling)
    {
        $this->authorize('view', $counselling);

        $counselling->load('student.course.department', 'counsellor');

        return $this->successResponse($counselling, 'Counselling session retrieved successfully');
    }

    public function update(Request $request, CounsellingSession $counselling)
    {
        $this->authorize('update', $counselling);
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'counsellor']);

        $validated = $request->validate([
            'session_date' => 'sometimes|date',
            'session_type' => 'sometimes|string|max:100',
            'confidential_notes' => 'sometimes|string',
            'follow_up_date' => 'nullable|date|after_or_equal:session_date',
            'status' => 'sometimes|in:Pending,Open,Follow-up,Closed',
            'counsellor_staff_id' => 'sometimes|exists:staff,id',
        ]);

        $validated['updated_by'] = auth()->id();
        $counselling->update($validated);

        // If session is closed, ensure student status is Active (recovered/resolved)
        if (isset($validated['status']) && $validated['status'] === 'Closed') {
            $counselling->student()->update(['status' => 'Active']);
        }

        $counselling->load('student', 'counsellor');

        return $this->successResponse($counselling, 'Counselling session updated successfully');
    }

    public function destroy(CounsellingSession $counselling)
    {
        $this->authorize('delete', $counselling);
        $this->authorizeRoles(['admin', 'principal']);

        $counselling->delete();

        return $this->successResponse(null, 'Counselling session deleted successfully', 204);
    }
}
