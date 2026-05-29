<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SatisfactionSurvey;
use App\Models\Student;
use Illuminate\Http\Request;

class SatisfactionSurveyController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod']);

        $query = SatisfactionSurvey::with('student.course.department');

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->has('satisfaction_rating')) {
            $query->where('satisfaction_rating', $request->satisfaction_rating);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $surveys = $query->orderBy('created_at', 'desc')
                        ->paginate($request->get('per_page', 15));

        return $this->successResponse($surveys, 'Satisfaction surveys retrieved successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'satisfaction_rating' => 'required|in:Happy,Neutral,Unhappy',
            'influencer' => 'required|string|max:100',
            'retention_intent' => 'required|in:Yes,No,Uncertain',
            'primary_challenge' => 'required|string|max:255',
            'reason_text' => 'nullable|string|max:500',
            'alternative_course_id' => 'nullable|string|max:100',
        ]);

        $validated['created_by'] = auth()->id() ?? null;
        $survey = SatisfactionSurvey::create($validated);

        // Update student satisfaction field
        $student = Student::find($validated['student_id']);
        $student->update(['satisfaction' => $validated['satisfaction_rating']]);

        // If unhappy, trigger auto-intervention flag
        if ($validated['satisfaction_rating'] === 'Unhappy') {
            // This can trigger background job
        }

        return $this->successResponse($survey->load('student'), 'Survey recorded successfully', 201);
    }

    public function show(SatisfactionSurvey $survey)
    {
        $survey->load('student.course.department');

        return $this->successResponse($survey, 'Survey retrieved successfully');
    }

    public function update(Request $request, SatisfactionSurvey $survey)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        $validated = $request->validate([
            'satisfaction_rating' => 'sometimes|in:Happy,Neutral,Unhappy',
            'reason_text' => 'nullable|string|max:500',
        ]);

        $survey->update($validated);

        return $this->successResponse($survey, 'Survey updated successfully');
    }

    public function destroy(SatisfactionSurvey $survey)
    {
        $this->authorizeRoles(['admin', 'principal']);
        $survey->delete();

        return $this->successResponse(null, 'Survey deleted successfully', 204);
    }
}
