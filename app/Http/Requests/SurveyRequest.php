<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'satisfaction_rating' => 'required|in:Happy,Neutral,Unhappy',
            'influencer' => 'required|string|max:100',
            'retention_intent' => 'required|in:Yes,No,Unsure',
            'primary_challenge' => 'required|string|max:255',
            'reason_text' => 'nullable|string',
            'alternative_course_id' => 'nullable|exists:courses,id',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'satisfaction_rating.required' => 'Satisfaction rating is required',
            'satisfaction_rating.in' => 'Invalid satisfaction rating',
            'influencer.required' => 'Influencer is required',
            'retention_intent.required' => 'Retention intent is required',
            'primary_challenge.required' => 'Primary challenge is required',
            'alternative_course_id.exists' => 'Selected alternative course does not exist',
        ];
    }
}