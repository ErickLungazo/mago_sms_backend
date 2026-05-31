<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use Illuminate\Http\Request;

class CertificationController extends Controller
{
    public function index()
    {
        $certifications = Certification::with('levels')->get();
        return $this->successResponse($certifications, 'Certifications retrieved successfully');
    }

    public function store(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'acronym' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $validated['created_by'] = auth()->id();

        $certification = Certification::create($validated);

        return $this->successResponse($certification, 'Certification created successfully', 201);
    }

    public function show(Certification $certification)
    {
        $certification->load('levels');
        return $this->successResponse($certification, 'Certification retrieved successfully');
    }

    public function update(Request $request, Certification $certification)
    {
        $this->authorizeRoles(['admin', 'principal']);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'acronym' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $validated['updated_by'] = auth()->id();

        $certification->update($validated);

        return $this->successResponse($certification, 'Certification updated successfully');
    }

    public function destroy(Certification $certification)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $certification->delete();
        return $this->successResponse(null, 'Certification deleted successfully', 204);
    }
}
