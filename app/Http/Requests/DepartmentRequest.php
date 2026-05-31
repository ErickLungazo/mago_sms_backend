<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $departmentId = $this->route('department');
        $codeRule = $this->isMethod('post')
            ? 'required|string|unique:departments,code'
            : 'sometimes|string|unique:departments,code,' . ($departmentId ? $departmentId->id : 'NULL');

        return [
            'name' => 'required|string|max:255',
            'code' => $codeRule,
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Department name is required',
            'code.required' => 'Department code is required',
            'code.unique' => 'Department code must be unique',
            'hod_id.exists' => 'Selected HOD does not exist',
            'color.regex' => 'Color must be a valid hex color code',
        ];
    }
}