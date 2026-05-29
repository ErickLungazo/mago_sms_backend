<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Staff::with('department');

        if ($user->hasRole('hod')) {
            $query->where('department_id', $user->staff->department_id ?? null);
        }

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->has('role_title')) {
            $query->where('role_title', $request->role_title);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
        }

        $staff = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($staff, 'Staff members retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
            'role_title' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'required|email|unique:staff,email',
            'specialisation' => 'nullable|string|max:255',
        ]);

        $validated['created_by'] = auth()->id();
        $staff = Staff::create($validated);

        return $this->successResponse($staff, 'Staff member created successfully', 201);
    }

    public function show(Staff $staff)
    {
        $staff->load(['department', 'interventions', 'counsellingSessions']);

        return $this->successResponse($staff, 'Staff member retrieved successfully');
    }

    public function update(Request $request, Staff $staff)
    {
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'role_title' => 'sometimes|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'sometimes|email|unique:staff,email,' . $staff->id,
            'specialisation' => 'nullable|string|max:255',
        ]);

        $validated['updated_by'] = auth()->id();
        $staff->update($validated);

        return $this->successResponse($staff, 'Staff member updated successfully');
    }

    public function destroy(Staff $staff)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $staff->delete();

        return $this->successResponse(null, 'Staff member deleted successfully', 204);
    }
}
