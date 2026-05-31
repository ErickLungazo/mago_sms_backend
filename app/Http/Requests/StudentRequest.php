<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studentId = $this->route('student');
        $idRule = $this->isMethod('post') 
            ? 'required|string|unique:students,id' 
            : 'sometimes|string|unique:students,id,' . ($studentId ? $studentId->id : 'NULL') . ',id';

        return [
            'id' => $idRule,
            'name' => 'required|string|max:255',
            'national_id_or_birth_cert' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'county' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'intake_year' => 'required|integer|min:2000|max:2100',
            'course_id' => 'required|exists:courses,id',
            'special_needs_notes' => 'nullable|string',
            'status' => 'sometimes|in:Active,Suspended,Graduated',
            'satisfaction' => 'sometimes|in:Happy,Neutral,Unhappy',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Student name is required',
            'national_id_or_birth_cert.required' => 'National ID or birth certificate is required',
            'phone.required' => 'Phone number is required',
            'county.required' => 'County is required',
            'gender.required' => 'Gender is required',
            'intake_year.required' => 'Intake year is required',
            'course_id.required' => 'Course is required',
            'course_id.exists' => 'Selected course does not exist',
        ];
    }
}