<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\Http\Request;

class ClubController extends Controller
{
    public function index(Request $request)
    {
        $query = Club::with(['patron', 'studentLeader']);

        if ($request->has('search')) {
            $query->where('name', 'LIKE', '%' . $request->search . '%');
        }

        $clubs = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($clubs, 'Clubs retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_scope' => 'sometimes|string|max:255',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ]);

        $validated['created_by'] = auth()->id();
        $club = Club::create($validated);

        return $this->successResponse($club, 'Club created successfully', 201);
    }

    public function show(Club $club)
    {
        $club->load(['patron', 'studentLeader']);

        return $this->successResponse($club, 'Club retrieved successfully');
    }

    public function update(Request $request, Club $club)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'department_scope' => 'sometimes|string|max:255',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ]);

        $validated['updated_by'] = auth()->id();
        $club->update($validated);

        return $this->successResponse($club, 'Club updated successfully');
    }

    public function destroy(Club $club)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $club->delete();

        return $this->successResponse(null, 'Club deleted successfully', 204);
    }
}
