<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function publicIndex(Request $request)
    {
        $departments = Department::with(['courses' => function($query) {
            $query->select('id', 'name', 'department_id')->orderBy('name');
        }])
        ->select(['id', 'name', 'code'])
        ->orderBy('name')
        ->get();

        return $this->successResponse($departments, 'Public departments retrieved successfully');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Department::class);

        $query = Department::withCount(['students', 'courses', 'staff'])
            ->with('hod', 'courses');

        // RBAC filtering - Admins, Principals and Deans see everything
        if (!auth()->user()->hasAnyRole(['admin', 'principal', 'dean'])) {
            $staff = auth()->user()->staff;
            if ($staff && $staff->department_id) {
                $query->where('id', $staff->department_id);
            }
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $departments = $query->orderBy('name')->get();

        return $this->successResponse($departments, 'Departments retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorize('create', Department::class);
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:departments,code',
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $validated['created_by'] = auth()->id();

        $department = Department::create($validated);
        $department->load(['hod', 'courses']);

        return $this->successResponse($department, 'Department created successfully', 201);
    }

    public function show(Department $department)
    {
        $this->authorize('view', $department);

        $department->load([
            'courses' => fn($q) => $q->withCount('students'),
            'staff',
            'hod'
        ]);

        return $this->successResponse($department, 'Department retrieved successfully');
    }

    public function update(Request $request, Department $department)
    {
        $this->authorize('update', $department);
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:departments,code,' . $department->id,
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $validated['updated_by'] = auth()->id();
        $department->update($validated);
        $department->load(['hod', 'courses']);

        return $this->successResponse($department, 'Department updated successfully');
    }

    public function destroy(Department $department)
    {
        $this->authorize('delete', $department);
        $this->authorizeRoles(['admin', 'principal']);

        $department->delete();

        return $this->successResponse(null, 'Department deleted successfully', 204);
    }
}
