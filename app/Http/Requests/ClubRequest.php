<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'department_scope' => 'nullable|exists:departments,id',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Club name is required',
            'department_scope.exists' => 'Selected department does not exist',
            'patron_staff_id.exists' => 'Selected patron does not exist',
            'student_leader_id.exists' => 'Selected student leader does not exist',
        ];
    }
}