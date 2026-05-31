<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'type' => 'required|string|max:100',
            'action_notes' => 'required|string',
            'logged_by_staff_id' => 'required|exists:staff,id',
            'status' => 'required|in:Pending,Ongoing,Resolved,Closed',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'type.required' => 'Intervention type is required',
            'action_notes.required' => 'Action notes are required',
            'logged_by_staff_id.required' => 'Staff member is required',
            'logged_by_staff_id.exists' => 'Selected staff member does not exist',
            'status.required' => 'Status is required',
        ];
    }
}