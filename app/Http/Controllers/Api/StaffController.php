<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\User;
use App\Models\Department;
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

        // RBAC filtering - Admins and Principals see everything
        if (!auth()->user()->hasAnyRole(['admin', 'principal', 'dean'])) {
            if (auth()->user()->hasRole('hod')) {
                // HOD sees all staff in their department (including pending)
                $query->where('department_id', auth()->user()->staff->department_id ?? 0);
            } elseif (auth()->user()->hasRole('teacher')) {
                // teachers only see their own staff record (must be approved)
                $query->where('id', auth()->user()->staff->id ?? 0)->where('is_approved', true);
            } else {
                // other users only see approved staff
                $query->where('is_approved', true);
            }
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

        $staff = $query->orderBy('name')->get();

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

        // determine approval: HOD-created staff require admin approval
        $creator = Auth::user();
        $isApproved = true;
        $creatorRoles = $creator?->roles?->pluck('name') ?? collect();
        $isCreatorHod = $creatorRoles->contains('hod');
        $isCreatorAdminOrPrincipal = $creatorRoles->contains('admin') || $creatorRoles->contains('principal');
        if ($isCreatorHod && ! $isCreatorAdminOrPrincipal) {
            $isApproved = false;
        }
        $validated['is_approved'] = $isApproved;

        $staff = Staff::create($validated);
        $staff->load('department');

        $user = User::firstOrNew(['email' => $validated['email']]);
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->staff_id = $staff->id;
        if (! $user->exists) {
            $user->password = Hash::make('password');
        }

        $user->save();

        $roleMap = [
            'Teacher' => 'teacher',
            'Counsellor' => 'counsellor',
            'HOD' => 'hod',
            'Principal' => 'principal',
            'Dean' => 'dean',
        ];

        $role = $roleMap[$validated['role_title']] ?? strtolower($validated['role_title']);
        // Only assign role immediately when staff is approved
        if ($isApproved) {
            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }
        }

        // If this staff is created as HOD, set the department's hod_id
        if (strtolower($validated['role_title']) === 'hod' && $staff->department_id) {
            Department::where('id', $staff->department_id)->update(['hod_id' => $staff->id]);
            $staff->load('department');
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
            'is_approved' => 'sometimes|boolean',
        ]);

        $validated['updated_by'] = Auth::id();

        // Only admins/principals can approve staff
        $updater = Auth::user();
        $updaterRoles = $updater?->roles?->pluck('name') ?? collect();
        $isUpdaterAdminOrPrincipal = $updaterRoles->contains('admin') || $updaterRoles->contains('principal');
        if (isset($validated['is_approved']) && $validated['is_approved'] && ! $isUpdaterAdminOrPrincipal) {
            return $this->errorResponse('Forbidden. Only administrators can approve staff.', [], 403);
        }

        $staff->update($validated);
        $staff->load('department');

        $user = User::where('staff_id', $staff->id)->first();
        if ($user) {
            if (isset($validated['name'])) {
                $user->name = $validated['name'];
            }
            if (isset($validated['email'])) {
                $user->email = $validated['email'];
            }
            if (isset($validated['role_title'])) {
                $roleMap = [
                    'Teacher' => 'teacher',
                    'Counsellor' => 'counsellor',
                    'HOD' => 'hod',
                    'Principal' => 'principal',
                    'Dean' => 'dean',
                ];
                $role = $roleMap[$validated['role_title']] ?? strtolower($validated['role_title']);
                $user->syncRoles([$role]);
            }
            $user->save();
            // If staff role changed to HOD, ensure department.hod_id is set
            if (isset($validated['role_title']) && strtolower($validated['role_title']) === 'hod' && $staff->department_id) {
                Department::where('id', $staff->department_id)->update(['hod_id' => $staff->id]);
                $staff->load('department');
            }
            // If staff now approved, ensure the linked user has the correct role
            if ($staff->is_approved) {
                $roleMap = [
                    'Teacher' => 'teacher',
                    'Counsellor' => 'counsellor',
                    'HOD' => 'hod',
                    'Principal' => 'principal',
                    'Dean' => 'dean',
                ];
                $role = $roleMap[$staff->role_title] ?? strtolower($staff->role_title);
                if ($role && ! $user->hasRole($role)) {
                    $user->assignRole($role);
                }
            } else {
                // if unapproved, remove assigned roles to prevent access
                $user->syncRoles([]);
            }
        }

        return $this->successResponse($staff, 'Staff member updated successfully');
    }

    /**
     * Approve or unapprove a single staff member (admin/principal only)
     */
    public function approve(Request $request, Staff $staff)
    {
        $this->authorize('update', $staff);
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'is_approved' => 'required|boolean',
        ]);

        $staff->is_approved = $validated['is_approved'];
        $staff->updated_by = Auth::id();
        $staff->save();

        $user = User::where('staff_id', $staff->id)->first();
        if ($user) {
            $roleMap = [
                'Teacher' => 'teacher',
                'Counsellor' => 'counsellor',
                'HOD' => 'hod',
                'Principal' => 'principal',
                'Dean' => 'dean',
            ];
            if ($staff->is_approved) {
                $role = $roleMap[$staff->role_title] ?? strtolower($staff->role_title);
                if ($role && ! $user->hasRole($role)) {
                    $user->assignRole($role);
                }
            } else {
                $user->syncRoles([]);
            }
            $user->save();
        }

        return $this->successResponse($staff, 'Staff approval updated successfully');
    }

    /**
     * Bulk approve/unapprove staff by IDs (admin/principal only)
     */
    public function bulkApprove(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:staff,id',
            'is_approved' => 'sometimes|boolean',
        ]);

        $isApproved = $validated['is_approved'] ?? true;

        $staffList = Staff::whereIn('id', $validated['ids'])->get();
        foreach ($staffList as $s) {
            $s->is_approved = $isApproved;
            $s->updated_by = Auth::id();
            $s->save();

            $user = User::where('staff_id', $s->id)->first();
            if ($user) {
                $roleMap = [
                    'Teacher' => 'teacher',
                    'Counsellor' => 'counsellor',
                    'HOD' => 'hod',
                    'Principal' => 'principal',
                    'Dean' => 'dean',
                ];
                if ($s->is_approved) {
                    $role = $roleMap[$s->role_title] ?? strtolower($s->role_title);
                    if ($role && ! $user->hasRole($role)) {
                        $user->assignRole($role);
                    }
                } else {
                    $user->syncRoles([]);
                }
                $user->save();
            }
        }

        return $this->successResponse($staffList, 'Bulk staff approval updated');
    }

    public function destroy(Staff $staff)
    {
        $this->authorize('delete', $staff);
        $this->authorizeRoles(['admin', 'principal']);

        $staff->delete();

        return $this->successResponse(null, 'Staff member deleted successfully', 204);
    }
}
