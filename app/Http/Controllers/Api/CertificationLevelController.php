<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CertificationLevel;
use Illuminate\Http\Request;

class CertificationLevelController extends Controller
{
    public function index(Request $request)
    {
        $query = CertificationLevel::with('certification');

        if ($request->has('certification_id')) {
            $query->where('certification_id', $request->certification_id);
        }

        return $this->successResponse($query->get(), 'Certification levels retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'certification_id' => 'required|exists:certifications,id',
            'name' => 'required|string|max:255',
            'duration_months' => 'nullable|integer',
            'duration_type' => 'nullable|string|in:Years,Months,Weeks',
            'period_count' => 'nullable|integer',
            'default_modules_count' => 'nullable|integer',
        ]);

        $validated['created_by'] = auth()->id();

        $level = CertificationLevel::create($validated);

        return $this->successResponse($level, 'Certification level created successfully', 201);
    }

    public function show(CertificationLevel $level)
    {
        $level->load('certification');
        return $this->successResponse($level, 'Certification level retrieved successfully');
    }

    public function update(Request $request, CertificationLevel $level)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'certification_id' => 'sometimes|exists:certifications,id',
            'name' => 'sometimes|string|max:255',
            'duration_months' => 'nullable|integer',
            'duration_type' => 'nullable|string|in:Years,Months,Weeks',
            'period_count' => 'nullable|integer',
            'default_modules_count' => 'nullable|integer',
        ]);

        $validated['updated_by'] = auth()->id();

        $level->update($validated);

        return $this->successResponse($level, 'Certification level updated successfully');
    }

    public function destroy(CertificationLevel $level)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $level->delete();
        return $this->successResponse(null, 'Certification level deleted successfully', 204);
    }
}
