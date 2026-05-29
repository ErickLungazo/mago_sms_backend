<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Club;
use Illuminate\Http\Request;

class ClubController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Club::class);

        $query = Club::with(['patron', 'studentLeader', 'patron.department']);

        if ($request->has('department_scope')) {
            $query->where('department_scope', $request->department_scope);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $clubs = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($clubs, 'Clubs retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Club::class);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'department_scope' => 'nullable|exists:departments,id',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ]);

        if (empty($validated['department_scope'])) {
            unset($validated['department_scope']);
        }

        $validated['created_by'] = auth()->id();

        $club = Club::create($validated);
        $club->load('patron', 'studentLeader');

        return $this->successResponse($club, 'Club created successfully', 201);
    }

    public function show(Club $club)
    {
        $this->authorize('view', $club);

        $club->load('patron.department', 'studentLeader.course');

        return $this->successResponse($club, 'Club retrieved successfully');
    }

    public function update(Request $request, Club $club)
    {
        $this->authorize('update', $club);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'department_scope' => 'nullable|exists:departments,id',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ]);

        if (array_key_exists('department_scope', $validated) && empty($validated['department_scope'])) {
            $validated['department_scope'] = 'All departments';
        }

        $validated['updated_by'] = auth()->id();
        $club->update($validated);
        $club->load('patron', 'studentLeader');

        return $this->successResponse($club, 'Club updated successfully');
    }

    public function destroy(Club $club)
    {
        $this->authorize('delete', $club);
        $this->authorizeRoles(['admin', 'principal']);

        $club->delete();

        return $this->successResponse(null, 'Club deleted successfully', 204);
    }
}
