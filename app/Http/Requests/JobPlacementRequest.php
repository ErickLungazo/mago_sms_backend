<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JobPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'employer_name' => 'required|string|max:255',
            'position_role' => 'required|string|max:255',
            'start_date' => 'required|date',
            'salary' => 'required|numeric|min:0',
            'placement_type' => 'required|in:Permanent,Contract,Temporary,Self-Employed',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'employer_name.required' => 'Employer name is required',
            'position_role.required' => 'Position role is required',
            'start_date.required' => 'Start date is required',
            'start_date.date' => 'Start date must be a valid date',
            'salary.required' => 'Salary is required',
            'salary.numeric' => 'Salary must be a number',
            'placement_type.required' => 'Placement type is required',
        ];
    }
}