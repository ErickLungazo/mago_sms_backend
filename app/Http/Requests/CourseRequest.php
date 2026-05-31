<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'duration' => 'required|integer|min:1|max:10',
            'certification_type' => 'required|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Course name is required',
            'department_id.required' => 'Department is required',
            'department_id.exists' => 'Selected department does not exist',
            'duration.required' => 'Course duration is required',
            'duration.integer' => 'Course duration must be a number',
            'certification_type.required' => 'Certification type is required',
        ];
    }
}