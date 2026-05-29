<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Department::with(['hod', 'staff', 'courses']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('code', 'LIKE', "%{$search}%");
        }

        $departments = $query->paginate($request->get('per_page', 15));

        return $this->successResponse($departments, 'Departments retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:departments,code|max:10',
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
        ]);

        $validated['created_by'] = auth()->id();
        $department = Department::create($validated);

        return $this->successResponse($department, 'Department created successfully', 201);
    }

    public function show(Department $department)
    {
        $department->load(['hod', 'staff', 'courses', 'students']);

        return $this->successResponse($department, 'Department retrieved successfully');
    }

    public function update(Request $request, Department $department)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => 'sometimes|string|unique:departments,code,' . $department->id . '|max:10',
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|regex:/^#[0-9A-F]{6}$/i',
        ]);

        $validated['updated_by'] = auth()->id();
        $department->update($validated);

        return $this->successResponse($department, 'Department updated successfully');
    }

    public function destroy(Department $department)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $department->delete();

        return $this->successResponse(null, 'Department deleted successfully', 204);
    }
}
