<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Staff::class);

        $query = Staff::with(['department'])
            ->withCount(['interventions', 'counsellingSessions', 'clubs']);

        /** @var \App\Models\User|null $currentUser */
        $currentUser = Auth::user();

        // RBAC filtering
        if ($currentUser?->hasRole('hod')) {
            $query->where('department_id', $currentUser->staff->department_id);
        } elseif ($currentUser?->hasRole('teacher')) {
            $query->where('id', $currentUser->id);
        }

        if ($request->has('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->has('role_title')) {
            $query->where('role_title', $request->role_title);
        }
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $staff = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($staff, 'Staff retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Staff::class);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
            'role_title' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'required|email|unique:staff,email|unique:users,email',
            'specialisation' => 'nullable|string|max:255',
        ]);

        $validated['created_by'] = Auth::id();

        $staff = Staff::create($validated);
        $staff->load('department');

        $user = User::firstOrNew(['email' => $validated['email']]);
        $user->name = $validated['name'];
        if (! $user->exists) {
            $user->password = Hash::make('password');
        }

        $user->save();

        $roleMap = [
            'Teacher' => 'teacher',
            'Counsellor' => 'counsellor',
            'HOD' => 'hod',
            'Principal' => 'principal',
        ];

        $role = $roleMap[$validated['role_title']] ?? strtolower($validated['role_title']);
        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }

        return $this->successResponse($staff, 'Staff member created successfully', 201);
    }

    public function show(Staff $staff)
    {
        $this->authorize('view', $staff);

        $staff->load([
            'department',
            'interventions' => fn($q) => $q->latest()->limit(5),
            'counsellingSessions' => fn($q) => $q->latest()->limit(5),
            'clubs'
        ]);

        return $this->successResponse($staff, 'Staff member retrieved successfully');
    }

    public function update(Request $request, Staff $staff)
    {
        $this->authorize('update', $staff);
        $this->authorizeRoles(['admin', 'principal', 'hod']);

        $validated = $request->validate([
            'department_id' => 'sometimes|exists:departments,id',
            'name' => 'sometimes|string|max:255',
            'role_title' => 'sometimes|string|max:100',
            'phone' => 'sometimes|string|max:20',
            'email' => 'sometimes|email|unique:staff,email,' . $staff->id,
            'specialisation' => 'nullable|string|max:255',
        ]);

        $validated['updated_by'] = Auth::id();
        $staff->update($validated);
        $staff->load('department');

        return $this->successResponse($staff, 'Staff member updated successfully');
    }

    public function destroy(Staff $staff)
    {
        $this->authorize('delete', $staff);
        $this->authorizeRoles(['admin', 'principal']);

        $staff->delete();

        return $this->successResponse(null, 'Staff member deleted successfully', 204);
    }
}
