<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $staffId = $this->route('staff');
        $emailRule = $this->isMethod('post')
            ? 'required|email|unique:staff,email'
            : 'sometimes|email|unique:staff,email,' . ($staffId ? $staffId->id : 'NULL');

        return [
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'role_title' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => $emailRule,
            'specialisation' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Staff name is required',
            'department_id.required' => 'Department is required',
            'department_id.exists' => 'Selected department does not exist',
            'role_title.required' => 'Role title is required',
            'phone.required' => 'Phone number is required',
            'email.required' => 'Email is required',
            'email.unique' => 'Email must be unique',
        ];
    }
}